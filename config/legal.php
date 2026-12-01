<?php

/**
 * Právní texty a souhlasy – JEDINÝ soubor, který vyplňuje provozovatel.
 *
 * Audit 1. 12. 2026 (K3): souhlasy u registrace, ověření fotky a nahlášení
 * profilu obsahovaly nesmyslný výplňový text z grafického návrhu.
 * Právní znění nesmí vymyslet vývojář – dodá ho provozovatel (ideálně
 * právník). Do té doby se zobrazuje zřetelně označený zástupný text.
 *
 * Pokyn zadavatele (1. 12. 2026): vzhled webu se nemění. Dokud provozovatel
 * znění nedodá (hodnota null), zobrazuje se beze změny dosavadní text
 * z překladu (klíč `fallback`) a odkazy pod souhlasem jsou vypnuté.
 *
 * Jak vyplnit:
 *   1. U každého textu nahraďte `null` v `cs` i `en` skutečným zněním.
 *      Dokud je hodnota prázdná, aplikace i test hlásí, že texty chybí.
 *   2. Ověřte, že stránky s podmínkami a zásadami ochrany osobních údajů
 *      existují a jsou zveřejněné (slug níže); odkazy na ně pod souhlasem
 *      zapne `show_links` => true (přidá viditelný řádek s odkazy).
 *   3. Po úpravě na serveru: php artisan config:cache
 */
return [

    // Stránky z administrace (Stránky), na které souhlasy odkazují.
    'pages' => [
        'terms' => 'terms-of-service',
        'privacy' => 'privacy-policy',
    ],

    // Odkazy pod souhlasem mění vzhled – zapne je až provozovatel.
    'show_links' => false,

    'texts' => [

        // Pod tlačítkem registrace (muž i žena).
        'registration_consent' => [
            'fallback' => 'auth.register.terms',
            'cs' => null,
            'en' => null,
        ],

        // Pod formulářem nahlášení profilu (může odeslat i nepřihlášený).
        'report_consent' => [
            'fallback' => 'front.profiles.detail_page.report_modal.consent',
            'cs' => null,
            'en' => null,
        ],

        // V okně ověření fotky (poskytovatelka nahrává fotku nebo video).
        'photo_verification_consent' => [
            'fallback' => 'front.profiles.photos.verify_modal_terms',
            'cs' => null,
            'en' => null,
        ],

    ],

];
