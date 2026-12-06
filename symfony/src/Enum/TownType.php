<?php

namespace App\Enum;

/** Rodzaj miejscowości wg PRNG — miasta są wyżej w podpowiedziach wyszukiwarki. */
enum TownType: string
{
    case City = 'city';
    case Village = 'village';
}
