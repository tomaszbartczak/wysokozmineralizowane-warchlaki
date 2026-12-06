import { notFound } from "next/navigation";
import { hasLocale } from "@/i18n-config";
import { getDictionary } from "../dictionaries";

// Ranking meteostacji — szkielet; dane z API zostaną podłączone w kolejnym etapie.
export default async function RankingPage({ params }: PageProps<"/[lang]/ranking">) {
  const { lang } = await params;
  if (!hasLocale(lang)) notFound();
  const dict = await getDictionary(lang);

  return (
    <div className="mx-auto flex w-full max-w-xl flex-col gap-2">
      <h1 className="text-2xl font-semibold">{dict.ranking.heading}</h1>
      <p className="text-zinc-600 dark:text-zinc-400">{dict.ranking.intro}</p>
    </div>
  );
}
