<?php

namespace App\Enum;

/** Sposób, w jaki wyliczono wagę stacji dla miejscowości. */
enum WeightMethod: string
{
    /** Stacja stoi w miejscowości — waga 1. */
    case Station = 'station';
    /** Miejscowość leży wewnątrz trójkąta stacji — wagi barycentryczne. */
    case Triangulation = 'triangulation';
    /** Miejscowość poza siatką stacji — średnia ważona odległością. */
    case Idw = 'idw';
}
