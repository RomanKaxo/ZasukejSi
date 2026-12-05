<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'gender',
        'password',
    ];

    /**
     * Check if the user is female.
     */
    public function isFemale(): bool
    {
        return $this->gender === 'female';
    }

    /**
     * Check if the user is male.
     */
    public function isMale(): bool
    {
        return $this->gender === 'male';
    }

    /**
     * Check if the user was active in the last 5 minutes.
     */
    public function isOnline(): bool
    {
        return $this->last_activity && (time() - $this->last_activity) < 300;
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Get the user's profile.
     *
     * @return HasOne<Profile, $this>
     */
    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class);
    }

    /**
     * Get the user's notifications.
     *
     * @return HasMany<Notification, $this>
     */
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    /**
     * Get messages sent by this user.
     *
     * @return HasMany<Message, $this>
     */
    public function sentMessages(): HasMany
    {
        return $this->hasMany(Message::class, 'from_user_id');
    }

    /**
     * Get messages received by this user.
     *
     * @return HasMany<Message, $this>
     */
    public function receivedMessages(): HasMany
    {
        return $this->hasMany(Message::class, 'to_user_id');
    }

    /**
     * Get profiles this user has favorited.
     *
     * @return BelongsToMany<Profile, $this>
     */
    public function favoriteProfiles(): BelongsToMany
    {
        return $this->belongsToMany(Profile::class, 'profile_favorites')
            ->withTimestamps();
    }

    /**
     * Check if the user has favorited a profile.
     */
    public function hasFavorited(Profile $profile): bool
    {
        return $this->favoriteProfiles()->where('profile_id', $profile->id)->exists();
    }

    /**
     * Toggle favorite status for a profile.
     */
    public function toggleFavorite(Profile $profile): bool
    {
        if ($this->hasFavorited($profile)) {
            $this->favoriteProfiles()->detach($profile->id);

            return false;
        }

        $this->favoriteProfiles()->attach($profile->id);

        return true;
    }

    /**
     * Check if the user has VIP access to view VIP profiles.
     */
    public function hasVipAccess(): bool
    {
        return $this->hasRole('admin') || $this->hasRole('vip');
    }

    /**
     * Paid memberships held by this user.
     *
     * Distinct from Profile::subscriptions(), which are the VIP tiers a
     * provider buys for her listing. See migration 2026_08_14_000005.
     *
     * @return HasMany<MemberSubscription, $this>
     */
    public function memberSubscriptions(): HasMany
    {
        return $this->hasMany(MemberSubscription::class);
    }

    /**
     * The membership currently in force, if any.
     *
     * @return HasOne<MemberSubscription, $this>
     */
    public function activeMembership(): HasOne
    {
        return $this->hasOne(MemberSubscription::class)
            ->where('status', MemberSubscription::STATUS_ACTIVE)
            ->where('ends_at', '>', now())
            ->latest('ends_at');
    }

    /**
     * Whether the user currently holds a paid membership.
     *
     * Reuses a `has_membership` attribute when the caller has already added
     * `->withExists('activeMembership as has_membership')`, mirroring the
     * N+1-safe pattern Profile::hasActiveSubscription() established.
     */
    public function hasActiveMembership(): bool
    {
        if (array_key_exists('has_membership', $this->attributes)) {
            return (bool) $this->attributes['has_membership'];
        }

        return $this->activeMembership()->exists();
    }

    /**
     * When the current membership lapses — the date the "Vaše Premium členství
     * platí do …" banner reports. Null when there is no membership.
     */
    public function membershipEndsAt(): ?Carbon
    {
        return $this->activeMembership?->ends_at;
    }

    /**
     * Whether this user may see profile ratings.
     *
     * The design keeps ratings behind a lock and sells the key as the Premium
     * membership. Providers see them as part of running a listing, and admins
     * always do.
     */
    public function canSeeRatings(): bool
    {
        return $this->hasRole('admin')
            || $this->isFemale()
            || $this->hasActiveMembership();
    }

    /**
     * Determine if the user can access the Filament admin panel.
     * Only users with the 'admin' role can access the panel.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->hasRole('admin');
    }
}
