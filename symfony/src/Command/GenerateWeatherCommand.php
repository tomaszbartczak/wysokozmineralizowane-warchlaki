<?php

namespace App\Command;

use App\Forecast\WeatherGenerator;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:weather:generate', description: 'Generuje brakujące dane pogodowe stacji')]
final class GenerateWeatherCommand
{
    public function __construct(private readonly WeatherGenerator $generator)
    {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $io->success(sprintf('Dodano %d rekordów.', $this->generator->generate()));

        return Command::SUCCESS;
    }
}
