import type { Metadata } from "next";
import { notFound } from "next/navigation";
import Link from "next/link";
import { IBM_Plex_Mono, IBM_Plex_Sans } from "next/font/google";
import { hasLocale, locales } from "@/i18n-config";
import { getDictionary } from "./dictionaries";
import { LanguageSwitcher } from "./LanguageSwitcher";
import { NavLinks } from "./NavLinks";
import "../globals.css";

// Motyw „Nocny radar”: IBM Plex Sans do tekstu, IBM Plex Mono do liczb i etykiet.
const plexSans = IBM_Plex_Sans({
  variable: "--font-plex-sans",
  weight: ["400", "500", "600"],
  subsets: ["latin", "latin-ext"],
});

const plexMono = IBM_Plex_Mono({
  variable: "--font-plex-mono",
  weight: ["400", "500", "600"],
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
    <html lang={lang} className={`${plexSans.variable} ${plexMono.variable} h-full antialiased`}>
      <body className="flex min-h-full flex-col">
        <header className="border-b border-line">
          {/* Mobile First: na telefonie menu w drugim wierszu, od sm obok przełącznika języka */}
          <div className="mx-auto flex w-full max-w-6xl flex-wrap items-center justify-between gap-x-6 gap-y-2 px-4 py-3 sm:px-8">
            <Link href={`/${lang}`} className="flex items-center gap-2.5 py-1">
              <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" className="text-accent" aria-hidden="true">
                <circle cx="12" cy="12" r="9" />
                <circle cx="12" cy="12" r="5" />
                <path d="M12 12l6-6" />
              </svg>
              <span className="font-mono text-lg font-semibold tracking-wider">POGODYNKA</span>
            </Link>
            <NavLinks lang={lang} forecast={dict.nav.forecast} ranking={dict.nav.ranking} />
            <LanguageSwitcher current={lang} label={dict.nav.language} />
          </div>
        </header>
        <main className="mx-auto w-full max-w-6xl flex-1 px-4 py-6 sm:px-8 sm:py-8">{children}</main>
        <footer className="border-t border-line">
          <p className="mx-auto max-w-6xl px-4 py-5 font-mono text-xs text-muted sm:px-8">// {dict.footer.disclaimer}</p>
        </footer>
      </body>
    </html>
  );
}
