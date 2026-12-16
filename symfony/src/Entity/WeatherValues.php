<?php

namespace App\Entity;

use App\Enum\WeatherCondition;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/** Wspólne pola pogody dla danych ze stacji i prognoz. Jeden rekord = przedział 3 godzin. */
#[ORM\MappedSuperclass]
abstract class WeatherValues
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** Początek przedziału 3h (czas polski). */
    #[ORM\Column]
    #[Assert\NotNull]
    private ?\DateTimeImmutable $validFrom = null;

    #[ORM\Column]
    #[Assert\NotNull]
    #[Assert\Range(min: -60, max: 60)]
    private ?float $temperature = null;

    #[ORM\Column]
    #[Assert\NotNull]
    #[Assert\Range(min: 0, max: 200)]
    private ?float $precipitationMm = null;

    #[ORM\Column]
    #[Assert\NotNull]
    #[Assert\Range(min: 0, max: 100)]
    private ?int $precipitationProbability = null;

    #[ORM\Column]
    #[Assert\NotNull]
    #[Assert\Range(min: 0, max: 300)]
    private ?float $windSpeed = null;

    #[ORM\Column]
    #[Assert\NotNull]
    #[Assert\Range(min: 0, max: 100)]
    private ?int $humidity = null;

    #[ORM\Column]
    #[Assert\NotNull]
    #[Assert\Range(min: 900, max: 1100)]
    private ?int $pressure = null;

    #[ORM\Column(name: 'weather_condition', length: 20, enumType: WeatherCondition::class)]
    #[Assert\NotNull]
    private ?WeatherCondition $condition = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getValidFrom(): ?\DateTimeImmutable
    {
        return $this->validFrom;
    }

    public function setValidFrom(?\DateTimeImmutable $validFrom): static
    {
        $this->validFrom = $validFrom;

        return $this;
    }

    public function getTemperature(): ?float
    {
        return $this->temperature;
    }

    public function setTemperature(?float $temperature): static
    {
        $this->temperature = $temperature;

        return $this;
    }

    public function getPrecipitationMm(): ?float
    {
        return $this->precipitationMm;
    }

    public function setPrecipitationMm(?float $precipitationMm): static
    {
        $this->precipitationMm = $precipitationMm;

        return $this;
    }

    public function getPrecipitationProbability(): ?int
    {
        return $this->precipitationProbability;
    }

    public function setPrecipitationProbability(?int $precipitationProbability): static
    {
        $this->precipitationProbability = $precipitationProbability;

        return $this;
    }

    public function getWindSpeed(): ?float
    {
        return $this->windSpeed;
    }

    public function setWindSpeed(?float $windSpeed): static
    {
        $this->windSpeed = $windSpeed;

        return $this;
    }

    public function getHumidity(): ?int
    {
        return $this->humidity;
    }

    public function setHumidity(?int $humidity): static
    {
        $this->humidity = $humidity;

        return $this;
    }

    public function getPressure(): ?int
    {
        return $this->pressure;
    }

    public function setPressure(?int $pressure): static
    {
        $this->pressure = $pressure;

        return $this;
    }

    public function getCondition(): ?WeatherCondition
    {
        return $this->condition;
    }

    public function setCondition(?WeatherCondition $condition): static
    {
        $this->condition = $condition;

        return $this;
    }
}
