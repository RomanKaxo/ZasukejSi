<?php

namespace Tests\Feature;

use App\Livewire\ProfileStatistics;
use App\Models\Profile;
use App\Models\ProfileView;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Audit 1. 12. 2026, Z1: the statistics component kept the profile id as a
 * public, writable property, so a provider could point it at somebody else's
 * profile and read their daily traffic.
 */
class ProfileStatisticsAccessTest extends TestCase
{
    use RefreshDatabase;

    private function provider(): User
    {
        $user = User::factory()->create(['gender' => 'female', 'email_verified_at' => now()]);
        Profile::factory()->for($user)->create(['status' => 'approved', 'is_public' => true]);

        return $user;
    }

    public function test_pointing_the_chart_at_another_profile_is_forbidden(): void
    {
        $me = $this->provider();
        $other = $this->provider();

        Livewire::actingAs($me)
            ->test(ProfileStatistics::class, ['variant' => 'homepage'])
            ->set('profileId', $other->profile->id)
            ->assertForbidden();
    }

    public function test_month_navigation_never_reads_another_profile(): void
    {
        $me = $this->provider();
        $other = $this->provider();

        ProfileView::create([
            'profile_id' => $other->profile->id,
            'type' => ProfileView::TYPE_IMPRESSION,
            'viewed_date' => now()->subMonthNoOverflow()->startOfMonth()->toDateString(),
        ]);

        $component = Livewire::actingAs($me)
            ->test(ProfileStatistics::class, ['variant' => 'homepage'])
            ->call('previousMonth')
            ->instance();

        $this->assertSame($me->profile->id, $component->profileId);
        $this->assertSame(0, array_sum($component->chartValues));
    }
}
