<?php

namespace Tests\Feature;

use App\Models\MemberSubscription;
use App\Models\Profile;
use App\Models\Subscription;
use App\Models\SubscriptionType;
use App\Models\User;
use Database\Seeders\CurrencySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Objednávka zaplacená převodem čeká na platbu a nemá začátek ani konec.
 *
 * Auditní analýza (Larastan) ukázala, že pomocné metody modelů volaly
 * `ends_at->isPast()` bez kontroly. U takové objednávky by spadly na
 * „Call to a member function isPast() on null“, například při zobrazení
 * stavu nebo při potvrzení platby administrátorem.
 */
class PendingSubscriptionDatesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CurrencySeeder::class);
    }

    private function plan(string $audience): SubscriptionType
    {
        return SubscriptionType::create([
            'name' => ['cs' => 'Plán', 'en' => 'Plan'],
            'slug' => 'plan-'.$audience,
            'audience' => $audience,
            'price' => 300,
            'price_czk' => 300,
            'duration_days' => 30,
            'is_active' => true,
        ]);
    }

    public function test_a_pending_provider_order_without_dates_does_not_crash(): void
    {
        $user = User::factory()->create(['gender' => 'female']);
        $profile = Profile::factory()->create(['user_id' => $user->id]);

        $subscription = Subscription::create([
            'profile_id' => $profile->id,
            'subscription_type_id' => $this->plan('profile')->id,
            'status' => Subscription::STATUS_PENDING,
        ])->fresh();

        $this->assertNull($subscription->ends_at);
        $this->assertFalse($subscription->isActive());
        $this->assertFalse($subscription->isExpired());
        $this->assertSame(0, $subscription->days_remaining);
        $this->assertFalse($subscription->is_expiring);
        $this->assertSame('info', $subscription->status_color);
    }

    public function test_a_pending_provider_order_can_be_renewed_and_gets_its_dates(): void
    {
        $user = User::factory()->create(['gender' => 'female']);
        $profile = Profile::factory()->create(['user_id' => $user->id]);

        $subscription = Subscription::create([
            'profile_id' => $profile->id,
            'subscription_type_id' => $this->plan('profile')->id,
            'status' => Subscription::STATUS_PENDING,
        ])->fresh();

        $subscription->renew();

        $subscription->refresh();
        $this->assertSame(Subscription::STATUS_ACTIVE, $subscription->status);
        $this->assertNotNull($subscription->ends_at);
        $this->assertTrue($subscription->isActive());
        $this->assertTrue($subscription->ends_at->isFuture());
    }

    public function test_a_pending_member_order_without_dates_does_not_crash(): void
    {
        $user = User::factory()->create(['gender' => 'male']);

        $membership = MemberSubscription::create([
            'user_id' => $user->id,
            'subscription_type_id' => $this->plan('member')->id,
            'status' => MemberSubscription::STATUS_PENDING,
        ])->fresh();

        $this->assertNull($membership->ends_at);
        $this->assertFalse($membership->isActive());
        $this->assertFalse($membership->isExpired());
        $this->assertSame(0, $membership->days_remaining);
        $this->assertFalse($membership->is_expiring);

        $membership->renew();

        $membership->refresh();
        $this->assertSame(MemberSubscription::STATUS_ACTIVE, $membership->status);
        $this->assertTrue($membership->isActive());
    }
}
