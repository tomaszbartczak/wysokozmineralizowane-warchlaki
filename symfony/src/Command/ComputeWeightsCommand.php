<?php

namespace App\Command;

use App\Interpolation\TownWeightUpdater;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Przelicza wagi stacji dla wszystkich miejscowości i zapisuje je w town_station_weight.
 * Uruchamiać po imporcie miejscowości i po każdej zmianie stacji (dodanie, przesunięcie, dezaktywacja).
 * Panel admina robi to samo automatycznie po zmianie stacji (wspólna logika w TownWeightUpdater).
 */
#[AsCommand(name: 'app:weights:compute', description: 'Przelicza triangulację: wagi stacji dla wszystkich miejscowości')]
class ComputeWeightsCommand extends Command
{
    public function __construct(
        private readonly Connection $db,
        private readonly TownWeightUpdater $updater,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $io->text(sprintf('Siatka stacji: %d trójkątów.', count($this->updater->createCalculator()->getTriangles())));

        $townCount = (int) $this->db->fetchOne('SELECT COUNT(*) FROM town');
        if ($townCount === 0) {
            $io->warning('Brak miejscowości w bazie — najpierw uruchom app:towns:import.');

            return Command::FAILURE;
        }

        $io->progressStart($townCount);
        $result = $this->updater->updateAll(fn () => $io->progressAdvance());
        $io->progressFinish();

        $io->table(['Metoda', 'Miejscowości'], array_map(fn ($m, $c) => [$m, $c], array_keys($result['methods']), $result['methods']));
        $io->success(sprintf('Zapisano %d wag dla %d miejscowości.', $result['rows'], $result['towns']));

        return Command::SUCCESS;
    }
}
