<?php

namespace Tests\Feature;

use App\Support\Legal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Audit 1. 12. 2026, K3: consent texts are Figma filler. Legal wording comes
 * from one file (config/legal.php) that the operator fills in.
 *
 * Pokyn zadavatele (1. 12. 2026): vzhled se nemění – dokud provozovatel
 * znění nedodá, zobrazuje se dosavadní text beze změny a odkazy pod
 * souhlasem jsou vypnuté. Aplikace přitom hlásí, že znění chybí.
 */
class LegalTextsTest extends TestCase
{
    use RefreshDatabase;

    private const KEYS = ['registration_consent', 'report_consent', 'photo_verification_consent'];

    public function test_without_operator_wording_the_existing_text_is_shown_unchanged(): void
    {
        $fallbacks = [
            'registration_consent' => 'auth.register.terms',
            'report_consent' => 'front.profiles.detail_page.report_modal.consent',
            'photo_verification_consent' => 'front.profiles.photos.verify_modal_terms',
        ];

        foreach ($fallbacks as $key => $translation) {
            foreach (['cs', 'en'] as $locale) {
                $this->assertSame(__($translation, [], $locale), Legal::text($key, $locale), "{$key}/{$locale}");
                $this->assertNotSame('', Legal::text($key, $locale), "{$key}/{$locale}");
            }
        }
    }

    public function test_missing_wording_is_reported_until_the_operator_supplies_it(): void
    {
        foreach (self::KEYS as $key) {
            $this->assertContains($key, Legal::pending());
        }

        config(['legal.texts.registration_consent.cs' => 'Skutečné znění.', 'legal.texts.registration_consent.en' => 'Real wording.']);

        $this->assertNotContains('registration_consent', Legal::pending());
        $this->assertSame('Skutečné znění.', Legal::text('registration_consent', 'cs'));
    }

    public function test_the_registration_form_shows_the_configured_text(): void
    {
        config(['legal.texts.registration_consent.cs' => 'Testovací souhlas XYZ', 'legal.texts.registration_consent.en' => 'Test consent XYZ']);

        $response = $this->get('/')->assertOk();

        $this->assertStringContainsString('XYZ', Legal::text('registration_consent'));
        $response->assertSee(Legal::text('registration_consent'));
    }

    public function test_links_under_the_consent_stay_off_until_enabled(): void
    {
        $this->assertSame([], Legal::links());
    }
}
