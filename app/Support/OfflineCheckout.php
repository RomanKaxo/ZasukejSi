<?php

namespace App\Support;

use App\Models\PaymentMethod;
use App\Models\Setting;
use App\Services\Payments\PaymentMethods;
use App\Services\Payments\StripeGateway;

/**
 * Walking the order through when there is no payment gateway.
 *
 * Without Stripe keys the checkout stopped at „Platby nejsou momentálně
 * dostupné" and the plans could not be bought at all — which made the whole
 * flow, including the confirmation screen and the state that follows it,
 * impossible to see or test.
 *
 * So the order completes without a payment. Two things keep that honest:
 *
 *   · it only engages when Stripe is genuinely not configured, so adding the
 *     keys switches real payments back on by itself;
 *   · every subscription it creates is marked `manual`, so an operator can
 *     always tell which ones were never paid for.
 *
 * Audit 1. 12. 2026 (K2): it used to be ON by default, so a production
 * deployment that lost or never got its Stripe keys gave every paid plan away.
 * It now fails closed:
 *
 *   · OFF unless an admin switches it on (for a test environment),
 *   · never in the `production` environment, whatever the switch says,
 *   · the admin is told plainly when payments cannot be taken (adminProblem).
 */
class OfflineCheckout
{
    public const KEY = 'payments.offline_checkout';

    /** Marker written into the subscription's metadata. */
    public const SOURCE = 'manual';

    public static function isEnabled(): bool
    {
        return Setting::getBool(self::KEY, false);
    }

    /** Whether this order should be completed without taking money. */
    public static function shouldHandle(): bool
    {
        return ! StripeGateway::isConfigured()
            && self::isEnabled()
            && ! app()->environment('production');
    }

    /**
     * What stops customers from paying, in words for the administrator –
     * or null when card payments are ready.
     */
    public static function adminProblem(): ?string
    {
        if (! StripeGateway::isConfigured()) {
            return 'Chybí tajný klíč Stripe: placené tarify nejde koupit kartou'
                .(self::shouldHandle() ? ' (testovací režim je vydává bez platby).' : '. Zákazník uvidí „Platby nejsou dostupné".');
        }

        if (! StripeGateway::canVerifyWebhooks()) {
            return 'Chybí podpis webhooku Stripe: zaplacené objednávky se neaktivují, web oznámení o platbě odmítne.';
        }

        $stripe = PaymentMethods::find(PaymentMethod::CODE_STRIPE);
        if ($stripe && ! $stripe->is_enabled) {
            return 'Platba kartou je v administraci vypnutá.';
        }

        return null;
    }

    /**
     * Metadata stamped onto a subscription created this way.
     *
     * @return array<string, mixed>
     */
    public static function metadata(): array
    {
        return [
            'source' => self::SOURCE,
            'paid' => false,
            'granted_at' => now()->toIso8601String(),
        ];
    }

    /** Whether a stored subscription came through this path. */
    public static function wasManual(?array $metadata): bool
    {
        return ($metadata['source'] ?? null) === self::SOURCE;
    }
}
