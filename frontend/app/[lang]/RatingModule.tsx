"use client";

import { useState } from "react";
import Link from "next/link";
import type { Locale } from "@/i18n-config";
import { ApiError, submitVote, type VoteStatus } from "./api";
import type { Dictionary } from "./dictionaries";
import { WeatherIcon } from "./WeatherIcon";

// Przyciski oceny w kolorystyce strony: bursztynowa ramka, a wybrana odpowiedź wypełniona.
const voteButtonClass = (selected: boolean) =>
  `flex items-center justify-center gap-2 rounded-xl border px-4 py-3 font-mono text-sm font-semibold transition ${
    selected
      ? "border-accent bg-accent text-background"
      : "border-accent text-accent hover:bg-raised disabled:opacity-40 disabled:hover:bg-transparent"
  }`;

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
      className="flex flex-col gap-3 rounded-2xl border border-accent bg-panel p-5"
      aria-labelledby="rating-heading"
    >
      {voteStatus?.ratedDate && (
        <p className="font-mono text-xs font-semibold uppercase tracking-wider text-accent">
          {t.forDate.replace("{date}", formatDate(voteStatus.ratedDate, lang))}
        </p>
      )}
      <h3 id="rating-heading" className="text-lg font-semibold leading-snug">
        {t.question}
      </h3>

      {yesterday && (
        <p className="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-muted">
          <span>{t.yesterdayPredicted}</span>
          <span className="inline-flex items-center gap-1.5 text-foreground">
            <WeatherIcon condition={yesterday.condition} size={20} className="text-data" />
            <span>{dict.conditions[yesterday.condition]}</span>
            <span className="font-mono">
              {Math.round(yesterday.temperatureMin)}° / {Math.round(yesterday.temperatureMax)}°
            </span>
          </span>
        </p>
      )}

      <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
        <button
          type="button"
          onClick={() => handleVote(true)}
          disabled={disabled}
          aria-pressed={userVote === true}
          aria-busy={submitting === true}
          className={voteButtonClass(userVote === true)}
        >
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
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
          className={voteButtonClass(userVote === false)}
        >
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
            <path d="M17 14V2" />
            <path d="M9 18.12 10 14H4.17a2 2 0 0 1-1.92-2.56l2.33-8A2 2 0 0 1 6.5 2H20a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2h-2.76a2 2 0 0 0-1.79 1.11L12 22a3.13 3.13 0 0 1-3-3.88Z" />
          </svg>
          <span>{submitting === false ? t.submitting : t.no}</span>
        </button>
      </div>

      {(justVoted || voted) && (
        <div role="status" className="flex flex-wrap items-center justify-between gap-2 text-sm">
          <span className={justVoted ? "text-accent-soft" : "text-muted"}>{justVoted ? t.thanks : t.alreadyVoted}</span>
          <Link href={`/${lang}/ranking`} className="font-mono text-accent underline-offset-4 hover:underline">
            {t.seeRanking} →
          </Link>
        </div>
      )}

      {!voted && ipBlocked && (
        <p role="status" className="text-sm text-accent-soft">
          {t.ipLimitReached}
        </p>
      )}

      {error && (
        <p role="alert" className="rounded-lg border border-accent px-3 py-2 text-sm text-accent-soft">
          {error}
        </p>
      )}

      {summary && summary.total > 0 && accuracy !== null && (
        <div className="flex flex-col gap-1.5 pt-1">
          <p className="font-mono text-xs text-muted">
            {t.summary
              .replace("{positive}", String(summary.positive))
              .replace("{negative}", String(summary.negative))
              .replace("{accuracy}", String(accuracy))}
          </p>
          <div className="h-1.5 w-full overflow-hidden rounded-full bg-line" aria-hidden="true">
            <div className="h-full rounded-full bg-accent transition-all" style={{ width: `${accuracy}%` }} />
          </div>
        </div>
      )}
    </div>
  );
}
