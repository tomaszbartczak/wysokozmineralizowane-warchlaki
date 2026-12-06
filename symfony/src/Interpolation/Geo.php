<?php

namespace App\Interpolation;

/** Proste obliczenia geograficzne na współrzędnych WGS84 (stopnie). */
final class Geo
{
    private const EARTH_RADIUS_KM = 6371.0;

    /** Szerokość odniesienia dla Polski — do rzutu na płaszczyznę. */
    private const REFERENCE_LATITUDE = 52.0;

    /** Odległość po powierzchni Ziemi (wzór haversine) w km. */
    public static function distanceKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        return 2 * self::EARTH_RADIUS_KM * asin(min(1.0, sqrt($a)));
    }

    /**
     * Rzut równoodległościowy na płaszczyznę [x, y] (w stopniach szerokości).
     * Długość geograficzna jest skracana o cos(52°), żeby odległości w obu osiach były porównywalne.
     * Dla obszaru Polski zniekształcenie jest pomijalne przy triangulacji.
     *
     * @return array{0: float, 1: float}
     */
    public static function project(float $lat, float $lon): array
    {
        return [$lon * cos(deg2rad(self::REFERENCE_LATITUDE)), $lat];
    }
}
