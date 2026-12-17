"use client";

import { useEffect, useState } from "react";
import Link from "next/link";
import type { Locale } from "@/i18n-config";
import { ApiError, getRanking, type RankingPeriod, type RankingStation } from "../api";
import type { Dictionary } from "../dictionaries";

type Status =
  | { kind: "loading" }
  | { kind: "ready"; stations: RankingStation[] }
  | { kind: "error"; message: string };

const PERIODS: RankingPeriod[] = ["all", "30d", "7d"];

const isAbort = (error: unknown) => error instanceof DOMException && error.name === "AbortError";

const accuracyBarColor = (accuracy: number) => {
  if (accuracy >= 75) return "bg-accent";
  if (accuracy >= 50) return "bg-accent/60";
  return "bg-muted/50";
};

function RankBadge({ position, rated }: { position: number; rated: boolean }) {
  if (!rated) {
    return <span className="inline-flex h-7 w-7 items-center justify-center font-mono text-sm text-muted">—</span>;
  }

  // podium: 1. miejsce wypełnione akcentem, 2. i 3. w ramce, reszta bez wyróżnienia
  const tone =
    position === 1
      ? "border-accent bg-accent text-background"
      : position <= 3
        ? "border-accent text-accent"
        : "border-transparent text-muted";

  return (
    <span
      className={`inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full border font-mono text-xs font-semibold ${tone}`}
    >
      {position}
    </span>
  );
}

function AccuracyCell({ station, dict }: { station: RankingStation; dict: Dictionary }) {
  if (station.accuracy === null) {
    return <span className="text-xs text-muted">{dict.ranking.unrated}</span>;
  }

  const formatted = `${station.accuracy.toFixed(1).replace(/\.0$/, "")}%`;

  return (
    <div className="flex min-w-28 flex-col gap-1">
      <span className="font-mono text-sm font-semibold">{formatted}</span>
      <div className="h-1.5 w-full overflow-hidden rounded-full bg-line" aria-hidden="true">
        <div
          className={`h-full rounded-full ${accuracyBarColor(station.accuracy)}`}
          style={{ width: `${Math.min(100, Math.max(0, station.accuracy))}%` }}
        />
      </div>
    </div>
  );
}

