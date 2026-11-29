import { notFound } from "next/navigation";
import { hasLocale } from "@/i18n-config";
import { getDictionary } from "./dictionaries";

// Strona główna — na razie tylko szkielet z tłumaczeniami.
// Wyszukiwarka (POG-1) i lokalizacja (POG-2) zostaną podłączone do API w kolejnym etapie.
export default async function Home({ params }: PageProps<"/[lang]">) {
  const { lang } = await params;
  if (!hasLocale(lang)) notFound();
  const dict = await getDictionary(lang);

  return (
    <div className="mx-auto flex w-full max-w-xl flex-col gap-6">
      <div className="flex flex-col gap-2">
        <h1 className="text-2xl font-semibold">{dict.home.heading}</h1>
        <p className="text-zinc-600 dark:text-zinc-400">{dict.home.intro}</p>
      </div>

      <form className="flex flex-col gap-3" role="search">
        <label htmlFor="town" className="text-sm font-medium">
          {dict.search.label}
        </label>
        <input
          id="town"
          type="search"
          placeholder={dict.search.placeholder}
          disabled
          className="rounded-lg border border-black/15 px-4 py-3 dark:border-white/20"
        />
        <button
          type="button"
          disabled
          className="rounded-lg border border-black/15 px-4 py-3 text-sm dark:border-white/20"
        >
          {dict.search.useLocation}
        </button>
      </form>

      <p className="text-sm text-zinc-500">{dict.home.comingSoon}</p>
    </div>
  );
}
