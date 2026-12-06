<?php

namespace App\Enum;

/** Kto utworzył wydanie prognozy. */
enum ForecastSource: string
{
    case Generator = 'generator';
    case Admin = 'admin';
}
