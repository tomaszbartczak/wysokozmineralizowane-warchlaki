<?php

namespace App\Interpolation;

use App\Enum\WeightMethod;

/** Prognoza dla miejscowości/punktu złożona z prognoz stacji. */
final readonly class InterpolatedForecast
{
    /**
     * @param list<StationWeight> $weights stacje, z których wyliczono prognozę
     * @param list<ForecastSlot>  $slots   przedziały 3h, od północy dnia prognozy
     * @param list<DailySummary>  $daily   podsumowania dzienne
     */
    public function __construct(
        public WeightMethod $method,
        public array $weights,
        public array $slots,
        public array $daily,
    ) {
    }

    public function isEmpty(): bool
    {
        return $this->slots === [];
    }
}
