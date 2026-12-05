<?php

/**
 * Scraper cizích webů je ve výchozím stavu VYPNUTÝ (audit v5, R20).
 *
 * Přebírání profilů, fotek a telefonních čísel z cizích webů zpracovává osobní
 * údaje třetích osob bez jejich souhlasu a obvykle porušuje podmínky zdrojového
 * webu. Zapnout ho smí provozovatel teprve po právním posouzení a jen pro zdroje
 * s doloženým právním základem: SCRAPER_ENABLED=true v .env a php artisan config:cache.
 * Bezpečná cesta bez scraperu: pozvánka „převezmi svůj profil“ nebo ruční zadání
 * administrátorem se souhlasem dotčené osoby.
 */
return [
    'enabled' => (bool) env('SCRAPER_ENABLED', false),
];
