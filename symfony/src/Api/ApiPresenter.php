<?php

namespace App\Api;

use App\Entity\Town;
use App\Interpolation\DailySummary;
use App\Interpolation\ForecastSlot;
use App\Interpolation\InterpolatedForecast;

/**
 * Zamienia obiekty aplikacji na tablice JSON zwracane przez API (kontrakt dla frontendu Next.js).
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
     * Prognoza dla miejscowości: dziś co 3 godziny + 5 kolejnych dni (po jednej pozycji na dzień).
     *
     * @return array<string, mixed>
     */
    public static function forecast(Town $town, InterpolatedForecast $forecast, \DateTimeImmutable $today): array
    {
        $todayKey = $today->format('Y-m-d');

        return [
            'town' => self::town($town),
            'date' => $todayKey,
            'method' => $forecast->method->value,
            'stations' => array_map(fn ($w) => [
                'code' => $w->station->getCode(),
                'name' => $w->station->getName(),
                'meteorologist' => $w->station->getMeteorologistName(),
                'weight' => round($w->weight, 3),
            ], $forecast->weights),
            'today' => array_values(array_map(
                self::slot(...),
                array_filter($forecast->slots, fn (ForecastSlot $s) => $s->validFrom->format('Y-m-d') === $todayKey),
            )),
            'days' => array_values(array_map(
                self::day(...),
                array_slice(array_filter($forecast->daily, fn (DailySummary $d) => $d->date->format('Y-m-d') > $todayKey), 0, 5),
            )),
        ];
    }

    /** @return array<string, mixed> */
    private static function slot(ForecastSlot $slot): array
    {
        return [
            'time' => $slot->validFrom->format('H:i'),
            'temperature' => $slot->temperature,
            'precipitationMm' => $slot->precipitationMm,
            'precipitationProbability' => $slot->precipitationProbability,
            'windSpeed' => $slot->windSpeed,
            'windDirection' => $slot->windDirection,
            'cloudCover' => $slot->cloudCover,
            'humidity' => $slot->humidity,
            'pressure' => $slot->pressure,
            'condition' => $slot->condition->value,
        ];
    }

    /** @return array<string, mixed> */
    private static function day(DailySummary $day): array
    {
        return [
            'date' => $day->date->format('Y-m-d'),
            'temperatureMin' => $day->temperatureMin,
            'temperatureMax' => $day->temperatureMax,
            'precipitationMm' => $day->precipitationMm,
            'precipitationProbability' => $day->precipitationProbability,
            'windSpeedMax' => $day->windSpeedMax,
            'condition' => $day->condition->value,
        ];
    }

    /** Jednolity format błędu API: { "error": "kod", "message": "opis" }. Kod tłumaczy frontend. */
    public static function error(string $code, string $message): array
    {
        return ['error' => $code, 'message' => $message];
    }
}
