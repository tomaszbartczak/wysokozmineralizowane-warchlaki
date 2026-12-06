<?php

namespace App\Interpolation;

use App\Entity\Town;
use App\Repository\StationRepository;
use Doctrine\DBAL\Connection;

/**
 * Zapisuje wagi stacji (cache triangulacji, tabela town_station_weight).
 *
 * Używane przez komendę app:weights:compute oraz panel admina:
 * - po dodaniu/edycji miejscowości przeliczamy tylko tę miejscowość,
 * - po zmianie stacji (nowa, przesunięta, (de)aktywowana) przeliczamy wszystkie miejscowości.
 *
 * Kalkulator budujemy za każdym razem od nowa z aktualnej listy aktywnych stacji
 * (StationWeightCalculatorFactory trzyma go przez całe żądanie, a w panelu stacje zmieniają się w trakcie żądania).
 */
final class TownWeightUpdater
{
    /** Liczba wierszy w jednym zapytaniu INSERT. */
    private const BATCH_SIZE = 500;

    public function __construct(
        private readonly Connection $db,
        private readonly StationRepository $stations,
    ) {
    }

    public function createCalculator(): StationWeightCalculator
    {
        return new StationWeightCalculator($this->stations->findBy(['isActive' => true]));
    }

    /** Przelicza wagi jednej miejscowości (miejscowość musi być już zapisana w bazie). */
    public function updateTown(Town $town): WeightResult
    {
        $result = $this->createCalculator()->calculate($town->getLatitude(), $town->getLongitude());

        $this->db->transactional(function (Connection $db) use ($town, $result): void {
            $db->executeStatement('DELETE FROM town_station_weight WHERE town_id = ?', [$town->getId()]);
            $values = [];
            foreach ($result->weights as $w) {
                array_push($values, $town->getId(), $w->station->getId(), $w->weight, $result->method->value);
            }
            $this->insertBatch($db, $values);
        });

        return $result;
    }

    /**
     * Przelicza wagi wszystkich miejscowości.
     *
     * @param (callable(): void)|null $onTown wywoływane po każdej miejscowości (np. pasek postępu w konsoli)
     *
     * @return array{towns: int, rows: int, methods: array<string, int>}
     */
    public function updateAll(?callable $onTown = null): array
    {
        $calculator = $this->createCalculator();
        $towns = $this->db->fetchAllAssociative('SELECT id, latitude, longitude FROM town');
        $stats = [];
        $rows = 0;

        // Jedna transakcja: SQLite zapisuje wtedy wszystko naraz (sekundy zamiast minut).
        // Wstawiamy po BATCH_SIZE wierszy jednym zapytaniem — przy ~125 tys. pojedynczych zapytań
        // profiler Symfony w trybie dev zapamiętywał każde z nich i kończyła się pamięć.
        $this->db->transactional(function (Connection $db) use ($towns, $calculator, $onTown, &$stats, &$rows): void {
            $db->executeStatement('DELETE FROM town_station_weight');
            $batch = [];

            foreach ($towns as $town) {
                $result = $calculator->calculate((float) $town['latitude'], (float) $town['longitude']);
                $stats[$result->method->value] = ($stats[$result->method->value] ?? 0) + 1;

                foreach ($result->weights as $w) {
                    array_push($batch, (int) $town['id'], $w->station->getId(), $w->weight, $result->method->value);
                    ++$rows;
                }

                if (count($batch) >= self::BATCH_SIZE * 4) {
                    $this->insertBatch($db, $batch);
                    $batch = [];
                }
                if ($onTown !== null) {
                    $onTown();
                }
            }

            $this->insertBatch($db, $batch);
        });

        return ['towns' => count($towns), 'rows' => $rows, 'methods' => $stats];
    }

    /**
     * Wstawia wiele wierszy jednym zapytaniem: INSERT ... VALUES (?, ?, ?, ?), (?, ?, ?, ?), ...
     *
     * @param list<int|float|string> $values kolejne czwórki: town_id, station_id, weight, method
     */
    private function insertBatch(Connection $db, array $values): void
    {
        if ($values === []) {
            return;
        }

        $placeholders = implode(', ', array_fill(0, intdiv(count($values), 4), '(?, ?, ?, ?)'));
        $db->executeStatement(
            'INSERT INTO town_station_weight (town_id, station_id, weight, method) VALUES '.$placeholders,
            $values,
        );
    }
}
