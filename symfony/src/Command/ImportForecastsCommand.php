<?php

namespace App\Command;

use App\Forecast\Import\ForecastImporter;
use App\Forecast\Import\ForecastImportResult;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Import prognoz meteorologów z pliku CSV/JSON (SCRUM-24) — to samo co Prognozy → Import w panelu admina.
 *
 *   php bin/console app:forecast:import prognozy.csv              # nowe wydania; istniejące są pomijane
 *   php bin/console app:forecast:import prognozy.json --overwrite  # zastępuje istniejące wydania
 *   php bin/console app:forecast:import prognozy.csv --dry-run    # tylko sprawdza plik
 *
 * Format pliku: patrz App\Forecast\Import\ForecastImporter.
 */
#[AsCommand(name: 'app:forecast:import', description: 'Importuje prognozy meteorologów z pliku CSV lub JSON')]
class ImportForecastsCommand extends Command
{
    public function __construct(private readonly ForecastImporter $importer)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('file', InputArgument::REQUIRED, 'Ścieżka do pliku .csv lub .json')
            ->addOption('overwrite', null, InputOption::VALUE_NONE, 'Zastąp istniejące wydania (ta sama stacja i dzień)')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Tylko sprawdź plik, nic nie zapisuj');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $path = (string) $input->getArgument('file');

        if (!is_file($path) || !is_readable($path)) {
            $io->error(sprintf('Nie można odczytać pliku %s.', $path));

            return Command::FAILURE;
        }

        $result = $this->importer->import(
            (string) file_get_contents($path),
            ForecastImporter::formatFromFilename($path),
            (bool) $input->getOption('overwrite'),
            (bool) $input->getOption('dry-run'),
        );

        if ($result->hasErrors()) {
            $io->listing($result->errors);
            if ($result->hiddenErrors > 0) {
                $io->text(sprintf('… i %d kolejnych błędów.', $result->hiddenErrors));
            }
            $io->error($result->summary());

            return Command::FAILURE;
        }

        $labels = [
            ForecastImportResult::CREATED => $result->dryRun ? 'do utworzenia' : 'utworzono',
            ForecastImportResult::REPLACED => $result->dryRun ? 'do zastąpienia' : 'zastąpiono',
            ForecastImportResult::SKIPPED => 'pominięto',
        ];
        $io->table(
            ['Stacja', 'Dzień wydania', 'Przedziały', 'Wynik'],
            array_map(static fn (array $i): array => [
                $i['station'], $i['date'], $i['entries'], $labels[$i['status']].($i['note'] ? ' — '.$i['note'] : ''),
            ], $result->issues),
        );
        foreach ($result->warnings as $warning) {
            $io->warning($warning);
        }
        $io->success($result->summary());

        return Command::SUCCESS;
    }
}
