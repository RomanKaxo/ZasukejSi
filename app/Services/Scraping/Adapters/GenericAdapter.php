<?php

namespace App\Services\Scraping\Adapters;

use App\Models\ScrapeFieldMap;
use App\Models\ScrapeSource;
use App\Services\Scraping\Contracts\SourceAdapter;
use App\Services\Scraping\FieldExtractor;
use App\Services\Scraping\StructuredData;
use Illuminate\Support\Str;

/**
 * Covers the common shape: a listing page with links to details, paged through
 * a query parameter. Everything it needs comes from the source's settings, so
 * adding a site of this shape takes no code.
 */
class GenericAdapter implements SourceAdapter
{
    public function __construct(protected readonly FieldExtractor $extractor = new FieldExtractor) {}

    public function listingUrl(ScrapeSource $source, int $page): string
    {
        // A run can point at one listing URL without editing the source, which
        // is what the "download from this address" action in the admin uses.
        $override = $source->setting('listing_url_override');

        $base = is_string($override) && $override !== ''
            ? $override
            : rtrim($source->base_url, '/').'/'.ltrim((string) $source->setting('listing_path'), '/');

        $base = rtrim($base, '/');

        if ($page <= 1) {
            return $base.'/';
        }

        $param = (string) $source->setting('pagination_param');

        // A path-style pattern wins when configured, e.g. "/page/{page}/".
        $pattern = $source->setting('pagination_pattern');

        if (is_string($pattern) && $pattern !== '') {
            return $base.str_replace('{page}', (string) $page, $pattern);
        }

        return $base.'/?'.$param.'='.$page;
    }

    public function detailUrls(ScrapeSource $source, string $listingHtml): array
    {
        $selector = (string) $source->setting('detail_link_selector');
        $pattern = $source->setting('detail_url_pattern');

        $urls = $this->hrefs($listingHtml, $selector, $source->base_url);

        if (is_string($pattern) && $pattern !== '') {
            $urls = array_filter($urls, fn ($url) => (bool) @preg_match($pattern, $url));
        }

        return array_values(array_unique($urls));
    }

    /**
     * The next listing page, read off the page rather than guessed.
     *
     * Used when `pagination_mode` is `next_link`. Two places to look, in
     * order: whatever `next_link_selector` points at, then a `rel="next"`
     * link — the standard, which plenty of sites emit without being asked.
     *
     * Numbered pagination has to guess the address. Sites whose paging is a
     * cursor, a token, or simply irregular give nothing to guess from, and
     * following the link they render is the only thing that works.
     */
    public function nextListingUrl(ScrapeSource $source, string $listingHtml, string $currentUrl): ?string
    {
        $selector = $source->setting('next_link_selector');

        $candidates = array_filter([
            is_string($selector) ? $selector : null,
            'a[rel=next]',
            'link[rel=next]',
        ]);

        foreach ($candidates as $candidate) {
            foreach ($this->attributes($listingHtml, (string) $candidate, 'href', $source->base_url) as $url) {
                // A "next" pointing at the page we are on is how some
                // templates render the last page; following it would loop.
                if ($url !== '' && $url !== $currentUrl) {
                    return $url;
                }
            }
        }

        return null;
    }

    public function externalId(ScrapeSource $source, string $detailUrl): ?string
    {
        $pattern = (string) $source->setting('external_id_pattern');

        if ($pattern !== '' && @preg_match($pattern, $detailUrl, $m)) {
            return $m[1] ?? $m[0];
        }

        // Falling back to the URL keeps the unique index meaningful even when
        // the pattern does not match.
        return md5($detailUrl);
    }

    public function imageUrls(ScrapeSource $source, string $detailHtml): array
    {
        $selector = $source->setting('image_selector');

        if (! is_string($selector) || $selector === '') {
            return [];
        }

        $attribute = (string) $source->setting('image_attribute', 'href');
        $limit = (int) $source->setting('image_limit', 10);

        $urls = $this->attributes($detailHtml, $selector, $attribute, $source->base_url);
        $urls = array_values(array_unique(array_filter($urls)));

        // Sites often serve several sizes of the same photo; keep the one the
        // source asks for and drop the rest.
        $prefer = $source->setting('image_prefer_pattern');

        if (is_string($prefer) && $prefer !== '') {
            $preferred = array_values(array_filter($urls, fn ($u) => (bool) @preg_match($prefer, $u)));

            if ($preferred !== []) {
                $urls = $preferred;
            }
        }

        return $limit > 0 ? array_slice($urls, 0, $limit) : $urls;
    }

    /** @return array<int, string> */
    protected function hrefs(string $html, string $selector, string $baseUrl): array
    {
        return $this->attributes($html, $selector, 'href', $baseUrl);
    }

    /** @return array<int, string> */
    protected function attributes(string $html, string $selector, string $attribute, string $baseUrl): array
    {
        $map = new ScrapeFieldMap([
            'selector' => $selector,
            'extract' => 'attr:'.$attribute,
            'multiple' => true,
        ]);

        // `image_selector` accepts the same notation as a field map, so a site
        // that publishes its gallery as JSON-LD needs no selector at all:
        // `jsonld:image` is the whole configuration.
        $values = StructuredData::handles($selector)
            ? $this->extractor->selectStructured($html, $map)
            : $this->extractor->select($this->extractor->xpathFor($html), $map);

        if (! is_array($values)) {
            return [];
        }

        return array_map(fn ($value) => $this->absolute((string) $value, $baseUrl), $values);
    }

    protected function absolute(string $url, string $baseUrl): string
    {
        if ($url === '' || Str::startsWith($url, ['http://', 'https://'])) {
            return $url;
        }

        if (Str::startsWith($url, '//')) {
            return (parse_url($baseUrl, PHP_URL_SCHEME) ?: 'https').':'.$url;
        }

        return rtrim($baseUrl, '/').'/'.ltrim($url, '/');
    }
}
