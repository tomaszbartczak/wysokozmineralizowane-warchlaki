"use client";

import { useRef, useState, type FormEvent, type KeyboardEvent } from "react";
import type { Locale } from "@/i18n-config";
import { ApiError, getForecast, getVoteStatus, locateTown, searchTowns, type Forecast, type Town, type VoteStatus } from "./api";
import type { Dictionary } from "./dictionaries";
import { ForecastView } from "./ForecastView";

type Status =
  | { kind: "idle" }
  | { kind: "loading" }
  | { kind: "ready"; forecast: Forecast; voteStatus: VoteStatus | null; nowHour: number }
  | { kind: "error"; message: string };

const SUGGESTION_DELAY_MS = 200;

/** Bieżąca godzina w Polsce (0–23), niezależnie od strefy czasowej przeglądarki. */
const polishHour = () =>
  Number(
    new Intl.DateTimeFormat("en-GB", { timeZone: "Europe/Warsaw", hour: "2-digit", hourCycle: "h23" }).format(
      new Date(),
    ),
  );

const isAbort = (error: unknown) => error instanceof DOMException && error.name === "AbortError";

/**
 * Strona główna: wyszukiwarka z podpowiedziami (POG-1), lokalizacja użytkownika (POG-2)
 * i widok prognozy (SCRUM-22). Wszystkie zapytania wysyłamy w obsłudze zdarzeń (bez useEffect).
 */
