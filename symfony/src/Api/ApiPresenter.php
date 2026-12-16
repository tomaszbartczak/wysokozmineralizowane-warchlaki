<?php

namespace App\Api;

use App\Entity\Forecast;
use App\Entity\Town;
use App\Entity\Vote;
use App\Enum\WeatherCondition;

/**
 * Zamienia obiekty na tablice JSON zwracane przez API (kontrakt dla frontendu Next.js).
 * Zmiana nazw pól tutaj = zmiana typów w frontend/app/[lang]/api.ts.
 */
final class ApiPresenter
{
    /** @return array<string, mixed> */
    public static function town(Town $town): array
    {
        return [
            'id' => $town->getId(),
            'name' => $town->getName(),
            'type' => $town->getType()->value,
            'voivodeship' => $town->getVoivodeship(),
            'county' => $town->getCounty(),
            'latitude' => $town->getLatitude(),
            'longitude' => $town->getLongitude(),
        ];
    }

    /**
     * Dziś co 3 godziny + 5 kolejnych dni.
     *
     * @param list<array{station: \App\Entity\Station, weight: float}> $stations
     * @param list<Forecast>                                          $forecasts
     *
     * @return array<string, mixed>
     */
    public static function forecast(Town $town, array $stations, array $forecasts, \DateTimeImmutable $today): array
    {
        $days = [];
        foreach ($forecasts as $forecast) {
            $days[$forecast->getValidFrom()->format('Y-m-d')][] = $forecast;
        }
        $todayKey = $today->format('Y-m-d');
        $todaySlots = $days[$todayKey] ?? [];
        unset($days[$todayKey]);
        // pomijamy stacje, których udział po zaokrągleniu to 0%
        $stations = array_values(array_filter($stations, fn (array $s) => $s['weight'] >= 0.005));

        return [
            'town' => self::town($town),
            'date' => $todayKey,
            'method' => 'idw',
            'stations' => array_map(fn (array $s) => [
                'code' => $s['station']->getCode(),
                'name' => $s['station']->getName(),
                'meteorologist' => $s['station']->getMeteorologistName(),
                'weight' => round($s['weight'], 3),
            ], $stations),
            'today' => array_map(self::slot(...), $todaySlots),
            'days' => array_map(self::day(...), array_keys($days), array_values($days)),
        ];
    }

    /** @return array<string, mixed> */
    private static function slot(Forecast $forecast): array
    {
        return [
            'time' => $forecast->getValidFrom()->format('H:i'),
            'temperature' => $forecast->getTemperature(),
            'precipitationMm' => $forecast->getPrecipitationMm(),
            'precipitationProbability' => $forecast->getPrecipitationProbability(),
            'windSpeed' => $forecast->getWindSpeed(),
            'humidity' => $forecast->getHumidity(),
            'pressure' => $forecast->getPressure(),
            'condition' => $forecast->getCondition()->value,
        ];
    }

    /**
     * @param list<Forecast> $slots
     *
     * @return array<string, mixed>
     */
    private static function day(string $date, array $slots): array
    {
        $temperatures = array_map(fn (Forecast $f) => $f->getTemperature(), $slots);
        // stan dnia: najczęstszy opad, a w dzień bez opadów — najczęstszy stan
        $conditions = array_map(fn (Forecast $f) => $f->getCondition(), $slots);
        $rainy = array_filter($conditions, fn (WeatherCondition $c) => $c->isPrecipitation());
        $counts = array_count_values(array_column($rainy ?: $conditions, 'value'));
        arsort($counts);

        return [
            'date' => $date,
            'temperatureMin' => min($temperatures),
            'temperatureMax' => max($temperatures),
            'precipitationMm' => round(array_sum(array_map(fn (Forecast $f) => $f->getPrecipitationMm(), $slots)), 1),
            'precipitationProbability' => max(array_map(fn (Forecast $f) => $f->getPrecipitationProbability(), $slots)),
            'windSpeedMax' => max(array_map(fn (Forecast $f) => $f->getWindSpeed(), $slots)),
            'condition' => array_key_first($counts),
        ];
    }

    /**
     * @param array{positive: int, negative: int, total: int} $summary
     * @param list<Forecast>                                 $yesterdaySlots
     *
     * @return array<string, mixed>
     */
    public static function voteStatus(
        Town $town,
        \DateTimeImmutable $ratedDate,
        ?Vote $existingVote,
        bool $ipLimitReached,
        array $summary,
        array $yesterdaySlots = [],
    ): array {
        $dateKey = $ratedDate->format('Y-m-d');

        return [
            'townId' => $town->getId(),
            'ratedDate' => $dateKey,
            'voted' => null !== $existingVote,
            'userVote' => $existingVote?->isPositive(),
            'ipLimitReached' => null === $existingVote && $ipLimitReached,
            'summary' => $summary,
            'yesterdayForecast' => [] !== $yesterdaySlots ? self::day($dateKey, $yesterdaySlots) : null,
        ];
    }

    /**
     * Jednolity format błędu API: { "error": "kod", "message": "opis" }. Kod tłumaczy frontend.
     *
     * @return array{error: string, message: string}
     */
    public static function error(string $code, string $message): array
    {
        return ['error' => $code, 'message' => $message];
    }
}
