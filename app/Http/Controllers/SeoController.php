<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Profile;
use App\Support\Locales;
use App\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

/**
 * sitemap.xml a robots.txt (audit 1. 12. 2026, Z4).
 *
 * robots.txt odkazoval na sitemap.xml, která vracela 404. Obojí se teď
 * generuje pro doménu, na které návštěvník (robot) je.
 */
class SeoController extends Controller
{
    public function robots(Request $request): Response
    {
        $lines = ['User-agent: *'];

        if (app()->environment('staging') || config('seo.noindex', false)) {
            $lines[] = 'Disallow: /';
        } else {
            foreach (['/account', '/messages', '/notifications', '/api/', '/login', '/register', '/forgot-password', '/reset-password', '/email/', '/admin', '/livewire/'] as $path) {
                $lines[] = 'Disallow: '.$path;
            }
            $lines[] = '';
            $lines[] = 'Sitemap: '.$request->getSchemeAndHttpHost().'/sitemap.xml';
        }

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(Request $request): Response
    {
        $host = $request->getSchemeAndHttpHost();

        $xml = Cache::remember('sitemap:'.$host.':'.implode(',', Locales::codes()), now()->addHour(), function () use ($request) {
            $paths = ['/', '/countries'];

            foreach (Page::published()->orderBy('id')->pluck('slug') as $slug) {
                $paths[] = '/'.ltrim((string) $slug, '/');
            }

            $profiles = Profile::query()->public()->approved()
                ->orderBy('id')->limit(10000)->get(['id', 'updated_at']);

            $entries = [];
            foreach ($paths as $path) {
                $entries[] = ['path' => $path, 'lastmod' => null];
            }
            foreach ($profiles as $profile) {
                $entries[] = [
                    'path' => route('profiles.show', $profile->id, false),
                    'lastmod' => $profile->updated_at?->toAtomString(),
                ];
            }

            $out = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
            $out .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">'."\n";

            foreach ($entries as $entry) {
                $fake = Request::create($request->getSchemeAndHttpHost().$entry['path']);
                $alternates = Seo::alternates($fake);
                $loc = Seo::localizedUrl(Locales::forHost($request->getHost()) ?? Locales::source(), $fake);

                $out .= "  <url>\n    <loc>".e($loc)."</loc>\n";
                if ($entry['lastmod']) {
                    $out .= '    <lastmod>'.e($entry['lastmod'])."</lastmod>\n";
                }
                foreach ($alternates as $hreflang => $href) {
                    $out .= '    <xhtml:link rel="alternate" hreflang="'.e($hreflang).'" href="'.e($href).'"/>'."\n";
                }
                $out .= "  </url>\n";
            }

            return $out.'</urlset>'."\n";
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
