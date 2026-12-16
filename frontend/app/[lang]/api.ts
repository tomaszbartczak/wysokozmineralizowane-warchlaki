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
  method: "idw";
  stations: { code: string; name: string; meteorologist: string; weight: number }[];
  today: ForecastSlot[];
  days: ForecastDay[];
};

export type VoteSummary = {
  positive: number;
  negative: number;
  total: number;
};

export type VoteStatus = {
  townId: number;
  ratedDate: string;
  voted: boolean;
  userVote: boolean | null;
  ipLimitReached: boolean;
  summary: VoteSummary;
  yesterdayForecast: ForecastDay | null;
};

export type RankingPeriod = "all" | "30d" | "7d";

export type RankingStation = {
  position: number;
  code: string;
  name: string;
  meteorologist: string;
  isActive: boolean;
  votes: number;
  positiveVotes: number;
  negativeVotes: number;
  positiveShare: number;
  totalShare: number;
  accuracy: number | null;
};

export type ApiErrorCode =
  | "invalid_coordinates"
  | "outside_poland"
  | "town_not_found"
  | "no_forecast"
  | "invalid_vote"
  | "invalid_rated_date"
  | "already_voted"
  | "ip_limit_reached"
  | "no_stations"
  | "invalid_period"
  | "network";

export class ApiError extends Error {
  constructor(public readonly code: ApiErrorCode) {
    super(code);
  }
}

async function requestJson<T>(url: string, init?: RequestInit): Promise<T> {
  let response: Response;
  try {
    response = await fetch(url, {
      ...init,
      credentials: "same-origin",
      headers: {
        Accept: "application/json",
        ...(init?.headers ?? {}),
      },
    });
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
  requestJson<Town[]>(`/api/towns?q=${encodeURIComponent(query)}`, { signal });

export const locateTown = (latitude: number, longitude: number) =>
  requestJson<{ town: Town; distanceKm: number }>(`/api/locate?lat=${latitude}&lon=${longitude}`);

export const getForecast = (townId: number) => requestJson<Forecast>(`/api/forecast/${townId}`);

export const getVoteStatus = (townId: number) =>
  requestJson<VoteStatus>(`/api/votes/${townId}/status`);

export const submitVote = (townId: number, isPositive: boolean) =>
  requestJson<VoteStatus>("/api/votes", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ townId, isPositive }),
  });

export const getRanking = (period: RankingPeriod = "all", signal?: AbortSignal) =>
  requestJson<RankingStation[]>(`/api/ranking?period=${encodeURIComponent(period)}`, { signal });
