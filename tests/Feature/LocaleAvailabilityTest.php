<?php

namespace Tests\Feature;

use App\Support\Locales;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Audit 1. 12. 2026:
 *  Z5 – Russian is only ~12 % translated. On the owner's instruction (the
 *       look must not change) it stays offered by default; one setting
 *       switches it off without touching code (files kept).
 *  M10 – the default language follows the domain when the visitor has not
 *       chosen one.
 */
class LocaleAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_russian_stays_offered_by_default_as_before(): void
    {
        $this->assertSame(['cs', 'en', 'ru'], Locales::codes());
    }

    public function test_russian_can_be_switched_off_by_configuration_keeping_its_files(): void
    {
        config(['locales.supported.ru.enabled' => false]);

        $this->assertSame(['cs', 'en'], Locales::codes());
        $this->assertArrayHasKey('ru', Locales::configured());
        $this->assertDirectoryExists(lang_path('ru'));

        $this->get('/')->assertOk()->assertDontSee('Русский');
    }

    public function test_asking_for_a_switched_off_language_falls_back(): void
    {
        config(['locales.supported.ru.enabled' => false]);

        $this->get('/?locale=ru')->assertOk();

        $this->assertNotSame('ru', app()->getLocale());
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
