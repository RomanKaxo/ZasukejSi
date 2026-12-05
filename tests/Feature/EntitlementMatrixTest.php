<?php

namespace Tests\Feature;

use App\Livewire\ProfileList;
use App\Models\MemberSubscription;
use App\Models\Profile;
use App\Models\Subscription;
use App\Models\SubscriptionType;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SubscriptionTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Audit v5, matice nároků: co tarify slibují a co web doopravdy dělá.
 *
 * Tyto testy popisují SOUČASNÉ chování (charakterizační), ne přání. Pokud někdo
 * tarify začne rozlišovat (pořadí, titulní strana, analytika), testy se mají
 * změnit společně s tabulkou v auditu, ne být obejity.
 */
class EntitlementMatrixTest extends TestCase
{
    use RefreshDatabase;

    private function subscribe(Profile $profile, SubscriptionType $plan): void
    {
        Subscription::create([
            'profile_id' => $profile->id,
            'subscription_type_id' => $plan->id,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDays($plan->duration_days),
            'status' => Subscription::STATUS_ACTIVE,
        ]);
    }

    private function publicProfile(array $attributes = []): Profile
    {
        return Profile::factory()->for(User::factory()->create(['gender' => 'female', 'email_verified_at' => now()]))
            ->create(array_merge(['status' => 'approved', 'is_public' => true], $attributes));
    }

    public function test_every_provider_plan_gives_exactly_the_same_vip_state(): void
    {
        $this->seed(SubscriptionTypeSeeder::class);

        foreach (['vip', 'premium', 'elite', 'premium-yearly'] as $slug) {
            $profile = $this->publicProfile();
            $this->assertFalse($profile->isVip());

            $this->subscribe($profile, SubscriptionType::where('slug', $slug)->firstOrFail());

            // VIP je „má aktivní předplatné“; typ tarifu (Premium, Elite, roční) kód nečte.
            $this->assertTrue($profile->fresh()->isVip(), $slug);
            $this->assertTrue(Profile::vip()->whereKey($profile->id)->exists(), $slug);
        }
    }

    public function test_vip_leads_the_listing_only_when_the_visitor_picks_the_recommendation_sort(): void
    {
        $this->seed(SubscriptionTypeSeeder::class);

        $vipOlder = $this->publicProfile(['created_at' => now()->subDays(5)]);
        $plain = $this->publicProfile(['created_at' => now()->subDay()]);
        $this->subscribe($vipOlder, SubscriptionType::where('slug', 'elite')->firstOrFail());

        $order = fn (array $props) => Livewire::test(ProfileList::class, $props)->instance()->profiles()->pluck('id')->all();

        // Výchozí výpis: nejnovější nahoře, Elite nezvýhodněn („první ve výsledcích“ neplatí).
        $this->assertSame([$plain->id, $vipOlder->id], $order([]));

        // Seřazení „Doporučujeme“: VIP první bez ohledu na typ tarifu.
        $this->assertSame([$vipOlder->id, $plain->id], Livewire::test(ProfileList::class)->set('sortRecommendation', 'desc')->instance()->profiles()->pluck('id')->all());
    }

    public function test_provider_statistics_do_not_depend_on_a_plan(): void
    {
        $profile = $this->publicProfile();

        $this->actingAs($profile->user)->get(route('account.statistics'))->assertOk();
    }

    public function test_member_premium_unlocks_ratings_and_nothing_else_is_gated(): void
    {
        $this->seed(RoleSeeder::class);
        $member = User::factory()->create(['gender' => 'male', 'email_verified_at' => now()]);

        $this->actingAs($member);
        $this->assertFalse(Gate::allows('view-ratings'));
        // Archiv a Dívky měsíce jsou dostupné i bez Premium (v textech tarifu jsou uvedeny jako funkce).
        $this->get(route('account.member.archive'))->assertOk();
        $this->get(route('account.member.girls-of-month'))->assertOk();

        $plan = SubscriptionType::create([
            'name' => ['cs' => 'Premium 30', 'en' => 'Premium 30'],
            'slug' => 'premium-30',
            'audience' => SubscriptionType::AUDIENCE_MEMBER,
            'price' => 299,
            'duration_days' => 30,
            'is_active' => true,
        ]);
        MemberSubscription::create([
            'user_id' => $member->id,
            'subscription_type_id' => $plan->id,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDays(29),
            'status' => MemberSubscription::STATUS_ACTIVE,
        ]);

        $this->assertTrue(Gate::forUser($member->fresh())->allows('view-ratings'));
    }
}
