import { NextResponse } from "next/server";
import type { NextRequest } from "next/server";
import { defaultLocale, hasLocale, LOCALE_COOKIE, locales, type Locale } from "./i18n-config";

/**
 * Każdy adres ma prefiks języka (/pl/..., /en/...). Adres bez prefiksu przekierowujemy:
 * 1) na język zapamiętany w ciasteczku (wybrany przełącznikiem),
 * 2) w przeciwnym razie na język przeglądarki (nagłówek Accept-Language),
 * 3) w ostateczności na polski.
 */
function detectLocale(request: NextRequest): Locale {
  const fromCookie = request.cookies.get(LOCALE_COOKIE)?.value;
  if (hasLocale(fromCookie)) return fromCookie;

  const accepted = request.headers.get("accept-language") ?? "";
  for (const part of accepted.split(",")) {
    const code = part.split(";")[0].trim().toLowerCase().split("-")[0];
    if (hasLocale(code)) return code;
  }

  return defaultLocale;
}

export function proxy(request: NextRequest) {
  const { pathname } = request.nextUrl;
  const hasPrefix = locales.some(
    (locale) => pathname === `/${locale}` || pathname.startsWith(`/${locale}/`),
  );
  if (hasPrefix) return;

  request.nextUrl.pathname = `/${detectLocale(request)}${pathname === "/" ? "" : pathname}`;
  return NextResponse.redirect(request.nextUrl);
}

export const config = {
  // Pomijamy pliki wewnętrzne Next.js, API i pliki statyczne (np. favicon.ico).
  matcher: ["/((?!_next|api|.*\\..*).*)"],
};
