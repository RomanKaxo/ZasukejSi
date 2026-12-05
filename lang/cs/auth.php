<?php

return [
    // Login Modal
    'login' => [
        'title' => 'Login',
        'subtitle' => 'vítejte zpět',
        'email_label' => 'Email',
        'username_label' => 'Vaše uživatelské jméno',
        'password_label' => 'Vaše heslo',
        'forgot_password' => 'Zapomenuté heslo',
        'login_button' => 'Přihlásit se',
        'logging_in' => 'Přihlašování...',
        'loading' => 'Načítání...',
        'error' => 'Přihlášení se nezdařilo. Zkuste to prosím znovu.',
    ],

    // Register Modal
    'register' => [
        'title' => 'Registrace',
        'subtitle_female' => 'pro ženy',
        'subtitle_male' => 'pro muže',
        'back' => 'Zpět',
        'gender_selection' => [
            'female_title' => 'Jsem žena',
            'female_subtitle' => 'a chci si přivydělat...',
            'male_title' => 'Jsem muž',
            'male_subtitle' => 'a chci společnost...',
        ],
        'form' => [
            'username_label' => 'Uživatelské jméno',
            'email_label' => 'Váš e-mail',
            'password_label' => 'Heslo',
            'password_create_label' => 'Vymyslete si heslo do platformy',
            'password_confirmation_label' => 'Potvrďte heslo',
            'phone_label' => 'Telefon',
            'email_invalid' => 'Chybný formát e-mailu',
            'email_taken' => 'E-mail je už registrovaný',
            'phone_taken' => 'Telefon je už registrovaný',
            'password_too_short' => 'Alespoň 8 znaků, písmena i číslice',
            'password_mismatch' => 'Hesla se neshodují',
        ],
        'register_button' => 'Registrovat se ZDARMA',
        'creating' => 'Vytváření...',
        'loading' => 'Načítání...',
        'error' => 'Registrace se nezdařila. Zkuste to prosím znovu.',
        'terms' => 'Pokračování a registrací souhlasíte s Oprávněné aniž i odstoupil o snadno osoby vede grafikou osobami úmyslu 60 % poskytovat, dělí způsobem, § 36 veletrhu pověřit spravují zřejmém, k před platbě státu zvláštních tuzemsku. Dohodnou zvláštní provádí.',
        'success' => [
            'title' => 'Registrace proběhla úspěšně, děkujeme',
            'message' => 'Potvrďte, prosím, ověřovací odkaz, který jsme poslali na :email. Pak můžete začít platformu plně využívat.',
            'close_button' => 'Rozumím',
        ],
    ],

    'reset' => [
        'title' => 'Obnovení hesla',
        'subtitle' => 'Zapomenuté heslo',
        'description' => 'Zadejte svou e-mailovou adresu a pošleme vám odkaz pro obnovení hesla.',
        'email_label' => 'Vaše uživatelské jméno nebo váš e-mail',
        'send_button' => 'Resetovat heslo',
        'sending' => 'Odesílání...',
        'back_to_login' => 'Zpět k přihlášení',
        'success_title' => 'E-mail odeslán!',
        'success_message' => 'Poslali jsme vám odkaz pro obnovení hesla. Zkontrolujte prosím svou e-mailovou schránku a postupujte podle pokynů.',
        'close' => 'Zavřít',
        'loading' => 'Načítání...',
    ],

    // Common
    'close' => 'Zavřít',
    'back' => 'Zpět',
    'unknown_text' => 'Ještě se neznáme?',
    'switch_to_register' => 'Registrovat se ZDARMA',
    'switch_to_login' => 'Přihlásit se',

    // Validation messages
    'failed' => 'Tyto přihlašovací údaje neodpovídají našim záznamům.',
    'password' => 'Zadané heslo je nesprávné.',
    'throttle' => 'Příliš mnoho pokusů o přihlášení. Zkuste to znovu za :seconds sekund.',
    'verification_email_failed' => 'Účet byl vytvořen, ale ověřovací e-mail se nepodařilo odeslat. Vyžádejte si prosím nový v nastavení účtu.',
];
