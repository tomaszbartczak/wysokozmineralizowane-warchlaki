<?php

namespace App\Form\Admin;

use App\Entity\ForecastEntry;
use App\Enum\WeatherCondition;
use App\Forecast\ForecastFields as F;
use Symfony\Component\Validator\Constraints as Assert;

/** Jeden przedział 3h w tabeli edycji wydania (SCRUM-29). Zakresy jak przy imporcie (ForecastFields). */
final class ForecastEntryInput
{
    /** Tylko do wyświetlenia (nie jest polem formularza). */
    public ?\DateTimeImmutable $validFrom = null;

    #[Assert\NotNull(message: 'Podaj temperaturę.')]
    #[Assert\Range(notInRangeMessage: 'Od {{ min }} do {{ max }} °C.', min: F::TEMPERATURE_MIN, max: F::TEMPERATURE_MAX)]
    public ?float $temperature = null;

    #[Assert\NotNull(message: 'Podaj opad.')]
    #[Assert\Range(notInRangeMessage: 'Od {{ min }} do {{ max }} mm.', min: 0, max: F::PRECIPITATION_MAX)]
    public ?float $precipitationMm = null;

    #[Assert\NotNull(message: 'Podaj szansę opadu.')]
    #[Assert\Range(notInRangeMessage: 'Od {{ min }} do {{ max }} %.', min: 0, max: 100)]
    public ?int $precipitationProbability = null;

    #[Assert\NotNull(message: 'Podaj prędkość wiatru.')]
    #[Assert\Range(notInRangeMessage: 'Od {{ min }} do {{ max }} km/h.', min: 0, max: F::WIND_SPEED_MAX)]
    public ?float $windSpeed = null;

    #[Assert\NotNull(message: 'Podaj kierunek wiatru.')]
    #[Assert\Range(notInRangeMessage: 'Od {{ min }} do {{ max }}°.', min: 0, max: 359)]
    public ?int $windDirection = null;

    #[Assert\NotNull(message: 'Podaj zachmurzenie.')]
    #[Assert\Range(notInRangeMessage: 'Od {{ min }} do {{ max }} %.', min: 0, max: 100)]
    public ?int $cloudCover = null;

    #[Assert\NotNull(message: 'Podaj wilgotność.')]
    #[Assert\Range(notInRangeMessage: 'Od {{ min }} do {{ max }} %.', min: 0, max: 100)]
    public ?int $humidity = null;

    #[Assert\NotNull(message: 'Podaj ciśnienie.')]
    #[Assert\Range(notInRangeMessage: 'Od {{ min }} do {{ max }} hPa.', min: F::PRESSURE_MIN, max: F::PRESSURE_MAX)]
    public ?int $pressure = null;

    #[Assert\NotNull(message: 'Wybierz stan pogody.')]
    public ?WeatherCondition $condition = null;

    public static function fromEntry(ForecastEntry $entry): self
    {
        $input = new self();
        $input->validFrom = $entry->getValidFrom();
        $input->temperature = $entry->getTemperature();
        $input->precipitationMm = $entry->getPrecipitationMm();
        $input->precipitationProbability = $entry->getPrecipitationProbability();
        $input->windSpeed = $entry->getWindSpeed();
        $input->windDirection = $entry->getWindDirection();
        $input->cloudCover = $entry->getCloudCover();
        $input->humidity = $entry->getHumidity();
        $input->pressure = $entry->getPressure();
        $input->condition = $entry->getCondition();

        return $input;
    }

    /** Czy wartości różnią się od zapisanych we wpisie (żeby nie oznaczać wydania jako edytowane bez zmian). */
    public function differsFrom(ForecastEntry $entry): bool
    {
        return F::normalize($this->toValues()) != F::normalize(F::extract($entry));
    }

    /** Przepisuje dane do encji — wywoływać dopiero po poprawnej walidacji. */
    public function applyTo(ForecastEntry $entry): ForecastEntry
    {
        return F::apply($entry, $this->toValues());
    }

    /** @return array<string, int|float|WeatherCondition|null> */
    private function toValues(): array
    {
        return [
            'temperature' => $this->temperature,
            'precipitation_mm' => $this->precipitationMm,
            'precipitation_probability' => $this->precipitationProbability,
            'wind_speed' => $this->windSpeed,
            'wind_direction' => $this->windDirection,
            'cloud_cover' => $this->cloudCover,
            'humidity' => $this->humidity,
            'pressure' => $this->pressure,
            'condition' => $this->condition,
        ];
    }
}
