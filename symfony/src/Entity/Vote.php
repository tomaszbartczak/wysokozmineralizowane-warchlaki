<?php

namespace App\Entity;

use App\Repository\VoteRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Anonimowa ocena wczorajszej prognozy dla miejscowości (kciuk w górę / w dół).
 * Ani IP, ani token z ciasteczka nie są zapisywane wprost — tylko ich skróty SHA-256.
 */
#[ORM\Entity(repositoryClass: VoteRepository::class)]
#[ORM\Table(name: 'vote')]
#[ORM\UniqueConstraint(name: 'uniq_vote_town_date_voter', columns: ['town_id', 'rated_date', 'voter_token_hash'])]
#[ORM\Index(name: 'idx_vote_ip_limit', columns: ['ip_hash', 'town_id', 'rated_date'])]
class Vote
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Town $town;

    /** Oceniany dzień — zawsze wczoraj (sprawdzane w API). */
    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $ratedDate;

    #[ORM\Column]
    private bool $isPositive;

    /** SHA-256 losowego tokenu z ciasteczka — twardy limit 1 głosu. */
    #[ORM\Column(length: 64)]
    private string $voterTokenHash;

    /** SHA-256(IP + sekret aplikacji) — tylko miękki limit głosów z jednego adresu. */
    #[ORM\Column(length: 64)]
    private string $ipHash;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    /** @var Collection<int, VoteStationShare> */
    #[ORM\OneToMany(targetEntity: VoteStationShare::class, mappedBy: 'vote', cascade: ['persist'], orphanRemoval: true)]
    private Collection $shares;

    public function __construct(Town $town, \DateTimeImmutable $ratedDate, bool $isPositive, string $voterTokenHash, string $ipHash)
    {
        $this->town = $town;
        $this->ratedDate = $ratedDate->setTime(0, 0);
        $this->isPositive = $isPositive;
        $this->voterTokenHash = $voterTokenHash;
        $this->ipHash = $ipHash;
        $this->createdAt = new \DateTimeImmutable();
        $this->shares = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTown(): Town
    {
        return $this->town;
    }

    public function getRatedDate(): \DateTimeImmutable
    {
        return $this->ratedDate;
    }

    public function isPositive(): bool
    {
        return $this->isPositive;
    }

    public function getVoterTokenHash(): string
    {
        return $this->voterTokenHash;
    }

    public function getIpHash(): string
    {
        return $this->ipHash;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /** @return Collection<int, VoteStationShare> */
    public function getShares(): Collection
    {
        return $this->shares;
    }

    /** Dodaje udział stacji w głosie (kopia wagi z chwili głosowania). */
    public function addShare(Station $station, float $weight): static
    {
        $this->shares->add(new VoteStationShare($this, $station, $weight));

        return $this;
    }
}
