<?php

namespace Tests\Feature;

use App\Models\MemberSubscription;
use App\Models\PaymentMethod;
use App\Models\Profile;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\SubscriptionType;
use App\Models\User;
use App\Services\Payments\PaymentMethods;
use App\Support\OfflineCheckout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Audit 1. 12. 2026 – K1, K2, M3.
 *
 * K1: the Stripe webhook verified the signature with whatever secret was
 *     configured – including none – so a forged "paid" event could hand out
 *     VIP tiers and memberships.
 * K2: without Stripe keys the paid plans were given away by default.
 * M3: the provider checkout did not check that the plan was active and meant
 *     for providers; a replayed session had no database-level guard.
 */
class PaymentSecurityTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'whsec_test_only_not_a_real_secret';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.stripe.secret' => null,
            'services.stripe.webhook_secret' => null,
        ]);
    }

    private function memberPlan(int $price = 299): SubscriptionType
    {
        return SubscriptionType::create([
            'name' => ['cs' => 'Premium', 'en' => 'Premium'],
            'slug' => 'premium-sec-'.$price,
            'audience' => SubscriptionType::AUDIENCE_MEMBER,
            'price' => $price,
            'price_czk' => $price,
            'duration_days' => 30,
            'is_active' => true,
        ]);
    }

    private function profilePlan(bool $active = true): SubscriptionType
    {
        return SubscriptionType::create([
            'name' => ['cs' => 'VIP', 'en' => 'VIP'],
            'slug' => 'vip-sec-'.($active ? 'on' : 'off'),
            'audience' => SubscriptionType::AUDIENCE_PROFILE,
            'price' => 1000,
            'duration_days' => 30,
            'is_active' => $active,
        ]);
    }

    private function member(): User
    {
        return User::factory()->create(['gender' => 'male', 'email_verified_at' => now()]);
    }

    private function provider(): User
    {
        $user = User::factory()->create(['gender' => 'female', 'email_verified_at' => now()]);
        Profile::factory()->for($user)->create(['status' => 'approved', 'is_public' => true]);

        return $user->fresh();
    }

    /** @param array<string, mixed> $session */
    private function event(array $session): string
    {
        return json_encode([
            'id' => 'evt_'.uniqid(),
            'object' => 'event',
            'type' => 'checkout.session.completed',
            'data' => ['object' => array_merge(['object' => 'checkout.session'], $session)],
        ]);
    }

    private function signature(string $payload, string $secret = self::SECRET): string
    {
        $timestamp = time();

        return 't='.$timestamp.',v1='.hash_hmac('sha256', $timestamp.'.'.$payload, $secret);
    }

    private function postWebhook(string $payload, ?string $signature)
    {
        return $this->call('POST', route('stripe.webhook'), [], [], [], array_filter([
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => $signature,
        ]), $payload);
    }

    private function paidMembershipSession(User $member, SubscriptionType $plan, array $overrides = []): array
    {
        return array_merge([
            'id' => 'cs_'.uniqid(),
            'payment_status' => 'paid',
            'amount_total' => $plan->price * 100,
            'currency' => 'czk',
            'payment_intent' => 'pi_x',
            'metadata' => ['member_user_id' => $member->id, 'subscription_type_id' => $plan->id],
        ], $overrides);
    }

    // ---- K1 -------------------------------------------------------------

    public function test_webhook_is_refused_when_no_secret_is_configured(): void
    {
        $member = $this->member();
        $plan = $this->memberPlan();
        $payload = $this->event($this->paidMembershipSession($member, $plan));

        // Signed with *some* key – there is nothing to check it against.
        $this->postWebhook($payload, $this->signature($payload))->assertStatus(503);
        $this->postWebhook($payload, null)->assertStatus(503);

        $this->assertSame(0, MemberSubscription::count());
    }

    public function test_webhook_with_a_wrong_or_missing_signature_is_rejected(): void
    {
        config(['services.stripe.webhook_secret' => self::SECRET]);

        $member = $this->member();
        $plan = $this->memberPlan();
        $payload = $this->event($this->paidMembershipSession($member, $plan));

        $this->postWebhook($payload, $this->signature($payload, 'whsec_forged'))->assertStatus(400);
        $this->postWebhook($payload, null)->assertStatus(400);

        $this->assertSame(0, MemberSubscription::count());
    }

    public function test_a_correctly_signed_paid_session_activates_the_membership(): void
    {
        config(['services.stripe.webhook_secret' => self::SECRET]);

        $member = $this->member();
        $plan = $this->memberPlan();
        $payload = $this->event($this->paidMembershipSession($member, $plan));

        $this->postWebhook($payload, $this->signature($payload))->assertOk();

        $this->assertTrue($member->fresh()->hasActiveMembership());
    }

    public function test_an_unpaid_session_activates_nothing(): void
    {
        config(['services.stripe.webhook_secret' => self::SECRET]);

        $member = $this->member();
        $plan = $this->memberPlan();
        $payload = $this->event($this->paidMembershipSession($member, $plan, ['payment_status' => 'unpaid']));

        $this->postWebhook($payload, $this->signature($payload))->assertOk();

        $this->assertSame(0, MemberSubscription::count());
    }

    public function test_a_session_paying_less_than_the_price_activates_nothing(): void
    {
        config(['services.stripe.webhook_secret' => self::SECRET]);

        $member = $this->member();
        $plan = $this->memberPlan(299);
        $payload = $this->event($this->paidMembershipSession($member, $plan, ['amount_total' => 100]));

        $this->postWebhook($payload, $this->signature($payload))->assertOk();

        $this->assertSame(0, MemberSubscription::count());
    }

    public function test_a_provider_session_paying_less_than_the_price_activates_nothing(): void
    {
        config(['services.stripe.webhook_secret' => self::SECRET]);

        $provider = $this->provider();
        $plan = $this->profilePlan();
        $payload = $this->event([
            'id' => 'cs_vip_cheap',
            'payment_status' => 'paid',
            'amount_total' => 100,
            'currency' => 'czk',
            'metadata' => ['profile_id' => $provider->profile->id, 'subscription_type_id' => $plan->id],
        ]);

        $this->postWebhook($payload, $this->signature($payload))->assertOk();
        $this->assertSame(0, Subscription::count());

        $payload = $this->event([
            'id' => 'cs_vip_ok',
            'payment_status' => 'paid',
            'amount_total' => 100000,
            'currency' => 'czk',
            'metadata' => ['profile_id' => $provider->profile->id, 'subscription_type_id' => $plan->id],
        ]);

        $this->postWebhook($payload, $this->signature($payload))->assertOk();
        $this->assertSame(1, Subscription::count());
    }

    // ---- K2 -------------------------------------------------------------

    public function test_missing_keys_do_not_give_a_membership_away_by_default(): void
    {
        $member = $this->member();
        $plan = $this->memberPlan();

        $this->assertFalse(OfflineCheckout::isEnabled());

        $this->actingAs($member)
            ->post(route('account.member.membership.checkout', $plan))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(0, MemberSubscription::count());
    }

    public function test_missing_keys_do_not_give_a_vip_tier_away_by_default(): void
    {
        $provider = $this->provider();
        $plan = $this->profilePlan();

        $this->actingAs($provider)
            ->post(route('account.subscription.checkout', $plan))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(0, Subscription::count());
    }

    public function test_offline_checkout_never_runs_in_production(): void
    {
        Setting::set(OfflineCheckout::KEY, '1');
        $this->assertTrue(OfflineCheckout::shouldHandle());

        $this->app['env'] = 'production';

        $this->assertFalse(OfflineCheckout::shouldHandle());
    }

    public function test_the_admin_is_told_that_payments_cannot_be_taken(): void
    {
        $this->assertNotNull(OfflineCheckout::adminProblem());

        config(['services.stripe.secret' => 'sk_test_x', 'services.stripe.webhook_secret' => self::SECRET]);
        PaymentMethods::sync();
        PaymentMethod::where('code', 'stripe')->update(['is_enabled' => true]);

        $this->assertNull(OfflineCheckout::adminProblem());
    }

    // ---- M3 -------------------------------------------------------------

    public function test_an_inactive_or_member_plan_cannot_be_bought_as_a_vip_tier(): void
    {
        $provider = $this->provider();

        $this->actingAs($provider)
            ->post(route('account.subscription.checkout', $this->profilePlan(false)))
            ->assertNotFound();

        $this->actingAs($provider)
            ->post(route('account.subscription.checkout', $this->memberPlan()))
            ->assertNotFound();
    }

    public function test_a_session_is_processed_only_once_even_across_products(): void
    {
        config(['services.stripe.webhook_secret' => self::SECRET]);

        $member = $this->member();
        $plan = $this->memberPlan();
        $session = $this->paidMembershipSession($member, $plan, ['id' => 'cs_once']);
        $payload = $this->event($session);

        $this->postWebhook($payload, $this->signature($payload))->assertOk();
        $this->postWebhook($payload, $this->signature($payload))->assertOk();

        $this->assertSame(1, MemberSubscription::count());
        $this->assertDatabaseHas('processed_payment_sessions', ['session_id' => 'cs_once']);
        $this->assertSame(1, \DB::table('processed_payment_sessions')->where('session_id', 'cs_once')->count());
    }
}
