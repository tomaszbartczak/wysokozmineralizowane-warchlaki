import type { WeatherCondition } from "./api";

// Ikony stanów pogody (linie SVG w kolorze tekstu — kolor ustawia rodzic przez text-*).
const CLOUD_HIGH = "M7 14h10a4 4 0 0 0 .5-7.97A6 6 0 0 0 6.1 7.5 3.5 3.5 0 0 0 7 14z";
const PATHS: Record<WeatherCondition, string> = {
  clear:
    "M12 8a4 4 0 1 0 0 8a4 4 0 1 0 0-8zM12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4",
  partly_cloudy:
    "M8 2.5V4M2.5 8H4M4.1 4.1l1 1M11.9 4.1l-1 1M10.6 9.4A3 3 0 1 0 5.6 10.9M9 20h8a3.5 3.5 0 0 0 .4-6.97A5 5 0 0 0 8 13.8 3 3 0 0 0 9 20z",
  cloudy: "M7 18h10a4 4 0 0 0 .5-7.97A6 6 0 0 0 6.1 11.5 3.5 3.5 0 0 0 7 18z",
  rain: `${CLOUD_HIGH}M8 17l-1 3M12 17l-1 3M16 17l-1 3`,
  snow: `${CLOUD_HIGH}M8 18h.01M12 20h.01M16 18h.01M10 22h.01M14 22h.01`,
  sleet: `${CLOUD_HIGH}M8 17l-1 3M12 18h.01M16 17l-1 3M12 22h.01`,
  storm: `${CLOUD_HIGH}M13 15l-3 4h4l-3 4`,
  fog: "M7 12h10a4 4 0 0 0 .5-7.97A6 6 0 0 0 6.1 5.5 3.5 3.5 0 0 0 7 12zM4 16h16M6 20h12",
};

type Props = {
  condition: WeatherCondition;
  size?: number;
  /** Tekst dla czytników ekranu; bez niego ikona jest dekoracją. */
  label?: string;
  className?: string;
};

export function WeatherIcon({ condition, size = 26, label, className = "" }: Props) {
  return (
    <svg
      width={size}
      height={size}
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth="1.7"
      strokeLinecap="round"
      strokeLinejoin="round"
      className={`shrink-0 ${className}`}
      {...(label ? { role: "img", "aria-label": label } : { "aria-hidden": true })}
    >
      <path d={PATHS[condition]} />
    </svg>
  );
}
