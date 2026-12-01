<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Audit 1. 12. 2026 – cosmetic findings:
 *  V1 typos copied from the design, English pills on the Czech site,
 *  V2 framework error pages, V3 English screen-reader labels.
 */
class CosmeticAuditFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_design_typos_are_corrected(): void
    {
        app()->setLocale('cs');

        $this->assertSame('Premium účet vám odemkne hodnocení', __('front.profiles.detail_page.premium_unlocks_rating'));
        $this->assertSame('Změna úspěšně uložena', __('front.profiles.form.saved'));
        $this->assertSame('Všechny', __('front.profiles.list.desk_filter_all'));
        $this->assertSame('18-25 let', __('front.profiles.list.desk_age_18_25'));
    }

    public function test_a_missing_page_uses_the_site_design(): void
    {
        $this->get('/neexistujici-stranka-xyz')
            ->assertNotFound()
            ->assertSee('Stránka nenalezena')
            ->assertSee('Zpět na úvod')
            ->assertSee('class="error-card"', false);
    }

    public function test_every_error_page_has_its_own_view(): void
    {
        foreach (['403', '404', '419', '429', '500', '503'] as $code) {
            $html = view('errors.'.$code)->render();
            $this->assertStringContainsString('error-card', $html, $code);
            $this->assertStringNotContainsString('front.errors.', $html, $code);
        }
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
