"use client";

import type { Locale } from "@/i18n-config";
import type { Forecast, ForecastSlot, VoteStatus } from "./api";
import type { Dictionary } from "./dictionaries";
import { RatingModule } from "./RatingModule";
import { WeatherIcon } from "./WeatherIcon";

const formatTemp = (value: number) => `${Math.round(value)}°`;

const formatDay = (date: string, lang: Locale) =>
  new Intl.DateTimeFormat(lang, { weekday: "short", day: "2-digit", month: "2-digit", timeZone: "UTC" })
    .format(new Date(`${date}T12:00:00Z`))
    .replace(/\.$/, "");

/** Przedział 3h, który obejmuje bieżącą godzinę (np. 14:20 -> 12:00). */
const currentSlot = (slots: ForecastSlot[], nowHour: number) =>
  slots.find((slot) => Number(slot.time.slice(0, 2)) === Math.floor(nowHour / 3) * 3) ?? slots[0];

/** Punkty linii temperatury: x co 100 jednostek (środek kolumny), y w zakresie 12–88. */
const chartPoints = (slots: ForecastSlot[]) => {
  const temps = slots.map((s) => s.temperature);
  const min = Math.min(...temps);
  const range = Math.max(...temps) - min || 1;
  return temps.map((t, i) => `${i * 100 + 50},${88 - ((t - min) / range) * 76}`).join(" ");
};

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
  const temps = forecast.today.map((s) => s.temperature);

  return (
    <section className="flex flex-col gap-5" aria-labelledby="forecast-heading">
      {/* Karta główna + szczegóły bieżącego przedziału */}
      {now && (
        <div className="flex flex-wrap gap-5">
          <div className="flex min-w-0 flex-[2_1_480px] flex-wrap items-end justify-between gap-6 rounded-2xl border border-line bg-panel p-5 sm:p-7">
            <div className="flex min-w-0 flex-col gap-1.5">
              <p className="font-mono text-xs text-data sm:text-sm">
                {town.latitude.toFixed(3)}°N · {town.longitude.toFixed(3)}°E · {t.now} {now.time}
              </p>
              <h2 id="forecast-heading" className="text-3xl font-semibold sm:text-4xl">
                {town.name}
              </h2>
              <p className="text-sm text-muted">
                {town.county ? `${dict.search.county} ${town.county}, ` : ""}
                {town.voivodeship}
              </p>
              <p className="mt-3 flex items-center gap-2.5 text-lg">
                <WeatherIcon condition={now.condition} size={34} className="text-data" />
                {dict.conditions[now.condition]}
              </p>
            </div>
            <p className="font-mono text-7xl font-medium leading-none tracking-tighter text-accent sm:text-8xl">
              {formatTemp(now.temperature)}
            </p>
          </div>

          <dl className="grid min-w-0 flex-[1_1_280px] grid-cols-2 gap-3">
            {[
              [t.precipitation, `${now.precipitationMm} mm`, `${now.precipitationProbability}%`],
              [t.wind, `${Math.round(now.windSpeed)}`, "km/h"],
              [t.humidity, `${now.humidity}%`, ""],
              [t.pressure, `${now.pressure}`, "hPa"],
            ].map(([label, value, unit]) => (
              <div key={label} className="rounded-2xl border border-line bg-panel p-4">
                <dt className="text-xs uppercase tracking-wider text-muted">{label}</dt>
                <dd className="mt-2 font-mono text-xl font-medium sm:text-2xl">{value}</dd>
                {unit && <dd className="font-mono text-xs text-data">{unit}</dd>}
              </div>
            ))}
          </dl>
        </div>
      )}

      {/* Dziś co 3 godziny: wykres temperatury + kafelki */}
      <div className="rounded-2xl border border-line bg-panel p-4 sm:p-6">
        <div className="flex flex-wrap items-baseline justify-between gap-2">
          <h3 className="text-lg font-semibold">{t.today}</h3>
          {temps.length > 0 && (
            <span className="font-mono text-xs text-muted sm:text-sm">
              {t.min} {formatTemp(Math.min(...temps))} · {t.max} {formatTemp(Math.max(...temps))}
            </span>
          )}
        </div>

        {/* wykres tylko od md, gdy 8 kafelków stoi w jednym rzędzie pod nim */}
        {forecast.today.length > 1 && (
          <svg
            viewBox={`0 0 ${forecast.today.length * 100} 100`}
            preserveAspectRatio="none"
            className="mt-4 hidden h-24 w-full md:block"
            aria-hidden="true"
          >
            <path d={`M0 33H${forecast.today.length * 100}M0 66H${forecast.today.length * 100}`} stroke="var(--color-line)" strokeWidth="1" vectorEffect="non-scaling-stroke" />
            <polyline points={chartPoints(forecast.today)} fill="none" stroke="var(--color-accent)" strokeWidth="2.5" strokeLinejoin="round" vectorEffect="non-scaling-stroke" />
          </svg>
        )}

        {/* telefon: 4 kafelki w rzędzie, od md wszystkie 8 */}
        <ol className="mt-3 grid grid-cols-4 gap-2 md:grid-cols-8">
          {forecast.today.map((slot) => {
            const isNow = slot === now;
            return (
              <li
                key={slot.time}
                aria-current={isNow ? "time" : undefined}
                className={`flex flex-col items-center gap-1.5 rounded-xl border px-1 py-3 ${
                  isNow ? "border-accent bg-raised" : "border-transparent"
                }`}
              >
                <span className="font-mono text-lg font-semibold">{formatTemp(slot.temperature)}</span>
                <WeatherIcon condition={slot.condition} label={dict.conditions[slot.condition]} className="text-data" />
                <span className="font-mono text-xs text-muted">{slot.time}</span>
                <span className="font-mono text-xs text-data">
                  {slot.precipitationMm > 0 ? `${slot.precipitationMm} mm` : `${slot.precipitationProbability}%`}
                </span>
              </li>
            );
          })}
        </ol>
      </div>

      <div className="flex flex-wrap items-start gap-5">
        {/* Kolejne 5 dni */}
        <div className="min-w-0 flex-[999_1_540px] rounded-2xl border border-line bg-panel px-4 pb-2 pt-4 sm:px-6">
          <h3 className="mb-2 text-lg font-semibold">{t.nextDays}</h3>
          <ul>
            {forecast.days.map((day) => (
              <li key={day.date} className="flex items-center gap-3 border-t border-line py-3 text-sm sm:text-base">
                <span className="w-20 shrink-0 font-mono text-sm uppercase sm:w-24">{formatDay(day.date, lang)}</span>
                <WeatherIcon condition={day.condition} className="text-data" />
                <span className="hidden min-w-0 flex-1 truncate text-muted sm:block">{dict.conditions[day.condition]}</span>
                <span className="ml-auto font-mono text-xs text-data sm:ml-0">{day.precipitationProbability}%</span>
                <span className="w-24 shrink-0 text-right font-mono">
                  <span className="text-muted">{formatTemp(day.temperatureMin)}</span> / {formatTemp(day.temperatureMax)}
                </span>
              </li>
            ))}
          </ul>
        </div>

        <aside className="flex min-w-0 flex-[1_1_300px] flex-col gap-5">
          <RatingModule key={town.id} townId={town.id} initialStatus={voteStatus} dict={dict} lang={lang} />

          {/* Z których stacji wyliczono prognozę */}
          <div className="flex flex-col gap-3 rounded-2xl border border-line bg-panel p-5">
            <h3 className="font-semibold">{t.basedOn.replace(/:$/, "")}</h3>
            {forecast.stations.map((s) => (
              <div key={s.code} className="flex flex-col gap-1.5">
                <div className="flex items-baseline justify-between gap-3 text-sm">
                  <span className="min-w-0 truncate">
                    <span className="font-mono text-accent">{s.code}</span>{" "}
                    <span className="text-muted">{s.meteorologist}</span>
                  </span>
                  <span className="font-mono">{Math.round(s.weight * 100)}%</span>
                </div>
                <div className="h-1.5 rounded-full bg-line" aria-hidden="true">
                  <div className="h-1.5 rounded-full bg-accent" style={{ width: `${Math.round(s.weight * 100)}%` }} />
                </div>
              </div>
            ))}
            <p className="text-xs text-muted">{t.methods[forecast.method]}.</p>
          </div>
        </aside>
      </div>
    </section>
  );
}
