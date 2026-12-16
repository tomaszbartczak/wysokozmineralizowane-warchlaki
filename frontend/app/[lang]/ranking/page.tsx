import { notFound } from "next/navigation";
import { hasLocale } from "@/i18n-config";
import { getDictionary } from "../dictionaries";
import { RankingView } from "./RankingView";

export default async function RankingPage({ params }: PageProps<"/[lang]/ranking">) {
  const { lang } = await params;
  if (!hasLocale(lang)) notFound();
  const dict = await getDictionary(lang);

  return (
    <div className="flex flex-col gap-6">
      <div className="mx-auto flex w-full max-w-3xl flex-col gap-2">
        <h1 className="text-2xl font-semibold">{dict.ranking.heading}</h1>
        <p className="text-zinc-600 dark:text-zinc-400">{dict.ranking.intro}</p>
      </div>
      <RankingView dict={dict} lang={lang} />
    </div>
  );
}
