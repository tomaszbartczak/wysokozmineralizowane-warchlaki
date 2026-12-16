<?php

namespace App\Forecast;

use App\Entity\Station;
use App\Entity\StationData;
use App\Enum\WeatherCondition;
use App\Repository\StationDataRepository;
use App\Repository\StationRepository;
use Doctrine\ORM\EntityManagerInterface;

/** Wymyślone dane wirtualnych meteorologów: co 3 godziny od wczoraj do 5 dni naprzód. */
final class WeatherGenerator
{
    /** Średnia temperatura w Polsce w kolejnych miesiącach. */
    private const MONTHLY_TEMPERATURE = [1 => -2, -1, 3, 9, 14, 17, 19, 18, 14, 9, 4, 0];

    public function __construct(
        private readonly StationRepository $stations,
        private readonly StationDataRepository $stationData,
        private readonly EntityManagerInterface $em,
    ) {
    }

    /** Dodaje tylko brakujące rekordy (poprawionych ręcznie nie nadpisuje). Zwraca ich liczbę. */
    public function generate(): int
    {
        $from = new \DateTimeImmutable('yesterday');
        $to = new \DateTimeImmutable('today +6 days');
        $stations = $this->stations->findBy(['isActive' => true]);

        $existing = [];
        foreach ($this->stationData->findRange($stations, $from, $to) as $data) {
            $existing[$data->getStation()->getId()][$data->getValidFrom()->format('Y-m-d H')] = true;
        }

        $added = 0;
        foreach ($stations as $station) {
            for ($day = $from; $day < $to; $day = $day->modify('+1 day')) {
                foreach (range(0, 21, 3) as $hour) {
                    $time = $day->setTime($hour, 0);
                    if (!isset($existing[$station->getId()][$time->format('Y-m-d H')])) {
                        $this->em->persist($this->random($station, $time));
                        ++$added;
                    }
                }
            }
        }
        $this->em->flush();

        return $added;
    }

    private function random(Station $station, \DateTimeImmutable $time): StationData
    {
        $dailyCycle = 4 * sin(((int) $time->format('G') - 9) / 24 * 2 * M_PI); // najcieplej ok. 15:00
        $temperature = round(self::MONTHLY_TEMPERATURE[(int) $time->format('n')] + $dailyCycle + random_int(-30, 30) / 10, 1);
        $rain = random_int(1, 100) <= 30;
        $dry = [WeatherCondition::Clear, WeatherCondition::PartlyCloudy, WeatherCondition::Cloudy];

        return (new StationData())
            ->setStation($station)
            ->setValidFrom($time)
            ->setTemperature($temperature)
            ->setPrecipitationMm($rain ? random_int(1, 40) / 10 : 0)
            ->setPrecipitationProbability($rain ? random_int(60, 100) : random_int(0, 40))
            ->setWindSpeed(random_int(0, 35))
            ->setHumidity(random_int(50, 95))
            ->setPressure(random_int(990, 1030))
            ->setCondition($rain ? ($temperature <= 0 ? WeatherCondition::Snow : WeatherCondition::Rain) : $dry[random_int(0, 2)]);
    }
}
