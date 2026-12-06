<?php

namespace App\Forecast\Import;

use App\Entity\ForecastEntry;
use App\Entity\ForecastIssue;
use App\Entity\Station;
use App\Enum\ForecastSource;
use App\Enum\WeatherCondition;
use App\Forecast\ForecastFields;
use App\Forecast\ForecastGenerator;
use App\Forecast\PolishTime;
use App\Repository\StationRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Import prognoz meteorologów z pliku CSV albo JSON (SCRUM-24).
 *
 * CSV (UTF-8, nagłówek w pierwszym wierszu, separator „,” albo „;” — wykrywany automatycznie):
 *   station_code,issue_date,valid_from,temperature,precipitation_mm,precipitation_probability,wind_speed,wind_direction,cloud_cover,humidity,pressure,condition
 *   WAW-01,2026-12-06,2026-12-06 00:00,-1.5,0,10,12.4,250,40,85,1012,partly_cloudy
 *
 * JSON: {"issues": [{"station_code": "WAW-01", "issue_date": "2026-12-06", "entries": [{"valid_from": "2026-12-06 00:00", "temperature": -1.5, …}]}]}
 *
 * Zasady:
 * - jeden wiersz = jeden przedział 3h; wiersze grupowane w wydania po (stacja, dzień wydania);
 * - plik jest wczytywany w całości albo wcale — przy jakimkolwiek błędzie nic nie jest zapisywane;
 * - istniejące wydanie jest pomijane, chyba że włączono nadpisywanie;
 * - zaimportowane wydania mają źródło „import” i generator ich nie nadpisuje.
 */
final class ForecastImporter
{
    public const FORMAT_CSV = 'csv';
    public const FORMAT_JSON = 'json';

    /** Ok. 50 stacji × 8 dni × 48 przedziałów — więcej nie ma sensu wczytywać jednym plikiem. */
    public const MAX_ROWS = 20000;

    /** Co tyle wydań zapisujemy paczkę do bazy i zwalniamy pamięć. */
    private const BATCH_SIZE = 25;

