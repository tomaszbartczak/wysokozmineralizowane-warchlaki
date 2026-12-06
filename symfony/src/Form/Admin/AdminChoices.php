<?php

namespace App\Form\Admin;

/** Stałe używane przez formularze panelu admina. */
final class AdminChoices
{
    /** Województwa w takiej postaci, w jakiej są w data/towns.csv (małe litery). */
    public const VOIVODESHIPS = [
        'dolnośląskie', 'kujawsko-pomorskie', 'lubelskie', 'lubuskie', 'łódzkie', 'małopolskie',
        'mazowieckie', 'opolskie', 'podkarpackie', 'podlaskie', 'pomorskie', 'śląskie',
        'świętokrzyskie', 'warmińsko-mazurskie', 'wielkopolskie', 'zachodniopomorskie',
    ];

    /** Przybliżony prostokąt Polski — ten sam co w app:stations:seed; chroni przed literówką we współrzędnych. */
    public const MIN_LATITUDE = 49.0;
    public const MAX_LATITUDE = 54.9;
    public const MIN_LONGITUDE = 14.1;
    public const MAX_LONGITUDE = 24.2;

    /** @return array<string, string> etykieta => wartość, do ChoiceType */
    public static function voivodeshipChoices(): array
    {
        return array_combine(self::VOIVODESHIPS, self::VOIVODESHIPS);
    }
}
