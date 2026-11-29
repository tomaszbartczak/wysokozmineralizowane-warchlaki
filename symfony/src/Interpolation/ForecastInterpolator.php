<?php

namespace App\Interpolation;

use App\Entity\ForecastEntry;
use App\Entity\Town;
use App\Enum\WeatherCondition;
use App\Forecast\PolishTime;
use App\Repository\ForecastIssueRepository;
use App\Repository\TownStationWeightRepository;

/**
 * Składa prognozę dla miejscowości (lub dowolnego punktu) z prognoz stacji, według wag z triangulacji.
 *
 * - Wartości liczbowe: średnia ważona.
 * - Kierunek wiatru: średnia wektorowa (średnia z 350° i 10° to 0°, a nie 180°).
 * - Stan pogody (słońce, deszcz…): nie da się go uśrednić, więc bierzemy go ze stacji o największej wadze,
 *   pilnując zgodności z uśrednionym opadem (żeby nie było "słonecznie, 3 mm deszczu").
 * - Jeśli któraś stacja nie ma danych dla przedziału, wagi pozostałych są przeskalowywane do 1.
 */
final class ForecastInterpolator
{
    public function __construct(
        private readonly TownStationWeightRepository $townWeights,
        private readonly StationWeightCalculatorFactory $calculatorFactory,
        private readonly ForecastIssueRepository $issues,
    ) {
    }

    /** Prognoza dla miejscowości; korzysta z wag zapisanych w bazie (app:weights:compute). */
    public function forTown(Town $town, \DateTimeImmutable $day): InterpolatedForecast
    {
        $stored = $this->townWeights->findForTown($town);

        $weights = $stored !== []
            ? new WeightResult($stored[0]->getMethod(), array_map(
                fn ($w) => new StationWeight($w->getStation(), $w->getWeight()),
                $stored,
            ))
            : $this->calculatorFactory->get()->calculate($town->getLatitude(), $town->getLongitude());

        return $this->interpolate($weights, $day);
    }

    /** Prognoza dla dowolnego punktu (np. lokalizacji użytkownika) — wagi liczone na bieżąco. */
    public function forPoint(float $latitude, float $longitude, \DateTimeImmutable $day): InterpolatedForecast
    {
        return $this->interpolate($this->calculatorFactory->get()->calculate($latitude, $longitude), $day);
    }

    public function interpolate(WeightResult $weights, \DateTimeImmutable $day): InterpolatedForecast
    {
        $dayKey = $day->format('Y-m-d');

        // Zbieramy wpisy wszystkich stacji, pogrupowane po godzinie przedziału.
        /** @var array<string, list<array{0: float, 1: ForecastEntry}>> $bySlot */
        $bySlot = [];
        foreach ($weights->weights as $stationWeight) {
            $issue = $this->issues->findLatestForStation($stationWeight->station, PolishTime::parse($dayKey));
            if ($issue === null) {
                continue;
            }
            foreach ($issue->getEntries() as $entry) {
                $slotKey = $entry->getValidFrom()->format('Y-m-d H:i');
                if ($slotKey >= $dayKey) {
                    $bySlot[$slotKey][] = [$stationWeight->weight, $entry];
                }
            }
        }
        ksort($bySlot);

        $slots = [];
        foreach ($bySlot as $slotKey => $items) {
            $slots[] = $this->combine(PolishTime::parse($slotKey), $items);
        }

        return new InterpolatedForecast($weights->method, $weights->weights, $slots, self::summarizeDays($slots));
    }

