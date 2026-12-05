<?php

namespace App\Support;

use App\Models\Page;

/**
 * Právní texty z config/legal.php (audit 1. 12. 2026, K3).
 */
class Legal
{
    /**
     * Znění souhlasu: text od provozovatele, jinak beze změny dosavadní
     * překlad (pokyn zadavatele 1. 12. 2026 – vzhled se nemění).
     */
    public static function text(string $key, ?string $locale = null): string
    {
        $texts = (array) config("legal.texts.{$key}", []);
        $locale ??= app()->getLocale();

        $value = $texts[$locale] ?? null;
        if (filled($value)) {
            return (string) $value;
        }

        $fallback = $texts['fallback'] ?? null;

        return $fallback ? (string) __($fallback, [], $locale) : '';
    }

    /** Provozovatel ještě nedodal skutečné znění (hodnota chybí nebo je zástupná). */
    public static function isPlaceholder(string $key): bool
    {
        $texts = (array) config("legal.texts.{$key}", []);

        // Jazyky, které soubor config/legal.php vyplňuje (cs, en).
        foreach (array_diff(array_keys($texts), ['fallback']) as $locale) {
            $value = trim((string) ($texts[$locale] ?? ''));
            if ($value === '' || str_starts_with($value, '[')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Klíče, u kterých provozovatel ještě nedodal znění.
     *
     * @return array<int, string>
     */
    public static function pending(): array
    {
        return array_values(array_filter(
            array_keys((array) config('legal.texts', [])),
            fn (string $key) => self::isPlaceholder($key)
        ));
    }

    /**
     * Zveřejněné stránky podmínek a ochrany údajů, na které souhlas odkazuje.
     *
     * @return array<string, array{label: string, url: string}>
     */
    public static function links(): array
    {
        $links = [];

        if (! config('legal.show_links', false)) {
            return $links;
        }

        foreach ((array) config('legal.pages', []) as $type => $slug) {
            try {
                $page = Page::published()->where('slug', $slug)->first();
            } catch (\Throwable) {
                $page = null;
            }

            if ($page) {
                $links[$type] = [
                    'label' => __('front.legal.'.$type),
                    'url' => url('/'.$page->slug),
                ];
            }
        }

        return $links;
    }
}