    /** Alternatywne nazwy kolumn (po normalizacji: małe litery, spacje i myślniki → „_”). */
    private const ALIASES = [
        'station' => 'station_code', 'stacja' => 'station_code', 'kod_stacji' => 'station_code',
        'date' => 'issue_date', 'data_wydania' => 'issue_date',
        'time' => 'valid_from', 'datetime' => 'valid_from', 'termin' => 'valid_from',
        'weather_condition' => 'condition', 'stan' => 'condition', 'stan_pogody' => 'condition',
    ];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly StationRepository $stations,
    ) {
    }

    /** Format na podstawie rozszerzenia pliku; null = rozpoznaj po treści. */
    public static function formatFromFilename(?string $filename): ?string
    {
        return match (strtolower(pathinfo((string) $filename, PATHINFO_EXTENSION))) {
            'json' => self::FORMAT_JSON,
            'csv', 'txt' => self::FORMAT_CSV,
            default => null,
        };
    }

    public function import(string $content, ?string $format, bool $overwrite, bool $dryRun): ForecastImportResult
    {
        $result = new ForecastImportResult($dryRun);
        $content = (string) preg_replace('/^\xEF\xBB\xBF/', '', $content);

        if (trim($content) === '') {
            $result->addError('Plik jest pusty.');

            return $result;
        }
        if (!mb_check_encoding($content, 'UTF-8')) {
            $result->addError('Plik musi być zapisany w kodowaniu UTF-8.');

            return $result;
        }

        $format ??= in_array(ltrim($content)[0], ['{', '['], true) ? self::FORMAT_JSON : self::FORMAT_CSV;
        $records = $format === self::FORMAT_JSON ? $this->readJson($content, $result) : $this->readCsv($content, $result);
        $result->rows = count($records);

        if (!$result->hasErrors() && $records === []) {
            $result->addError('Plik nie zawiera żadnych wpisów prognozy.');
        }
        if ($result->rows > self::MAX_ROWS) {
            $result->addError(sprintf('Plik ma %d wierszy — maksymalnie %d. Podziel go na mniejsze części.', $result->rows, self::MAX_ROWS));
        }
        if ($result->hasErrors()) {
            return $result;
        }

        $groups = $this->validate($records, $result);
        if ($result->hasErrors()) {
            return $result;
        }

        $this->save($groups, $overwrite, $result);

        return $result;
    }

    /** @return list<array{ref: string, values: array<string, mixed>}> */
    private function readCsv(string $content, ForecastImportResult $result): array
    {
        $lines = preg_split('/\r\n|\n|\r/', $content);
        $headerIndex = null;
        foreach ($lines as $i => $line) {
            if (trim($line) !== '') {
                $headerIndex = $i;
                break;
            }
        }

        // Separator: ten, którego jest najwięcej w nagłówku (Excel w polskiej wersji zapisuje „;”).
        $headerLine = $lines[$headerIndex];
        $counts = [',' => substr_count($headerLine, ','), ';' => substr_count($headerLine, ';'), "\t" => substr_count($headerLine, "\t")];
        arsort($counts);
        $delimiter = (string) array_key_first($counts);

        $header = array_map(self::normalizeColumn(...), str_getcsv($headerLine, $delimiter, '"', ''));
        $missing = array_diff(ForecastFields::COLUMNS, $header);
        if ($missing !== []) {
            $result->addError(sprintf(
                'W nagłówku brakuje kolumn: %s. Wymagane kolumny: %s.',
                implode(', ', $missing),
                implode(', ', ForecastFields::COLUMNS),
            ));

            return [];
        }

        $records = [];
        foreach ($lines as $i => $line) {
            if ($i <= $headerIndex || trim($line) === '') {
                continue;
            }
            $ref = sprintf('Wiersz %d', $i + 1);
            $cells = str_getcsv($line, $delimiter, '"', '');
            if (count($cells) !== count($header)) {
                $result->addError(sprintf(
                    '%s: oczekiwano %d kolumn, jest %d.%s',
                    $ref,
                    count($header),
                    count($cells),
                    $delimiter === ',' ? ' Liczby dziesiętne zapisuj z kropką (np. 12.5) albo użyj separatora „;”.' : '',
                ));
                continue;
            }
            $records[] = ['ref' => $ref, 'values' => array_combine($header, $cells)];
        }

        return $records;
    }

    /** @return list<array{ref: string, values: array<string, mixed>}> */
    private function readJson(string $content, ForecastImportResult $result): array
    {
        try {
            $data = json_decode($content, true, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            $result->addError('Nieprawidłowy JSON: '.$e->getMessage().'.');

            return [];
        }

        $issues = is_array($data) && array_is_list($data) ? $data : (is_array($data) ? ($data['issues'] ?? null) : null);
        if (!is_array($issues) || !array_is_list($issues)) {
            $result->addError('Nieprawidłowa struktura JSON — oczekiwano {"issues": [ {"station_code": …, "issue_date": …, "entries": [ … ]} ]}.');

            return [];
        }

        $records = [];
        foreach ($issues as $i => $issue) {
            $ref = sprintf('Wydanie #%d', $i + 1);
            if (!is_array($issue) || !is_array($issue['entries'] ?? null) || !array_is_list($issue['entries'])) {
                $result->addError($ref.': brak listy „entries” z wpisami prognozy.');
                continue;
            }
            $issueValues = self::normalizeKeys($issue);
            foreach ($issue['entries'] as $j => $entry) {
                if (!is_array($entry)) {
                    $result->addError(sprintf('%s, wpis #%d: wpis musi być obiektem.', $ref, $j + 1));
                    continue;
                }
                $records[] = [
                    'ref' => sprintf('%s, wpis #%d', $ref, $j + 1),
                    'values' => self::normalizeKeys($entry) + [
                        'station_code' => $issueValues['station_code'] ?? null,
                        'issue_date' => $issueValues['issue_date'] ?? null,
                    ],
                ];
            }
        }

        return $records;
    }

    /**
     * Sprawdza każdy wpis i grupuje je w wydania.
     *
     * @param list<array{ref: string, values: array<string, mixed>}> $records
     *
     * @return array<string, array{station: Station, date: \DateTimeImmutable, entries: array<string, array{time: \DateTimeImmutable, values: array<string, mixed>}>}>
     */
    private function validate(array $records, ForecastImportResult $result): array
    {
        $stations = [];
        foreach ($this->stations->findAll() as $station) {
            $stations[$station->getCode()] = $station;
        }

        $groups = [];
        $unknownStations = [];

        foreach ($records as ['ref' => $ref, 'values' => $v]) {
            $code = mb_strtoupper(trim(self::text($v['station_code'] ?? null)));
            if ($code === '') {
                $result->addError($ref.': brak kodu stacji (station_code).');
                continue;
            }
            if (!isset($stations[$code])) {
                // Nieznaną stację zgłaszamy raz, a nie przy każdym z jej 48 wierszy.
                if (!isset($unknownStations[$code])) {
                    $unknownStations[$code] = true;
                    $result->addError(sprintf('%s: nieznana stacja „%s” — dodaj ją najpierw w panelu (Stacje meteo).', $ref, $code));
                }
                continue;
            }

            $date = self::parseDate(self::text($v['issue_date'] ?? null));
            if ($date === null) {
                $result->addError(sprintf('%s: nieprawidłowa data wydania „%s” (oczekiwano RRRR-MM-DD).', $ref, self::text($v['issue_date'] ?? null)));
                continue;
            }

            $time = self::parseTime(self::text($v['valid_from'] ?? null));
            if ($time === null) {
                $result->addError(sprintf('%s: nieprawidłowy termin valid_from „%s” (oczekiwano RRRR-MM-DD GG:MM).', $ref, self::text($v['valid_from'] ?? null)));
                continue;
            }

            $ok = true;
            if ((int) $time->format('i') !== 0 || (int) $time->format('G') % ForecastGenerator::SLOT_HOURS !== 0) {
                $result->addError(sprintf('%s: termin %s nie jest początkiem przedziału 3h (00:00, 03:00, …, 21:00).', $ref, $time->format('Y-m-d H:i')));
                $ok = false;
            }
            $offset = (int) $date->diff(PolishTime::parse($time->format('Y-m-d')))->format('%r%a');
            if ($offset < 0 || $offset >= ForecastGenerator::DAYS) {
                $result->addError(sprintf(
                    '%s: termin %s wykracza poza wydanie z dnia %s (dozwolone %s – %s).',
                    $ref,
                    $time->format('Y-m-d H:i'),
                    $date->format('Y-m-d'),
                    $date->format('Y-m-d'),
                    $date->modify(sprintf('+%d days', ForecastGenerator::DAYS - 1))->format('Y-m-d'),
                ));
                $ok = false;
            }

            $values = [];
            foreach (ForecastFields::NUMERIC as $column => [$label, $unit, $min, $max, $isInt]) {
                $number = self::parseNumber($v[$column] ?? null);
                if ($number === null) {
                    $result->addError(sprintf('%s: brak lub nieprawidłowa wartość „%s” (%s).', $ref, $column, $label));
                    $ok = false;
                } elseif ($number < $min || $number > $max) {
                    $result->addError(sprintf('%s: %s = %s %s poza zakresem %d…%d.', $ref, $label, self::text($v[$column]), $unit, $min, $max));
                    $ok = false;
                } else {
                    $values[$column] = $isInt ? (int) round($number) : $number;
                }
            }

            $condition = WeatherCondition::fromInput(self::text($v['condition'] ?? null));
            if ($condition === null) {
                $result->addError(sprintf(
                    '%s: nieznany stan pogody „%s”. Dozwolone: %s.',
                    $ref,
                    self::text($v['condition'] ?? null),
                    implode(', ', array_map(static fn (WeatherCondition $c): string => $c->value, WeatherCondition::cases())),
                ));
                $ok = false;
            }

            if (!$ok) {
                continue;
            }
            $values['condition'] = $condition;

            $key = $code.'|'.$date->format('Y-m-d');
            $slot = $time->format('Y-m-d H:i');
            $groups[$key] ??= ['station' => $stations[$code], 'date' => $date, 'entries' => []];
            if (isset($groups[$key]['entries'][$slot])) {
                $result->addError(sprintf('%s: przedział %s dla %s (wydanie %s) występuje w pliku więcej niż raz.', $ref, $slot, $code, $date->format('Y-m-d')));
                continue;
            }
            $groups[$key]['entries'][$slot] = ['time' => $time, 'values' => $values];
        }

        foreach ($groups as $group) {
            $count = count($group['entries']);
            if ($count < ForecastFields::SLOTS_PER_ISSUE) {
                $result->warnings[] = sprintf(
                    '%s / %s: niepełne wydanie — %d z %d przedziałów. Brakujące możesz uzupełnić w panelu (Prognozy → wydanie).',
                    $group['station']->getCode(),
                    $group['date']->format('Y-m-d'),
                    $count,
                    ForecastFields::SLOTS_PER_ISSUE,
                );
            }
        }
        $inactive = array_unique(array_map(
            static fn (array $g): string => $g['station']->getCode(),
            array_filter($groups, static fn (array $g): bool => !$g['station']->isActive()),
        ));
        if ($inactive !== []) {
            $result->warnings[] = sprintf('Stacje nieaktywne: %s — ich prognozy zostaną zapisane, ale nie wpływają na prognozy miejscowości.', implode(', ', $inactive));
        }

        ksort($groups);

        return $groups;
    }

    /**
     * Zapisuje wydania w jednej transakcji (albo tylko ustala, co by się stało — tryb próbny).
     *
     * @param array<string, array{station: Station, date: \DateTimeImmutable, entries: array<string, array{time: \DateTimeImmutable, values: array<string, mixed>}>}> $groups
     */
    private function save(array $groups, bool $overwrite, ForecastImportResult $result): void
    {
        $connection = $this->em->getConnection();

        $work = function () use ($groups, $overwrite, $result, $connection): void {
            $batch = [];
            foreach ($groups as $group) {
                $station = $group['station'];
                $existing = $connection->fetchAssociative(
                    'SELECT id, source FROM forecast_issue WHERE station_id = ? AND issue_date = ?',
                    [$station->getId(), $group['date']->format('Y-m-d')],
                );

                $row = [
                    'station' => $station->getCode(),
                    'date' => $group['date']->format('Y-m-d'),
                    'entries' => count($group['entries']),
                    'status' => ForecastImportResult::CREATED,
                    'note' => null,
                ];

                if ($existing !== false) {
                    $sourceLabel = ForecastSource::tryFrom((string) $existing['source'])?->label() ?? (string) $existing['source'];
                    if (!$overwrite) {
                        $result->issues[] = ['status' => ForecastImportResult::SKIPPED, 'note' => 'istnieje (źródło: '.$sourceLabel.')'] + $row;
                        continue;
                    }
                    $row['status'] = ForecastImportResult::REPLACED;
                    $row['note'] = 'zastąpiono wydanie (źródło: '.$sourceLabel.')';

                    if (!$result->dryRun) {
                        // Usuwamy SQL-em: szybciej i bez ładowania 48 encji; wpisy jawnie, bo SQLite nie zawsze egzekwuje CASCADE.
                        $this->em->flush();
                        $connection->executeStatement('DELETE FROM forecast_entry WHERE issue_id = ?', [$existing['id']]);
                        $connection->executeStatement('DELETE FROM forecast_issue WHERE id = ?', [$existing['id']]);
                    }
                }

                $result->issues[] = $row;
                if ($result->dryRun) {
                    continue;
                }

                $issue = new ForecastIssue($station, $group['date'], ForecastSource::Import);
                foreach ($group['entries'] as ['time' => $time, 'values' => $values]) {
                    ForecastFields::apply(new ForecastEntry($issue, $time), $values);
                }
                $this->em->persist($issue);
                $batch[] = $issue;

                if (count($batch) >= self::BATCH_SIZE) {
                    $this->flushBatch($batch);
                    $batch = [];
                }
            }
            $this->flushBatch($batch);
        };

        if ($result->dryRun) {
            $work();
        } else {
            $this->em->wrapInTransaction($work);
        }
    }

    /**
     * Zapisuje paczkę i odłącza zapisane encje, żeby przy dużych plikach nie rosła pamięć.
     *
     * @param list<ForecastIssue> $batch
     */
    private function flushBatch(array $batch): void
    {
        if ($batch === []) {
            return;
        }
        $this->em->flush();
        foreach ($batch as $issue) {
            foreach ($issue->getEntries() as $entry) {
                $this->em->detach($entry);
            }
            $this->em->detach($issue);
        }
    }

    private static function normalizeColumn(string $name): string
    {
        $name = (string) preg_replace('/[\s\-]+/u', '_', mb_strtolower(trim($name)));

        return self::ALIASES[$name] ?? $name;
    }

    /**
     * @param array<array-key, mixed> $data
     *
     * @return array<string, mixed>
     */
    private static function normalizeKeys(array $data): array
    {
        $normalized = [];
        foreach ($data as $key => $value) {
            $normalized[self::normalizeColumn((string) $key)] = $value;
        }

        return $normalized;
    }

    private static function text(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }

    private static function parseNumber(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }
        if (!is_string($value)) {
            return null;
        }
        // Akceptujemy przecinek dziesiętny (polski Excel) i spacje jako separator tysięcy.
        $value = str_replace([',', ' ', "\u{00A0}"], ['.', '', ''], trim($value));

        return $value !== '' && is_numeric($value) ? (float) $value : null;
    }

    private static function parseDate(string $value): ?\DateTimeImmutable
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value, PolishTime::zone());

        return $date !== false && $date->format('Y-m-d') === $value ? $date : null;
    }

    /** Termin w czasie polskim; „2026-12-06 03:00”, „2026-12-06T03:00:00” lub ISO 8601 ze strefą (przeliczany na czas polski). */
    private static function parseTime(string $value): ?\DateTimeImmutable
    {
        foreach (['Y-m-d H:i', 'Y-m-d H:i:s', 'Y-m-d\TH:i', 'Y-m-d\TH:i:s'] as $format) {
            $time = \DateTimeImmutable::createFromFormat('!'.$format, $value, PolishTime::zone());
            if ($time !== false && $time->format($format) === $value) {
                return PolishTime::parse($time->format('Y-m-d H:i'));
            }
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(:\d{2})?(Z|[+-]\d{2}:?\d{2})$/', $value) === 1) {
            try {
                return PolishTime::parse((new \DateTimeImmutable($value))->setTimezone(PolishTime::zone())->format('Y-m-d H:i'));
            } catch (\Exception) {
                return null;
            }
        }

        return null;
    }
}
