<?php

namespace App\Forecast;

use App\Entity\Forecast;
use App\Entity\Station;
use App\Entity\StationData;
use App\Entity\Town;
use App\Enum\WeatherCondition;
use App\Repository\ForecastRepository;
use App\Repository\StationDataRepository;
use App\Repository\StationRepository;
use Doctrine\ORM\EntityManagerInterface;

/** Prognoza dla miejscowości = średnia z 3 najbliższych stacji, ważona odległością. */
final class ForecastCalculator
{
    private const NEAREST = 3;

    public function __construct(
        private readonly StationRepository $stations,
        private readonly StationDataRepository $stationData,
        private readonly ForecastRepository $forecasts,
        private readonly EntityManagerInterface $em,
    ) {
    }

    /**
     * Najbliższe aktywne stacje i ich udziały (suma = 1). Im bliżej, tym większy udział.
     *
     * @return list<array{station: Station, weight: float}>
     */
    public function nearestStations(float $latitude, float $longitude): array
    {
        $stations = $distances = [];
        foreach ($this->stations->findBy(['isActive' => true]) as $station) {
            $stations[$station->getId()] = $station;
            // max() chroni przed dzieleniem przez zero, gdy punkt leży dokładnie na stacji
            $distances[$station->getId()] = max(0.1, Geo::distanceKm($latitude, $longitude, $station->getLatitude(), $station->getLongitude()));
        }
        asort($distances);
        $weights = array_map(fn (float $km) => 1 / $km ** 2, array_slice($distances, 0, self::NEAREST, true));

        $result = [];
        foreach ($weights as $id => $weight) {
            $result[] = ['station' => $stations[$id], 'weight' => $weight / array_sum($weights)];
        }

        return $result;
    }

    /**
     * Wylicza i zapisuje prognozy miejscowości. Doctrine zapisuje do bazy tylko to, co się zmieniło.
     *
     * @return list<Forecast>
     */
    public function forTown(Town $town, \DateTimeImmutable $from, \DateTimeImmutable $to): array
    {
        $nearest = $this->nearestStations($town->getLatitude(), $town->getLongitude());
        $weights = [];
        foreach ($nearest as ['station' => $station, 'weight' => $weight]) {
            $weights[$station->getId()] = $weight;
        }

        $slots = [];
        foreach ($this->stationData->findRange(array_column($nearest, 'station'), $from, $to) as $data) {
            $slots[$data->getValidFrom()->format('Y-m-d H:i')][] = $data;
        }

        $saved = $this->forecasts->findForTown($town, $from, $to);
        $result = [];
        foreach ($slots as $time => $rows) {
            $forecast = $saved[$time] ?? new Forecast($town, $rows[0]->getValidFrom());
            $this->average($forecast, $rows, $weights);
            $this->em->persist($forecast);
            $result[] = $forecast;
        }
        $this->em->flush();

        return $result;
    }

    /**
     * @param list<StationData> $rows    dane stacji dla jednej godziny
     * @param array<int, float> $weights id stacji => udział
     */
    private function average(Forecast $forecast, array $rows, array $weights): void
    {
        // pierwsza pozycja = najbliższa stacja; z niej bierzemy stan pogody
        usort($rows, fn (StationData $a, StationData $b) => $weights[$b->getStation()->getId()] <=> $weights[$a->getStation()->getId()]);
        $total = array_sum(array_map(fn (StationData $d) => $weights[$d->getStation()->getId()], $rows));
        $avg = fn (callable $value) => array_sum(array_map(fn (StationData $d) => $value($d) * $weights[$d->getStation()->getId()], $rows)) / $total;

        $temperature = round($avg(fn (StationData $d) => $d->getTemperature()), 1);
        $precipitation = round($avg(fn (StationData $d) => $d->getPrecipitationMm()), 1);
        $condition = $rows[0]->getCondition();

        $forecast
            ->setTemperature($temperature)
            ->setPrecipitationMm($precipitation)
            ->setPrecipitationProbability((int) round($avg(fn (StationData $d) => $d->getPrecipitationProbability())))
            ->setWindSpeed(round($avg(fn (StationData $d) => $d->getWindSpeed()), 1))
            ->setHumidity((int) round($avg(fn (StationData $d) => $d->getHumidity())))
            ->setPressure((int) round($avg(fn (StationData $d) => $d->getPressure())))
            // stan pogody musi pasować do opadu (żeby nie było "słonecznie, 2 mm deszczu")
            ->setCondition(match (true) {
                $precipitation > 0 && !$condition->isPrecipitation() => $temperature <= 0 ? WeatherCondition::Snow : WeatherCondition::Rain,
                0.0 === $precipitation && $condition->isPrecipitation() => WeatherCondition::Cloudy,
                default => $condition,
            });
    }
}
