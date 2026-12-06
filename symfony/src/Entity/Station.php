<?php

namespace App\Entity;

use App\Repository\StationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Stacja pomiarowa prowadzona przez (wyobrażonego) meteorologa.
 * Stacji się nie usuwa — dezaktywuje się ją, żeby zachować historię i ranking.
 */
#[ORM\Entity(repositoryClass: StationRepository::class)]
#[ORM\Table(name: 'station')]
#[ORM\UniqueConstraint(name: 'uniq_station_code', columns: ['code'])]
class Station
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** Krótki kod, np. "KRK-01". */
    #[ORM\Column(length: 20)]
    private string $code;

    #[ORM\Column(length: 100)]
    private string $name;

    #[ORM\Column(length: 100)]
    private string $meteorologistName;

    #[ORM\Column(type: Types::FLOAT)]
    private float $latitude;

    #[ORM\Column(type: Types::FLOAT)]
    private float $longitude;

    #[ORM\Column]
    private bool $isActive = true;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(string $code, string $name, string $meteorologistName, float $latitude, float $longitude)
    {
        $this->code = $code;
        $this->name = $name;
        $this->meteorologistName = $meteorologistName;
        $this->latitude = $latitude;
        $this->longitude = $longitude;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function setCode(string $code): static
    {
        $this->code = $code;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getMeteorologistName(): string
    {
        return $this->meteorologistName;
    }

    public function setMeteorologistName(string $meteorologistName): static
    {
        $this->meteorologistName = $meteorologistName;

        return $this;
    }

    public function getLatitude(): float
    {
        return $this->latitude;
    }

    public function setLatitude(float $latitude): static
    {
        $this->latitude = $latitude;

        return $this;
    }

    public function getLongitude(): float
    {
        return $this->longitude;
    }

    public function setLongitude(float $longitude): static
    {
        $this->longitude = $longitude;

        return $this;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): static
    {
        $this->isActive = $isActive;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
