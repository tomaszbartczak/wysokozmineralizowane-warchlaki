<?php

namespace App\Enum;

/**
 * Ogólny stan pogody w danym przedziale 3h.
 * Wartości są kodami — tłumaczenie na teksty i ikony robi frontend (i18n).
 */
enum WeatherCondition: string
{
    case Clear = 'clear';
    case PartlyCloudy = 'partly_cloudy';
    case Cloudy = 'cloudy';
    case Rain = 'rain';
    case Snow = 'snow';
    case Sleet = 'sleet';
    case Storm = 'storm';
    case Fog = 'fog';

    /** Czy stan oznacza opad (używane przy wyborze dominującego stanu dnia). */
    public function isPrecipitation(): bool
    {
        return in_array($this, [self::Rain, self::Snow, self::Sleet, self::Storm], true);
    }

    /** Polska etykieta — tylko do panelu admina (publiczny frontend ma własne słowniki). */
    public function label(): string
    {
        return match ($this) {
            self::Clear => 'bezchmurnie',
            self::PartlyCloudy => 'częściowe zachmurzenie',
            self::Cloudy => 'pochmurno',
            self::Rain => 'deszcz',
            self::Snow => 'śnieg',
            self::Sleet => 'deszcz ze śniegiem',
            self::Storm => 'burza',
            self::Fog => 'mgła',
        };
    }

    /** Odczyt stanu z pliku importu: kod (np. "partly_cloudy") albo polska etykieta (np. "pochmurno"). */
    public static function fromInput(string $value): ?self
    {
        $value = mb_strtolower(trim($value));
        if (($case = self::tryFrom($value)) !== null) {
            return $case;
        }
        foreach (self::cases() as $case) {
            if ($case->label() === $value) {
                return $case;
            }
        }

        return null;
    }
}
