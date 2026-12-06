<?php

namespace App\Forecast;

use App\Entity\ForecastEntry;
use App\Entity\ForecastIssue;
use App\Entity\Station;
use App\Enum\ForecastSource;

/**
 * Generuje wydanie prognozy stacji: 48 przedziałów 3h (dzień wydania + 5 kolejnych dni).
 *
 * Prognoza = "prawdziwa" pogoda z WeatherModel + błąd meteorologa. Błąd:
 * - rośnie z wyprzedzeniem prognozy (prognoza na za 5 dni jest mniej trafna niż na dziś),
 * - zależy od trafności meteorologa (każda stacja ma stałą "klasę" i stały błąd systematyczny),
 * - zmienia się płynnie w czasie, żeby wykres nie skakał między przedziałami.
 * Dzięki temu ranking stacji z ocen użytkowników ma sens — niektórzy meteorolodzy są po prostu lepsi.
 */
final class ForecastGenerator
{
    public const DAYS = 6;
    public const SLOT_HOURS = 3;

    public function __construct(private readonly WeatherModel $model = new WeatherModel())
    {
    }

    public function generate(Station $station, \DateTimeImmutable $issueDate): ForecastIssue
    {
        $day = PolishTime::parse($issueDate->format('Y-m-d'));
        $issue = new ForecastIssue($station, $day, ForecastSource::Generator);
        $code = $station->getCode();

        // Trafność meteorologa: 0.6 (świetny) … 1.6 (słaby) oraz stały błąd temperatury ±1.2 °C.
        $skill = self::skill($code);
        $bias = 1.2 * WeatherModel::hashNoise("$code-bias");
        $seed = $code.'-'.$day->format('Y-m-d');

        for ($d = 0; $d < self::DAYS; ++$d) {
            for ($h = 0; $h < 24; $h += self::SLOT_HOURS) {
                $time = PolishTime::parse(sprintf('%s +%d days %02d:00', $day->format('Y-m-d'), $d, $h));
                $lead = $d + $h / 24;
                $scale = $skill * (0.4 + 0.5 * $lead);

                $sample = $this->model->sample($station->getLatitude(), $station->getLongitude(), $time, [
                    'temperature' => $bias + 1.5 * $scale * $this->smoothError("$seed-t", $lead),
                    'thermal' => 0.15 * $scale * $this->smoothError("$seed-th", $lead),
                    'moisture' => 0.25 * $scale * $this->smoothError("$seed-m", $lead),
                    'wind' => 0.25 * $scale * $this->smoothError("$seed-w", $lead),
                ]);

                (new ForecastEntry($issue, $time))
                    ->setTemperature($sample->temperature)
                    ->setPrecipitationMm($sample->precipitationMm)
                    ->setPrecipitationProbability($sample->precipitationProbability)
                    ->setWindSpeed($sample->windSpeed)
                    ->setWindDirection($sample->windDirection)
                    ->setCloudCover($sample->cloudCover)
                    ->setHumidity($sample->humidity)
                    ->setPressure($sample->pressure)
                    ->setCondition($sample->condition);
            }
        }

        return $issue;
    }

    /** Klasa meteorologa: im mniej, tym trafniejsze prognozy (0.6–1.6). */
    public static function skill(string $stationCode): float
    {
        return 0.6 + (WeatherModel::hashNoise("$stationCode-skill") + 1) / 2;
    }

    /** Błąd zmieniający się płynnie wraz z wyprzedzeniem prognozy, wynik ok. -1..1. */
    private function smoothError(string $seed, float $lead): float
    {
        $p1 = M_PI * WeatherModel::hashNoise("$seed-1");
        $p2 = M_PI * WeatherModel::hashNoise("$seed-2");

        return 0.6 * sin(2 * M_PI * $lead / 2.3 + $p1) + 0.4 * sin(2 * M_PI * $lead / 0.9 + $p2);
    }
}
