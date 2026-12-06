<?php

namespace App\Command;

use App\Enum\ForecastSource;
use App\Forecast\ForecastGenerator;
use App\Forecast\PolishTime;
use App\Repository\ForecastIssueRepository;
use App\Repository\StationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Generuje wydania prognoz dla wszystkich aktywnych stacji, jedno na stację na dzień.
 *
 *   php bin/console app:forecast:generate                    # ostatnie 7 dni + dziś
 *   php bin/console app:forecast:generate --from=2026-11-01  # od podanego dnia do dziś
 *   php bin/console app:forecast:generate --force            # nadpisuje istniejące wydania generatora
 *
 * Wydania dodane ręcznie przez admina nigdy nie są nadpisywane.
 */
#[AsCommand(name: 'app:forecast:generate', description: 'Generuje przykładowe prognozy stacji (meteorolodzy)')]
class GenerateForecastsCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly StationRepository $stations,
        private readonly ForecastIssueRepository $issues,
        private readonly ForecastGenerator $generator,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('from', null, InputOption::VALUE_REQUIRED, 'Pierwszy dzień (RRRR-MM-DD)', PolishTime::today()->modify('-7 days')->format('Y-m-d'))
            ->addOption('to', null, InputOption::VALUE_REQUIRED, 'Ostatni dzień (RRRR-MM-DD)', PolishTime::today()->format('Y-m-d'))
            ->addOption('force', null, InputOption::VALUE_NONE, 'Nadpisz istniejące wydania generatora');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        try {
            $from = PolishTime::parse((string) $input->getOption('from'));
            $to = PolishTime::parse((string) $input->getOption('to'));
        } catch (\Exception) {
            $io->error('Nieprawidłowa data — użyj formatu RRRR-MM-DD.');

            return Command::FAILURE;
        }

        $stations = $this->stations->findBy(['isActive' => true]);
        if ($stations === []) {
            $io->error('Brak aktywnych stacji — najpierw uruchom app:stations:seed.');

            return Command::FAILURE;
        }

        $force = (bool) $input->getOption('force');
        $created = $skipped = 0;

        for ($day = $from; $day <= $to; $day = $day->modify('+1 day')) {
            foreach ($stations as $station) {
                $existing = $this->issues->findOneByStationAndDate($station, $day);

                if ($existing !== null) {
                    // Wydania admina i zaimportowane od meteorologów są chronione — nadpisujemy tylko własne.
                    if (!$force || $existing->getSource()->isProtected()) {
                        ++$skipped;
                        continue;
                    }
                    // Najpierw usuwamy stare wydanie, bo para (stacja, dzień) musi być unikalna.
                    $this->em->remove($existing);
                    $this->em->flush();
                }

                $this->em->persist($this->generator->generate($station, $day));
                ++$created;
            }

            $this->em->flush();
            $this->em->clear();
            $stations = $this->stations->findBy(['isActive' => true]);
            $io->text(sprintf('%s: gotowe', $day->format('Y-m-d')));
        }

        $io->success(sprintf('Wydania prognoz: utworzono %d, pominięto %d (już istniały).', $created, $skipped));

        return Command::SUCCESS;
    }
}
