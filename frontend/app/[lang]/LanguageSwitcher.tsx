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
    <nav aria-label={label} className="flex gap-1 text-sm">
      {locales.map((locale) => (
        <Link
          key={locale}
          href={pathFor(locale)}
          onClick={() => remember(locale)}
          aria-current={locale === current ? "true" : undefined}
          className={`rounded px-2 py-1 uppercase ${
            locale === current ? "bg-foreground text-background" : "hover:bg-black/5 dark:hover:bg-white/10"
          }`}
        >
          {locale}
        </Link>
      ))}
    </nav>
  );
}
