import type { Metadata } from "next";
import { notFound } from "next/navigation";
import Link from "next/link";
import { Geist, Geist_Mono } from "next/font/google";
import { hasLocale, locales } from "@/i18n-config";
import { getDictionary } from "./dictionaries";
import { LanguageSwitcher } from "./LanguageSwitcher";
import "../globals.css";

const geistSans = Geist({
  variable: "--font-geist-sans",
  subsets: ["latin", "latin-ext"],
});

const geistMono = Geist_Mono({
  variable: "--font-geist-mono",
  subsets: ["latin", "latin-ext"],
});

// Strony są budowane z góry dla każdego języka.
export async function generateStaticParams() {
  return locales.map((lang) => ({ lang }));
}

export async function generateMetadata({ params }: LayoutProps<"/[lang]">): Promise<Metadata> {
  const { lang } = await params;
  if (!hasLocale(lang)) return {};
  const dict = await getDictionary(lang);
  return { title: dict.meta.title, description: dict.meta.description };
}

export default async function RootLayout({ children, params }: LayoutProps<"/[lang]">) {
  const { lang } = await params;
  if (!hasLocale(lang)) notFound();
  const dict = await getDictionary(lang);

  return (
    <html lang={lang} className={`${geistSans.variable} ${geistMono.variable} h-full antialiased`}>
      <body className="min-h-full flex flex-col">
        <header className="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 border-b border-black/10 px-4 py-3 dark:border-white/15">
          <Link href={`/${lang}`} className="text-lg font-semibold">
            Pogodynka
          </Link>
          {/* Mobile First: na telefonie menu w drugim wierszu, od sm obok przełącznika języka */}
          <nav className="order-last flex w-full gap-5 text-sm sm:order-none sm:ml-auto sm:w-auto">
            <Link href={`/${lang}`} className="py-2">
              {dict.nav.forecast}
            </Link>
            <Link href={`/${lang}/ranking`} className="py-2">
              {dict.nav.ranking}
            </Link>
          </nav>
          <LanguageSwitcher current={lang} label={dict.nav.language} />
        </header>
        <main className="flex-1 px-4 py-4 sm:py-8">{children}</main>
        <footer className="border-t border-black/10 px-4 py-4 text-xs text-zinc-500 dark:border-white/15">
          {dict.footer.disclaimer}
        </footer>
      </body>
    </html>
  );
}
