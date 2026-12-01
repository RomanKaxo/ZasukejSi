<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Audit 1. 12. 2026, Z6: deleting the account lives on /account/profile, but a
 * member (man) had no menu entry leading there – the right to erasure was only
 * reachable by typing the address. Every account type must see the link.
 */
class DeleteAccountReachableTest extends TestCase
{
    use RefreshDatabase;

    private function assertLinksToAccountSettings(User $user, string $url): void
    {
        $html = $this->actingAs($user)->get($url)->assertOk()->getContent();

        $this->assertStringContainsString('href="'.route('account.edit').'"', $html, "No account settings link for {$user->gender} on {$url}");
    }

    public function test_a_member_finds_account_settings_in_his_menu(): void
    {
        $member = User::factory()->create(['gender' => 'male', 'email_verified_at' => now()]);

        $this->assertLinksToAccountSettings($member, route('account.member.ratings'));
        $this->assertLinksToAccountSettings($member, route('account.member.favorites'));
        $this->assertLinksToAccountSettings($member, route('profiles.index'));
    }

    public function test_a_provider_finds_account_settings_in_her_menu(): void
    {
        $provider = User::factory()->create(['gender' => 'female', 'email_verified_at' => now()]);
        Profile::factory()->for($provider)->create(['status' => 'approved', 'is_public' => true]);

        $this->assertLinksToAccountSettings($provider, route('account.dashboard'));
        $this->assertLinksToAccountSettings($provider, route('account.statistics'));
        $this->assertLinksToAccountSettings($provider, route('profiles.index'));
    }

    public function test_an_account_without_gender_finds_account_settings(): void
    {
        $user = User::factory()->create(['gender' => null, 'email_verified_at' => now()]);

        $this->assertLinksToAccountSettings($user, route('profiles.index'));
    }

    public function test_the_settings_page_offers_deletion_to_every_type(): void
    {
        foreach (['male', 'female', null] as $gender) {
            $user = User::factory()->create(['gender' => $gender, 'email_verified_at' => now()]);

            $this->actingAs($user)->get(route('account.edit'))
                ->assertOk()
                ->assertSee('action="'.route('account.destroy').'"', false);
        }
    }
}
