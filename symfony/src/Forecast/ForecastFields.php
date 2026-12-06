<?php

namespace App\Forecast;

use App\Entity\ForecastEntry;
use App\Enum\WeatherCondition;

/**
 * Pola wpisu prognozy (przedział 3h) i ich dopuszczalne zakresy.
 * Wspólne dla formularza edycji w panelu (SCRUM-29), importu plików (SCRUM-24) i eksportu CSV.
 * Nazwy kluczy = nazwy kolumn w pliku importu/eksportu.
 */
final class ForecastFields
{
    /** Liczba przedziałów 3h w pełnym wydaniu (dzień wydania + 5 dni). */
    public const SLOTS_PER_ISSUE = ForecastGenerator::DAYS * 24 / ForecastGenerator::SLOT_HOURS;

    // Zakresy — także w atrybutach Assert\Range formularza, dlatego jako stałe.
    public const TEMPERATURE_MIN = -60;
    public const TEMPERATURE_MAX = 60;
    public const PRECIPITATION_MAX = 200;
    public const WIND_SPEED_MAX = 300;
    public const PRESSURE_MIN = 900;
    public const PRESSURE_MAX = 1100;

    /**
     * Pola liczbowe: kolumna => [etykieta, jednostka, min, max, czy liczba całkowita].
     *
     * @var array<string, array{0: string, 1: string, 2: int, 3: int, 4: bool}>
     */
    public const NUMERIC = [
        'temperature' => ['temperatura', '°C', self::TEMPERATURE_MIN, self::TEMPERATURE_MAX, false],
        'precipitation_mm' => ['opad', 'mm', 0, self::PRECIPITATION_MAX, false],
        'precipitation_probability' => ['szansa opadu', '%', 0, 100, true],
        'wind_speed' => ['prędkość wiatru', 'km/h', 0, self::WIND_SPEED_MAX, false],
        'wind_direction' => ['kierunek wiatru', '°', 0, 359, true],
        'cloud_cover' => ['zachmurzenie', '%', 0, 100, true],
        'humidity' => ['wilgotność', '%', 0, 100, true],
        'pressure' => ['ciśnienie', 'hPa', self::PRESSURE_MIN, self::PRESSURE_MAX, true],
    ];

    /** Kolumny pliku CSV w kolejności eksportu. */
    public const COLUMNS = [
        'station_code', 'issue_date', 'valid_from',
        'temperature', 'precipitation_mm', 'precipitation_probability', 'wind_speed',
        'wind_direction', 'cloud_cover', 'humidity', 'pressure', 'condition',
    ];

    /**
     * Wartości wpisu jako tablica (klucze jak w NUMERIC + condition).
     *
     * @return array<string, int|float|string>
     */
    public static function extract(ForecastEntry $entry): array
    {
        return [
            'temperature' => $entry->getTemperature(),
            'precipitation_mm' => $entry->getPrecipitationMm(),
            'precipitation_probability' => $entry->getPrecipitationProbability(),
            'wind_speed' => $entry->getWindSpeed(),
            'wind_direction' => $entry->getWindDirection(),
            'cloud_cover' => $entry->getCloudCover(),
            'humidity' => $entry->getHumidity(),
            'pressure' => $entry->getPressure(),
            'condition' => $entry->getCondition()->value,
        ];
    }

    /**
     * Ujednolica zwalidowane wartości: liczby zmiennoprzecinkowe do 0,1, całkowite jako int, stan jako kod.
     *
     * @param array<string, int|float|WeatherCondition|string|null> $values
     *
     * @return array<string, int|float|string>
     */
    public static function normalize(array $values): array
    {
        $normalized = [];
        foreach (self::NUMERIC as $column => [, , , , $isInt]) {
            $normalized[$column] = $isInt ? (int) round((float) $values[$column]) : round((float) $values[$column], 1);
        }
        $condition = $values['condition'];
        $normalized['condition'] = $condition instanceof WeatherCondition ? $condition->value : (string) $condition;

        return $normalized;
    }

    /**
     * Zapisuje zwalidowane wartości do wpisu.
     *
     * @param array<string, int|float|WeatherCondition|string|null> $values
     */
    public static function apply(ForecastEntry $entry, array $values): ForecastEntry
    {
        $v = self::normalize($values);

        return $entry
            ->setTemperature($v['temperature'])
            ->setPrecipitationMm($v['precipitation_mm'])
            ->setPrecipitationProbability($v['precipitation_probability'])
            ->setWindSpeed($v['wind_speed'])
            ->setWindDirection($v['wind_direction'])
            ->setCloudCover($v['cloud_cover'])
            ->setHumidity($v['humidity'])
            ->setPressure($v['pressure'])
            ->setCondition(WeatherCondition::from($v['condition']));
    }

    public static function copy(ForecastEntry $from, ForecastEntry $to): ForecastEntry
    {
        return self::apply($to, self::extract($from));
    }

    /**
     * Wszystkie początki przedziałów 3h wydania z danego dnia (czas polski).
     *
     * @return list<\DateTimeImmutable>
     */
    public static function slotsFor(\DateTimeImmutable $issueDate): array
    {
        $day = PolishTime::parse($issueDate->format('Y-m-d'));
        $slots = [];
        for ($d = 0; $d < ForecastGenerator::DAYS; ++$d) {
            for ($h = 0; $h < 24; $h += ForecastGenerator::SLOT_HOURS) {
                $slots[] = PolishTime::parse(sprintf('%s +%d days %02d:00', $day->format('Y-m-d'), $d, $h));
            }
        }

        return $slots;
    }
}
