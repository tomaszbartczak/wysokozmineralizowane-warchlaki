<?php

namespace App\Entity;

use App\Repository\ForecastRepository;
use Doctrine\ORM\Mapping as ORM;

/** Prognoza wyliczona dla miejscowości z danych najbliższych stacji — "prognoza" z ERD. */
#[ORM\Entity(repositoryClass: ForecastRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_forecast_town_time', columns: ['town_id', 'valid_from'])]
class Forecast extends WeatherValues
{
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Town $town = null;

    public function __construct(?Town $town = null, ?\DateTimeImmutable $validFrom = null)
    {
        $this->town = $town;
        $this->setValidFrom($validFrom);
    }

    public function getTown(): ?Town
    {
        return $this->town;
    }
}
