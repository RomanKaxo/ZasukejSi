<?php

namespace App\Support;

use App\Models\Message;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Kdo komu smí psát (audit 1. 12. 2026, M6).
 *
 * Zprávy slouží ke kontaktu člena s poskytovatelkou. Dřív šlo psát komukoli
 * podle ID – i administrátorům a mezi členy navzájem – a nešlo nikoho
 * zablokovat.
 *
 *  · člen (muž) ↔ poskytovatelka (žena); stejné pohlaví ne,
 *  · administrátor smí psát komukoli; administrátorovi jen jako odpověď
 *    v konverzaci, kterou začal on,
 *  · kdo někoho zablokoval nebo byl zablokován, si s ním nepíše.
 */
class MessagingRules
{
    /** Proč psát nejde (klíč překladu), nebo null, když jde. */
    public static function refusal(User $from, User $to): ?string
    {
        if ($from->id === $to->id) {
            return 'front.messages.cannot_message_self';
        }

        if (self::isBlocked($from, $to)) {
            return self::hasBlocked($from, $to)
                ? 'front.messages.you_blocked'
                : 'front.messages.cannot_message_blocked';
        }

        if (self::isAdmin($from)) {
            return null;
        }

        if (self::isAdmin($to)) {
            $adminStarted = Message::query()
                ->where('from_user_id', $to->id)
                ->where('to_user_id', $from->id)
                ->exists();

            return $adminStarted ? null : 'front.messages.cannot_message_user';
        }

        $pair = [$from->gender, $to->gender];
        sort($pair);

        return $pair === ['female', 'male'] ? null : 'front.messages.cannot_message_user';
    }

    public static function hasBlocked(User $user, User $other): bool
    {
        return DB::table('message_blocks')
            ->where('user_id', $user->id)
            ->where('blocked_user_id', $other->id)
            ->exists();
    }

    public static function isBlocked(User $a, User $b): bool
    {
        return self::hasBlocked($a, $b) || self::hasBlocked($b, $a);
    }

    public static function block(User $user, User $other): void
    {
        DB::table('message_blocks')->insertOrIgnore([
            'user_id' => $user->id,
            'blocked_user_id' => $other->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public static function unblock(User $user, User $other): void
    {
        DB::table('message_blocks')
            ->where('user_id', $user->id)
            ->where('blocked_user_id', $other->id)
            ->delete();
    }

    private static function isAdmin(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'super_admin']);
    }
}
