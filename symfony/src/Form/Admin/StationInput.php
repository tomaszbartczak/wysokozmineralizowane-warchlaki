<?php

namespace App\Form\Admin;

use App\Entity\Station;
use Symfony\Component\Validator\Constraints as Assert;

/** Dane formularza stacji meteo (SCRUM-28). */
final class StationInput
{
    #[Assert\NotBlank(message: 'Podaj kod stacji.')]
    #[Assert\Regex(pattern: '/^[A-Z0-9]+(-[A-Z0-9]+)*$/i', message: 'Kod: wielkie litery, cyfry i myślniki, np. LOD-01.')]
    #[Assert\Length(max: 20, maxMessage: 'Kod może mieć najwyżej {{ limit }} znaków.')]
    public ?string $code = null;

    #[Assert\NotBlank(message: 'Podaj nazwę stacji.')]
    #[Assert\Length(max: 100, maxMessage: 'Nazwa może mieć najwyżej {{ limit }} znaków.')]
    public ?string $name = null;

    #[Assert\NotBlank(message: 'Podaj imię i nazwisko meteorologa.')]
    #[Assert\Length(max: 100, maxMessage: 'Imię i nazwisko może mieć najwyżej {{ limit }} znaków.')]
    public ?string $meteorologistName = null;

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

    public bool $isActive = true;

    public static function fromStation(Station $station): self
    {
        $input = new self();
        $input->code = $station->getCode();
        $input->name = $station->getName();
        $input->meteorologistName = $station->getMeteorologistName();
        $input->latitude = $station->getLatitude();
        $input->longitude = $station->getLongitude();
        $input->isActive = $station->isActive();

        return $input;
    }

    /** Kod zapisujemy wielkimi literami, żeby „waw-01” i „WAW-01” nie były dwiema stacjami. */
    public function normalizedCode(): string
    {
        return mb_strtoupper(trim((string) $this->code));
    }

    /** Tworzy nową encję — wywoływać dopiero po poprawnej walidacji. */
    public function createStation(): Station
    {
        $station = new Station($this->normalizedCode(), trim((string) $this->name), trim((string) $this->meteorologistName), (float) $this->latitude, (float) $this->longitude);

        return $station->setIsActive($this->isActive);
    }

    /** Przepisuje dane do encji — wywoływać dopiero po poprawnej walidacji. */
    public function applyTo(Station $station): Station
    {
        return $station
            ->setCode($this->normalizedCode())
            ->setName(trim((string) $this->name))
            ->setMeteorologistName(trim((string) $this->meteorologistName))
            ->setLatitude((float) $this->latitude)
            ->setLongitude((float) $this->longitude)
            ->setIsActive($this->isActive);
    }
}
