<?php

namespace App\Models;

use App\Services\CountryStatsService;
use App\Support\Currencies;
use App\Support\RatingScale;
use Database\Factories\ProfileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\HasTranslations;

class Profile extends Model implements HasMedia
{
    /** @use HasFactory<ProfileFactory> */
    use HasFactory, HasTranslations, InteractsWithMedia, SoftDeletes;

    /**
     * The attributes that are translatable.
     *
     * @var array<int, string>
     */
    public $translatable = ['display_name', 'about'];

    /** Private collection holding the proof photo of a verification request. */
    public const VERIFICATION_PHOTO_COLLECTION = 'verification-photo';

    private ?array $imageOrderState = null;

    private ?Collection $orderedImages = null;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'display_name',
        'age',
        'city',
        'address',
        'country_code',
        // Promoted out of the `content` / `contacts` JSON so they can be
        // searched, filtered and sorted; kept in step by syncStructuredFields().
        'phone',
        'height_cm',
        'weight_kg',
        'bust_size',
        'nationality',
        'languages',
        'has_whatsapp',
        'has_telegram',
        'about',
        'incall',
        'outcall',
        // `content` is the attribute map (height, weight, languages, …) written
        // by ProfileForm; `content_blocks` is the admin's rich-content builder.
        // They live in separate columns because a single shared one made every
        // profile with attributes uneditable in Filament — see migration
        // 2026_08_14_000003_split_profile_content_blocks.
        'content',
        'content_blocks',
        'availability_hours',
        'local_prices',
        'global_prices',
        'price_currency',
        'auto_convert_prices',
        'contacts',
        'verified_at',
        'status',
        'is_public',
        'is_porn_actress',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'content' => 'array',
            'content_blocks' => 'array',
            'availability_hours' => 'array',
            'local_prices' => 'array',
            'global_prices' => 'array',
            'contacts' => 'array',
            'verified_at' => 'datetime',
            'is_public' => 'boolean',
            'is_porn_actress' => 'boolean',
            'auto_convert_prices' => 'boolean',
            'incall' => 'boolean',
            'outcall' => 'boolean',
        ];
    }

    /**
     * ISO-3166-1 alpha-2 codes are stored uppercase, matching `cities.country_code`.
     *
     * Every country/region feature joins these two columns, so the casing has to
     * be an invariant rather than something a case-insensitive MySQL collation
     * happens to hide. See migration 2026_08_14_000001_normalize_country_codes.
     */
    public function setCountryCodeAttribute($value): void
    {
        $this->attributes['country_code'] = $value === null || $value === ''
            ? null
            : strtoupper((string) $value);
    }

    /**
     * Physical/descriptive attributes are stored inside the `content` JSON
     * column (written by App\Livewire\ProfileForm). These accessors expose them
     * as first-class attributes so views can use `$profile->weight` instead of
     * digging into the raw array — and so a missing value fails visibly rather
     * than silently resolving to null.
     */
    protected function contentValue(string $key): mixed
    {
        $content = $this->content;

        if (! is_array($content)) {
            return null;
        }

        $value = $content[$key] ?? null;

        // ProfileForm stores empty inputs as '' or null; normalise both to null
        // so `?? $fallback` behaves as expected in the views.
        return ($value === '' || $value === null) ? null : $value;
    }

    /**
     * Column => the `content` key it mirrors.
     *
     * These values used to live only inside JSON, so nothing could search,
     * filter, sort or join on them. The JSON is still written by the forms and
     * the importer; these columns carry the same values in a shape the
     * database can work with, and are kept in step on every save.
     */
    public const STRUCTURED_FIELDS = [
        'height_cm' => 'card_height_cm',
        'weight_kg' => 'weight_kg',
        'bust_size' => 'bust_size',
        'nationality' => 'nationality',
        'languages' => 'languages',
        'has_whatsapp' => 'has_whatsapp',
        'has_telegram' => 'has_telegram',
    ];

    /**
     * Of those, the ones that are a yes/no rather than a value.
     *
     * They are `not null default false`: "nobody said" is a no, not a hole,
     * which is the opposite of how the value fields behave.
     */
    private const STRUCTURED_FLAGS = ['has_whatsapp', 'has_telegram'];

    /**
     * Keeps the columns and the JSON saying the same thing.
     *
     * Whichever side was edited wins: a form that still writes `content`
     * updates the column, and a screen that edits the column writes it back
     * into `content` so the views reading it stay correct.
     */
    public function syncStructuredFields(): void
    {
        $content = is_array($this->content) ? $this->content : [];

        foreach (self::STRUCTURED_FIELDS as $column => $key) {
            $isFlag = in_array($column, self::STRUCTURED_FLAGS, true);
            $current = $this->attributes[$column] ?? null;

            if ($this->isDirty($column)) {
                $content[$key] = $isFlag ? (bool) $current : $current;

                continue;
            }

            if ($this->isDirty('content') || $current === null) {
                $value = $content[$key] ?? null;

                $this->attributes[$column] = $isFlag
                    ? (bool) $value
                    : (($value === '' || $value === null) ? null : $value);
            }
        }

        $this->attributes['content'] = json_encode($content, JSON_UNESCAPED_UNICODE);

        // The phone works the same way round: typing it into the field writes
        // it back into the contact list the public profile is built from, and
        // editing the list updates the field.
        // A repeater hydrates NULL contacts as []; that is not an instruction
        // to erase the first phone typed into its dedicated field.
        $contactsStayedEmpty = blank($this->getOriginal('contacts')) && blank($this->contacts);
        if ($this->isDirty('phone') && (! $this->isDirty('contacts') || $contactsStayedEmpty)) {
            $this->attributes['contacts'] = json_encode(
                self::withPhone($this->contacts ?? [], $this->attributes['phone'] ?? null),
                JSON_UNESCAPED_UNICODE
            );

            return;
        }

        if ($this->isDirty('contacts') || ($this->attributes['phone'] ?? null) === null) {
            $this->attributes['phone'] = self::firstPhoneOf($this->contacts ?? []);
        }
    }

    /**
     * The profile's phone number, out of whatever shape `contacts` is in.
     *
     * ProfileForm writes a list of `{type, value}` pairs, but the column has
     * also been filled by hand and by the importer, so a flat map is just as
     * likely. The pairs are preferred; anything phone-shaped is the fallback.
     */
    public static function firstPhoneOf(mixed $contacts): ?string
    {
        if (! is_array($contacts)) {
            return null;
        }

        foreach ($contacts as $contact) {
            if (! is_array($contact)) {
                continue;
            }

            $type = strtolower((string) ($contact['type'] ?? ''));
            $value = trim((string) ($contact['value'] ?? ''));

            if ($value !== '' && ($type === 'phone' || $type === '')) {
                return mb_substr($value, 0, 32);
            }
        }

        $fallback = null;

        array_walk_recursive($contacts, function ($value, $key) use (&$fallback) {
            if ($fallback !== null || ! is_scalar($value)) {
                return;
            }

            $digits = preg_replace('/\D+/', '', (string) $value) ?? '';

            // Nine digits is the shortest thing that can be a phone number.
            if (strlen($digits) >= 9) {
                $fallback = mb_substr(trim((string) $value), 0, 32);
            }
        });

        return $fallback;
    }

    /**
     * The contact list with the phone number set to the given value.
     *
     * The existing phone entry is edited in place so its position among the
     * other contacts survives; a profile that had none gains one.
     *
     * @return array<int, mixed>
     */
    public static function withPhone(mixed $contacts, ?string $phone): array
    {
        $contacts = is_array($contacts) ? array_values($contacts) : [];

        foreach ($contacts as $index => $contact) {
            if (! is_array($contact)) {
                continue;
            }

            $type = strtolower((string) ($contact['type'] ?? ''));

            if ($type === 'phone' || $type === '') {
                if (blank($phone)) {
                    unset($contacts[$index]);

                    return array_values($contacts);
                }

                $contacts[$index]['type'] = 'phone';
                $contacts[$index]['value'] = $phone;

                return array_values($contacts);
            }
        }

        if (blank($phone)) {
            return $contacts;
        }

        $contacts[] = ['type' => 'phone', 'value' => $phone];

        return $contacts;
    }

    /**
     * Body weight in kilograms.
     */
    public function getWeightAttribute(): ?int
    {
        $value = $this->attributes['weight_kg'] ?? $this->contentValue('weight_kg');

        return $value === null ? null : (int) $value;
    }

    /**
     * Body height in centimetres.
     */
    public function getHeightAttribute(): ?int
    {
        $value = $this->attributes['height_cm'] ?? $this->contentValue('card_height_cm');

        return $value === null ? null : (int) $value;
    }

    /**
     * Bust size (A–H).
     */
    public function getBustSizeAttribute(): ?string
    {
        $value = $this->attributes['bust_size'] ?? $this->contentValue('bust_size');

        return ($value === null || $value === '') ? null : (string) $value;
    }

    /**
     * ISO country code of the profile's nationality.
     */
    public function getNationalityAttribute(): ?string
    {
        $value = $this->attributes['nationality'] ?? $this->contentValue('nationality');

        return ($value === null || $value === '') ? null : strtolower((string) $value);
    }

    /**
     * Comma separated list of spoken languages.
     */
    public function getLanguagesAttribute(): ?string
    {
        $value = $this->attributes['languages'] ?? $this->contentValue('languages');

        return ($value === null || $value === '') ? null : (string) $value;
    }

    /**
     * Whether the profile's single phone number also accepts WhatsApp.
     */
    public function getHasWhatsappAttribute(): bool
    {
        return (bool) ($this->attributes['has_whatsapp'] ?? $this->contentValue('has_whatsapp'));
    }

    /**
     * Whether the profile's single phone number also accepts Telegram.
     */
    public function getHasTelegramAttribute(): bool
    {
        return (bool) ($this->attributes['has_telegram'] ?? $this->contentValue('has_telegram'));
    }

    /**
     * The region/kraj the profile's city belongs to, looked up from the
     * `cities` table (its `admin_name` column, backfilled from
     * worldcities.csv). Not stored on the profile itself since `city` is a
     * free-text value chosen via autocomplete against that same table.
     */
    public function getRegionAttribute(): ?string
    {
        if (! $this->city) {
            return null;
        }

        return City::query()
            ->when($this->country_code, fn ($q) => $q->where('country_code', strtoupper($this->country_code)))
            ->where(function ($q) {
                $q->where('name', $this->city)->orWhere('name_ascii', $this->city);
            })
            ->value('admin_name');
    }

    /**
     * Weight converted to pounds, derived from `weight`.
     */
    public function getWeightLbsAttribute(): ?int
    {
        $weight = $this->weight;

        return $weight === null ? null : (int) round($weight * 2.20462);
    }

    /**
     * Height rendered as feet + inches (e.g. 5'6"), derived from `height`.
     */
    public function getHeightFeetAttribute(): ?string
    {
        $height = $this->height;

        if ($height === null) {
            return null;
        }

        $totalInches = (int) round($height / 2.54);
        $feet = intdiv($totalInches, 12);
        $inches = $totalInches % 12;

        return $feet."'".$inches.'"';
    }

    /**
     * Get the user that owns the profile.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the users who have favorited this profile.
     *
     * @return BelongsToMany<User, $this>
     */
    public function favoritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'profile_favorites')
            ->withTimestamps();
    }

    /**
     * Get the services associated with this profile.
     *
     * @return BelongsToMany<Service, $this>
     */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'profile_service')
            // Each service carries its own price list, one amount per currency.
            ->withPivot(['prices', 'note'])
            ->withTimestamps();
    }

    /**
     * What this profile charges for a service, in a given currency.
     *
     * Falls back to converting from whatever currency the provider did enter,
     * but only when she asked for that — an amount she typed is never
     * replaced, and a converted one is reported as such by the caller.
     */
    public function servicePrice(Service $service, ?string $currency = null): ?float
    {
        $currency = strtoupper($currency ?? Currencies::forLocale());
        $prices = $service->pivot?->prices;

        if (is_string($prices)) {
            $prices = json_decode($prices, true);
        }

        if (! is_array($prices) || $prices === []) {
            return null;
        }

        if (isset($prices[$currency]) && $prices[$currency] !== '') {
            return (float) $prices[$currency];
        }

        if (! $this->auto_convert_prices) {
            return null;
        }

        foreach ($prices as $code => $amount) {
            if ($amount === null || $amount === '') {
                continue;
            }

            $converted = Currency::convert((float) $amount, (string) $code, $currency);

            if ($converted !== null) {
                return $converted;
            }
        }

        return null;
    }

    /**
     * Get the segments associated with this profile.
     *
     * @return BelongsToMany<Segment, $this>
     */
    public function segments(): BelongsToMany
    {
        return $this->belongsToMany(Segment::class, 'profile_segment')
            ->withTimestamps();
    }

    /**
     * All segments this profile should display: manually assigned active
     * segments plus a synthetic "VIP" entry derived from the active
     * subscription. VIP is never stored in `profile_segment` — it mirrors
     * the existing isVip()/scopeVip() pattern that replaced the old
     * `is_vip` column.
     *
     * @return Collection<int, array{id: ?int, slug: string, name: string, color: string, icon: ?string, is_vip: bool}>
     */
    public function allSegments(): Collection
    {
        $badges = [];

        foreach ($this->segments->where('is_active', true) as $segment) {
            $badges[] = [
                'id' => $segment->id,
                'slug' => $segment->slug,
                'name' => $segment->name,
                'color' => $segment->color,
                'icon' => $segment->icon,
                'is_vip' => false,
            ];
        }

        if ($this->isVip()) {
            $badges[] = [
                'id' => null,
                'slug' => 'vip',
                'name' => 'VIP',
                'color' => '#FFB700',
                'icon' => 'star',
                'is_vip' => true,
            ];
        }

        return collect($badges);
    }

    /**
     * Get the ratings for this profile.
     *
     * @return HasMany<Rating, $this>
     */
    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class);
    }

    /**
     * Get the profile views for this profile.
     *
     * @return HasMany<ProfileView, $this>
     */
    public function views(): HasMany
    {
        return $this->hasMany(ProfileView::class);
    }

    /**
     * Get click views for this profile.
     *
     * @return HasMany<ProfileView, $this>
     */
    public function clickViews(): HasMany
    {
        return $this->hasMany(ProfileView::class)->where('type', ProfileView::TYPE_CLICK);
    }

    /**
     * Get impression views for this profile.
     *
     * @return HasMany<ProfileView, $this>
     */
    public function impressionViews(): HasMany
    {
        return $this->hasMany(ProfileView::class)->where('type', ProfileView::TYPE_IMPRESSION);
    }

    /**
     * Kdo a kdy profil upravil — zapisuje ProfileEditLogger.
     *
     * @return HasMany<ProfileEditLog, $this>
     */
    public function editLogs(): HasMany
    {
        return $this->hasMany(ProfileEditLog::class)->latest('created_at');
    }

    /**
     * Get all subscriptions for this profile.
     *
     * @return HasMany<Subscription, $this>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * Get the active subscription for this profile.
     *
     * @return HasOne<Subscription, $this>
     */
    public function activeSubscription(): HasOne
    {
        return $this->hasOne(Subscription::class)
            ->where('status', 'active')
            ->where('ends_at', '>', now())
            ->latest('ends_at');
    }

    /**
     * Check if the profile has an active subscription.
     *
     * Callers listing many profiles (e.g. `ProfileList`, `CountryProfiles`,
     * `ProfileSlider`) already avoid an exists() query per row by adding
     * `->withExists('activeSubscription as is_vip')` to their query. When
     * that raw attribute is present we reuse it instead of issuing a fresh
     * query, so `isVip()`/`allSegments()` stay N+1-safe for any caller that
     * follows that existing convention.
     */
    public function hasActiveSubscription(): bool
    {
        if (array_key_exists('is_vip', $this->attributes)) {
            return (bool) $this->attributes['is_vip'];
        }

        if ($this->relationLoaded('activeSubscription')) {
            return $this->activeSubscription !== null;
        }

        return $this->activeSubscription()->exists();
    }

    /**
     * Check if the profile is VIP (has any active subscription).
     */
    public function isVip(): bool
    {
        return $this->hasActiveSubscription();
    }

    /**
     * Check if the profile's owner is currently online.
     *
     * Real activity always wins. Otherwise, fall back to a simulated status
     * so the site doesn't look empty: a configured share of profiles appears
     * online at a time, deterministically per profile within a rotating
     * 20-minute window so the badge doesn't flicker on every page load.
     *
     * Setting the share to 0 in the admin turns the fallback off, leaving the
     * badge to reflect genuine activity only.
     */
    public function isOnline(): bool
    {
        if ($this->user?->isOnline()) {
            return true;
        }

        // Admin setting wins; config/site.php is the fallback before the
        // setting has ever been saved.
        $share = Setting::getInt(
            'site.online_simulation_percent',
            (int) config('site.online_simulation_percent', 0)
        );

        if ($share <= 0) {
            return false;
        }

        $window = intdiv(time(), 1200);

        return (crc32($this->id.':'.$window) % 100) < $share;
    }

    /**
     * Get the current subscription type.
     */
    public function getCurrentSubscriptionType(): ?SubscriptionType
    {
        return $this->activeSubscription?->subscriptionType;
    }

    /**
     * Scope a query to only include VIP profiles.
     */
    public function scopeVip($query)
    {
        return $query->whereHas('activeSubscription');
    }

    /**
     * Check if profile has a specific service.
     */
    public function hasService($serviceId): bool
    {
        return $this->services()->where('service_id', $serviceId)->exists();
    }

    /**
     * Toggle a service for this profile.
     */
    public function toggleService($serviceId): void
    {
        if ($this->hasService($serviceId)) {
            $this->services()->detach($serviceId);
        } else {
            $this->services()->attach($serviceId);
        }
    }

    /**
     * Scope a query to only include public profiles.
     */
    public function scopePublic($query)
    {
        return $query->where('is_public', true);
    }

    /**
     * Scope a query to only include approved profiles.
     */
    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    /**
     * Scope a query to only include verified profiles.
     */
    public function scopeVerified($query)
    {
        return $query->whereNotNull('verified_at');
    }

    /**
     * Katalogy, ze kterých je tenhle profil poskládaný.
     *
     * Víc než jeden je běžný případ: tatáž dívka inzeruje na několika webech
     * a připojením místo importu z toho vznikne jeden profil s více zdroji.
     *
     * @return HasMany<ScrapeItem, $this>
     */
    public function scrapeItems(): HasMany
    {
        return $this->hasMany(ScrapeItem::class, 'imported_profile_id');
    }

    /**
     * Scope a query to only include archived profiles.
     */
    public function scopeArchived($query)
    {
        return $query->where('status', 'archived');
    }

    /**
     * Check if the profile is verified.
     */
    public function isVerified(): bool
    {
        return ! is_null($this->verified_at);
    }

    /**
     * Check if the profile is approved.
     */
    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    /**
     * Mark the profile as verified.
     */
    public function markAsVerified(): static
    {
        $wasVerified = $this->isVerified();
        $this->verified_at = now();
        $this->save();

        // Notify user about verification
        if (! $wasVerified) {
            Notification::createTranslatedForUser(
                $this->user_id,
                'notifications.profile.verified_title',
                'notifications.profile.verified_message',
                [],
                'success'
            );
        }

        return $this;
    }

    /**
     * Mark the profile as unverified.
     */
    public function markAsUnverified(): static
    {
        $wasVerified = $this->isVerified();
        $this->verified_at = null;
        $this->save();

        // Notify user about verification removal
        if ($wasVerified) {
            Notification::createTranslatedForUser(
                $this->user_id,
                'notifications.profile.unverified_title',
                'notifications.profile.unverified_message',
                [],
                'warning'
            );
        }

        return $this;
    }

    /**
     * Boot the model and register event listeners.
     */
    protected static function booted(): void
    {
        // Every write goes through here, whichever form or importer made it,
        // so the columns and the JSON can never drift apart.
        static::saving(fn (Profile $profile) => $profile->syncStructuredFields());

        static::updating(function (Profile $profile) {
            $originalStatus = $profile->getOriginal('status');
            $newStatus = $profile->status;

            // Approval publishes the profile: the account tells the provider her
            // profile becomes visible once approved, and the listing only shows
            // approved *and* public profiles. Hiding an approved profile (e.g.
            // after a report) does not change the status, so it stays hidden.
            if ($originalStatus !== 'approved' && $newStatus === 'approved') {
                $profile->is_public = true;
            }

            // Only notify on status changes
            if ($originalStatus !== $newStatus) {
                if ($newStatus === 'approved') {
                    Notification::createTranslatedForUser(
                        $profile->user_id,
                        'notifications.profile.approved_title',
                        'notifications.profile.approved_message',
                        [],
                        'success'
                    );
                } elseif ($newStatus === 'rejected') {
                    Notification::createTranslatedForUser(
                        $profile->user_id,
                        'notifications.profile.rejected_title',
                        'notifications.profile.rejected_message',
                        [],
                        'danger'
                    );
                } elseif ($newStatus === 'pending' && $originalStatus === 'draft') {
                    // Notify admins about new profile submission
                    $admins = User::role('admin')->get();
                    foreach ($admins as $admin) {
                        Notification::createTranslatedForUser(
                            $admin->id,
                            'notifications.admin.new_profile_title',
                            'notifications.admin.new_profile_message',
                            ['name' => $profile->display_name],
                            'info'
                        );
                    }
                }
            }
        });

        // The public country/region lists carry live profile counts, which are
        // memoised because they render on every page. Any write that could move
        // a count (status, visibility, verification, city, country, deletion)
        // drops the memoised lists so the numbers never go stale.
        $forgetCountryStats = static fn () => CountryStatsService::flush();

        static::saved($forgetCountryStats);
        static::deleted($forgetCountryStats);
        static::restored($forgetCountryStats);
    }

    /**
     * Check if the profile belongs to a woman.
     */
    public function isWoman(): bool
    {
        return $this->user?->isFemale() ?? false;
    }

    /**
     * Check if the profile belongs to a man.
     */
    public function isMan(): bool
    {
        return $this->user?->isMale() ?? false;
    }

    /**
     * Register media collections for profile images and videos.
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('profile-images')
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif'])
            ->useDisk('profile-media')
            ->storeConversionsOnDisk('profile-media');

        $this->addMediaCollection('profile-video')
            ->acceptsMimeTypes(['video/mp4', 'video/webm', 'video/quicktime'])
            ->singleFile()
            ->useDisk('profile-media')
            ->storeConversionsOnDisk('profile-media');

        // Proof photo sent with a verification request. Admin-only: it is
        // never served through the public/owner media route (MediaController
        // and the admin.verification-photo route).
        $this->addMediaCollection(self::VERIFICATION_PHOTO_COLLECTION)
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp'])
            ->singleFile()
            ->useDisk('profile-media')
            ->storeConversionsOnDisk('profile-media');
    }

    /**
     * Get the verification (proof) photo submitted by the owner, if any.
     */
    public function getVerificationPhoto(): ?Media
    {
        return $this->getFirstMedia(self::VERIFICATION_PHOTO_COLLECTION);
    }

    /**
     * Get the profile video.
     */
    public function getVideo(): ?Media
    {
        return $this->getFirstMedia('profile-video');
    }

    /**
     * Get the profile video URL.
     */
    public function getVideoUrl(): ?string
    {
        $video = $this->getVideo();

        return $video ? $video->getUrl() : null;
    }

    /**
     * Check if profile has a video.
     */
    public function hasVideo(): bool
    {
        return $this->getMedia('profile-video')->isNotEmpty();
    }

    /**
     * Register media conversions for different image sizes.
     */
    public function registerMediaConversions(?Media $media = null): void
    {
        // performOnCollections() first: it lives on the Conversion, while
        // width()/sharpen() are forwarded to the image driver.
        $this->addMediaConversion('thumb')
            ->performOnCollections('profile-images')
            ->width(300)
            ->height(300)
            ->sharpen(10);

        $this->addMediaConversion('medium')
            ->performOnCollections('profile-images')
            ->width(600)
            ->height(600)
            ->sharpen(10);
    }

    /**
     * Get the first profile image URL.
     */
    public function getFirstImageUrl($conversion = null): ?string
    {
        $firstImage = $this->getAllImages()->first();

        if (! $firstImage) {
            return null;
        }

        return $conversion ? $firstImage->getUrl($conversion) : $firstImage->getUrl();
    }

    /**
     * Get the first profile image as thumbnail.
     */
    public function getFirstImageThumbUrl(): ?string
    {
        return $this->getFirstImageUrl('thumb');
    }

    /**
     * Get all profile images.
     */
    public function getAllImages()
    {
        // Unattached uploads on an unsaved model are owned by MediaLibrary.
        if (! $this->exists) {
            return $this->getMedia('profile-images')
                ->sortByDesc(fn ($media) => (bool) $media->getCustomProperty('is_main', false))
                ->values();
        }

        // Compare raw ordering inputs: additions, removals, reloading the
        // relation and an in-place change of the main photo all invalidate it.
        $state = [];
        foreach ($this->media as $media) {
            $state[] = [spl_object_id($media), $media->getRawOriginal('id'),
                $media->getAttributes()['collection_name'] ?? null,
                $media->getAttributes()['order_column'] ?? null,
                $media->getAttributes()['custom_properties'] ?? null];
        }

        if ($this->orderedImages !== null && $state === $this->imageOrderState) {
            // Preserve the old API's independent, mutable collection per call.
            return clone $this->orderedImages;
        }

        $this->imageOrderState = $state;
        // The photo selected in account settings must lead every public gallery.
        $this->orderedImages = $this->getMedia('profile-images')
            ->sortByDesc(fn ($media) => (bool) $media->getCustomProperty('is_main', false))
            ->values();

        return clone $this->orderedImages;
    }

    /**
     * Check if profile has multiple images.
     */
    public function hasMultipleImages(): bool
    {
        return $this->getMedia('profile-images')->count() > 1;
    }

    /**
     * Get the average rating for this profile, on the 1-5 star scale.
     *
     * Derived from the stored percentages rather than the whole-star mirror,
     * so a profile rated 70% averages 3.5 and not the 4 that made 70% look
     * like 80% everywhere it was displayed.
     */
    public function getAverageRating(): float
    {
        return RatingScale::toStars($this->getAveragePercentage());
    }

    /**
     * Get the average rating as the percentage it was actually given as.
     */
    public function getAveragePercentage(): float
    {
        // Prefer the eager-loaded aggregate when the query supplied one, so
        // listing pages do not issue a query per card. Tested with
        // array_key_exists rather than ??, because a profile with no ratings
        // has the key present and null — which would otherwise fall through
        // to a query for every card on the page.
        $average = array_key_exists('ratings_avg_percentage', $this->attributes)
            ? $this->attributes['ratings_avg_percentage']
            : $this->ratings()->avg('percentage');

        return round((float) ($average ?? 0), 1);
    }

    /**
     * Get the total number of ratings for this profile.
     */
    public function getTotalRatings(): int
    {
        if (array_key_exists('ratings_count', $this->attributes)) {
            return (int) $this->attributes['ratings_count'];
        }

        return $this->ratings()->count();
    }

    /**
     * Get the star rating a specific user gave this profile.
     */
    public function getUserRating($userId): ?int
    {
        if (! $userId) {
            return null;
        }

        $rating = $this->ratings()->where('user_id', $userId)->first();

        return $rating ? $rating->rating : null;
    }

    /**
     * Get the percentage a specific user gave this profile.
     */
    public function getUserPercentage($userId): ?int
    {
        if (! $userId) {
            return null;
        }

        return $this->ratings()->where('user_id', $userId)->value('percentage');
    }

    /**
     * Check if a user has rated this profile.
     */
    public function hasUserRated($userId): bool
    {
        if (! $userId) {
            return false;
        }

        return $this->ratings()->where('user_id', $userId)->exists();
    }

    /**
     * Reasons a rating attempt can be refused. Returned by rateBy() so callers
     * can map them onto their own translated messages.
     */
    public const RATE_OK = 'ok';

    public const RATE_NOT_LOGGED_IN = 'not_logged_in';

    public const RATE_NOT_MEMBER = 'not_member';

    public const RATE_OWN_PROFILE = 'own_profile';

    public const RATE_INVALID = 'invalid';

    /**
     * Record a star rating (1–5) from a user.
     *
     * This is the single authoritative implementation shared by the
     * ProfileRating and MemberRatings Livewire components — previously each had
     * its own copy with different authorization rules (only one checked that the
     * rater was a member, and neither prevented rating your own profile).
     *
     * @return string One of the self::RATE_* constants.
     */
    public function rateBy(?User $user, int $stars): string
    {
        if ($stars < 1 || $stars > 5) {
            return self::RATE_INVALID;
        }

        return $this->rateByPercentage($user, $stars * 20);
    }

    /**
     * Record a rating given as a percentage (1-100).
     *
     * The percentage is what the member actually chose, so it is what gets
     * stored. `rating` is written alongside it as the whole-star mirror that
     * ordering queries and the admin table read.
     *
     * @return string One of the self::RATE_* constants.
     */
    public function rateByPercentage(?User $user, int $percentage): string
    {
        if (! $user) {
            return self::RATE_NOT_LOGGED_IN;
        }

        if ($percentage < 1 || $percentage > 100) {
            return self::RATE_INVALID;
        }

        // Only male members rate profiles; providers cannot rate.
        if (! $user->isMale()) {
            return self::RATE_NOT_MEMBER;
        }

        if ($this->user_id === $user->id) {
            return self::RATE_OWN_PROFILE;
        }

        $stars = RatingScale::toWholeStars($percentage);
        $isNewRating = ! $this->ratings()->where('user_id', $user->id)->exists();

        Rating::updateOrCreate(
            ['profile_id' => $this->id, 'user_id' => $user->id],
            ['rating' => $stars, 'percentage' => $percentage]
        );

        unset($this->ratings_count, $this->ratings_avg_percentage);

        if ($isNewRating && $this->user_id) {
            Notification::createTranslatedForUser(
                $this->user_id,
                'notifications.rating.received_title',
                'notifications.rating.received_message',
                ['stars' => $stars],
                $percentage >= RatingScale::THRESHOLD_GOOD
                    ? 'success'
                    : ($percentage >= RatingScale::THRESHOLD_FAIR ? 'info' : 'warning')
            );
        }

        return self::RATE_OK;
    }
}
