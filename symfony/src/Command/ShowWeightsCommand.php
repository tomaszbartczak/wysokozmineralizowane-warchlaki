<?php

namespace App\Command;

use App\Interpolation\StationWeightCalculatorFactory;
use App\Repository\TownRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Podgląd triangulacji dla miejscowości lub współrzędnych, np.:
 *   php bin/console app:weights:show Łódź
 *   php bin/console app:weights:show 52.40 16.92
 */
#[AsCommand(name: 'app:weights:show', description: 'Pokazuje, z jakich stacji i z jakimi wagami liczona jest prognoza dla miejsca')]
class ShowWeightsCommand extends Command
{
    public function __construct(
        private readonly StationWeightCalculatorFactory $calculatorFactory,
        private readonly TownRepository $towns,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('place', InputArgument::REQUIRED, 'Nazwa miejscowości albo szerokość geograficzna')
            ->addArgument('longitude', InputArgument::OPTIONAL, 'Długość geograficzna (gdy podano współrzędne)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $place = (string) $input->getArgument('place');
        $longitude = $input->getArgument('longitude');

        if (is_numeric($place) && is_numeric($longitude)) {
            $lat = (float) $place;
            $lon = (float) $longitude;
            $label = sprintf('%.4f, %.4f', $lat, $lon);
        } else {
            $town = $this->towns->searchByPrefix($place, 1)[0] ?? null;
            if ($town === null) {
                $io->error("Nie znaleziono miejscowości: $place");

                return Command::FAILURE;
            }
            $lat = $town->getLatitude();
            $lon = $town->getLongitude();
            $label = sprintf('%s (%s, pow. %s)', $town->getName(), $town->getVoivodeship(), $town->getCounty() ?? '-');
        }

        $result = $this->calculatorFactory->get()->calculate($lat, $lon);

        $io->title($label);
        $io->text('Metoda: '.$result->method->value);
        $io->table(
            ['Stacja', 'Meteorolog', 'Waga'],
            array_map(fn ($w) => [$w->station->getName(), $w->station->getMeteorologistName(), sprintf('%.1f %%', $w->weight * 100)], $result->weights),
        );

        return Command::SUCCESS;
    }
}
