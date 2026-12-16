"use client";

import { useState } from "react";
import Link from "next/link";
import type { Locale } from "@/i18n-config";
import { ApiError, submitVote, type VoteStatus, type WeatherCondition } from "./api";
import type { Dictionary } from "./dictionaries";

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

const formatDate = (date: string, lang: Locale) =>
  new Intl.DateTimeFormat(lang, { day: "numeric", month: "long", timeZone: "UTC" }).format(
    new Date(`${date}T12:00:00Z`),
  );

type Props = {
  townId: number;
  initialStatus: VoteStatus | null;
  dict: Dictionary;
  lang: Locale;
};

export function RatingModule({ townId, initialStatus, dict, lang }: Props) {
  const [voteStatus, setVoteStatus] = useState<VoteStatus | null>(initialStatus);
  const [submitting, setSubmitting] = useState<boolean | null>(null);
  const [justVoted, setJustVoted] = useState(false);
  const [alreadyVotedError, setAlreadyVotedError] = useState(false);
  const [ipBlocked, setIpBlocked] = useState(initialStatus?.ipLimitReached ?? false);
  const [error, setError] = useState<string | null>(null);

  const t = dict.rating;
  const voted = (voteStatus?.voted ?? false) || alreadyVotedError;
  const userVote = voteStatus?.userVote ?? null;
  const disabled = submitting !== null || voted || ipBlocked;

  const handleVote = (isPositive: boolean) => {
    if (disabled) return;
    setSubmitting(isPositive);
    setError(null);

    submitVote(townId, isPositive)
      .then((updated) => {
        setVoteStatus(updated);
        setJustVoted(true);
      })
      .catch((err) => {
        if (err instanceof ApiError) {
          if (err.code === "already_voted") {
            setAlreadyVotedError(true);
            return;
          }
          if (err.code === "ip_limit_reached") {
            setIpBlocked(true);
            return;
          }
          if (err.code === "no_stations") {
            setError(t.noStations);
            return;
          }
          if (err.code === "town_not_found") {
            setError(dict.errors.town_not_found);
            return;
          }
          if (err.code === "network") {
            setError(dict.errors.network);
            return;
          }
        }
        setError(dict.errors.generic);
      })
      .finally(() => {
        setSubmitting(null);
      });
  };

  const summary = voteStatus?.summary;
  const accuracy =
    summary && summary.total > 0 ? Math.round((summary.positive / summary.total) * 100) : null;
  const yesterday = voteStatus?.yesterdayForecast ?? null;

  return (
    <div
      className="flex flex-col gap-3 rounded-2xl border border-black/10 p-4 sm:p-5 dark:border-white/15"
      aria-labelledby="rating-heading"
    >
      <div className="flex flex-wrap items-baseline justify-between gap-2">
        <h3 id="rating-heading" className="font-semibold">
          {t.question}
        </h3>
        {voteStatus?.ratedDate && (
          <span className="text-xs text-zinc-500">
            {t.forDate.replace("{date}", formatDate(voteStatus.ratedDate, lang))}
          </span>
        )}
      </div>

      {yesterday && (
        <p className="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-zinc-600 dark:text-zinc-400">
          <span>{t.yesterdayPredicted}</span>
          <span className="inline-flex items-center gap-1 font-medium text-foreground">
            <span aria-hidden="true">{ICONS[yesterday.condition]}</span>
            <span>{dict.conditions[yesterday.condition]}</span>
            <span className="tabular-nums">
              ({Math.round(yesterday.temperatureMin)}°C / {Math.round(yesterday.temperatureMax)}°C)
            </span>
          </span>
        </p>
      )}

      <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
        <button
          type="button"
          onClick={() => handleVote(true)}
          disabled={disabled}
          aria-pressed={userVote === true}
          aria-busy={submitting === true}
          className={`flex items-center justify-center gap-2 rounded-xl border px-4 py-3 text-sm font-medium transition ${
            userVote === true
              ? "border-emerald-600 bg-emerald-50 text-emerald-900 dark:border-emerald-400 dark:bg-emerald-950/60 dark:text-emerald-200"
              : "border-black/15 hover:bg-emerald-50/70 hover:border-emerald-500/60 disabled:opacity-50 disabled:hover:bg-transparent dark:border-white/20 dark:hover:bg-emerald-950/30"
          }`}
        >
          <svg
            width="18"
            height="18"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="2"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
          >
            <path d="M7 10v12" />
            <path d="M15 5.88 14 10h5.83a2 2 0 0 1 1.92 2.56l-2.33 8A2 2 0 0 1 17.5 22H4a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2h2.76a2 2 0 0 0 1.79-1.11L12 2a3.13 3.13 0 0 1 3 3.88Z" />
          </svg>
          <span>{submitting === true ? t.submitting : t.yes}</span>
        </button>

        <button
          type="button"
          onClick={() => handleVote(false)}
          disabled={disabled}
          aria-pressed={userVote === false}
          aria-busy={submitting === false}
          className={`flex items-center justify-center gap-2 rounded-xl border px-4 py-3 text-sm font-medium transition ${
            userVote === false
              ? "border-rose-600 bg-rose-50 text-rose-900 dark:border-rose-400 dark:bg-rose-950/60 dark:text-rose-200"
              : "border-black/15 hover:bg-rose-50/70 hover:border-rose-500/60 disabled:opacity-50 disabled:hover:bg-transparent dark:border-white/20 dark:hover:bg-rose-950/30"
          }`}
        >
          <svg
            width="18"
            height="18"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="2"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
          >
            <path d="M17 14V2" />
            <path d="M9 18.12 10 14H4.17a2 2 0 0 1-1.92-2.56l2.33-8A2 2 0 0 1 6.5 2H20a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2h-2.76a2 2 0 0 0-1.79 1.11L12 22a3.13 3.13 0 0 1-3-3.88Z" />
          </svg>
          <span>{submitting === false ? t.submitting : t.no}</span>
        </button>
      </div>

      {justVoted && (
        <div
          role="status"
          className="flex flex-wrap items-center justify-between gap-2 text-sm text-emerald-700 dark:text-emerald-300"
        >
          <span>{t.thanks}</span>
          <Link href={`/${lang}/ranking`} className="underline underline-offset-4 hover:opacity-80">
            {t.seeRanking} →
          </Link>
        </div>
      )}

      {!justVoted && voted && (
        <div
          role="status"
          className="flex flex-wrap items-center justify-between gap-2 text-sm text-zinc-600 dark:text-zinc-400"
        >
          <span>{t.alreadyVoted}</span>
          <Link href={`/${lang}/ranking`} className="underline underline-offset-4 hover:opacity-80">
            {t.seeRanking} →
          </Link>
        </div>
      )}

      {!voted && ipBlocked && (
        <p role="status" className="text-sm text-amber-700 dark:text-amber-300">
          {t.ipLimitReached}
        </p>
      )}

      {error && (
        <p
          role="alert"
          className="rounded-lg border border-red-300 bg-red-50 px-3 py-2 text-sm text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-200"
        >
          {error}
        </p>
      )}

      {summary && summary.total > 0 && accuracy !== null && (
        <div className="flex flex-col gap-1.5 pt-1">
          <p className="text-xs text-zinc-500 tabular-nums">
            {t.summary
              .replace("{positive}", String(summary.positive))
              .replace("{negative}", String(summary.negative))
              .replace("{accuracy}", String(accuracy))}
          </p>
          <div className="h-1.5 w-full overflow-hidden rounded-full bg-black/10 dark:bg-white/10" aria-hidden="true">
            <div
              className="h-full rounded-full bg-emerald-500 transition-all"
              style={{ width: `${accuracy}%` }}
            />
          </div>
        </div>
      )}
    </div>
  );
}
