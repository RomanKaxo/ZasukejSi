<?php

namespace Tests\Feature;

use App\Models\PaymentMethod;
use App\Services\Payments\StripeGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Audit 1. 12. 2026, Z2: Stripe keys entered in the admin were stored as
 * readable JSON. They are now encrypted at rest with the application key.
 */
class PaymentSettingsEncryptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_are_encrypted_in_the_database(): void
    {
        PaymentMethod::create([
            'code' => PaymentMethod::CODE_STRIPE,
            'is_enabled' => true,
            'settings' => ['secret_key' => 'sk_test_visible_marker', 'webhook_secret' => 'whsec_visible_marker'],
        ]);

        $raw = (string) DB::table('payment_methods')->where('code', 'stripe')->value('settings');

        $this->assertStringNotContainsString('sk_test_visible_marker', $raw);
        $this->assertStringNotContainsString('whsec_visible_marker', $raw);
        $this->assertSame('sk_test_visible_marker', PaymentMethod::where('code', 'stripe')->first()->setting('secret_key'));
        $this->assertSame('sk_test_visible_marker', StripeGateway::secret());
    }

    public function test_the_migration_encrypts_existing_plain_values(): void
    {
        DB::table('payment_methods')->insert([
            'code' => PaymentMethod::CODE_STRIPE,
            'is_enabled' => true,
            'sort_order' => 0,
            'settings' => json_encode(['secret_key' => 'sk_test_legacy_plain']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $migration = require database_path('migrations/2026_12_01_000002_encrypt_payment_method_settings.php');
        $migration->up();
        // Running it twice must not double-encrypt.
        $migration->up();

        $raw = (string) DB::table('payment_methods')->where('code', 'stripe')->value('settings');

        $this->assertStringNotContainsString('sk_test_legacy_plain', $raw);
        $this->assertSame(['secret_key' => 'sk_test_legacy_plain'], json_decode(Crypt::decryptString($raw), true));
        $this->assertSame('sk_test_legacy_plain', PaymentMethod::where('code', 'stripe')->first()->setting('secret_key'));
    }
}
