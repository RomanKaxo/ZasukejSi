<?php

namespace App\Support;

use App\Models\MemberSubscription;
use App\Models\Profile;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * What "premium" means in the admin users list (client request 5. 12. 2026).
 *
 * Two different products share the word, split by the gender stored on the user:
 *
 *   · men:   an active {@see MemberSubscription} (the "Premium členství" that
 *            unlocks ratings), keyed by `user_id`;
 *   · women: an active {@see Subscription} (VIP and the other listing plans) on
 *            the woman's own profile, keyed by `profile_id`. A soft-deleted
 *            profile does not count.
 *
 * "Active" is exactly what both models and `subscriptions:lifecycle` mean by
 * it: status `active` AND `ends_at` in the future. The status column alone is
 * not enough, because a lapsed row stays `active` until the nightly command
 * flips it. Pending (bank transfer not yet confirmed), expired and cancelled
 * rows never count. The scopes live on the models; this class only applies them.
 *
 * A user without gender, or a man who owns a profile, is judged by his gender
 * only: the figures and the "Premium do" column always agree with each other.
 *
 * "Premium do" is the latest `ends_at` among those active rows, null when none.
 */
class UserPremium
{
    /**
     * Narrow a users query to the men with an active membership.
     *
     * @param  Builder<User>  $users
     * @return Builder<User>
     */
    public static function men(Builder $users): Builder
    {
        return $users->where('users.gender', 'male')
            ->whereHas('memberSubscriptions', fn ($q) => $q->active());
    }

    /**
     * Narrow a users query to the women whose profile has an active subscription.
     *
     * @param  Builder<User>  $users
     * @return Builder<User>
     */
    public static function women(Builder $users): Builder
    {
        return $users->where('users.gender', 'female')
            ->whereHas('profile.subscriptions', fn ($q) => $q->active());
    }

    /**
     * Correlated sub-selects for `addSelect()`, so one list query carries the
     * expiry of both kinds of premium and nothing is fetched per row.
     *
     * @return array<string, Builder<*>>
     */
    public static function untilSelect(): array
    {
        return [
            'member_premium_until' => MemberSubscription::query()->active()
                ->whereColumn('member_subscriptions.user_id', 'users.id')
                ->selectRaw('max(member_subscriptions.ends_at)'),

            'provider_premium_until' => Subscription::query()->active()
                ->whereIn('subscriptions.profile_id', Profile::query()->select('profiles.id')->whereColumn('profiles.user_id', 'users.id'))
                ->selectRaw('max(subscriptions.ends_at)'),
        ];
    }

    /** "Premium do" of a user loaded with {@see untilSelect()}; null without premium. */
    public static function until(User $user): ?Carbon
    {
        $value = match ($user->gender) {
            'male' => $user->getAttribute('member_premium_until'),
            'female' => $user->getAttribute('provider_premium_until'),
            default => null,
        };

        return $value ? Carbon::parse($value) : null;
    }
}
