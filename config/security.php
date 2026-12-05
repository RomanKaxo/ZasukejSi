<?php

/**
 * Bezpečnostní hlavičky a důvěryhodné proxy (audit 1. 12. 2026, M2).
 *
 * Všechno jde přepnout v .env bez zásahu do kódu.
 */
return [

    /*
     * IP adresy nebo rozsahy proxy/CDN před aplikací, oddělené čárkou
     * („*“ = věřit každé proxy, jen když je server dostupný výhradně přes ni).
     * Bez nastavení aplikace nevěří hlavičkám X-Forwarded-*, takže za proxy
     * by limity podle IP platily pro všechny návštěvníky společně.
     */
    'trusted_proxies' => env('TRUSTED_PROXIES'),

    'headers' => [
        'enabled' => env('SECURITY_HEADERS', true),
    ],

    /*
     * HSTS se posílá jen na HTTPS a jen když je zapnuté. Výchozí stav: zapnuto
     * v produkci. includeSubDomains/preload vědomě vypnuté – rozhodne
     * provozovatel domény.
     */
    'hsts' => [
        'enabled' => env('SECURITY_HSTS', env('APP_ENV') === 'production'),
        'max_age' => (int) env('SECURITY_HSTS_MAX_AGE', 31536000),
        'include_subdomains' => (bool) env('SECURITY_HSTS_SUBDOMAINS', false),
    ],

    /*
     * Content-Security-Policy.
     *   mode = enforce | report-only | off
     * Livewire a Alpine potřebují 'unsafe-eval' a šablony používají inline
     * styly a skripty, proto 'unsafe-inline'. Politika i tak zakazuje načítat
     * skripty, rámce a objekty z cizích domén a odesílat formuláře jinam
     * (kromě platební brány).
     */
    'csp' => [
        'mode' => env('CSP_MODE', 'enforce'),
        'report_uri' => env('CSP_REPORT_URI'),
        'directives' => [
            'default-src' => ["'self'"],
            'script-src' => ["'self'", "'unsafe-inline'", "'unsafe-eval'"],
            'style-src' => ["'self'", "'unsafe-inline'", 'https://fonts.googleapis.com'],
            'font-src' => ["'self'", 'data:', 'https://fonts.gstatic.com'],
            'img-src' => ["'self'", 'data:', 'blob:', 'https:'],
            'media-src' => ["'self'", 'blob:'],
            'connect-src' => ["'self'"],
            'frame-src' => ["'self'"],
            'frame-ancestors' => ["'self'"],
            'form-action' => ["'self'", 'https://checkout.stripe.com'],
            'base-uri' => ["'self'"],
            'object-src' => ["'none'"],
        ],
    ],

];
