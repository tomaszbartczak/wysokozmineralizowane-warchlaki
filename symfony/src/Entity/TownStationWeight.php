<?php

namespace App\Entity;

use App\Enum\WeightMethod;
use App\Repository\TownStationWeightRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Waga stacji w prognozie dla miejscowości (dane wyliczone, cache triangulacji).
 * Przeliczane komendą po każdej zmianie stacji. Wagi jednej miejscowości sumują się do 1.
 */
#[ORM\Entity(repositoryClass: TownStationWeightRepository::class)]
#[ORM\Table(name: 'town_station_weight')]
class TownStationWeight
{
    #[ORM\Id]
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Town $town;

    #[ORM\Id]
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Station $station;

    #[ORM\Column(type: Types::FLOAT)]
    private float $weight;

    #[ORM\Column(length: 16, enumType: WeightMethod::class)]
    private WeightMethod $method;

    public function __construct(Town $town, Station $station, float $weight, WeightMethod $method)
    {
        $this->town = $town;
        $this->station = $station;
        $this->weight = $weight;
        $this->method = $method;
    }

    public function getTown(): Town
    {
        return $this->town;
    }

    public function getStation(): Station
    {
        return $this->station;
    }

    public function getWeight(): float
    {
        return $this->weight;
    }

    public function getMethod(): WeightMethod
    {
        return $this->method;
    }
}
