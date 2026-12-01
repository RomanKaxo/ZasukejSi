<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Audit 1. 12. 2026 – V3: English screen-reader labels on the Czech site.
 *
 * Pokyn zadavatele (1. 12. 2026): vzhled webu se nemění. Opravy překlepů
 * z návrhu, české pilulky filtrů a vlastní chybové stránky jsou vrácené;
 * zůstávají jen popisky pro čtečky obrazovky, které vzhled nemění.
 */
class CosmeticAuditFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_visible_texts_stay_exactly_as_designed(): void
    {
        app()->setLocale('cs');

        $this->assertSame("Premuim účet vám\u{00A0} odemkne hodnocení", __('front.profiles.detail_page.premium_unlocks_rating'));
        $this->assertSame('Změna úspěšen uložena', __('front.profiles.form.saved'));
        $this->assertSame('All Girls', __('front.profiles.list.desk_filter_all'));
        $this->assertSame('18-25 yo', __('front.profiles.list.desk_age_18_25'));
    }

    public function test_error_pages_are_the_framework_defaults(): void
    {
        $this->assertDirectoryDoesNotExist(resource_path('views/errors'));
        $this->get('/neexistujici-stranka-xyz')->assertNotFound();
    }

    public function test_no_hardcoded_english_screen_reader_labels_remain(): void
    {
        $files = new \RegexIterator(
            new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'))),
            '/\.blade\.php$/'
        );

        foreach ($files as $file) {
            $content = file_get_contents((string) $file);
            $this->assertDoesNotMatchRegularExpression(
                '/aria-label="(Close|Next|Previous|Previous slide|Next slide|Previous image|Next image|Play video|Profile actions)"/',
                $content,
                (string) $file
            );
        }
    }
}
