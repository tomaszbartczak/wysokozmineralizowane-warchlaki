<?php

namespace App\Entity;

use App\Repository\StationDataRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/** Dane (prognoza meteorologa) z jednej stacji dla przedziału 3h — "dane_stacji" z ERD. */
#[ORM\Entity(repositoryClass: StationDataRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_station_data_time', columns: ['station_id', 'valid_from'])]
#[UniqueEntity(['station', 'validFrom'], message: 'Ta stacja ma już dane dla tej godziny.')]
class StationData extends WeatherValues
{
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull]
    private ?Station $station = null;

    public function getStation(): ?Station
    {
        return $this->station;
    }

    public function setStation(?Station $station): static
    {
        $this->station = $station;

        return $this;
    }
}
