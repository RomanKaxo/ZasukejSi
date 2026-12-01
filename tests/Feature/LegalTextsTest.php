<?php

namespace Tests\Feature;

use App\Support\Legal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Audit 1. 12. 2026, K3: consent texts were Figma filler. Legal wording comes
 * from one file (config/legal.php) that the operator fills in; until then a
 * clearly marked placeholder is shown – never filler pretending to be law.
 */
class LegalTextsTest extends TestCase
{
    use RefreshDatabase;

    /** Figma filler sentences that must never reach the site again. */
    private const FILLER = ['Oprávněné aniž', 'grafikou osobami', 'úmyslu 60', 'Dohodnou zvláštní', 'odstoupil o snadno', 'tuzemsku'];

    public function test_no_filler_text_is_left_in_translations_or_views(): void
    {
        $files = array_merge(
            glob(lang_path('*/*.php')),
            glob(lang_path('*.json')),
            iterator_to_array(new \RegexIterator(
                new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'))),
                '/\.blade\.php$/'
            ), false),
            [config_path('legal.php')],
        );

        foreach ($files as $file) {
            $content = file_get_contents((string) $file);
            foreach (self::FILLER as $filler) {
                $this->assertStringNotContainsString($filler, $content, "Filler text in {$file}");
            }
        }
    }

    public function test_every_consent_has_both_languages_in_the_single_legal_file(): void
    {
        foreach (['registration_consent', 'report_consent', 'photo_verification_consent'] as $key) {
            $this->assertNotSame('', Legal::text($key, 'cs'), $key);
            $this->assertNotSame('', Legal::text($key, 'en'), $key);
        }
    }

    public function test_placeholders_are_reported_until_the_operator_supplies_the_wording(): void
    {
        $this->assertContains('registration_consent', Legal::pending());

        config(['legal.texts.registration_consent' => ['cs' => 'Skutečné znění.', 'en' => 'Real wording.']]);

        $this->assertNotContains('registration_consent', Legal::pending());
        $this->assertSame('Skutečné znění.', Legal::text('registration_consent', 'cs'));
    }

    public function test_the_registration_form_shows_the_configured_text(): void
    {
        config(['legal.texts.registration_consent' => ['cs' => 'Testovací souhlas XYZ', 'en' => 'Test consent XYZ']]);

        $this->get('/')->assertOk()->assertSee('Testovací souhlas XYZ');
    }
}