export function RankingView({ dict, lang }: { dict: Dictionary; lang: Locale }) {
  const [period, setPeriod] = useState<RankingPeriod>("all");
  const [reloadCount, setReloadCount] = useState(0);
  const [status, setStatus] = useState<Status>({ kind: "loading" });

  const t = dict.ranking;

  useEffect(() => {
    const controller = new AbortController();

    getRanking(period, controller.signal)
      .then((stations) => {
        setStatus({ kind: "ready", stations });
      })
      .catch((error) => {
        if (isAbort(error)) return;
        const message =
          error instanceof ApiError && error.code === "network" ? dict.errors.network : dict.errors.generic;
        setStatus({ kind: "error", message });
      });

    return () => controller.abort();
  }, [period, reloadCount, dict.errors.generic, dict.errors.network]);

  const handlePeriodChange = (next: RankingPeriod) => {
    if (next === period && status.kind !== "error") return;
    setStatus({ kind: "loading" });
    setPeriod(next);
  };

  const handleRetry = () => {
    setStatus({ kind: "loading" });
    setReloadCount((c) => c + 1);
  };

  const ratedCount =
    status.kind === "ready" ? status.stations.filter((s) => s.accuracy !== null).length : 0;
  const totalVotes =
    status.kind === "ready"
      ? Math.round(status.stations.reduce((sum, s) => sum + s.totalShare, 0))
      : 0;
  const hasAnyVotes = status.kind === "ready" && status.stations.some((s) => s.votes > 0);

  return (
    <div className="flex flex-col gap-6">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div className="inline-flex rounded-xl border border-line-strong bg-panel p-1" role="group">
          {PERIODS.map((p) => {
            const active = period === p;
            return (
              <button
                key={p}
                type="button"
                onClick={() => handlePeriodChange(p)}
                aria-pressed={active}
                className={`rounded-lg px-3 py-2 font-mono text-sm font-medium transition ${
                  active ? "bg-accent text-background" : "text-muted hover:text-foreground"
                }`}
              >
                {t.periods[p]}
              </button>
            );
          })}
        </div>

        {status.kind === "ready" && (
          <div className="flex flex-wrap gap-x-4 gap-y-1 font-mono text-xs text-muted">
            <span>{t.totalVotes.replace("{count}", String(totalVotes))}</span>
            <span>
              {t.ratedStations
                .replace("{rated}", String(ratedCount))
                .replace("{total}", String(status.stations.length))}
            </span>
          </div>
        )}
      </div>

      {status.kind === "loading" && (
        <div aria-live="polite" className="flex flex-col gap-2">
          <p className="font-mono text-sm text-muted">{t.loading}</p>
          <div className="flex flex-col gap-2" aria-hidden="true">
            {[0, 1, 2, 3].map((i) => (
              <div key={i} className="h-14 animate-pulse rounded-xl bg-panel" />
            ))}
          </div>
        </div>
      )}

      {status.kind === "error" && (
        <div
          role="alert"
          className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-accent bg-panel px-5 py-4 text-sm text-accent-soft"
        >
          <span>{status.message}</span>
          <button
            type="button"
            onClick={handleRetry}
            className="rounded-lg border border-accent px-4 py-2 font-mono font-semibold text-accent transition hover:bg-accent hover:text-background"
          >
            {t.retry}
          </button>
        </div>
      )}

      {status.kind === "ready" && status.stations.length === 0 && (
        <p className="rounded-2xl border border-dashed border-line-strong px-4 py-10 text-center text-sm text-muted">
          {t.emptyStations}
        </p>
      )}

      {status.kind === "ready" && status.stations.length > 0 && (
        <>
          {!hasAnyVotes && (
            <div className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-dashed border-line-strong px-5 py-4 text-sm">
              <span className="text-muted">{t.noVotesYet}</span>
              <Link href={`/${lang}`} className="font-mono font-medium text-accent underline-offset-4 hover:underline">
                {t.rateFirst} →
              </Link>
            </div>
          )}

          <ol className="flex flex-col gap-3 sm:hidden">
            {status.stations.map((station) => (
              <li
                key={station.code}
                className="flex flex-col gap-3 rounded-2xl border border-line bg-panel p-4"
              >
                <div className="flex items-start justify-between gap-3">
                  <div className="flex items-start gap-3">
                    <RankBadge position={station.position} rated={station.accuracy !== null} />
                    <div className="flex flex-col">
                      <span className="font-medium">
                        {station.name}{" "}
                        {!station.isActive && (
                          <span className="ml-1 rounded border border-line-strong px-1.5 py-0.5 font-mono text-xs text-muted">
                            {t.inactive}
                          </span>
                        )}
                      </span>
                      <span className="text-xs text-muted">
                        {station.meteorologist} · <span className="font-mono text-accent">{station.code}</span>
                      </span>
                    </div>
                  </div>
                </div>

                <div className="flex items-end justify-between gap-4 border-t border-line pt-3">
                  <AccuracyCell station={station} dict={dict} />
                  <div className="text-right font-mono text-xs text-muted">
                    <div className="font-medium text-foreground">
                      {t.votes}: {station.votes}
                    </div>
                    {station.votes > 0 && (
                      <div>
                        {t.votesBreakdown
                          .replace("{positive}", String(station.positiveVotes))
                          .replace("{negative}", String(station.negativeVotes))}
                      </div>
                    )}
                  </div>
                </div>
              </li>
            ))}
          </ol>

          <div className="hidden overflow-x-auto rounded-2xl border border-line bg-panel sm:block">
            <table className="w-full border-collapse text-left text-sm">
              <thead>
                <tr className="border-b border-line text-xs uppercase tracking-wider text-muted">
                  <th scope="col" className="w-12 px-4 py-3 text-center">
                    {t.rank}
                  </th>
                  <th scope="col" className="px-4 py-3">
                    {t.station}
                  </th>
                  <th scope="col" className="px-4 py-3">
                    {t.meteorologist}
                  </th>
                  <th scope="col" className="px-4 py-3">
                    {t.score}
                  </th>
                  <th scope="col" className="px-4 py-3 text-right">
                    {t.votes}
                  </th>
                </tr>
              </thead>
              <tbody className="divide-y divide-line">
                {status.stations.map((station) => (
                  <tr key={station.code} className="transition hover:bg-raised">
                    <td className="px-4 py-3 text-center">
                      <RankBadge position={station.position} rated={station.accuracy !== null} />
                    </td>
                    <td className="px-4 py-3">
                      <div className="flex flex-col">
                        <span className="font-medium">
                          {station.name}
                          {!station.isActive && (
                            <span className="ml-2 rounded border border-line-strong px-1.5 py-0.5 font-mono text-xs font-normal text-muted">
                              {t.inactive}
                            </span>
                          )}
                        </span>
                        <span className="font-mono text-xs text-accent">{station.code}</span>
                      </div>
                    </td>
                    <td className="px-4 py-3 text-muted">{station.meteorologist}</td>
                    <td className="px-4 py-3">
                      <AccuracyCell station={station} dict={dict} />
                    </td>
                    <td className="px-4 py-3 text-right font-mono">
                      <div className="font-medium">{station.votes}</div>
                      {station.votes > 0 && (
                        <div className="text-xs text-muted">
                          {t.votesBreakdown
                            .replace("{positive}", String(station.positiveVotes))
                            .replace("{negative}", String(station.negativeVotes))}
                        </div>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>

          <p className="text-xs text-muted">{t.methodology}</p>
        </>
      )}
    </div>
  );
}
