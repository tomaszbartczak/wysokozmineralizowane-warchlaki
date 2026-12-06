<?php

namespace App\Entity;

use App\Enum\WeatherCondition;
use App\Repository\ForecastEntryRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Prognoza dla jednego przedziału 3h (00:00, 03:00, …, 21:00 czasu polskiego).
 * Prognozę dzienną API wylicza z tych rekordów (min/max temp., suma opadów itd.).
 */
#[ORM\Entity(repositoryClass: ForecastEntryRepository::class)]
#[ORM\Table(name: 'forecast_entry')]
#[ORM\UniqueConstraint(name: 'uniq_entry_issue_valid_from', columns: ['issue_id', 'valid_from'])]
class ForecastEntry
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'entries')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ForecastIssue $issue;

    /** Początek przedziału 3h, czas lokalny Europe/Warsaw. */
    #[ORM\Column]
    private \DateTimeImmutable $validFrom;

    /** °C */
    #[ORM\Column(type: Types::FLOAT)]
    private float $temperature;

    /** mm w przedziale 3h */
    #[ORM\Column(type: Types::FLOAT)]
    private float $precipitationMm;

    /** 0–100 % */
    #[ORM\Column(type: Types::SMALLINT)]
    private int $precipitationProbability;

    /** km/h */
    #[ORM\Column(type: Types::FLOAT)]
    private float $windSpeed;

    /** 0–359°, kierunek, z którego wieje wiatr */
    #[ORM\Column(type: Types::SMALLINT)]
    private int $windDirection;

    /** 0–100 % */
    #[ORM\Column(type: Types::SMALLINT)]
    private int $cloudCover;

    /** 0–100 % */
    #[ORM\Column(type: Types::SMALLINT)]
    private int $humidity;

    /** hPa */
    #[ORM\Column(type: Types::SMALLINT)]
    private int $pressure;

    #[ORM\Column(name: 'weather_condition', length: 20, enumType: WeatherCondition::class)]
    private WeatherCondition $condition;

    public function __construct(ForecastIssue $issue, \DateTimeImmutable $validFrom)
    {
        $this->issue = $issue;
        $this->validFrom = $validFrom;
        $issue->addEntry($this);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getIssue(): ForecastIssue
    {
        return $this->issue;
    }

    public function getValidFrom(): \DateTimeImmutable
    {
        return $this->validFrom;
    }

    public function getTemperature(): float
    {
        return $this->temperature;
    }

    public function setTemperature(float $temperature): static
    {
        $this->temperature = $temperature;

        return $this;
    }

    public function getPrecipitationMm(): float
    {
        return $this->precipitationMm;
    }

    public function setPrecipitationMm(float $precipitationMm): static
    {
        $this->precipitationMm = $precipitationMm;

        return $this;
    }

    public function getPrecipitationProbability(): int
    {
        return $this->precipitationProbability;
    }

    public function setPrecipitationProbability(int $precipitationProbability): static
    {
        $this->precipitationProbability = $precipitationProbability;

        return $this;
    }

    public function getWindSpeed(): float
    {
        return $this->windSpeed;
    }

    public function setWindSpeed(float $windSpeed): static
    {
        $this->windSpeed = $windSpeed;

        return $this;
    }

    public function getWindDirection(): int
    {
        return $this->windDirection;
    }

    public function setWindDirection(int $windDirection): static
    {
        $this->windDirection = $windDirection;

        return $this;
    }

    public function getCloudCover(): int
    {
        return $this->cloudCover;
    }

    public function setCloudCover(int $cloudCover): static
    {
        $this->cloudCover = $cloudCover;

        return $this;
    }

    public function getHumidity(): int
    {
        return $this->humidity;
    }

    public function setHumidity(int $humidity): static
    {
        $this->humidity = $humidity;

        return $this;
    }

    public function getPressure(): int
    {
        return $this->pressure;
    }

    public function setPressure(int $pressure): static
    {
        $this->pressure = $pressure;

        return $this;
    }

    public function getCondition(): WeatherCondition
    {
        return $this->condition;
    }

    public function setCondition(WeatherCondition $condition): static
    {
        $this->condition = $condition;

        return $this;
    }
}
