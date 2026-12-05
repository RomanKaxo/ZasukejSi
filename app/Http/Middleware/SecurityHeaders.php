<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bezpečnostní hlavičky pro všechny odpovědi webu (audit 1. 12. 2026, M2).
 *
 * Nastavení je v config/security.php. Hlavičku, kterou už odpověď má
 * (např. z administrace), nepřepisuje.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        if (! config('security.headers.enabled', true)) {
            return $response;
        }

        $headers = $response->headers;

        $defaults = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=(self "https://checkout.stripe.com")',
        ];

        foreach ($defaults as $name => $value) {
            if (! $headers->has($name)) {
                $headers->set($name, $value);
            }
        }

        if ($request->isSecure() && config('security.hsts.enabled')) {
            $value = 'max-age='.(int) config('security.hsts.max_age', 31536000);
            if (config('security.hsts.include_subdomains')) {
                $value .= '; includeSubDomains';
            }
            $headers->set('Strict-Transport-Security', $value);
        }

        $policy = self::contentSecurityPolicy();
        $mode = (string) config('security.csp.mode', 'enforce');

        if ($policy !== null && $mode !== 'off') {
            $name = $mode === 'report-only'
                ? 'Content-Security-Policy-Report-Only'
                : 'Content-Security-Policy';

            if (! $headers->has('Content-Security-Policy') && ! $headers->has('Content-Security-Policy-Report-Only')) {
                $headers->set($name, $policy);
            }
        }

        return $response;
    }

    public static function contentSecurityPolicy(): ?string
    {
        $directives = config('security.csp.directives', []);

        if ($directives === []) {
            return null;
        }

        // Vývojový server Vite (jen lokálně, když běží `npm run dev`).
        if (app()->isLocal() && is_file(public_path('hot'))) {
            $hot = trim((string) file_get_contents(public_path('hot')));
            $ws = preg_replace('#^http#', 'ws', $hot);
            foreach (['script-src', 'style-src', 'connect-src', 'img-src', 'font-src'] as $directive) {
                $directives[$directive][] = $hot;
            }
            $directives['connect-src'][] = $ws;
        }

        $parts = [];
        foreach ($directives as $name => $sources) {
            $parts[] = trim($name.' '.implode(' ', array_unique((array) $sources)));
        }

        if ($report = config('security.csp.report_uri')) {
            $parts[] = 'report-uri '.$report;
        }

        return implode('; ', $parts);
    }
}
