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
  if (accuracy >= 75) return "bg-emerald-500";
  if (accuracy >= 50) return "bg-amber-500";
  return "bg-rose-500";
};

function RankBadge({ position, rated }: { position: number; rated: boolean }) {
  if (!rated) {
    return <span className="inline-flex h-7 w-7 items-center justify-center text-sm text-zinc-400">—</span>;
  }

  const tone =
    position === 1
      ? "bg-amber-100 text-amber-900 border-amber-300 dark:bg-amber-950/70 dark:text-amber-200 dark:border-amber-700"
      : position === 2
        ? "bg-zinc-200 text-zinc-800 border-zinc-300 dark:bg-zinc-800 dark:text-zinc-200 dark:border-zinc-600"
        : position === 3
          ? "bg-orange-100 text-orange-900 border-orange-300 dark:bg-orange-950/70 dark:text-orange-200 dark:border-orange-700"
          : "border-transparent text-zinc-600 dark:text-zinc-400";

  return (
    <span
      className={`inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full border text-xs font-semibold tabular-nums ${tone}`}
    >
      {position}
    </span>
  );
}

function AccuracyCell({ station, dict }: { station: RankingStation; dict: Dictionary }) {
  if (station.accuracy === null) {
    return <span className="text-xs text-zinc-500">{dict.ranking.unrated}</span>;
  }

  const formatted = `${station.accuracy.toFixed(1).replace(/\.0$/, "")}%`;

  return (
    <div className="flex min-w-28 flex-col gap-1">
      <span className="text-sm font-semibold tabular-nums">{formatted}</span>
      <div className="h-1.5 w-full overflow-hidden rounded-full bg-black/10 dark:bg-white/10" aria-hidden="true">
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
    <div className="mx-auto flex w-full max-w-3xl flex-col gap-6">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div className="inline-flex rounded-xl border border-black/10 p-1 dark:border-white/15" role="group">
          {PERIODS.map((p) => {
            const active = period === p;
            return (
              <button
                key={p}
                type="button"
                onClick={() => handlePeriodChange(p)}
                aria-pressed={active}
                className={`rounded-lg px-3 py-1.5 text-sm font-medium transition ${
                  active
                    ? "bg-foreground text-background"
                    : "text-zinc-600 hover:text-foreground dark:text-zinc-400"
                }`}
              >
                {t.periods[p]}
              </button>
            );
          })}
        </div>

        {status.kind === "ready" && (
          <div className="flex flex-wrap gap-x-4 gap-y-1 text-xs text-zinc-500 tabular-nums">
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
          <p className="text-sm text-zinc-500">{t.loading}</p>
          <div className="flex flex-col gap-2" aria-hidden="true">
            {[0, 1, 2, 3].map((i) => (
              <div key={i} className="h-14 animate-pulse rounded-xl bg-black/[.04] dark:bg-white/[.06]" />
            ))}
          </div>
        </div>
      )}

      {status.kind === "error" && (
        <div
          role="alert"
          className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-200"
        >
          <span>{status.message}</span>
          <button
            type="button"
            onClick={handleRetry}
            className="rounded-lg border border-current px-3 py-1 font-medium hover:opacity-80"
          >
            {t.retry}
          </button>
        </div>
      )}

      {status.kind === "ready" && status.stations.length === 0 && (
        <p className="rounded-xl border border-black/10 px-4 py-6 text-center text-sm text-zinc-500 dark:border-white/15">
          {t.emptyStations}
        </p>
      )}

      {status.kind === "ready" && status.stations.length > 0 && (
        <>
          {!hasAnyVotes && (
            <div className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-black/10 bg-black/[.02] px-4 py-3 text-sm dark:border-white/15 dark:bg-white/[.04]">
              <span className="text-zinc-600 dark:text-zinc-400">{t.noVotesYet}</span>
              <Link href={`/${lang}`} className="font-medium underline underline-offset-4 hover:opacity-80">
                {t.rateFirst} →
              </Link>
            </div>
          )}

          <ol className="flex flex-col gap-3 sm:hidden">
            {status.stations.map((station) => (
              <li
                key={station.code}
                className="flex flex-col gap-3 rounded-2xl border border-black/10 p-4 dark:border-white/15"
              >
                <div className="flex items-start justify-between gap-3">
                  <div className="flex items-start gap-3">
                    <RankBadge position={station.position} rated={station.accuracy !== null} />
                    <div className="flex flex-col">
                      <span className="font-medium">
                        {station.name}{" "}
                        {!station.isActive && (
                          <span className="ml-1 rounded bg-black/5 px-1.5 py-0.5 text-xs text-zinc-500 dark:bg-white/10">
                            {t.inactive}
                          </span>
                        )}
                      </span>
                      <span className="text-xs text-zinc-500">
                        {station.meteorologist} · <span className="font-mono">{station.code}</span>
                      </span>
                    </div>
                  </div>
                </div>

                <div className="flex items-end justify-between gap-4 border-t border-black/5 pt-3 dark:border-white/10">
                  <AccuracyCell station={station} dict={dict} />
                  <div className="text-right text-xs text-zinc-500 tabular-nums">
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

          <div className="hidden overflow-x-auto rounded-2xl border border-black/10 sm:block dark:border-white/15">
            <table className="w-full border-collapse text-left text-sm">
              <thead>
                <tr className="border-b border-black/10 bg-black/[.02] text-xs uppercase tracking-wide text-zinc-500 dark:border-white/15 dark:bg-white/[.03]">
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
              <tbody className="divide-y divide-black/10 dark:divide-white/15">
                {status.stations.map((station) => (
                  <tr key={station.code} className="hover:bg-black/[.015] dark:hover:bg-white/[.02]">
                    <td className="px-4 py-3 text-center">
                      <RankBadge position={station.position} rated={station.accuracy !== null} />
                    </td>
                    <td className="px-4 py-3">
                      <div className="flex flex-col">
                        <span className="font-medium">
                          {station.name}
                          {!station.isActive && (
                            <span className="ml-2 rounded bg-black/5 px-1.5 py-0.5 text-xs font-normal text-zinc-500 dark:bg-white/10">
                              {t.inactive}
                            </span>
                          )}
                        </span>
                        <span className="font-mono text-xs text-zinc-500">{station.code}</span>
                      </div>
                    </td>
                    <td className="px-4 py-3 text-zinc-700 dark:text-zinc-300">{station.meteorologist}</td>
                    <td className="px-4 py-3">
                      <AccuracyCell station={station} dict={dict} />
                    </td>
                    <td className="px-4 py-3 text-right tabular-nums">
                      <div className="font-medium">{station.votes}</div>
                      {station.votes > 0 && (
                        <div className="text-xs text-zinc-500">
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

          <p className="text-xs text-zinc-500">{t.methodology}</p>
        </>
      )}
    </div>
  );
}
