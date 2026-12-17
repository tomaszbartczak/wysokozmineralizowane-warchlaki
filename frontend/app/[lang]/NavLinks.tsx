"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import type { Locale } from "@/i18n-config";

// Menu w nagłówku z podświetleniem bieżącej strony.
export function NavLinks({ lang, forecast, ranking }: { lang: Locale; forecast: string; ranking: string }) {
  const pathname = usePathname();
  const links = [
    { href: `/${lang}`, label: forecast, active: pathname === `/${lang}` },
    { href: `/${lang}/ranking`, label: ranking, active: pathname.startsWith(`/${lang}/ranking`) },
  ];

  return (
    <nav className="order-last flex w-full gap-1 font-mono text-sm sm:order-none sm:ml-auto sm:w-auto">
      {links.map((link) => (
        <Link
          key={link.href}
          href={link.href}
          aria-current={link.active ? "page" : undefined}
          className={`rounded-lg px-3 py-2.5 transition ${
            link.active ? "bg-raised text-accent" : "text-muted hover:text-foreground"
          }`}
        >
          /{link.label.toLowerCase().replace(/ /g, "-")}
        </Link>
      ))}
    </nav>
  );
}
