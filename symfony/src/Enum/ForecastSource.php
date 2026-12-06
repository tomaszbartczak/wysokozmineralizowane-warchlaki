<?php

namespace App\Enum;

/** Kto utworzył wydanie prognozy. */
enum ForecastSource: string
{
    case Generator = 'generator';
    case Admin = 'admin';
    /** Wydanie wczytane z pliku od meteorologa (SCRUM-24). */
    case Import = 'import';

    /** Etykieta do panelu admina. */
    public function label(): string
    {
        return match ($this) {
            self::Generator => 'generator',
            self::Admin => 'ręcznie (admin)',
            self::Import => 'import z pliku',
        };
    }

    /** Wydania z tych źródeł są pracą człowieka — generator (app:forecast:generate --force) ich nie nadpisuje. */
    public function isProtected(): bool
    {
        return $this !== self::Generator;
    }
}
