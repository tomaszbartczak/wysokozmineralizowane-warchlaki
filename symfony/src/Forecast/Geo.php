<?php

namespace App\Forecast;

final class Geo
{
    /** Odległość po powierzchni Ziemi (wzór haversine) w km. */
    public static function distanceKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $a = sin(deg2rad($lat2 - $lat1) / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin(deg2rad($lon2 - $lon1) / 2) ** 2;

        return 2 * 6371 * asin(min(1.0, sqrt($a)));
    }
}
