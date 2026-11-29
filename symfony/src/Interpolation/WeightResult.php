<?php

namespace App\Interpolation;

use App\Enum\WeightMethod;

/** Wynik wyliczenia wag stacji dla punktu: metoda + wagi (sumują się do 1). */
final readonly class WeightResult
{
    /**
     * @param list<StationWeight> $weights posortowane malejąco po wadze
     */
    public function __construct(
        public WeightMethod $method,
        public array $weights,
    ) {
    }
}
