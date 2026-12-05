<?php

namespace App\Support;

use App\Models\Country;
use App\Models\Profile;
use App\Models\User;
use Collator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Country and city of a user in the admin users list (client request 5. 12. 2026).
 *
 * The `users` table has no location. It lives on the user's profile
 * (`profiles.country_code`, `profiles.city`, one profile per user), so:
 *
 *   · users without a profile (typically the men) have no country and no city:
 *     they never match a location filter and sort after everybody else;
 *   · a soft-deleted profile is ignored, like everywhere else;
 *   · profiles without a user (scraped listings) are not users and are not
 *     offered as countries or cities.
 *
 * Nothing is derived or guessed; the lists below only contain values that a
 * real user's profile carries.
 */
class UserLocation
{
    /** The only country with a city filter: its cities are the ones worth narrowing to. */
    public const CZECHIA = 'CZ';

    /**
     * Countries that at least one user's profile is in, code => name in the
     * current admin language (the Country override if set, else the ISO name),
     * alphabetical for that language.
     *
     * @return array<string, string>
     */
    public static function countries(): array
    {
        $codes = self::userProfiles()
            ->whereNotNull('country_code')->where('country_code', '!=', '')
            ->distinct()->pluck('country_code');

        $overrides = Country::query()->whereIn('code', $codes)->get()->keyBy('code');

        // display_name already falls back to the ISO name, so a missing row is
        // the only case that needs it here.
        $names = $codes->mapWithKeys(function (string $code) use ($overrides) {
            $country = $overrides->get($code);

            return [$code => $country instanceof Country ? $country->display_name : Country::isoName($code)];
        })->all();

        // intl is optional on some hosts (and in the dev server); without it
        // names are compared with diacritics folded, which only differs from
        // the locale's rules for rare cases such as the Czech "ch".
        $collator = class_exists(Collator::class) ? new Collator(app()->getLocale()) : null;
        uasort($names, fn (string $a, string $b) => $collator
            ? $collator->compare($a, $b)
            : strcasecmp(Str::ascii($a), Str::ascii($b)));

        return $names;
    }

    /**
     * Cities of Czech users' profiles, city => city.
     *
     * @return array<string, string>
     */
    public static function czechCities(): array
    {
        return self::userProfiles()
            ->where('country_code', self::CZECHIA)
            ->whereNotNull('city')->where('city', '!=', '')
            ->distinct()->orderBy('city')->pluck('city', 'city')->all();
    }

    /**
     * Keep the users whose profile is in the country and, only for the Czech
     * Republic, in the city. A city sent along with another country is ignored.
     *
     * @param  Builder<User>  $users
     * @param  array{country?: ?string, city?: ?string}  $data
     * @return Builder<User>
     */
    public static function filter(Builder $users, array $data): Builder
    {
        $country = $data['country'] ?? null;
        $city = $country === self::CZECHIA ? ($data['city'] ?? null) : null;

        return $users->when(filled($country), fn (Builder $q) => $q->whereHas(
            'profile',
            fn ($profile) => $profile->where('country_code', $country)
                ->when(filled($city), fn ($p) => $p->where('city', $city)),
        ));
    }

    /**
     * Sort by the country's name in the admin language, in SQL. Names live in
     * lang files, not in the database, so the (few) countries in use are ranked
     * in PHP and handed to a CASE; users without a country go last either way.
     * City is the second key, the user id the last, so paging is stable.
     *
     * @param  Builder<User>  $users
     * @param  array<string, string>  $countries  {@see countries()}, already in name order
     * @return Builder<User>
     */
    public static function orderByCountry(Builder $users, string $direction, array $countries): Builder
    {
        if ($countries === []) {
            return $users;
        }

        $country = self::profileColumn('country_code');
        $case = 'CASE ('.$country->toSql().')'.str_repeat(' WHEN ? THEN ?', count($countries)).' END';

        $bindings = $country->getBindings();
        foreach (array_keys($countries) as $rank => $code) {
            array_push($bindings, $code, $rank);
        }

        $users->orderByRaw("($case) IS NULL", $bindings)
            ->orderByRaw($case.' '.self::direction($direction), $bindings);

        return self::orderByCity($users, 'asc');
    }

    /**
     * Sort by city in SQL, users without one last either way.
     *
     * @param  Builder<User>  $users
     * @return Builder<User>
     */
    public static function orderByCity(Builder $users, string $direction): Builder
    {
        $city = self::profileColumn('city');

        return $users->orderByRaw("(COALESCE(({$city->toSql()}), '') = '')", $city->getBindings())
            ->orderBy($city, self::direction($direction))
            ->orderBy('users.id');
    }

    /** Direction is interpolated into raw SQL, so it is never taken as given. */
    private static function direction(string $direction): string
    {
        return strtolower($direction) === 'desc' ? 'desc' : 'asc';
    }

    /**
     * The current user's profile column as a correlated sub-select.
     *
     * @return Builder<Profile>
     */
    private static function profileColumn(string $column): Builder
    {
        return Profile::query()->select("profiles.{$column}")
            ->whereColumn('profiles.user_id', 'users.id')->limit(1);
    }

    /** @return Builder<Profile> */
    private static function userProfiles(): Builder
    {
        return Profile::query()->whereNotNull('user_id');
    }
}
