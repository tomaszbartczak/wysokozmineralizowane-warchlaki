<?php

namespace App\Entity;

use App\Enum\TownType;
use App\Repository\TownRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Miejscowość w Polsce (import z rejestru TERYT / PRNG).
 */
#[ORM\Entity(repositoryClass: TownRepository::class)]
#[ORM\Table(name: 'town')]
#[ORM\Index(name: 'idx_town_name_search', columns: ['name_search'])]
#[ORM\UniqueConstraint(name: 'uniq_town_teryt_simc', columns: ['teryt_simc'])]
#[UniqueEntity('terytSimc', message: 'Ten kod SIMC ma już inna miejscowość.')]
class Town
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** Identyfikator miejscowości z TERYT (SIMC) — klucz przy ponownym imporcie. */
    #[ORM\Column(length: 7, nullable: true)]
    private ?string $terytSimc = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    private string $name;

    /** Nazwa małymi literami bez polskich znaków — do podpowiedzi (LIKE 'lod%'). */
    #[ORM\Column(length: 100)]
    private string $nameSearch;

    #[ORM\Column(length: 10, enumType: TownType::class)]
    private TownType $type;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank]
    private string $voivodeship;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $county = null;

    #[ORM\Column(type: Types::FLOAT)]
    #[Assert\Range(min: 49.0, max: 54.9)]
    private float $latitude;

    #[ORM\Column(type: Types::FLOAT)]
    #[Assert\Range(min: 14.1, max: 24.2)]
    private float $longitude;

    /** Liczba mieszkańców — do sortowania podpowiedzi. */
    #[ORM\Column(nullable: true)]
    private ?int $population = null;

    public function __construct(string $name = '', TownType $type = TownType::Village, string $voivodeship = '', float $latitude = 52.0, float $longitude = 19.0)
    {
        $this->setName($name);
        $this->type = $type;
        $this->voivodeship = $voivodeship;
        $this->latitude = $latitude;
        $this->longitude = $longitude;
    }

    public function __toString(): string
    {
        return sprintf('%s (%s)', $this->name, $this->voivodeship);
    }

    /** Zamienia tekst na postać do wyszukiwania: "Łódź" -> "lodz". */
    public static function normalize(string $text): string
    {
        $text = mb_strtolower(trim($text), 'UTF-8');

        return strtr($text, [
            'ą' => 'a', 'ć' => 'c', 'ę' => 'e', 'ł' => 'l', 'ń' => 'n',
            'ó' => 'o', 'ś' => 's', 'ź' => 'z', 'ż' => 'z',
        ]);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTerytSimc(): ?string
    {
        return $this->terytSimc;
    }

    public function setTerytSimc(?string $terytSimc): static
    {
        $this->terytSimc = $terytSimc;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    /** Ustawia nazwę i od razu aktualizuje pole do wyszukiwania. */
    public function setName(?string $name): static
    {
        $this->name = (string) $name;
        $this->nameSearch = self::normalize($this->name);

        return $this;
    }

    public function getNameSearch(): string
    {
        return $this->nameSearch;
    }

    public function getType(): TownType
    {
        return $this->type;
    }

    public function setType(TownType $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getVoivodeship(): string
    {
        return $this->voivodeship;
    }

    public function setVoivodeship(?string $voivodeship): static
    {
        $this->voivodeship = (string) $voivodeship;

        return $this;
    }

    public function getCounty(): ?string
    {
        return $this->county;
    }

    public function setCounty(?string $county): static
    {
        $this->county = $county;

        return $this;
    }

    public function getLatitude(): float
    {
        return $this->latitude;
    }

    public function setLatitude(?float $latitude): static
    {
        $this->latitude = (float) $latitude;

        return $this;
    }

    public function getLongitude(): float
    {
        return $this->longitude;
    }

    public function setLongitude(?float $longitude): static
    {
        $this->longitude = (float) $longitude;

        return $this;
    }

    public function getPopulation(): ?int
    {
        return $this->population;
    }

    public function setPopulation(?int $population): static
    {
        $this->population = $population;

        return $this;
    }
}
