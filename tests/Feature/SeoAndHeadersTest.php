<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Audit 1. 12. 2026:
 *  Z4 – no meta description, Open Graph, canonical or hreflang; robots.txt
 *       pointed at a sitemap.xml that returned 404.
 *  M2 – the test server sent a CSP allowing everything and no HSTS.
 */
class SeoAndHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_homepage_has_description_canonical_hreflang_and_open_graph(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<meta name="description" content="[^"]{20,}">/', $html);
        $this->assertStringContainsString('<link rel="canonical" href="', $html);
        $this->assertStringContainsString('hreflang="cs"', $html);
        $this->assertStringContainsString('hreflang="en"', $html);
        $this->assertStringContainsString('hreflang="x-default"', $html);
        $this->assertStringNotContainsString('hreflang="ru"', $html);
        foreach (['og:title', 'og:description', 'og:url', 'og:image', 'og:locale', 'og:site_name'] as $property) {
            $this->assertStringContainsString('property="'.$property.'"', $html);
        }
        $this->assertStringContainsString('name="twitter:card"', $html);
        $this->assertStringNotContainsString('Laravel -', $html);
    }

    public function test_hreflang_points_each_language_at_its_own_domain_in_production(): void
    {
        $html = $this->get('http://zasukejsi.cz/')->assertOk()->getContent();

        $this->assertStringContainsString('<link rel="canonical" href="http://zasukejsi.cz/">', $html);
        $this->assertStringContainsString('hreflang="en" href="http://escort-online.com/"', $html);
    }

    public function test_account_pages_are_not_indexed(): void
    {
        $user = User::factory()->create(['gender' => 'male', 'email_verified_at' => now()]);

        $html = $this->actingAs($user)->get(route('account.member.ratings'))->assertOk()->getContent();

        $this->assertStringContainsString('<meta name="robots" content="noindex, nofollow">', $html);
        $this->assertStringNotContainsString('rel="canonical"', $html);
    }

    public function test_a_profile_detail_describes_the_profile(): void
    {
        $user = User::factory()->create(['gender' => 'female']);
        $profile = Profile::factory()->for($user)->create([
            'status' => 'approved',
            'is_public' => true,
            'display_name' => ['cs' => 'Testovací Jana', 'en' => 'Testovací Jana'],
        ]);

        $html = $this->get(route('profiles.show', $profile->id))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<meta name="description" content="Testovací Jana[^"]*">/', $html);
        $this->assertStringContainsString('<meta property="og:type" content="profile">', $html);
    }

    public function test_sitemap_lists_public_pages_and_profiles_only(): void
    {
        $public = Profile::factory()->for(User::factory()->create(['gender' => 'female']))
            ->create(['status' => 'approved', 'is_public' => true]);
        $hidden = Profile::factory()->for(User::factory()->create(['gender' => 'female']))
            ->create(['status' => 'pending', 'is_public' => false]);

        $response = $this->get('/sitemap.xml')->assertOk();

        $this->assertStringContainsString('application/xml', $response->headers->get('Content-Type'));
        $xml = simplexml_load_string($response->getContent());
        $this->assertNotFalse($xml);
        $this->assertStringContainsString('/profiles/'.$public->id, $response->getContent());
        $this->assertStringNotContainsString('/profiles/'.$hidden->id.'<', $response->getContent());
        $this->assertStringNotContainsString('/profiles/'.$hidden->id.'?', $response->getContent());
        $this->assertStringContainsString('hreflang="en"', $response->getContent());
    }

    public function test_robots_txt_points_at_the_working_sitemap_of_the_same_host(): void
    {
        $this->get('http://zasukejsi.cz/robots.txt')
            ->assertOk()
            ->assertSee('Sitemap: http://zasukejsi.cz/sitemap.xml', false)
            ->assertSee('Disallow: /account', false);

        $this->get('http://zasukejsi.cz/sitemap.xml')->assertOk();
    }

    public function test_a_test_environment_can_hide_itself_from_search_engines(): void
    {
        config(['seo.noindex' => true]);

        $this->get('/robots.txt')->assertSee('Disallow: /', false)->assertDontSee('Sitemap:', false);
        $this->get('/')->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    public function test_security_headers_are_sent(): void
    {
        $response = $this->get('/')->assertOk();

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
        $this->assertStringNotContainsString('*', $csp);
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertSame('SAMEORIGIN', $response->headers->get('X-Frame-Options'));
        $this->assertNotNull($response->headers->get('Referrer-Policy'));
    }

    public function test_csp_can_run_in_report_only_mode(): void
    {
        config(['security.csp.mode' => 'report-only']);

        $response = $this->get('/');

        $this->assertNull($response->headers->get('Content-Security-Policy'));
        $this->assertNotNull($response->headers->get('Content-Security-Policy-Report-Only'));
    }

    public function test_hsts_is_sent_over_https_when_enabled(): void
    {
        config(['security.hsts.enabled' => true]);

        $this->get('https://zasukejsi.cz/')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
        $this->get('http://zasukejsi.cz/')->assertHeaderMissing('Strict-Transport-Security');
    }
}