    /**
     * @param list<array{0: float, 1: ForecastEntry}> $items [waga, wpis]
     */
    private function combine(\DateTimeImmutable $validFrom, array $items): ForecastSlot
    {
        $total = array_sum(array_column($items, 0));
        $avg = function (callable $value) use ($items, $total): float {
            $sum = 0.0;
            foreach ($items as [$w, $entry]) {
                $sum += $w * $value($entry);
            }

            return $sum / $total;
        };

        // Średnia wektorowa kierunku wiatru (ważona też prędkością wiatru).
        $x = $y = 0.0;
        foreach ($items as [$w, $entry]) {
            $rad = deg2rad($entry->getWindDirection());
            $x += $w * $entry->getWindSpeed() * cos($rad);
            $y += $w * $entry->getWindSpeed() * sin($rad);
        }
        $direction = (int) round(fmod(rad2deg(atan2($y, $x)) + 360.0, 360.0)) % 360;

        $precipitation = $avg(fn (ForecastEntry $e) => $e->getPrecipitationMm());

        return new ForecastSlot(
            validFrom: $validFrom,
            temperature: round($avg(fn (ForecastEntry $e) => $e->getTemperature()), 1),
            precipitationMm: round($precipitation, 1),
            precipitationProbability: (int) round($avg(fn (ForecastEntry $e) => $e->getPrecipitationProbability())),
            windSpeed: round($avg(fn (ForecastEntry $e) => $e->getWindSpeed()), 1),
            windDirection: $direction,
            cloudCover: (int) round($avg(fn (ForecastEntry $e) => $e->getCloudCover())),
            humidity: (int) round($avg(fn (ForecastEntry $e) => $e->getHumidity())),
            pressure: (int) round($avg(fn (ForecastEntry $e) => $e->getPressure())),
            condition: self::pickCondition($items, $precipitation),
        );
    }

    /**
     * Stan pogody zgodny z uśrednionym opadem: jeśli wychodzi opad, wybieramy rodzaj opadu
     * stacji o największej wadze spośród tych, u których pada; w przeciwnym razie — stan bez opadu
     * stacji o największej wadze spośród tych, u których nie pada.
     *
     * @param list<array{0: float, 1: ForecastEntry}> $items
     */
    private static function pickCondition(array $items, float $precipitation): WeatherCondition
    {
        $wantPrecipitation = round($precipitation, 1) > 0;
        usort($items, fn ($a, $b) => $b[0] <=> $a[0]);

        foreach ($items as [, $entry]) {
            if ($entry->getCondition()->isPrecipitation() === $wantPrecipitation) {
                return $entry->getCondition();
            }
        }

        return $wantPrecipitation ? WeatherCondition::Rain : WeatherCondition::Cloudy;
    }

    /**
     * Podsumowania dzienne: min/max temperatury, suma opadów, maks. szansa opadu i wiatr.
     * Stan dnia: jeśli w ciągu dnia pada — najczęstszy rodzaj opadu (burza ma pierwszeństwo),
     * w przeciwnym razie najczęstszy stan w godzinach 06:00–18:00.
     *
     * @param list<ForecastSlot> $slots
     *
     * @return list<DailySummary>
     */
    public static function summarizeDays(array $slots): array
    {
        $byDay = [];
        foreach ($slots as $slot) {
            $byDay[$slot->validFrom->format('Y-m-d')][] = $slot;
        }

        $result = [];
        foreach ($byDay as $date => $daySlots) {
            $result[] = new DailySummary(
                date: PolishTime::parse($date),
                temperatureMin: min(array_map(fn (ForecastSlot $s) => $s->temperature, $daySlots)),
                temperatureMax: max(array_map(fn (ForecastSlot $s) => $s->temperature, $daySlots)),
                precipitationMm: round(array_sum(array_map(fn (ForecastSlot $s) => $s->precipitationMm, $daySlots)), 1),
                precipitationProbability: max(array_map(fn (ForecastSlot $s) => $s->precipitationProbability, $daySlots)),
                windSpeedMax: max(array_map(fn (ForecastSlot $s) => $s->windSpeed, $daySlots)),
                condition: self::dominantCondition($daySlots),
            );
        }

        return $result;
    }

    /** @param list<ForecastSlot> $slots */
    private static function dominantCondition(array $slots): WeatherCondition
    {
        $conditions = array_map(fn (ForecastSlot $s) => $s->condition, $slots);
        $precipitation = array_filter($conditions, fn (WeatherCondition $c) => $c->isPrecipitation());

        if ($precipitation !== []) {
            if (in_array(WeatherCondition::Storm, $precipitation, true)) {
                return WeatherCondition::Storm;
            }
            $candidates = $precipitation;
        } else {
            $daytime = array_filter($slots, fn (ForecastSlot $s) => (int) $s->validFrom->format('G') >= 6 && (int) $s->validFrom->format('G') <= 18);
            $candidates = array_map(fn (ForecastSlot $s) => $s->condition, $daytime ?: $slots);
        }

        $counts = array_count_values(array_map(fn (WeatherCondition $c) => $c->value, $candidates));
        arsort($counts);

        return WeatherCondition::from((string) array_key_first($counts));
    }
}
