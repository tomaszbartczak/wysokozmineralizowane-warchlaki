<?php

namespace App\Forecast;

use App\Enum\WeatherCondition;

/**
 * Prosty, deterministyczny model "prawdziwej" pogody nad Polską — źródło danych dla wyobrażonych meteorologów.
 *
 * - Klimat: sezonowy przebieg temperatury, dobowy cykl, chłodniejszy wschód zimą, łagodniejsze wybrzeże, chłodniejsze góry.
 * - Układy pogodowe: suma kilku fal przesuwających się w czasie i przestrzeni, dzięki czemu sąsiednie stacje
 *   mają podobną pogodę, a pogoda zmienia się płynnie z dnia na dzień.
 * - Wszystko liczone z funkcji skrótu (bez losowania), więc te same dane wejściowe dają zawsze ten sam wynik.
 */
final class WeatherModel
{
    /** Liczba fal tworzących układy pogodowe. */
    private const WAVES = 6;

    /**
     * Pogoda w punkcie i chwili. $perturbation pozwala zaburzyć pola modelu (błąd prognozy):
     * ['temperature' => °C, 'thermal' => Δ, 'moisture' => Δ, 'wind' => Δ], gdzie Δ w zakresie ok. -1..1.
     *
     * @param array<string, float> $perturbation
     */
    public function sample(float $lat, float $lon, \DateTimeImmutable $time, array $perturbation = []): WeatherSample
    {
        $days = $time->getTimestamp() / 86400;
        $dayOfYear = (int) $time->format('z');
        $hour = (int) $time->format('G');

        // -1 w połowie stycznia, +1 w połowie lipca.
        $season = -cos(2 * M_PI * ($dayOfYear - 20) / 365);
        $winter = max(0.0, -$season);
        $summer = max(0.0, $season);

        // Pola układów pogodowych w zakresie -1..1.
        $thermal = $this->clamp($this->field($days, $lat, $lon, 'thermal') + ($perturbation['thermal'] ?? 0), -1, 1);
        $moisture = $this->clamp($this->field($days, $lat, $lon, 'moisture') + ($perturbation['moisture'] ?? 0), -1, 1);
        $wind = $this->clamp($this->field($days, $lat, $lon, 'wind') + ($perturbation['wind'] ?? 0), -1, 1);
        $windDir = $this->field($days, $lat, $lon, 'direction');

        $coast = $this->clamp(($lat - 53.8) / 0.6, 0, 1);
        $mountains = $this->clamp((50.4 - $lat) / 0.6, 0, 1);

        // Zachmurzenie: w Polsce zimą zwykle pochmurno.
        $cloud = (int) round($this->clamp(55 + 50 * $moisture + 15 * $winter, 0, 100));

        // Temperatura.
        $climate = 8.0 + 10.5 * $season
            - 0.35 * ($lon - 19.0) * $winter
            + 0.10 * ($lon - 19.0) * $summer
            + $coast * (1.0 * $winter - 1.5 * $summer)
            - 2.5 * $mountains;
        $diurnalAmplitude = (2.5 + 3.0 * ($season + 1) / 2) * (1 - 0.5 * $cloud / 100);
        $diurnal = $diurnalAmplitude * cos(2 * M_PI * ($hour - 15) / 24);
        $temperature = $climate + $diurnal + 6.0 * $thermal + ($perturbation['temperature'] ?? 0);

        // Wiatr i ciśnienie.
        $windSpeed = max(0.0, 12 + 10 * $wind + 4 * abs($moisture) + 6 * $coast);
        $windDirection = (int) round(fmod(250 + 70 * $windDir + 360, 360)) % 360;
        $pressure = (int) round(1013 - 18 * $moisture + 4 * $wind);

        // Wilgotność: wyższa przy chmurach, nocą i zimą.
        $humidity = (int) round($this->clamp(75 + 15 * $moisture - 2 * $diurnal + 8 * $winter, 30, 100));

        // Opady: tylko przy dużym zachmurzeniu.
        $probability = (int) round($this->clamp(($cloud - 55) * 2.2, 0, 100));
        $intensity = $cloud >= 75 ? ($cloud - 75) / 25 * (0.5 + 0.5 * ($this->field($days, $lat, $lon, 'rain') + 1) / 2) : 0.0;
        $precipitation = $intensity > 0.15 ? round($intensity * 3.0 * (1 + $summer), 1) : 0.0;

        return new WeatherSample(
            temperature: round($temperature, 1),
            precipitationMm: $precipitation,
            precipitationProbability: $probability,
            windSpeed: round($windSpeed, 1),
            windDirection: $windDirection,
            cloudCover: $cloud,
            humidity: $humidity,
            pressure: $pressure,
            condition: $this->condition($temperature, $precipitation, $cloud, $humidity, $windSpeed, $hour, $season),
        );
    }

    /** Liczba z zakresu -1..1 wyznaczona jednoznacznie przez tekst (zamiast losowania). */
    public static function hashNoise(string $seed): float
    {
        return hexdec(substr(md5($seed), 0, 8)) / 0xFFFFFFFF * 2 - 1;
    }

    private function condition(float $temp, float $precip, int $cloud, int $humidity, float $wind, int $hour, float $season): WeatherCondition
    {
        if ($precip > 0) {
            return match (true) {
                $temp <= 0.5 => WeatherCondition::Snow,
                $temp <= 2.5 => WeatherCondition::Sleet,
                $season > 0.3 && $temp >= 18 && $precip >= 2 => WeatherCondition::Storm,
                default => WeatherCondition::Rain,
            };
        }

        return match (true) {
            $humidity >= 95 && $wind < 8 && $hour <= 9 => WeatherCondition::Fog,
            $cloud < 25 => WeatherCondition::Clear,
            $cloud < 65 => WeatherCondition::PartlyCloudy,
            default => WeatherCondition::Cloudy,
        };
    }

    /** Pole układów pogodowych: suma fal przesuwających się w czasie i przestrzeni, wynik -1..1. */
    private function field(float $days, float $lat, float $lon, string $name): float
    {
        $sum = 0.0;
        $norm = 0.0;
        for ($k = 0; $k < self::WAVES; ++$k) {
            $seed = "$name-$k";
            $amplitude = 0.5 + 0.5 * (self::hashNoise("$seed-a") + 1) / 2;
            $periodDays = 2.5 + 6.5 * (self::hashNoise("$seed-p") + 1) / 2;
            $kx = 0.9 * self::hashNoise("$seed-x");   // rad na stopień długości
            $ky = 0.9 * self::hashNoise("$seed-y");   // rad na stopień szerokości
            $phase = M_PI * self::hashNoise("$seed-f");

            $sum += $amplitude * sin(2 * M_PI * $days / $periodDays + $kx * $lon + $ky * $lat + $phase);
            $norm += $amplitude;
        }

        // Fale rzadko sumują się do maksimum, więc lekko wzmacniamy wynik.
        return $this->clamp(1.6 * $sum / $norm, -1, 1);
    }

    private function clamp(float $value, float $min, float $max): float
    {
        return max($min, min($max, $value));
    }
}
