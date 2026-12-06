// Obsługiwane języki interfejsu. Pierwszy język to domyślny (SRS, rozdz. 7: podstawowym językiem jest polski).
export const locales = ["pl", "en"] as const;
export type Locale = (typeof locales)[number];
export const defaultLocale: Locale = "pl";

// Ciasteczko zapamiętujące język wybrany przełącznikiem.
export const LOCALE_COOKIE = "NEXT_LOCALE";

export const hasLocale = (value: string | undefined): value is Locale =>
  locales.includes(value as Locale);
