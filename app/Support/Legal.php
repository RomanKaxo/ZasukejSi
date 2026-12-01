<?php

namespace App\Support;

use App\Models\Page;

/**
 * Právní texty z config/legal.php (audit 1. 12. 2026, K3).
 */
class Legal
{
    public static function text(string $key, ?string $locale = null): string
    {
        $texts = config("legal.texts.{$key}", []);
        $locale ??= app()->getLocale();

        return (string) ($texts[$locale] ?? $texts[Locales::source()] ?? reset($texts) ?: '');
    }

    /** Zástupný text, který ještě nenahradilo skutečné znění. */
    public static function isPlaceholder(string $key): bool
    {
        foreach ((array) config("legal.texts.{$key}", []) as $value) {
            if (str_starts_with(trim((string) $value), '[')) {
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
