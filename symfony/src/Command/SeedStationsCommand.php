<?php

namespace App\Command;

use App\Entity\Station;
use App\Repository\StationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Wczytuje stacje pomiarowe z pliku JSON. Można uruchamiać wielokrotnie:
 * istniejące stacje (po kodzie) są aktualizowane, nowe — dodawane.
 */
#[AsCommand(name: 'app:stations:seed', description: 'Wczytuje stacje pomiarowe z data/stations.json')]
class SeedStationsCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly StationRepository $stations,
        #[Autowire('%kernel.project_dir%/data/stations.json')]
        private readonly string $defaultFile,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('file', InputArgument::OPTIONAL, 'Ścieżka do pliku JSON ze stacjami', $this->defaultFile);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $file = $input->getArgument('file');

        if (!is_file($file)) {
            $io->error("Nie znaleziono pliku: $file");

            return Command::FAILURE;
        }

        $rows = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        $created = $updated = 0;

        foreach ($rows as $row) {
            $lat = (float) $row['latitude'];
            $lng = (float) $row['longitude'];

            // Przybliżony prostokąt Polski — chroni przed literówką we współrzędnych.
            if ($lat < 49.0 || $lat > 54.9 || $lng < 14.1 || $lng > 24.2) {
                $io->error(sprintf('Stacja %s ma współrzędne poza Polską (%s, %s).', $row['code'], $lat, $lng));

                return Command::FAILURE;
            }

            $station = $this->stations->findOneBy(['code' => $row['code']]);
            if ($station === null) {
                $station = new Station($row['code'], $row['name'], $row['meteorologist'], $lat, $lng);
                $this->em->persist($station);
                ++$created;
            } else {
                $station->setName($row['name'])
                    ->setMeteorologistName($row['meteorologist'])
                    ->setLatitude($lat)
                    ->setLongitude($lng);
                ++$updated;
            }
        }

        $this->em->flush();
        $io->success(sprintf('Stacje: dodano %d, zaktualizowano %d.', $created, $updated));

        return Command::SUCCESS;
    }
}
