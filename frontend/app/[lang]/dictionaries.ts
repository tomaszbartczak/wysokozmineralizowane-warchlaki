import type { Locale } from "@/i18n-config";
import pl from "./dictionaries/pl.json";

// Polski słownik jest wzorcem: angielski musi mieć dokładnie te same klucze (sprawdza to TypeScript).
export type Dictionary = typeof pl;

const dictionaries: Record<Locale, () => Promise<Dictionary>> = {
  pl: () => import("./dictionaries/pl.json").then((module) => module.default),
  en: () => import("./dictionaries/en.json").then((module) => module.default),
};

export const getDictionary = async (locale: Locale): Promise<Dictionary> => dictionaries[locale]();
