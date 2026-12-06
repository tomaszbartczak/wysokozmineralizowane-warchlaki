<?php

namespace App\Interpolation;

use App\Repository\StationRepository;

/** Tworzy kalkulator wag dla aktualnie aktywnych stacji (raz na żądanie). */
final class StationWeightCalculatorFactory
{
    private ?StationWeightCalculator $calculator = null;

    public function __construct(private readonly StationRepository $stations)
    {
    }

    public function get(): StationWeightCalculator
    {
        return $this->calculator ??= new StationWeightCalculator($this->stations->findBy(['isActive' => true]));
    }
}
