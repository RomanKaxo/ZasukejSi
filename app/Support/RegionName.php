<?php

namespace App\Support;

/**
 * Jednotný zápis kraje pro zobrazení (audit 1. 12. 2026, M12).
 *
 * Tabulka měst (worldcities) píše „Jihomoravský Kraj“ s velkým K, výpis
 * výsledků „Jihomoravský kraj“. Na webu všude česky správně: malé „kraj“,
 * „Hlavní město Praha“, „Kraj Vysočina“. Hodnota v databázi (podle které se
 * filtruje) se nemění.
 */
class RegionName
{
    private const SPECIAL = [
        'Praha' => 'Hlavní město Praha',
        'Prague' => 'Hlavní město Praha',
        'Vysočina' => 'Kraj Vysočina',
    ];

    public static function display(?string $region): ?string
    {
        if ($region === null || trim($region) === '') {
            return null;
        }

        $region = trim($region);

        return self::SPECIAL[$region] ?? preg_replace('/\s+Kraj$/u', ' kraj', $region);
    }
}
