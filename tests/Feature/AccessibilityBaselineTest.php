<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\User;
use Database\Seeders\CurrencySeeder;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Accessibility audit 5. 12. 2026 (axe-core, WCAG 2.1 AA).
 *
 * Pokyn zadavatele: vzhled se nemění. Tyto testy hlídají jen to, co mouse
 * nevidí: pojmenování ovládacích prvků, dialogy, popisky formulářů, odkaz
 * „Přejít na obsah“ a landmarky. Barevný kontrast a velikosti cílů se tu
 * záměrně nehlídají (čekají na rozhodnutí designéra).
 */
class AccessibilityBaselineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CurrencySeeder::class);
        app()->setLocale('cs');
    }

    private function profile(): Profile
    {
        return Profile::factory()->create([
            'user_id' => User::factory()->create(['gender' => 'female'])->id,
            'display_name' => ['cs' => 'Jana', 'en' => 'Jana'],
            'status' => 'approved',
            'is_public' => true,
        ]);
    }

    private function provider(): User
    {
        $user = User::factory()->create(['gender' => 'female', 'email_verified_at' => now()]);
        Profile::factory()->create(['user_id' => $user->id, 'status' => 'approved', 'is_public' => true]);

        return $user->fresh();
    }

    private function xpath(string $html): DOMXPath
    {
        $dom = new DOMDocument;
        @$dom->loadHTML('<?xml encoding="utf-8"?>'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);

        return new DOMXPath($dom);
    }

    /**
     * Every visible form control inside $scopeXpath has an accessible name:
     * <label for>, a wrapping label, aria-label or aria-labelledby.
     *
     * @return list<string> controls without a name
     */
    private function unnamedControls(string $html, string $scopeXpath): array
    {
        $x = $this->xpath($html);
        $missing = [];

        foreach ($x->query($scopeXpath.'//input[not(@type="hidden")] | '.$scopeXpath.'//textarea | '.$scopeXpath.'//select') as $control) {
            $id = $control->getAttribute('id');
            $named = $control->getAttribute('aria-label') !== ''
                || $control->getAttribute('aria-labelledby') !== ''
                || ($id !== '' && $x->query('//label[@for="'.$id.'"]')->length > 0)
                || $x->query('ancestor::label', $control)->length > 0;

            if (! $named) {
                $missing[] = $control->nodeName.'['.($control->getAttribute('type') ?: '-').'] id="'.$id.'"';
            }
        }

        return $missing;
    }

    public function test_every_page_has_a_skip_link_to_a_single_main_landmark(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('class="skip-link"', $html);
        $this->assertStringContainsString('href="#main-content"', $html);
        $this->assertStringContainsString('Přejít na obsah', $html);
        $this->assertSame(1, substr_count($html, '<main '));
        $this->assertStringContainsString('<main id="main-content" tabindex="-1"', $html);
    }

    public function test_account_and_member_layouts_do_not_nest_a_second_main(): void
    {
        $provider = $this->actingAs($this->provider())->get('/account')->assertOk()->getContent();
        $this->assertSame(1, substr_count($provider, '<main '));

        $member = User::factory()->create(['gender' => 'male', 'email_verified_at' => now()]);
        $html = $this->actingAs($member)->get('/account/member')->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, '<main '));
    }

    public function test_navigation_landmarks_are_named_so_they_are_distinguishable(): void
    {
        $html = $this->actingAs($this->provider())->get('/account')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<nav [^>]*id="navbar" aria-label="Hlavní navigace"/', $html);
        $this->assertStringContainsString('<nav aria-label="Menu účtu">', $html);
    }

    public function test_auth_modals_are_labelled_dialogs_with_a_focus_trap_and_named_close_buttons(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        foreach (['login-modal-title', 'register-modal-title', 'reset-modal-title'] as $titleId) {
            $this->assertStringContainsString('aria-labelledby="'.$titleId.'"', $html);
        }
        // login, register, reset and the report-profile modal (all in the layout)
        $this->assertSame(4, substr_count($html, 'x-trap.inert='));
        $this->assertSame(3, substr_count($html, 'role="dialog" aria-modal="true" aria-labelledby="login-modal-title"')
            + substr_count($html, 'role="dialog" aria-modal="true" aria-labelledby="register-modal-title"')
            + substr_count($html, 'role="dialog" aria-modal="true" aria-labelledby="reset-modal-title"'));

        // The three modal close buttons are icon-only: they carry the name.
        $x = $this->xpath($html);
        foreach (['login-modal-scope', 'register-modal-scope', 'reset-modal-wrap'] as $scope) {
            $buttons = $x->query('//div[contains(@class,"'.$scope.'")]//button[contains(@class,"modal-close-btn")]');
            $this->assertGreaterThan(0, $buttons->length, $scope);
            foreach ($buttons as $button) {
                $this->assertSame('Zavřít', $button->getAttribute('aria-label'), $scope);
            }
        }
    }

    public function test_every_field_in_the_login_register_and_reset_modals_has_a_label(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        foreach (['login-modal-scope', 'register-modal-scope', 'reset-modal-wrap'] as $scope) {
            $this->assertSame([], $this->unnamedControls($html, '//div[contains(@class,"'.$scope.'")]'), $scope);
        }

        // Both registration forms (woman / man) are in the page at once: ids stay unique.
        preg_match_all('/\bid="(register-[a-z0-9-]+)"/', $html, $m);
        $this->assertSame(array_values(array_unique($m[1])), $m[1]);
        $this->assertContains('register-female-email', $m[1]);
        $this->assertContains('register-male-email', $m[1]);
    }

    public function test_report_modal_has_label_for_every_field_and_a_focusable_file_input(): void
    {
        $html = $this->get(route('profiles.show', $this->profile()))->assertOk()->getContent();

        $this->assertStringContainsString('aria-labelledby="report-modal-title"', $html);
        foreach (['report-email', 'report-message', 'report-screenshot'] as $id) {
            $this->assertStringContainsString('for="'.$id.'"', $html);
            $this->assertStringContainsString('id="'.$id.'"', $html);
        }
        // display:none made the file input unreachable by keyboard.
        $this->assertMatchesRegularExpression('/<input type="file" id="report-screenshot"[^>]*class="sr-only"/', $html);
    }

    public function test_profile_lightbox_is_a_trapped_dialog_with_translated_thumbnail_names(): void
    {
        $html = $this->get(route('profiles.show', $this->profile()))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<div class="vip-lightbox" id="vip-lightbox" role="dialog" aria-modal="true" aria-label="Jana"/', $html);
        $this->assertStringContainsString('x-trap.inert="open"', $html);
        $this->assertStringContainsString("new CustomEvent('lightbox-opened')", $html);
        $this->assertStringContainsString("new CustomEvent('lightbox-closed')", $html);
        $this->assertStringNotContainsString('aria-label="Slide ', $html);
    }

    public function test_age_gate_makes_the_page_behind_it_inert_and_traps_tab(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('role="dialog" aria-modal="true" aria-labelledby="age-gate-heading"', $html);
        $this->assertStringContainsString('app.inert = true', $html);
        $this->assertStringContainsString('app.inert = false', $html);
        $this->assertStringContainsString("e.key !== 'Tab'", $html);
        // A scrollable text box has to be reachable by keyboard.
        $this->assertStringContainsString('scroller.tabIndex = 0', $html);
    }

    public function test_flag_images_next_to_the_language_name_are_decorative(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsString('alt="Česky" class="footer-lang-flag"', $html);
        $this->assertStringContainsString('alt="" class="footer-lang-flag"', $html);
    }

    public function test_photo_dialogs_are_named_and_their_icon_buttons_have_names(): void
    {
        $html = $this->actingAs($this->provider())->get('/account/photos')->assertOk()->getContent();

        $this->assertStringContainsString('aria-labelledby="upload-modal-title"', $html);
        $this->assertStringContainsString('id="upload-modal-title"', $html);
        $x = $this->xpath($html);
        // Icon-only buttons (an svg and no text) must carry an aria-label.
        foreach ($x->query('//button[not(@aria-label)][.//svg][normalize-space(.)=""]') as $button) {
            $this->fail('Icon-only button without a name: '.substr($button->ownerDocument->saveHTML($button), 0, 160));
        }
        // The multi-photo input stayed display:none, so it could not take focus.
        $this->assertMatchesRegularExpression('/<input id="photo-upload-input"[^>]*class="sr-only"/s', $html);
    }

    public function test_price_inputs_on_the_provider_form_are_labelled(): void
    {
        $html = $this->actingAs($this->provider())->get('/account')->assertOk()->getContent();

        foreach (['local', 'global'] as $scope) {
            foreach (['30', '60'] as $minutes) {
                foreach (['incall', 'outcall'] as $kind) {
                    $id = "pf-{$scope}-price-{$minutes}-{$kind}";
                    $this->assertStringContainsString('<label for="'.$id.'"', $html, $id);
                    $this->assertStringContainsString('id="'.$id.'"', $html, $id);
                }
            }
        }
    }

    public function test_empty_value_placeholder_has_a_role_so_its_aria_label_is_allowed(): void
    {
        $html = (string) $this->blade('<x-empty-value />');

        $this->assertStringContainsString('role="img"', $html);
        $this->assertStringContainsString('aria-label="Neuvedeno"', $html);
    }

    public function test_keyboard_focus_ring_and_skip_link_styles_exist_in_one_css_block(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));
        $js = file_get_contents(resource_path('js/app.js'));

        $this->assertStringContainsString('html.kbd-nav :focus-visible', $css);
        $this->assertStringContainsString('outline: 2px solid #DD3888', $css);
        $this->assertStringContainsString('.skip-link', $css);
        $this->assertStringContainsString("classList.add('kbd-nav')", $js);
        $this->assertStringContainsString("classList.remove('kbd-nav')", $js);
    }

    public function test_a11y_translation_group_is_identical_in_czech_and_english_and_covers_the_views(): void
    {
        $cs = array_keys(Arr::dot(require lang_path('cs/a11y.php')));
        $en = array_keys(Arr::dot(require lang_path('en/a11y.php')));
        sort($cs);
        sort($en);
        $this->assertSame($cs, $en, 'lang/cs/a11y.php and lang/en/a11y.php must have the same keys');

        $used = [];
        foreach (File::allFiles(resource_path('views')) as $file) {
            if (! Str::endsWith($file->getFilename(), '.blade.php')) {
                continue;
            }
            preg_match_all('/(?:__|trans)\(\s*[\'"](a11y\.[^\'"]+)[\'"]/', $file->getContents(), $m);
            $used = array_merge($used, $m[1]);
        }

        $missing = [];
        foreach (array_unique($used) as $key) {
            foreach (['cs', 'en'] as $locale) {
                if (! Lang::hasForLocale($key, $locale)) {
                    $missing[] = "{$locale}: {$key}";
                }
            }
        }
        $this->assertSame([], $missing, implode("\n", $missing));
        $this->assertNotEmpty($used);
    }
}
