<?php

namespace App\Enum;

use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/** Rodzaj miejscowości wg PRNG — miasta są wyżej w podpowiedziach wyszukiwarki. */
enum TownType: string implements TranslatableInterface
{
    case City = 'city';
    case Village = 'village';

    public function label(): string
    {
        return self::City === $this ? 'miasto' : 'wieś';
    }

    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        return $this->label();
    }
}
