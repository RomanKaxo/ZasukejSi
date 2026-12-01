<?php

/**
 * Právní texty a souhlasy – JEDINÝ soubor, který vyplňuje provozovatel.
 *
 * Audit 1. 12. 2026 (K3): souhlasy u registrace, ověření fotky a nahlášení
 * profilu obsahovaly nesmyslný výplňový text z grafického návrhu.
 * Právní znění nesmí vymyslet vývojář – dodá ho provozovatel (ideálně
 * právník). Do té doby se zobrazuje zřetelně označený zástupný text.
 *
 * Jak vyplnit:
 *   1. U každého textu nahraďte hodnotu `cs` i `en` skutečným zněním.
 *      Zástupný text začíná hranatou závorkou „[“ – podle toho ho aplikace
 *      pozná a test i administrace hlásí, že texty ještě chybí.
 *   2. Ověřte, že stránky s podmínkami a zásadami ochrany osobních údajů
 *      existují a jsou zveřejněné (slug níže); odkazy na ně se pod souhlasem
 *      zobrazí samy.
 *   3. Po úpravě na serveru: php artisan config:cache
 */
return [

    // Stránky z administrace (Stránky), na které souhlasy odkazují.
    'pages' => [
        'terms' => 'terms-of-service',
        'privacy' => 'privacy-policy',
    ],

    'texts' => [

        // Pod tlačítkem registrace (muž i žena).
        'registration_consent' => [
            'cs' => '[DOPLNÍ PROVOZOVATEL: text souhlasu s obchodními podmínkami a se zpracováním osobních údajů při registraci]',
            'en' => '[TO BE PROVIDED BY THE OPERATOR: consent to the terms of service and to personal data processing on registration]',
        ],

        // Pod formulářem nahlášení profilu (může odeslat i nepřihlášený).
        'report_consent' => [
            'cs' => '[DOPLNÍ PROVOZOVATEL: informace o zpracování e-mailu, zprávy a snímku obrazovky z nahlášení]',
            'en' => '[TO BE PROVIDED BY THE OPERATOR: how the e-mail, message and screenshot of a report are processed]',
        ],

        // V okně ověření fotky (poskytovatelka nahrává fotku nebo video).
        'photo_verification_consent' => [
            'cs' => '[DOPLNÍ PROVOZOVATEL: souhlas se zpracováním fotografie nebo videa pro ověření profilu]',
            'en' => '[TO BE PROVIDED BY THE OPERATOR: consent to processing the photo or video used to verify the profile]',
        ],

    ],

];
