<?php

namespace App\Interpolation;

/**
 * Triangulacja Delaunaya algorytmem Bowyera–Watsona.
 * Dzieli zbiór punktów (stacji) na trójkąty tak, że żaden punkt nie leży wewnątrz
 * okręgu opisanego na którymkolwiek trójkącie — daje to możliwie "pękate" trójkąty,
 * a więc interpolację z najbliższych stacji.
 */
final class DelaunayTriangulator
{
    /**
     * @param list<array{0: float, 1: float}> $points punkty na płaszczyźnie [x, y]
     *
     * @return list<array{0: int, 1: int, 2: int}> trójkąty jako indeksy punktów
     */
    public function triangulate(array $points): array
    {
        $n = count($points);
        if ($n < 3) {
            return [];
        }

        // Super-trójkąt obejmujący wszystkie punkty z dużym zapasem.
        $xs = array_column($points, 0);
        $ys = array_column($points, 1);
        $minX = min($xs);
        $minY = min($ys);
        $size = max(max($xs) - $minX, max($ys) - $minY) * 20 + 1;
        $midX = ($minX + max($xs)) / 2;
        $midY = ($minY + max($ys)) / 2;

        $all = $points;
        $all[] = [$midX - $size, $midY - $size];
        $all[] = [$midX, $midY + $size];
        $all[] = [$midX + $size, $midY - $size];

        $triangles = [[$n, $n + 1, $n + 2]];

        for ($p = 0; $p < $n; ++$p) {
            [$px, $py] = $all[$p];

            // 1. Trójkąty, których okrąg opisany zawiera nowy punkt, są "złe".
            $bad = [];
            foreach ($triangles as $t => $tri) {
                if ($this->inCircumcircle($px, $py, $all[$tri[0]], $all[$tri[1]], $all[$tri[2]])) {
                    $bad[] = $t;
                }
            }

            // 2. Brzeg dziury = krawędzie złych trójkątów, które nie są współdzielone.
            $edgeCount = [];
            foreach ($bad as $t) {
                [$a, $b, $c] = $triangles[$t];
                foreach ([[$a, $b], [$b, $c], [$c, $a]] as [$u, $v]) {
                    $key = min($u, $v).'-'.max($u, $v);
                    $edgeCount[$key] = ($edgeCount[$key] ?? 0) + 1;
                }
            }

            foreach ($bad as $t) {
                unset($triangles[$t]);
            }

            // 3. Nowe trójkąty: każda krawędź brzegu + nowy punkt.
            foreach ($edgeCount as $key => $count) {
                if ($count === 1) {
                    [$u, $v] = array_map('intval', explode('-', $key));
                    $triangles[] = [$u, $v, $p];
                }
            }
        }

        // Usunięcie trójkątów opartych na wierzchołkach super-trójkąta.
        $result = [];
        foreach ($triangles as $tri) {
            if ($tri[0] < $n && $tri[1] < $n && $tri[2] < $n) {
                $result[] = $tri;
            }
        }

        return $result;
    }

    /**
     * Współrzędne barycentryczne punktu względem trójkąta ABC.
     * Wszystkie >= 0 oznaczają, że punkt leży wewnątrz trójkąta (lub na krawędzi).
     *
     * @param array{0: float, 1: float} $a
     * @param array{0: float, 1: float} $b
     * @param array{0: float, 1: float} $c
     *
     * @return array{0: float, 1: float, 2: float}|null null dla trójkąta zdegenerowanego
     */
    public static function barycentric(float $px, float $py, array $a, array $b, array $c): ?array
    {
        $det = ($b[1] - $c[1]) * ($a[0] - $c[0]) + ($c[0] - $b[0]) * ($a[1] - $c[1]);
        if (abs($det) < 1e-12) {
            return null;
        }

        $l1 = (($b[1] - $c[1]) * ($px - $c[0]) + ($c[0] - $b[0]) * ($py - $c[1])) / $det;
        $l2 = (($c[1] - $a[1]) * ($px - $c[0]) + ($a[0] - $c[0]) * ($py - $c[1])) / $det;

        return [$l1, $l2, 1.0 - $l1 - $l2];
    }

    /**
     * @param array{0: float, 1: float} $a
     * @param array{0: float, 1: float} $b
     * @param array{0: float, 1: float} $c
     */
    private function inCircumcircle(float $px, float $py, array $a, array $b, array $c): bool
    {
        $ax = $a[0] - $px;
        $ay = $a[1] - $py;
        $bx = $b[0] - $px;
        $by = $b[1] - $py;
        $cx = $c[0] - $px;
        $cy = $c[1] - $py;

        $det = ($ax * $ax + $ay * $ay) * ($bx * $cy - $cx * $by)
            - ($bx * $bx + $by * $by) * ($ax * $cy - $cx * $ay)
            + ($cx * $cx + $cy * $cy) * ($ax * $by - $bx * $ay);

        // Znak wyznacznika zależy od orientacji trójkąta (zgodnie / przeciwnie do zegara).
        $orientation = ($b[0] - $a[0]) * ($c[1] - $a[1]) - ($b[1] - $a[1]) * ($c[0] - $a[0]);

        return $orientation > 0 ? $det > 0 : $det < 0;
    }
}
