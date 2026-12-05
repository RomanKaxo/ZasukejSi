<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * `starts_at` and `ends_at` stay null until the subscription is activated
 * (migration 2026_08_20_000004 made them nullable; the analyser does not read
 * `->change()`, so the type is stated here).
 *
 * The payment columns come from migration 2026_08_20_000003, which adds them in
 * a loop over two tables that the analyser cannot follow.
 *
 * @property Carbon|null $starts_at
 * @property Carbon|null $ends_at
 * @property string|null $payment_method
 * @property string|null $payment_reference
 * @property Carbon|null $paid_at
 * @property int|null $payment_confirmed_by
 */
class Subscription extends Model
{
    use HasFactory;

    protected $fillable = [
        'profile_id',
        'subscription_type_id',
        'starts_at',
        'ends_at',
        'status',
        'cancelled_at',
        'auto_renew',
        'expiring_notified_at',
        'notes',
        'metadata',
        'payment_method',
        'payment_reference',
        'paid_at',
        'payment_confirmed_by',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'paid_at' => 'datetime',
            'expiring_notified_at' => 'datetime',
            'auto_renew' => 'boolean',
            'metadata' => 'array',
        ];
    }

    // Status constants
    public const STATUS_ACTIVE = 'active';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_PENDING = 'pending';

    public static function statuses(): array
    {
        return [
            self::STATUS_ACTIVE => __('subscriptions.status.active'),
            self::STATUS_EXPIRED => __('subscriptions.status.expired'),
            self::STATUS_CANCELLED => __('subscriptions.status.cancelled'),
            self::STATUS_PENDING => __('subscriptions.status.pending'),
        ];
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE)
            ->where('ends_at', '>', now());
    }

    public function scopeExpired($query)
    {
        return $query->where(function ($q) {
            $q->where('status', self::STATUS_EXPIRED)
                ->orWhere(function ($q2) {
                    $q2->where('status', self::STATUS_ACTIVE)
                        ->where('ends_at', '<=', now());
                });
        });
    }

    public function scopeExpiring($query, int $days = 7)
    {
        return $query->where('status', self::STATUS_ACTIVE)
            ->whereBetween('ends_at', [now(), now()->addDays($days)]);
    }

    public function scopeForProfile($query, $profileId)
    {
        return $query->where('profile_id', $profileId);
    }

    // Relationships
    /**
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    /**
     * @return BelongsTo<SubscriptionType, $this>
     */
    public function subscriptionType(): BelongsTo
    {
        return $this->belongsTo(SubscriptionType::class);
    }

    /**
     * @return HasMany<SubscriptionLog, $this>
     */
    public function logs(): HasMany
    {
        return $this->hasMany(SubscriptionLog::class)->latest();
    }

    // Helpers
    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE && $this->ends_at !== null && $this->ends_at->isFuture();
    }

    public function isExpired(): bool
    {
        return $this->status === self::STATUS_EXPIRED || ($this->ends_at !== null && $this->ends_at->isPast());
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    public function getDaysRemainingAttribute(): int
    {
        // Objednávka čekající na platbu převodem datum konce ještě nemá.
        if ($this->ends_at === null || $this->ends_at->isPast()) {
            return 0;
        }

        return (int) now()->diffInDays($this->ends_at, false);
    }

    public function getIsExpiringAttribute(): bool
    {
        return $this->isActive() && $this->days_remaining <= 7;
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_ACTIVE => $this->is_expiring ? 'warning' : 'success',
            self::STATUS_EXPIRED => 'danger',
            self::STATUS_CANCELLED => 'gray',
            self::STATUS_PENDING => 'info',
            default => 'gray',
        };
    }

    // Actions
    public function renew(?int $days = null): self
    {
        $days = $days ?? $this->subscriptionType->duration_days;
        $baseDate = $this->ends_at !== null && $this->ends_at->isFuture() ? $this->ends_at : now();

        $this->update([
            'ends_at' => $baseDate->addDays($days),
            'status' => self::STATUS_ACTIVE,
            // New period, so the expiry warning is owed again.
            'expiring_notified_at' => null,
        ]);

        $this->logAction('renewed', [
            'days_added' => $days,
            'new_end_date' => $this->ends_at->toDateTimeString(),
        ]);

        return $this;
    }

    public function cancel(?string $reason = null): self
    {
        $this->update([
            'status' => self::STATUS_CANCELLED,
            'cancelled_at' => now(),
        ]);

        $this->logAction('cancelled', [
            'reason' => $reason,
            'cancelled_at' => now()->toDateTimeString(),
        ]);

        return $this;
    }

    public function expire(): self
    {
        $this->update([
            'status' => self::STATUS_EXPIRED,
        ]);

        $this->logAction('expired');

        return $this;
    }

    public function logAction(string $action, array $metadata = []): SubscriptionLog
    {
        return $this->logs()->create([
            'user_id' => auth()->id(),
            'action' => $action,
            'metadata' => $metadata,
        ]);
    }

    // Boot
    protected static function booted(): void
    {
        static::created(function (Subscription $subscription) {
            $subscription->logAction('created', [
                'subscription_type' => $subscription->subscriptionType->name,
                'starts_at' => $subscription->starts_at?->toDateTimeString(),
                'ends_at' => $subscription->ends_at?->toDateTimeString(),
            ]);

            // Objednávka zaplacená převodem ještě neběží a data nemá. Zpráva
            // „vaše předplatné platí do —" by byla nepravdivá; ta správná
            // přijde, až se platba potvrdí.
            if ($subscription->profile && $subscription->ends_at !== null) {
                Notification::createForUser(
                    $subscription->profile->user_id,
                    __('notifications.subscription.created_title'),
                    __('notifications.subscription.created_message', [
                        'type' => $subscription->subscriptionType->name,
                        'ends_at' => $subscription->ends_at->format('d.m.Y'),
                    ]),
                    'success'
                );
            }
        });

        static::updating(function (Subscription $subscription) {
            $originalStatus = $subscription->getOriginal('status');
            $newStatus = $subscription->status;

            // Auto-expire if end date has passed
            if ($subscription->status === self::STATUS_ACTIVE && $subscription->ends_at !== null && $subscription->ends_at->isPast()) {
                $subscription->status = self::STATUS_EXPIRED;
                $newStatus = self::STATUS_EXPIRED;
            }

            // Notify on status changes
            if ($originalStatus !== $newStatus && $subscription->profile) {
                $userId = $subscription->profile->user_id;

                if ($newStatus === self::STATUS_EXPIRED) {
                    Notification::createForUser(
                        $userId,
                        __('notifications.subscription.expired_title'),
                        __('notifications.subscription.expired_message'),
                        'danger'
                    );
                } elseif ($newStatus === self::STATUS_CANCELLED) {
                    Notification::createForUser(
                        $userId,
                        __('notifications.subscription.cancelled_title'),
                        __('notifications.subscription.cancelled_message'),
                        'warning'
                    );
                } elseif ($newStatus === self::STATUS_ACTIVE && $originalStatus !== self::STATUS_ACTIVE) {
                    // Renewed or reactivated
                    Notification::createForUser(
                        $userId,
                        __('notifications.subscription.renewed_title'),
                        __('notifications.subscription.renewed_message', [
                            'ends_at' => $subscription->ends_at?->format('d.m.Y') ?? '—',
                        ]),
                        'success'
                    );
                }
            }
        });
    }
}
