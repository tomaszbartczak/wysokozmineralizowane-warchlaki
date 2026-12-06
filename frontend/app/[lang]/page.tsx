import { notFound } from "next/navigation";
import { hasLocale } from "@/i18n-config";
import { getDictionary } from "./dictionaries";
import { WeatherApp } from "./WeatherApp";

// Strona główna: nagłówek z opisem + wyszukiwarka i prognoza (komponent kliencki WeatherApp).
export default async function Home({ params }: PageProps<"/[lang]">) {
  const { lang } = await params;
  if (!hasLocale(lang)) notFound();
  const dict = await getDictionary(lang);

  return (
    <div className="flex flex-col gap-6">
      <div className="mx-auto flex w-full max-w-3xl flex-col gap-2">
        <h1 className="text-2xl font-semibold">{dict.home.heading}</h1>
        <p className="text-zinc-600 dark:text-zinc-400">{dict.home.intro}</p>
      </div>
      <WeatherApp dict={dict} lang={lang} />
    </div>
  );
}
