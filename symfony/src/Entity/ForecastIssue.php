<?php

namespace App\Entity;

use App\Enum\ForecastSource;
use App\Repository\ForecastIssueRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Wydanie prognozy: jedno uruchomienie generatora dla jednej stacji w danym dniu.
 * Zawiera 48 rekordów co 3h (dziś + 5 dni). Starsze wydania nie są nadpisywane.
 */
#[ORM\Entity(repositoryClass: ForecastIssueRepository::class)]
#[ORM\Table(name: 'forecast_issue')]
#[ORM\UniqueConstraint(name: 'uniq_issue_station_date', columns: ['station_id', 'issue_date'])]
class ForecastIssue
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Station $station;

    /** Dzień, którego dotyczy wydanie (prognoza na ten dzień + 5 kolejnych). */
    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $issueDate;

    /** Dokładny moment utworzenia wydania. */
    #[ORM\Column]
    private \DateTimeImmutable $issuedAt;

    #[ORM\Column(length: 16, enumType: ForecastSource::class)]
    private ForecastSource $source;

    /** @var Collection<int, ForecastEntry> */
    #[ORM\OneToMany(targetEntity: ForecastEntry::class, mappedBy: 'issue', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['validFrom' => 'ASC'])]
    private Collection $entries;

    public function __construct(Station $station, \DateTimeImmutable $issueDate, ForecastSource $source = ForecastSource::Generator)
    {
        $this->station = $station;
        $this->issueDate = $issueDate->setTime(0, 0);
        $this->issuedAt = new \DateTimeImmutable();
        $this->source = $source;
        $this->entries = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getStation(): Station
    {
        return $this->station;
    }

    public function getIssueDate(): \DateTimeImmutable
    {
        return $this->issueDate;
    }

    public function getIssuedAt(): \DateTimeImmutable
    {
        return $this->issuedAt;
    }

    public function getSource(): ForecastSource
    {
        return $this->source;
    }

    /**
     * Wydanie zmienione ręcznie w panelu admina (SCRUM-29) — od teraz chronione przed nadpisaniem przez generator.
     * Data utworzenia (issuedAt) zostaje bez zmian.
     */
    public function markEditedByAdmin(): static
    {
        $this->source = ForecastSource::Admin;

        return $this;
    }

    /** Wpis dla podanego początku przedziału 3h (porównanie po czasie ściennym). */
    public function findEntry(\DateTimeInterface $validFrom): ?ForecastEntry
    {
        $key = $validFrom->format('Y-m-d H:i');
        foreach ($this->entries as $entry) {
            if ($entry->getValidFrom()->format('Y-m-d H:i') === $key) {
                return $entry;
            }
        }

        return null;
    }

    /** @return Collection<int, ForecastEntry> */
    public function getEntries(): Collection
    {
        return $this->entries;
    }

    public function addEntry(ForecastEntry $entry): static
    {
        if (!$this->entries->contains($entry)) {
            $this->entries->add($entry);
        }

        return $this;
    }

    public function removeEntry(ForecastEntry $entry): static
    {
        $this->entries->removeElement($entry);

        return $this;
    }
}
