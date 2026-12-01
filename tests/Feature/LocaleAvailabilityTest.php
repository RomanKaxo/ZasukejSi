<?php

namespace Tests\Feature;

use App\Support\Locales;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Audit 1. 12. 2026:
 *  Z5 – Russian was offered in the switcher while only ~12 % was translated.
 *       It is switched off (files kept) until the translation is complete.
 *  M10 – the default language follows the domain when the visitor has not
 *       chosen one.
 */
class LocaleAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_russian_is_switched_off_but_its_files_are_kept(): void
    {
        $this->assertSame(['cs', 'en'], Locales::codes());
        $this->assertArrayHasKey('ru', Locales::configured());
        $this->assertDirectoryExists(lang_path('ru'));
    }

    public function test_the_switcher_does_not_offer_russian(): void
    {
        $this->get('/')->assertOk()->assertDontSee('Русский');
    }

    public function test_asking_for_russian_falls_back(): void
    {
        $this->get('/?locale=ru')->assertOk();

        $this->assertNotSame('ru', app()->getLocale());
    }

    public function test_russian_can_be_switched_back_on_by_configuration(): void
    {
        config(['locales.supported.ru.enabled' => true]);

        $this->assertContains('ru', Locales::codes());
    }

    public function test_the_domain_decides_the_default_language(): void
    {
        $this->get('http://zasukejsi.cz/')->assertOk();
        $this->assertSame('cs', app()->getLocale());

        $this->flushSession();

        $this->get('http://www.escort-online.com/')->assertOk();
        $this->assertSame('en', app()->getLocale());
    }

    public function test_an_explicit_choice_beats_the_domain(): void
    {
        $this->get('http://escort-online.com/?locale=cs')->assertOk();

        $this->assertSame('cs', app()->getLocale());
    }
}
