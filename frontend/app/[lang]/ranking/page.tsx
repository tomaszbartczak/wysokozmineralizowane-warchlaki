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
      <div className="flex flex-col gap-2">
        <h1 className="text-2xl font-semibold sm:text-3xl">{dict.ranking.heading}</h1>
        <p className="max-w-3xl text-muted">{dict.ranking.intro}</p>
      </div>
      <RankingView dict={dict} lang={lang} />
    </div>
  );
}
