<?php

namespace App\Interpolation;

use App\Entity\Station;

/** Waga jednej stacji w prognozie dla danego punktu. */
final readonly class StationWeight
{
    public function __construct(
        public Station $station,
        public float $weight,
    ) {
    }
}
