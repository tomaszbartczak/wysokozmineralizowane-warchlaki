"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import { LOCALE_COOKIE, locales, type Locale } from "@/i18n-config";

// Przełącznik języka: zachowuje bieżącą podstronę i zapamiętuje wybór w ciasteczku (na rok).
export function LanguageSwitcher({ current, label }: { current: Locale; label: string }) {
  const pathname = usePathname();

  const pathFor = (locale: Locale) => {
    const segments = pathname.split("/");
    segments[1] = locale;
    return segments.join("/") || `/${locale}`;
  };

  const remember = (locale: Locale) => {
    document.cookie = `${LOCALE_COOKIE}=${locale}; path=/; max-age=31536000; samesite=lax`;
  };

  return (
    <nav aria-label={label} className="flex gap-1 font-mono text-sm font-semibold">
      {locales.map((locale) => (
        <Link
          key={locale}
          href={pathFor(locale)}
          onClick={() => remember(locale)}
          aria-current={locale === current ? "true" : undefined}
          className={`rounded-lg border px-3 py-2 uppercase transition ${
            locale === current
              ? "border-accent text-accent"
              : "border-line-strong text-muted hover:text-foreground"
          }`}
        >
          {locale}
        </Link>
      ))}
    </nav>
  );
}
