"use client";

import type { Locale } from "@/i18n-config";
import type { Forecast, ForecastSlot, VoteStatus, WeatherCondition } from "./api";
import type { Dictionary } from "./dictionaries";
import { RatingModule } from "./RatingModule";

// Ikony stanów pogody (emoji działają bez dodatkowych bibliotek; można je później podmienić na SVG).
const ICONS: Record<WeatherCondition, string> = {
  clear: "☀️",
  partly_cloudy: "⛅",
  cloudy: "☁️",
  rain: "🌧️",
  snow: "❄️",
  sleet: "🌨️",
  storm: "⛈️",
  fog: "🌫️",
};

const formatTemp = (value: number) => `${Math.round(value)}°C`;

const formatDay = (date: string, lang: Locale) =>
  new Intl.DateTimeFormat(lang, { weekday: "long", day: "numeric", month: "long", timeZone: "UTC" }).format(
    new Date(`${date}T12:00:00Z`),
  );

/** Przedział 3h, który obejmuje bieżącą godzinę (np. 14:20 -> 12:00). */
const currentSlot = (slots: ForecastSlot[], nowHour: number) =>
  slots.find((slot) => Number(slot.time.slice(0, 2)) === Math.floor(nowHour / 3) * 3) ?? slots[0];

type Props = {
  forecast: Forecast;
  voteStatus: VoteStatus | null;
  dict: Dictionary;
  lang: Locale;
  /** Bieżąca godzina w Polsce (0–23), ustalona w chwili pobrania prognozy. */
  nowHour: number;
};

export function ForecastView({ forecast, voteStatus, dict, lang, nowHour }: Props) {
  const now = currentSlot(forecast.today, nowHour);
  const { town } = forecast;
  const t = dict.forecast;

  return (
    <section className="flex flex-col gap-6" aria-labelledby="forecast-heading">
      {/* Karta główna: miejscowość, stan pogody i temperatura teraz */}
      {now && (
        <div className="flex items-center justify-between gap-4 rounded-2xl border border-black/10 p-4 sm:p-5 dark:border-white/15">
          <div className="flex flex-col gap-1">
            <h2 id="forecast-heading" className="text-xl font-semibold">
              {town.name}
            </h2>
            <p className="text-sm text-zinc-500">
              {town.county ? `${dict.search.county} ${town.county}, ` : ""}
              {town.voivodeship}
            </p>
            <p className="mt-2 flex items-center gap-2 text-zinc-700 dark:text-zinc-300">
              <span className="text-3xl" aria-hidden="true">
                {ICONS[now.condition]}
              </span>
              <span>
                {t.now}: {dict.conditions[now.condition]}
              </span>
            </p>
          </div>
          <p className="text-5xl font-light tabular-nums sm:text-6xl">{formatTemp(now.temperature)}</p>
        </div>
      )}

      {/* Szczegóły dla bieżącego przedziału */}
      {now && (
        <dl className="grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
          {[
            [t.precipitation, `${now.precipitationMm} mm (${now.precipitationProbability}%)`],
            [t.wind, `${Math.round(now.windSpeed)} km/h`],
            [t.humidity, `${now.humidity}%`],
            [t.pressure, `${now.pressure} hPa`],
          ].map(([label, value]) => (
            <div key={label} className="rounded-lg bg-black/[.03] px-3 py-2 dark:bg-white/[.06]">
              <dt className="text-zinc-500">{label}</dt>
              <dd className="font-medium tabular-nums">{value}</dd>
            </div>
          ))}
        </dl>
      )}

      {/* Dziś co 3 godziny */}
      <div className="flex flex-col gap-2">
        <h3 className="font-semibold">{t.today}</h3>
        {/* telefon: 4 kafelki w rzędzie (bez przewijania w bok), od md wszystkie 8 */}
        <ol className="grid grid-cols-4 gap-2 md:grid-cols-8">
          {forecast.today.map((slot) => {
            const isNow = slot === now;
            return (
              <li
                key={slot.time}
                aria-current={isNow ? "time" : undefined}
                className={`flex flex-col items-center gap-1 rounded-xl border px-1 py-3 text-sm ${
                  isNow
                    ? "border-foreground"
                    : "border-black/10 dark:border-white/15"
                }`}
              >
                <span className="text-zinc-500 tabular-nums">{slot.time}</span>
                <span className="text-2xl" role="img" aria-label={dict.conditions[slot.condition]}>
                  {ICONS[slot.condition]}
                </span>
                <span className="font-medium tabular-nums">{formatTemp(slot.temperature)}</span>
                <span className="text-xs text-zinc-500 tabular-nums">
                  {slot.precipitationMm > 0 ? `${slot.precipitationMm} mm` : `${slot.precipitationProbability}%`}
                </span>
              </li>
            );
          })}
        </ol>
      </div>

      {/* Kolejne 5 dni */}
      <div className="flex flex-col gap-2">
        <h3 className="font-semibold">{t.nextDays}</h3>
        <ul className="divide-y divide-black/10 rounded-xl border border-black/10 dark:divide-white/15 dark:border-white/15">
          {forecast.days.map((day) => (
            <li key={day.date} className="flex items-center gap-2 px-3 py-3 text-sm sm:gap-3 sm:px-4">
              <span className="min-w-0 flex-1 first-letter:uppercase sm:w-48 sm:flex-none">{formatDay(day.date, lang)}</span>
              <span className="text-2xl" aria-hidden="true">
                {ICONS[day.condition]}
              </span>
              <span className="hidden flex-1 text-zinc-600 sm:block dark:text-zinc-400">
                {dict.conditions[day.condition]}
              </span>
              <span className="ml-auto text-xs text-zinc-500 tabular-nums">
                {day.precipitationProbability}%
              </span>
              <span className="w-20 shrink-0 text-right tabular-nums sm:w-24">
                <span className="text-zinc-500">{formatTemp(day.temperatureMin)}</span>
                {" / "}
                <span className="font-medium">{formatTemp(day.temperatureMax)}</span>
              </span>
            </li>
          ))}
        </ul>
      </div>

      <RatingModule
        key={town.id}
        townId={town.id}
        initialStatus={voteStatus}
        dict={dict}
        lang={lang}
      />

      {/* Z których stacji wyliczono prognozę */}
      <p className="text-xs text-zinc-500">
        {t.basedOn}{" "}
        {forecast.stations
          .map((s) => `${s.name.replace(/^Stacja /, "")} (${s.meteorologist}) ${Math.round(s.weight * 100)}%`)
          .join(", ")}{" "}
        — {t.methods[forecast.method]}.
      </p>
    </section>
  );
}
