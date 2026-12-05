<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Kanonické a jazykové adresy pro SEO (audit 1. 12. 2026, Z4).
 *
 * Jazyk se volí doménou (config locales.domains) nebo parametrem ?locale=.
 * Na produkčních doménách vede jazyková verze na „svou“ doménu, jinde
 * (test, lokálně) na tutéž adresu s parametrem ?locale=.
 */
class Seo
{
    /** Query parametry, které tvoří jinou stránku obsahu. */
    private const CANONICAL_QUERY = ['page', 'region', 'city', 'country'];

    /** Routy, které vyhledávače indexovat nemají. */
    private const NOINDEX_ROUTES = [
        'account.*', 'messages.*', 'notifications.*', 'login', 'register',
        'password.*', 'verification.*', 'preview.*',
    ];

    public static function brand(?string $locale = null): string
    {
        return __('front.seo.brand', [], $locale ?? app()->getLocale());
    }

    public static function noindex(Request $request): bool
    {
        return $request->routeIs(...self::NOINDEX_ROUTES)
            || app()->environment('staging')
            || (bool) config('seo.noindex', false);
    }

    /** Adresa stránky v daném jazyce. */
    public static function localizedUrl(string $locale, ?Request $request = null): string
    {
        $request ??= request();

        $query = array_intersect_key($request->query(), array_flip(self::CANONICAL_QUERY));
        $path = '/'.ltrim($request->path(), '/');
        $path = $path === '//' ? '/' : $path;

        $targetHost = Locales::hostFor($locale);
        $onProductionDomain = Locales::forHost($request->getHost()) !== null;

        if ($targetHost && $onProductionDomain) {
            $base = $request->getScheme().'://'.$targetHost;
        } else {
            $base = rtrim($request->getSchemeAndHttpHost(), '/');
            if (! ($onProductionDomain && Locales::forHost($request->getHost()) === $locale)) {
                $query['locale'] = $locale;
            }
        }

        ksort($query);

        return $base.($path === '/' ? '/' : $path).($query ? '?'.http_build_query($query) : '');
    }

    public static function canonical(?Request $request = null): string
    {
        return self::localizedUrl(app()->getLocale(), $request);
    }

    /**
     * hreflang alternativy pro zapnuté jazyky.
     *
     * @return array<string, string>
     */
    public static function alternates(?Request $request = null): array
    {
        $links = [];
        foreach (Locales::all() as $locale => $meta) {
            // Neúplný překlad (audit => false, dnes ruština) se vyhledávačům
            // jako jazyková verze nenabízí, i když ho přepínač ukazuje.
            if (! ($meta['audit'] ?? true)) {
                continue;
            }
            $links[$locale] = self::localizedUrl($locale, $request);
        }
        $links['x-default'] = self::localizedUrl(Locales::source(), $request);

        return $links;
    }

    public static function ogLocale(?string $locale = null): string
    {
        return match ($locale ?? app()->getLocale()) {
            'cs' => 'cs_CZ',
            'en' => 'en_GB',
            'ru' => 'ru_RU',
            default => 'en_GB',
        };
    }

    /** Text pro meta description: bez HTML, zkrácený na ~160 znaků. */
    public static function excerpt(?string $text, int $limit = 160): ?string
    {
        $text = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $text)) ?? '');

        return $text === '' ? null : Str::limit($text, $limit, '…');
    }
}
