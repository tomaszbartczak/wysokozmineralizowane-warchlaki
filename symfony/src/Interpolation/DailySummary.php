<?php

namespace App\Interpolation;

use App\Enum\WeatherCondition;

/** Podsumowanie dnia wyliczone z przedziałów 3h (widok "5 kolejnych dni"). */
final readonly class DailySummary
{
    public function __construct(
        public \DateTimeImmutable $date,
        public float $temperatureMin,
        public float $temperatureMax,
        public float $precipitationMm,
        public int $precipitationProbability,
        public float $windSpeedMax,
        public WeatherCondition $condition,
    ) {
    }
}
