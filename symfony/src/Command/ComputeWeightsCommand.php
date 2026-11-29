<?php

namespace App\Command;

use App\Interpolation\StationWeightCalculatorFactory;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Przelicza wagi stacji dla wszystkich miejscowości i zapisuje je w town_station_weight.
 * Uruchamiać po imporcie miejscowości i po każdej zmianie stacji (dodanie, przesunięcie, dezaktywacja).
 */
#[AsCommand(name: 'app:weights:compute', description: 'Przelicza triangulację: wagi stacji dla wszystkich miejscowości')]
class ComputeWeightsCommand extends Command
{
    /** Liczba wierszy w jednym zapytaniu INSERT. */
    private const BATCH_SIZE = 500;

    public function __construct(
        private readonly Connection $db,
        private readonly StationWeightCalculatorFactory $calculatorFactory,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $calculator = $this->calculatorFactory->get();

        $io->text(sprintf('Siatka stacji: %d trójkątów.', count($calculator->getTriangles())));

        $towns = $this->db->fetchAllAssociative('SELECT id, latitude, longitude FROM town');
        if ($towns === []) {
            $io->warning('Brak miejscowości w bazie — najpierw uruchom app:towns:import.');

            return Command::FAILURE;
        }

        $stats = [];
        $rows = 0;
        $io->progressStart(count($towns));

        // Jedna transakcja: SQLite zapisuje wtedy wszystko naraz (sekundy zamiast minut).
        // Wstawiamy po BATCH_SIZE wierszy jednym zapytaniem — przy ~125 tys. pojedynczych zapytań
        // profiler Symfony w trybie dev zapamiętywał każde z nich i kończyła się pamięć.
        $this->db->transactional(function (Connection $db) use ($towns, $calculator, &$stats, &$rows, $io): void {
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
                $io->progressAdvance();
            }

            $this->insertBatch($db, $batch);
        });

        $io->progressFinish();
        $io->table(['Metoda', 'Miejscowości'], array_map(fn ($m, $c) => [$m, $c], array_keys($stats), $stats));
        $io->success(sprintf('Zapisano %d wag dla %d miejscowości.', $rows, count($towns)));

        return Command::SUCCESS;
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
