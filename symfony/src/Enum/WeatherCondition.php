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
}
