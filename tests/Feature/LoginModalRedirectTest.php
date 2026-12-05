<?php

namespace Tests\Feature;

use App\Livewire\LoginModal;
use Illuminate\Http\Request;
use Tests\TestCase;

/** Přihlášení z modálního okna vrací jen na stránku téhož webu (Referer zadává klient). */
class LoginModalRedirectTest extends TestCase
{
    private function returnUrl(?string $referer): string
    {
        $server = $referer ? ['HTTP_REFERER' => $referer] : [];
        $this->app->instance('request', Request::create(url('/'), 'POST', [], [], [], $server));

        return (new class extends LoginModal
        {
            public function target(): string
            {
                return $this->returnUrl();
            }
        })->target();
    }

    public function test_it_returns_to_the_page_on_the_same_site(): void
    {
        $same = url('/profiles/8').'?locale=cs';

        $this->assertSame($same, $this->returnUrl($same));
    }

    public function test_it_ignores_a_referer_from_another_site(): void
    {
        $this->assertSame(route('profiles.index'), $this->returnUrl('https://evil.example.org/phish'));
    }

    public function test_it_ignores_a_referer_that_only_starts_like_our_host(): void
    {
        $host = parse_url(url('/'), PHP_URL_HOST);

        $this->assertSame(route('profiles.index'), $this->returnUrl("https://{$host}.evil.example.org/"));
    }

    public function test_without_a_referer_it_goes_to_the_listing(): void
    {
        $this->assertSame(route('profiles.index'), $this->returnUrl(null));
    }
}
