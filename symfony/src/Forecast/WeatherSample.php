<?php

namespace App\Forecast;

use App\Enum\WeatherCondition;

/** Wartości pogodowe w jednym punkcie i chwili (wynik modelu). */
final readonly class WeatherSample
{
    public function __construct(
        public float $temperature,
        public float $precipitationMm,
        public int $precipitationProbability,
        public float $windSpeed,
        public int $windDirection,
        public int $cloudCover,
        public int $humidity,
        public int $pressure,
        public WeatherCondition $condition,
    ) {
    }
}
