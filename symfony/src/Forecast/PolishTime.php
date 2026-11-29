<?php

namespace App\Forecast;

/**
 * Wszystkie godziny prognoz są w czasie polskim (Europe/Warsaw), niezależnie od ustawień serwera.
 * W bazie zapisujemy "czas ścienny" (np. 2026-11-29 15:00), więc porównujemy daty jako tekst Y-m-d.
 */
final class PolishTime
{
    public const TIMEZONE = 'Europe/Warsaw';

    public static function zone(): \DateTimeZone
    {
        return new \DateTimeZone(self::TIMEZONE);
    }

    public static function today(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('today', self::zone());
    }

    /** Tworzy datę/godzinę w czasie polskim z tekstu, np. "2026-11-29" lub "2026-11-29 15:00". */
    public static function parse(string $value): \DateTimeImmutable
    {
        return new \DateTimeImmutable($value, self::zone());
    }

    /** Odczytuje "czas ścienny" z bazy jako czas polski (bez przesunięć strefy). */
    public static function fromWallTime(\DateTimeInterface $value): \DateTimeImmutable
    {
        return self::parse($value->format('Y-m-d H:i:s'));
    }
}
