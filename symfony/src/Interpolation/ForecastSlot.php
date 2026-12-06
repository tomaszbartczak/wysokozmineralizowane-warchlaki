<?php

namespace App\Interpolation;

use App\Enum\WeatherCondition;

/** Prognoza dla jednego przedziału 3h po interpolacji ze stacji. */
final readonly class ForecastSlot
{
    public function __construct(
        public \DateTimeImmutable $validFrom,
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
