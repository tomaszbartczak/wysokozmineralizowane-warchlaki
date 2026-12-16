<?php

namespace App\Forecast;

use App\Entity\StationData;
use App\Enum\WeatherCondition;
use App\Repository\StationDataRepository;
use App\Repository\StationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/** Import danych ze stacji z CSV albo JSON (SCRUM-24): plik czyta Serializer, rekordy sprawdza Validator. */
final class StationDataImporter
{
    public function __construct(
        private readonly SerializerInterface $serializer,
        private readonly ValidatorInterface $validator,
        private readonly StationRepository $stations,
        private readonly StationDataRepository $stationData,
        private readonly EntityManagerInterface $em,
    ) {
    }

    /**
     * Zapisuje cały plik albo nic.
     *
     * @return array{saved: int, errors: list<string>}
     */
    public function import(string $content, string $format): array
    {
        $delimiter = str_contains((string) strtok($content, "\n"), ';') ? ';' : ',';
        try {
            $rows = $this->serializer->decode($content, $format, ['csv_delimiter' => $delimiter]);
        } catch (ExceptionInterface $e) {
            return ['saved' => 0, 'errors' => ['Nie można odczytać pliku: '.$e->getMessage()]];
        }

        if (!is_array($rows) || !array_is_list($rows) || [] === $rows) {
            return ['saved' => 0, 'errors' => ['Plik musi zawierać listę rekordów.']];
        }

        $number = static function (mixed $value): ?float {
            $value = str_replace(',', '.', trim((string) $value));

            return is_numeric($value) ? (float) $value : null;
        };
        $int = static fn (mixed $value): ?int => null === $number($value) ? null : (int) round($number($value));

        $records = $errors = [];
        foreach ($rows as $i => $row) {
            $line = 'Rekord '.($i + 1);
            if (!is_array($row) || array_filter($row, is_array(...))) {
                $errors[] = $line.': zły format.';
                continue;
            }
            $station = $this->stations->findOneBy(['code' => $row['station_code'] ?? '']);
            $time = \DateTimeImmutable::createFromFormat('!Y-m-d H:i', (string) ($row['valid_from'] ?? ''));
            if (null === $station || false === $time) {
                $errors[] = $line.': nieznana stacja albo zła data (wymagane RRRR-MM-DD GG:MM).';
                continue;
            }

            $key = $station->getId().' '.$time->format('Y-m-d H:i');
            $data = $records[$key]
                ?? $this->stationData->findOneBy(['station' => $station, 'validFrom' => $time])
                ?? new StationData();
            $records[$key] = $data
                ->setStation($station)
                ->setValidFrom($time)
                ->setTemperature($number($row['temperature'] ?? ''))
                ->setPrecipitationMm($number($row['precipitation_mm'] ?? ''))
                ->setPrecipitationProbability($int($row['precipitation_probability'] ?? ''))
                ->setWindSpeed($number($row['wind_speed'] ?? ''))
                ->setHumidity($int($row['humidity'] ?? ''))
                ->setPressure($int($row['pressure'] ?? ''))
                ->setCondition(WeatherCondition::tryFrom((string) ($row['condition'] ?? '')));

            foreach ($this->validator->validate($data) as $violation) {
                $errors[] = sprintf('%s, %s: %s', $line, $violation->getPropertyPath(), $violation->getMessage());
            }
        }

        if ($errors) {
            return ['saved' => 0, 'errors' => array_slice($errors, 0, 10)];
        }

        array_map($this->em->persist(...), $records);
        $this->em->flush();

        return ['saved' => count($records), 'errors' => []];
    }
}
