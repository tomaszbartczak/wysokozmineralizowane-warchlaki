<?php

namespace App\Entity;

use App\Repository\VoteStationShareRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Udział stacji w jednym głosie. Wagi są zamrożoną kopią z town_station_weight,
 * więc późniejsza zmiana układu stacji nie zmienia historycznych wyników rankingu.
 */
#[ORM\Entity(repositoryClass: VoteStationShareRepository::class)]
#[ORM\Table(name: 'vote_station_share')]
class VoteStationShare
{
    #[ORM\Id]
    #[ORM\ManyToOne(inversedBy: 'shares')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Vote $vote;

    #[ORM\Id]
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Station $station;

    #[ORM\Column(type: Types::FLOAT)]
    private float $weight;

    public function __construct(Vote $vote, Station $station, float $weight)
    {
        $this->vote = $vote;
        $this->station = $station;
        $this->weight = $weight;
    }

    public function getVote(): Vote
    {
        return $this->vote;
    }

    public function getStation(): Station
    {
        return $this->station;
    }

    public function getWeight(): float
    {
        return $this->weight;
    }
}
