// Typy i funkcje do API Symfony (kontrakt: symfony/src/Api/ApiPresenter.php).
// Zapytania idą na /api/..., które Next.js przekazuje do serwera Symfony (next.config.ts).

export type WeatherCondition =
  | "clear"
  | "partly_cloudy"
  | "cloudy"
  | "rain"
  | "snow"
  | "sleet"
  | "storm"
  | "fog";

export type Town = {
  id: number;
  name: string;
  type: "city" | "village";
  voivodeship: string;
  county: string | null;
  latitude: number;
  longitude: number;
};

export type ForecastSlot = {
  time: string; // "HH:MM", czas polski
  temperature: number;
  precipitationMm: number;
  precipitationProbability: number;
  windSpeed: number;
  windDirection: number;
  cloudCover: number;
  humidity: number;
  pressure: number;
  condition: WeatherCondition;
};

export type ForecastDay = {
  date: string; // "RRRR-MM-DD"
  temperatureMin: number;
  temperatureMax: number;
  precipitationMm: number;
  precipitationProbability: number;
  windSpeedMax: number;
  condition: WeatherCondition;
};

export type Forecast = {
  town: Town;
  date: string;
  method: "station" | "triangulation" | "idw";
  stations: { code: string; name: string; meteorologist: string; weight: number }[];
  today: ForecastSlot[];
  days: ForecastDay[];
};

export type ApiErrorCode =
  | "invalid_coordinates"
  | "outside_poland"
  | "town_not_found"
  | "no_forecast"
  | "network";

export class ApiError extends Error {
  constructor(public readonly code: ApiErrorCode) {
    super(code);
  }
}

async function getJson<T>(url: string, signal?: AbortSignal): Promise<T> {
  let response: Response;
  try {
    response = await fetch(url, { signal, headers: { Accept: "application/json" } });
  } catch (error) {
    if (error instanceof DOMException && error.name === "AbortError") throw error;
    throw new ApiError("network");
  }

  if (!response.ok) {
    const body = await response.json().catch(() => null);
    throw new ApiError((body?.error as ApiErrorCode | undefined) ?? "network");
  }

  return response.json() as Promise<T>;
}

export const searchTowns = (query: string, signal?: AbortSignal) =>
  getJson<Town[]>(`/api/towns?q=${encodeURIComponent(query)}`, signal);

export const locateTown = (latitude: number, longitude: number) =>
  getJson<{ town: Town; distanceKm: number }>(`/api/locate?lat=${latitude}&lon=${longitude}`);

export const getForecast = (townId: number) => getJson<Forecast>(`/api/forecast/${townId}`);
