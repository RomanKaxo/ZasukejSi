<?php

namespace App\Services\Payments;

use App\Models\SubscriptionType;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Co musí platit, než se z relace Stripe stane předplatné
 * (audit 1. 12. 2026, K1 a M3).
 *
 *  · relace je zaplacená (`payment_status = paid`),
 *  · zaplacená částka odpovídá ceníku tarifu,
 *  · tatáž relace se nezpracuje dvakrát – rozhoduje unikátní index.
 */
class StripeSessionGuard
{
    public const PRODUCT_MEMBERSHIP = 'membership';

    public const PRODUCT_PROFILE = 'profile';

    /** Zaplaceno a dost? */
    public static function isPaidInFull(object $session, SubscriptionType $type, string $product): bool
    {
        if (($session->payment_status ?? null) !== 'paid') {
            Log::warning('Stripe session is not paid, nothing activated', [
                'session_id' => $session->id ?? null,
                'payment_status' => $session->payment_status ?? null,
            ]);

            return false;
        }

        $expected = self::expectedMinorAmount($type, $product, (string) ($session->currency ?? ''));
        $paid = (int) ($session->amount_total ?? 0);

        if ($expected === null || $paid < $expected) {
            // Cena se mohla mezi objednávkou a platbou změnit. Peníze ale
            // přišly, tak to musí vidět provozovatel a rozhodnout ručně.
            Log::critical('Stripe session amount does not match the plan price, nothing activated', [
                'session_id' => $session->id ?? null,
                'subscription_type_id' => $type->id,
                'expected_minor' => $expected,
                'paid_minor' => $paid,
                'currency' => $session->currency ?? null,
            ]);

            return false;
        }

        return true;
    }

    /**
     * Cena tarifu v nejmenších jednotkách měny, ve které se platilo.
     * Musí odpovídat tomu, co poslal checkout.
     */
    public static function expectedMinorAmount(SubscriptionType $type, string $product, string $currency): ?int
    {
        $currency = strtoupper($currency);

        if ($product === self::PRODUCT_PROFILE) {
            // SubscriptionCheckoutController účtuje cenu tarifu v korunách.
            return $currency === 'CZK' ? (int) round(((float) $type->price) * 100) : null;
        }

        $amount = $type->priceIn($currency);

        return $amount === null || $amount <= 0
            ? null
            : StripeGateway::amountInMinorUnits($amount, $currency);
    }

    /**
     * Zaregistruje relaci jako zpracovanou. Vrací false, když už zpracovaná
     * byla (třeba souběžným webhookem) – volající pak nic neaktivuje.
     */
    public static function claim(string $sessionId, string $product): bool
    {
        try {
            DB::table('processed_payment_sessions')->insert([
                'session_id' => $sessionId,
                'product' => $product,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return true;
        } catch (QueryException) {
            return false;
        }
    }
}