export function WeatherApp({ dict, lang }: { dict: Dictionary; lang: Locale }) {
  const [query, setQuery] = useState("");
  const [suggestions, setSuggestions] = useState<Town[]>([]);
  const [open, setOpen] = useState(false);
  const [highlighted, setHighlighted] = useState(-1);
  const [notice, setNotice] = useState<string | null>(null);
  const [locating, setLocating] = useState(false);
  const [status, setStatus] = useState<Status>({ kind: "idle" });

  const debounceTimer = useRef<ReturnType<typeof setTimeout> | null>(null);
  const pendingSearch = useRef<AbortController | null>(null);
  const forecastRequest = useRef(0);

  const errorMessage = (error: unknown): string => {
    if (error instanceof ApiError) {
      switch (error.code) {
        case "no_forecast":
          return dict.forecast.noData;
        case "outside_poland":
          return dict.search.outsidePoland;
        case "town_not_found":
          return dict.errors.town_not_found;
        case "network":
          return dict.errors.network;
      }
    }
    return dict.errors.generic;
  };

  const fetchSuggestions = (value: string) => {
    pendingSearch.current?.abort();
    const controller = new AbortController();
    pendingSearch.current = controller;
    return searchTowns(value, controller.signal);
  };

  const showForecast = (town: Town) => {
    const requestId = ++forecastRequest.current;
    setQuery(town.name);
    setOpen(false);
    setSuggestions([]);
    setHighlighted(-1);
    setStatus({ kind: "loading" });

    Promise.all([getForecast(town.id), getVoteStatus(town.id).catch(() => null)])
      .then(([forecast, voteStatus]) => {
        if (requestId === forecastRequest.current) {
          setStatus({ kind: "ready", forecast, voteStatus, nowHour: polishHour() });
        }
      })
      .catch((error) => {
        if (requestId === forecastRequest.current) setStatus({ kind: "error", message: errorMessage(error) });
      });
  };

  const handleChange = (value: string) => {
    setQuery(value);
    setNotice(null);
    setHighlighted(-1);
    if (debounceTimer.current) clearTimeout(debounceTimer.current);

    const trimmed = value.trim();
    if (trimmed === "") {
      pendingSearch.current?.abort();
      setSuggestions([]);
      setOpen(false);
      return;
    }

    debounceTimer.current = setTimeout(() => {
      fetchSuggestions(trimmed)
        .then((towns) => {
          setSuggestions(towns);
          setOpen(true);
        })
        .catch((error) => {
          if (!isAbort(error)) setNotice(errorMessage(error));
        });
    }, SUGGESTION_DELAY_MS);
  };

  const handleSubmit = (event: FormEvent) => {
    event.preventDefault();
    if (open && highlighted >= 0 && suggestions[highlighted]) {
      showForecast(suggestions[highlighted]);
      return;
    }

    const trimmed = query.trim();
    if (trimmed === "") return;
    if (debounceTimer.current) clearTimeout(debounceTimer.current);

    // "Wyszukaj" bez wyboru z listy: bierzemy pierwszą podpowiedź (miasta są na początku).
    fetchSuggestions(trimmed)
      .then((towns) => {
        if (towns.length > 0) {
          showForecast(towns[0]);
        } else {
          setOpen(false);
          setNotice(dict.search.noResults.replace("{query}", trimmed));
        }
      })
      .catch((error) => {
        if (!isAbort(error)) setNotice(errorMessage(error));
      });
  };

  const handleKeyDown = (event: KeyboardEvent<HTMLInputElement>) => {
    if (!open || suggestions.length === 0) return;
    if (event.key === "ArrowDown") {
      event.preventDefault();
      setHighlighted((i) => (i + 1) % suggestions.length);
    } else if (event.key === "ArrowUp") {
      event.preventDefault();
      setHighlighted((i) => (i <= 0 ? suggestions.length - 1 : i - 1));
    } else if (event.key === "Escape") {
      setOpen(false);
    }
  };

  const handleUseLocation = () => {
    if (!("geolocation" in navigator)) {
      setNotice(dict.search.geolocationUnsupported);
      return;
    }

    setLocating(true);
    setNotice(dict.search.locating);

    navigator.geolocation.getCurrentPosition(
      (position) => {
        locateTown(position.coords.latitude, position.coords.longitude)
          .then(({ town, distanceKm }) => {
            setNotice(
              dict.search.nearestTown.replace("{name}", town.name).replace("{distance}", String(distanceKm)),
            );
            showForecast(town);
          })
          .catch((error) => setNotice(errorMessage(error)))
          .finally(() => setLocating(false));
      },
      (error) => {
        setLocating(false);
        setNotice(error.code === error.PERMISSION_DENIED ? dict.search.locationDenied : dict.search.locationError);
      },
      { enableHighAccuracy: false, timeout: 10_000, maximumAge: 10 * 60_000 },
    );
  };

  const activeId = open && highlighted >= 0 && suggestions[highlighted] ? `town-${suggestions[highlighted].id}` : undefined;

  return (
    <div className="mx-auto flex w-full max-w-3xl flex-col gap-6">
      <form role="search" onSubmit={handleSubmit} className="flex flex-col gap-2">
        <label htmlFor="town" className="sr-only">
          {dict.search.label}
        </label>
        {/* telefon: przycisk pod polem na całą szerokość; od sm obok */}
        <div className="flex flex-col gap-2 sm:flex-row">
          <div className="relative flex-1">
            <input
              id="town"
              type="text"
              role="combobox"
              aria-expanded={open}
              aria-controls="town-suggestions"
              aria-autocomplete="list"
              aria-activedescendant={activeId}
              autoComplete="off"
              value={query}
              placeholder={dict.search.placeholder}
              onChange={(event) => handleChange(event.target.value)}
              onKeyDown={handleKeyDown}
              onBlur={() => setTimeout(() => setOpen(false), 150)}
              className="w-full rounded-lg border border-black/15 bg-transparent px-4 py-3 pr-12 dark:border-white/20"
            />
            <button
              type="button"
              onClick={handleUseLocation}
              disabled={locating}
              aria-label={dict.search.useLocation}
              title={dict.search.useLocation}
              className="absolute right-2 top-1/2 -translate-y-1/2 rounded-md p-2 hover:bg-black/5 disabled:opacity-50 dark:hover:bg-white/10"
            >
              {/* ikona celownika = "moja lokalizacja" */}
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true">
                <circle cx="12" cy="12" r="7" />
                <circle cx="12" cy="12" r="2" />
                <path d="M12 2v3M12 19v3M2 12h3M19 12h3" />
              </svg>
            </button>

            {open && (
              <ul
                id="town-suggestions"
                role="listbox"
                className="absolute z-10 mt-1 max-h-80 w-full overflow-auto rounded-lg border border-black/15 bg-background shadow-lg dark:border-white/20"
              >
                {suggestions.length === 0 ? (
                  <li className="px-4 py-3 text-sm text-zinc-500">
                    {dict.search.noResults.replace("{query}", query.trim())}
                  </li>
                ) : (
                  suggestions.map((town, index) => (
                    <li
                      key={town.id}
                      id={`town-${town.id}`}
                      role="option"
                      aria-selected={index === highlighted}
                      onMouseDown={(event) => {
                        event.preventDefault();
                        showForecast(town);
                      }}
                      onMouseEnter={() => setHighlighted(index)}
                      className={`flex cursor-pointer flex-col px-4 py-2 ${
                        index === highlighted ? "bg-black/5 dark:bg-white/10" : ""
                      }`}
                    >
                      <span className="font-medium">{town.name}</span>
                      <span className="text-xs text-zinc-500">
                        {town.type === "city" ? dict.search.city : dict.search.village}
                        {town.county ? ` · ${dict.search.county} ${town.county}` : ""} · {town.voivodeship}
                      </span>
                    </li>
                  ))
                )}
              </ul>
            )}
          </div>
          <button type="submit" className="rounded-lg bg-foreground px-4 py-3 font-medium text-background">
            {dict.search.button}
          </button>
        </div>
        {notice && (
          <p role="status" className="text-sm text-zinc-600 dark:text-zinc-400">
            {notice}
          </p>
        )}
      </form>

      {status.kind === "idle" && <p className="text-zinc-500">{dict.home.emptyState}</p>}
      {status.kind === "loading" && (
        <p aria-live="polite" className="text-zinc-500">
          {dict.forecast.loading}
        </p>
      )}
      {status.kind === "error" && (
        <p role="alert" className="rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-200">
          {status.message}
        </p>
      )}
      {status.kind === "ready" && (
        <ForecastView
          key={status.forecast.town.id}
          forecast={status.forecast}
          voteStatus={status.voteStatus}
          dict={dict}
          lang={lang}
          nowHour={status.nowHour}
        />
      )}
    </div>
  );
}
