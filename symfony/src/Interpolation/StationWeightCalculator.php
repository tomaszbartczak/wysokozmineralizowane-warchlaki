<?php

namespace App\Interpolation;

use App\Entity\Station;
use App\Enum\WeightMethod;

/**
 * Wylicza, z jakimi wagami prognozy stacji składają się na prognozę dla dowolnego punktu w Polsce.
 *
 * 1. Punkt bliżej niż SNAP_DISTANCE_KM od stacji  -> ta stacja z wagą 1 (metoda "station").
 * 2. Punkt wewnątrz trójkąta Delaunaya stacji      -> wagi barycentryczne (metoda "triangulation").
 *    Waga stacji rośnie liniowo, im bliżej niej leży punkt; w wierzchołku = 1, na przeciwległym boku = 0.
 * 3. Punkt poza siatką (np. wybrzeże, Podhale)      -> średnia ważona odwrotnością kwadratu odległości
 *    z IDW_NEIGHBOURS najbliższych stacji (metoda "idw").
 */
final class StationWeightCalculator
{
    public const SNAP_DISTANCE_KM = 2.0;
    public const IDW_NEIGHBOURS = 3;
    public const IDW_POWER = 2.0;

    /** @var list<Station> */
    private array $stations;

    /** @var list<array{0: float, 1: float}> */
    private array $projected = [];

    /** @var list<array{0: int, 1: int, 2: int}> */
    private array $triangles;

    /**
     * @param iterable<Station> $stations aktywne stacje
     */
    public function __construct(iterable $stations, DelaunayTriangulator $triangulator = new DelaunayTriangulator())
    {
        $this->stations = [];
        foreach ($stations as $station) {
            $this->stations[] = $station;
            $this->projected[] = Geo::project($station->getLatitude(), $station->getLongitude());
        }

        if ($this->stations === []) {
            throw new \InvalidArgumentException('Brak aktywnych stacji — nie można wyliczyć wag.');
        }

        $this->triangles = $triangulator->triangulate($this->projected);
    }

    /** @return list<array{0: Station, 1: Station, 2: Station}> trójkąty siatki (np. do podglądu) */
    public function getTriangles(): array
    {
        return array_map(
            fn (array $t) => [$this->stations[$t[0]], $this->stations[$t[1]], $this->stations[$t[2]]],
            $this->triangles,
        );
    }

    public function calculate(float $lat, float $lon): WeightResult
    {
        // Odległości do wszystkich stacji (jest ich kilka, więc liczymy wprost).
        $distances = [];
        foreach ($this->stations as $i => $station) {
            $distances[$i] = Geo::distanceKm($lat, $lon, $station->getLatitude(), $station->getLongitude());
        }
        asort($distances);
        $nearest = array_key_first($distances);

        // 1. Punkt praktycznie w miejscu stacji.
        if ($distances[$nearest] <= self::SNAP_DISTANCE_KM) {
            return new WeightResult(WeightMethod::Station, [new StationWeight($this->stations[$nearest], 1.0)]);
        }

        // 2. Szukamy trójkąta, w którym leży punkt.
        [$px, $py] = Geo::project($lat, $lon);
        foreach ($this->triangles as $tri) {
            $bary = DelaunayTriangulator::barycentric($px, $py, $this->projected[$tri[0]], $this->projected[$tri[1]], $this->projected[$tri[2]]);
            if ($bary !== null && min($bary) >= -1e-9) {
                $weights = [];
                foreach ($tri as $k => $stationIndex) {
                    $weights[$stationIndex] = max(0.0, $bary[$k]);
                }

                return new WeightResult(WeightMethod::Triangulation, $this->normalize($weights));
            }
        }

        // 3. Poza siatką — średnia ważona odległością (IDW) z najbliższych stacji.
        $weights = [];
        foreach (array_slice($distances, 0, self::IDW_NEIGHBOURS, true) as $i => $distance) {
            $weights[$i] = 1.0 / ($distance ** self::IDW_POWER);
        }

        return new WeightResult(WeightMethod::Idw, $this->normalize($weights));
    }

    /**
     * Normalizuje wagi do sumy 1, pomija wagi bliskie zeru i sortuje malejąco.
     *
     * @param array<int, float> $weights indeks stacji => waga
     *
     * @return list<StationWeight>
     */
    private function normalize(array $weights): array
    {
        $weights = array_filter($weights, fn (float $w) => $w > 1e-6);
        $sum = array_sum($weights);
        arsort($weights);

        $result = [];
        foreach ($weights as $i => $w) {
            $result[] = new StationWeight($this->stations[$i], $w / $sum);
        }

        return $result;
    }
}
