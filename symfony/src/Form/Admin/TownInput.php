<?php

namespace App\Form\Admin;

use App\Entity\Town;
use App\Enum\TownType;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Dane formularza miejscowości. Osobna klasa zamiast encji, bo encja ma wymagane pola w konstruktorze
 * i nie przyjmuje pustych wartości — błędy pokazujemy przy polach zamiast rzucać wyjątek.
 */
final class TownInput
{
    #[Assert\NotBlank(message: 'Podaj nazwę miejscowości.')]
    #[Assert\Length(max: 100, maxMessage: 'Nazwa może mieć najwyżej {{ limit }} znaków.')]
    public ?string $name = null;

    #[Assert\NotNull(message: 'Wybierz rodzaj miejscowości.')]
    public ?TownType $type = null;

    #[Assert\NotBlank(message: 'Wybierz województwo.')]
    #[Assert\Choice(choices: AdminChoices::VOIVODESHIPS, message: 'Wybierz województwo z listy.')]
    public ?string $voivodeship = null;

    #[Assert\Length(max: 50, maxMessage: 'Nazwa powiatu może mieć najwyżej {{ limit }} znaków.')]
    public ?string $county = null;

    #[Assert\Regex(pattern: '/^\d{7}$/', message: 'Kod SIMC to dokładnie 7 cyfr.')]
    public ?string $terytSimc = null;

    #[Assert\NotNull(message: 'Podaj szerokość geograficzną.')]
    #[Assert\Range(
        notInRangeMessage: 'Szerokość musi być w granicach Polski ({{ min }}–{{ max }}).',
        min: AdminChoices::MIN_LATITUDE,
        max: AdminChoices::MAX_LATITUDE,
    )]
    public ?float $latitude = null;

    #[Assert\NotNull(message: 'Podaj długość geograficzną.')]
    #[Assert\Range(
        notInRangeMessage: 'Długość musi być w granicach Polski ({{ min }}–{{ max }}).',
        min: AdminChoices::MIN_LONGITUDE,
        max: AdminChoices::MAX_LONGITUDE,
    )]
    public ?float $longitude = null;

    #[Assert\PositiveOrZero(message: 'Liczba mieszkańców nie może być ujemna.')]
    public ?int $population = null;

    public static function fromTown(Town $town): self
    {
        $input = new self();
        $input->name = $town->getName();
        $input->type = $town->getType();
        $input->voivodeship = $town->getVoivodeship();
        $input->county = $town->getCounty();
        $input->terytSimc = $town->getTerytSimc();
        $input->latitude = $town->getLatitude();
        $input->longitude = $town->getLongitude();
        $input->population = $town->getPopulation();

        return $input;
    }

    /** Tworzy nową encję — wywoływać dopiero po poprawnej walidacji. */
    public function createTown(): Town
    {
        $town = new Town((string) $this->name, $this->type, (string) $this->voivodeship, (float) $this->latitude, (float) $this->longitude);

        return $this->applyTo($town);
    }

    /** Przepisuje dane do encji — wywoływać dopiero po poprawnej walidacji. */
    public function applyTo(Town $town): Town
    {
        return $town
            ->setName(trim((string) $this->name))
            ->setType($this->type)
            ->setVoivodeship((string) $this->voivodeship)
            ->setCounty($this->county !== null && trim($this->county) !== '' ? trim($this->county) : null)
            ->setTerytSimc($this->terytSimc !== null && $this->terytSimc !== '' ? $this->terytSimc : null)
            ->setLatitude((float) $this->latitude)
            ->setLongitude((float) $this->longitude)
            ->setPopulation($this->population);
    }
}
