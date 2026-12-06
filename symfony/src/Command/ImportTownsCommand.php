<?php

namespace App\Command;

use App\Entity\Town;
use App\Enum\TownType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Importuje miejscowości z pliku CSV (UTF-8, separator przecinek, nagłówek w pierwszym wierszu):
 * teryt_simc,name,type,voivodeship,county,latitude,longitude,population
 *
 * Można uruchamiać wielokrotnie: rekordy są dopasowywane po teryt_simc i aktualizowane.
 */
#[AsCommand(name: 'app:towns:import', description: 'Importuje miejscowości z data/towns.csv')]
class ImportTownsCommand extends Command
{
    private const BATCH_SIZE = 500;
    private const REQUIRED_COLUMNS = ['teryt_simc', 'name', 'type', 'voivodeship', 'county', 'latitude', 'longitude', 'population'];

    public function __construct(
        private readonly EntityManagerInterface $em,
        #[Autowire('%kernel.project_dir%/data/towns.csv')]
        private readonly string $defaultFile,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('file', InputArgument::OPTIONAL, 'Ścieżka do pliku CSV z miejscowościami', $this->defaultFile);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $file = $input->getArgument('file');

        $handle = is_file($file) ? fopen($file, 'r') : false;
        if ($handle === false) {
            $io->error("Nie można otworzyć pliku: $file");

            return Command::FAILURE;
        }

        $header = fgetcsv($handle, escape: '');
        if ($header === false || array_diff(self::REQUIRED_COLUMNS, $header) !== []) {
            $io->error('Nieprawidłowy nagłówek CSV. Wymagane kolumny: '.implode(',', self::REQUIRED_COLUMNS));

            return Command::FAILURE;
        }

        // Mapa SIMC -> id istniejących miejscowości (jedno zapytanie zamiast tysięcy).
        $existing = [];
        foreach ($this->em->createQuery('SELECT t.id, t.terytSimc FROM App\Entity\Town t WHERE t.terytSimc IS NOT NULL')->toIterable() as $row) {
            $existing[$row['terytSimc']] = $row['id'];
        }

        $created = $updated = $skipped = $i = 0;
        $io->progressStart();

        while (($values = fgetcsv($handle, escape: '')) !== false) {
            if (count($values) !== count($header)) {
                ++$skipped;
                continue;
            }
            $row = array_combine($header, $values);
            $type = TownType::tryFrom($row['type']);

            if ($row['name'] === '' || $type === null || !is_numeric($row['latitude']) || !is_numeric($row['longitude'])) {
                ++$skipped;
                continue;
            }

            $simc = $row['teryt_simc'] !== '' ? $row['teryt_simc'] : null;
            $town = $simc !== null && isset($existing[$simc]) ? $this->em->find(Town::class, $existing[$simc]) : null;

            if ($town === null) {
                $town = new Town($row['name'], $type, $row['voivodeship'], (float) $row['latitude'], (float) $row['longitude']);
                $town->setTerytSimc($simc);
                $this->em->persist($town);
                ++$created;
            } else {
                $town->setName($row['name'])
                    ->setType($type)
                    ->setVoivodeship($row['voivodeship'])
                    ->setLatitude((float) $row['latitude'])
                    ->setLongitude((float) $row['longitude']);
                ++$updated;
            }
            $town->setCounty($row['county'] !== '' ? $row['county'] : null)
                ->setPopulation(is_numeric($row['population']) ? (int) $row['population'] : null);

            if (++$i % self::BATCH_SIZE === 0) {
                $this->em->flush();
                $this->em->clear();
                $io->progressAdvance(self::BATCH_SIZE);
            }
        }

        $this->em->flush();
        $this->em->clear();
        fclose($handle);
        $io->progressFinish();

        $io->success(sprintf('Miejscowości: dodano %d, zaktualizowano %d, pominięto %d.', $created, $updated, $skipped));

        return Command::SUCCESS;
    }
}
