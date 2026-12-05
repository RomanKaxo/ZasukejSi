<?php

namespace App\Services\Scraping;

use RuntimeException;

/**
 * Hlavní vypínač scraperu (config/scraper.php, audit v5 R20).
 * Všechny cesty, které stahují nebo přebírají cizí profily, se ho ptají tady.
 */
final class ScraperGate
{
    public const MESSAGE = 'Scraper je vypnutý (SCRAPER_ENABLED=false). Přebírání profilů z cizích webů vyžaduje právní posouzení a souhlas dotčených osob.';

    public static function open(): bool
    {
        return (bool) config('scraper.enabled', false);
    }

    public static function assertOpen(): void
    {
        if (! self::open()) {
            throw new RuntimeException(self::MESSAGE);
        }
    }
}
