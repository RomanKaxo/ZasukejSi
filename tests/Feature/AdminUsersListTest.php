<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Widgets\UserGenderStats;
use App\Models\MemberSubscription;
use App\Models\Profile;
use App\Models\Subscription;
use App\Models\SubscriptionType;
use App\Models\User;
use App\Support\UserLocation;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Admin users list, client request of 5. 12. 2026: men / women figures with
 * premium counts on top, country and city filter and sort, no "e-mail ověřen"
 * column, a "Premium do" column.
 *
 * Premium means an ACTIVE membership (men) or an ACTIVE profile subscription
 * (women): status active and an end date in the future. See UserPremium.
 */
class AdminUsersListTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private ?SubscriptionType $memberPlan = null;

    private ?SubscriptionType $profilePlan = null;

    protected function setUp(): void
    {
        parent::setUp();

        app()->setLocale('cs');

        $this->seed(RoleSeeder::class);
        $this->seed(CurrencySeeder::class);

        // No gender: the admin must not change the men / women figures.
        $this->admin = User::factory()->create(['gender' => null, 'email_verified_at' => now()]);
        $this->admin->syncRoles(['super_admin', 'admin']);

        Filament::setCurrentPanel('admin');
        $this->actingAs($this->admin->fresh());
    }

    private function man(string $name = 'Muž'): User
    {
        return User::factory()->create(['gender' => 'male', 'name' => $name]);
    }

    /** A woman with a profile in the given place (null country: no location at all). */
    private function woman(string $name = 'Žena', ?string $country = null, ?string $city = null): User
    {
        $user = User::factory()->create(['gender' => 'female', 'name' => $name]);

        Profile::factory()->create([
            'user_id' => $user->id,
            'country_code' => $country,
            'city' => $city,
        ]);

        return $user->fresh();
    }

    private function membership(User $user, string $status, $endsAt): MemberSubscription
    {
        $this->memberPlan ??= SubscriptionType::create([
            'name' => ['cs' => 'Premium', 'en' => 'Premium'],
            'slug' => 'premium-members',
            'audience' => SubscriptionType::AUDIENCE_MEMBER,
            'price' => 299,
            'duration_days' => 30,
            'is_active' => true,
        ]);

        return MemberSubscription::create([
            'user_id' => $user->id,
            'subscription_type_id' => $this->memberPlan->id,
            'status' => $status,
            'starts_at' => now()->subYear(),
            'ends_at' => $endsAt,
        ]);
    }

    private function subscription(User $user, string $status, $endsAt): Subscription
    {
        $this->profilePlan ??= SubscriptionType::create([
            'name' => ['cs' => 'VIP', 'en' => 'VIP'],
            'slug' => 'vip-profiles',
            'audience' => SubscriptionType::AUDIENCE_PROFILE,
            'price' => 1000,
            'duration_days' => 30,
            'is_active' => true,
        ]);

        return Subscription::create([
            'profile_id' => $user->profile->id,
            'subscription_type_id' => $this->profilePlan->id,
            'status' => $status,
            'starts_at' => now()->subYear(),
            'ends_at' => $endsAt,
        ]);
    }

    private function list()
    {
        return Livewire::test(ListUsers::class);
    }

    // ---------------------------------------------------------------- figures

    public function test_figures_count_men_and_women_and_only_active_premium(): void
    {
        // Men: 6. Premium: the two with a membership that is active AND not over.
        $premium = $this->man('Premium');
        $this->membership($premium, 'active', now()->addDays(30));

        $twoPeriods = $this->man('Dvě období');
        $this->membership($twoPeriods, 'active', now()->addDays(10));
        $this->membership($twoPeriods, 'active', now()->addDays(40));

        $lapsed = $this->man('Prošlé, ale pořád active');
        $this->membership($lapsed, 'active', now()->subDay());

        $expired = $this->man('Expired');
        $this->membership($expired, 'expired', now()->subMonth());

        $cancelled = $this->man('Cancelled');
        $this->membership($cancelled, 'cancelled', now()->addDays(20));

        $pending = $this->man('Čeká na platbu');
        $this->membership($pending, 'pending', null);

        // Women: 6 (one without a profile). Premium: only the first.
        $vip = $this->woman('VIP', 'CZ', 'Praha');
        $this->subscription($vip, 'active', now()->addDays(20));

        $lapsedWoman = $this->woman('Prošlá', 'CZ', 'Brno');
        $this->subscription($lapsedWoman, 'active', now()->subDay());

        $expiredWoman = $this->woman('Expired', 'DE', 'Berlin');
        $this->subscription($expiredWoman, 'expired', now()->subMonth());

        $cancelledWoman = $this->woman('Cancelled', 'DE', 'Berlin');
        $this->subscription($cancelledWoman, 'cancelled', now()->addDays(20));

        $deletedProfile = $this->woman('Smazaný profil', 'PL', 'Sopot');
        $this->subscription($deletedProfile, 'active', now()->addDays(20));
        $deletedProfile->profile->delete();

        User::factory()->create(['gender' => 'female', 'name' => 'Bez profilu']);

        // Neither a man nor a woman: not counted, premium or not.
        $this->membership(User::factory()->create(['gender' => null]), 'active', now()->addDays(20));

        Livewire::test(UserGenderStats::class)
            ->assertSee('Muži')
            ->assertSee('6 (premium 2)')
            ->assertSee('Ženy')
            ->assertSee('6 (premium 1)');
    }

    public function test_the_figures_sit_on_top_of_the_list_and_follow_its_filter(): void
    {
        $czech = $this->woman('Češka', 'CZ', 'Praha');
        $this->subscription($czech, 'active', now()->addDays(20));
        $this->woman('Němka', 'DE', 'Berlin');
        $this->membership($this->man('Pan Premium'), 'active', now()->addDays(20));

        // Unfiltered: the totals of everybody.
        $this->list()->assertSeeLivewire(UserGenderStats::class);
        Livewire::test(UserGenderStats::class)
            ->assertSee('1 (premium 1)')
            ->assertSee('2 (premium 1)');

        // Filtered to Germany: no man (men have no location), one woman, not premium.
        Livewire::test(UserGenderStats::class, ['tableFilters' => ['location' => ['country' => 'DE', 'city' => null]]])
            ->assertSee('0 (premium 0)')
            ->assertSee('1 (premium 0)');

        // The page has to hand its table state to the widget (ExposesTableToWidgets);
        // without it the browser's re-render of the figures dies with a 500 on every
        // sort, filter and search, which no single-component test notices.
        $state = $this->list()->filterTable('location', ['country' => 'DE'])->instance()->getWidgetData();
        $this->assertArrayHasKey('tableColumnSearches', $state);
        Livewire::test(UserGenderStats::class, $state)
            ->assertSee('0 (premium 0)')
            ->assertSee('1 (premium 0)');
    }

    // ----------------------------------------------------------------- columns

    public function test_the_verified_column_is_gone_and_premium_until_shows_the_latest_end(): void
    {
        $man = $this->man();
        $this->membership($man, 'active', now()->addDays(10));
        $this->membership($man, 'active', now()->addDays(40));
        $this->membership($man, 'expired', now()->addDays(90)); // not active: never "Premium do"

        $woman = $this->woman('VIP', 'CZ', 'Praha');
        $this->subscription($woman, 'active', now()->addDays(25));
        $this->subscription($woman, 'cancelled', now()->addDays(200));

        $lapsed = $this->man('Prošlý');
        $this->membership($lapsed, 'active', now()->subDay());
        $nobody = $this->woman('Bez předplatného', 'CZ', 'Brno');

        $this->list()
            ->assertTableColumnDoesNotExist('email_verified_at')
            ->assertTableColumnExists('premium_until')
            ->assertTableColumnFormattedStateSet('premium_until', now()->addDays(40)->format('d.m.Y'), $man)
            ->assertTableColumnFormattedStateSet('premium_until', now()->addDays(25)->format('d.m.Y'), $woman)
            ->assertTableColumnStateSet('premium_until', null, $lapsed)
            ->assertTableColumnStateSet('premium_until', null, $nobody);
    }

    public function test_the_verified_flag_is_still_in_the_edit_form_and_the_filter(): void
    {
        $unverified = User::factory()->create(['gender' => 'male', 'email_verified_at' => null]);
        $verified = User::factory()->create(['gender' => 'male', 'email_verified_at' => now()]);

        $this->list()
            ->filterTable('unverified', true)
            ->assertCanSeeTableRecords([$unverified])
            ->assertCanNotSeeTableRecords([$verified]);

        $this->get('/admin/users/'.$verified->id.'/edit')->assertOk()->assertSee('email_verified_at', false);
    }

    public function test_users_without_a_profile_do_not_break_the_list(): void
    {
        $man = $this->man('Bez lokality');
        $woman = User::factory()->create(['gender' => 'female', 'name' => 'Žena bez profilu']);
        $located = $this->woman('S lokalitou', 'CZ', 'Praha');

        $this->list()
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$man, $woman, $located])
            ->assertTableColumnStateSet('country', null, $man)
            ->assertTableColumnStateSet('city', null, $woman)
            ->assertTableColumnStateSet('country', 'Česko', $located)
            ->assertTableColumnStateSet('city', 'Praha', $located)
            ->sortTable('country')
            ->assertSuccessful()
            ->sortTable('city')
            ->assertSuccessful();
    }

    public function test_sorting_works_when_nobody_has_a_location(): void
    {
        $this->man('Jeden');
        $this->man('Dva');

        $this->list()->sortTable('country')->assertSuccessful()->sortTable('country', 'desc')->assertSuccessful();
    }

    // ------------------------------------------------------------ country/city

    public function test_it_filters_by_country(): void
    {
        $prague = $this->woman('Praha', 'CZ', 'Praha');
        $brno = $this->woman('Brno', 'CZ', 'Brno');
        $berlin = $this->woman('Berlín', 'DE', 'Berlin');
        $man = $this->man('Muž bez lokality');
        $nobody = User::factory()->create(['gender' => 'female']);

        $this->list()
            ->filterTable('location', ['country' => 'DE'])
            ->assertCanSeeTableRecords([$berlin])
            ->assertCanNotSeeTableRecords([$prague, $brno, $man, $nobody])
            ->filterTable('location', ['country' => 'CZ'])
            ->assertCanSeeTableRecords([$prague, $brno])
            ->assertCanNotSeeTableRecords([$berlin, $man, $nobody]);
    }

    public function test_the_city_narrows_only_within_the_czech_republic(): void
    {
        $prague = $this->woman('Praha', 'CZ', 'Praha');
        $brno = $this->woman('Brno', 'CZ', 'Brno');
        $germanBrno = $this->woman('Brno v Německu', 'DE', 'Brno');
        $berlin = $this->woman('Berlín', 'DE', 'Berlin');

        $this->list()
            ->filterTable('location', ['country' => 'CZ', 'city' => 'Brno'])
            ->assertCanSeeTableRecords([$brno])
            ->assertCanNotSeeTableRecords([$prague, $germanBrno, $berlin])
            // A stale city left over from the Czech selection must not narrow Germany.
            ->filterTable('location', ['country' => 'DE', 'city' => 'Brno'])
            ->assertCanSeeTableRecords([$germanBrno, $berlin])
            ->assertCanNotSeeTableRecords([$prague, $brno])
            // A city on its own is not a filter.
            ->filterTable('location', ['country' => null, 'city' => 'Brno'])
            ->assertCanSeeTableRecords([$prague, $brno, $germanBrno, $berlin]);
    }

    public function test_the_filter_offers_only_real_countries_and_czech_cities(): void
    {
        $this->woman('A', 'CZ', 'Praha');
        $this->woman('B', 'CZ', 'Brno');
        $this->woman('C', 'CZ', 'Praha');
        $this->woman('D', 'DE', 'Berlin');
        $gone = $this->woman('E', 'PL', 'Sopot');
        $gone->profile->delete();
        // A scraped listing without a user is not a user's country.
        Profile::factory()->create(['user_id' => null, 'country_code' => 'FR', 'city' => 'Paris']);

        $this->assertSame(['CZ' => 'Česko', 'DE' => 'Německo'], UserLocation::countries());
        $this->assertSame(['Brno' => 'Brno', 'Praha' => 'Praha'], UserLocation::czechCities());

        app()->setLocale('en');
        $this->assertSame(['CZ', 'DE'], array_keys(UserLocation::countries()));
        $this->assertSame('Germany', UserLocation::countries()['DE']);
    }

    public function test_it_sorts_by_country_name_with_users_without_one_last(): void
    {
        // By code the order would be AT, CZ, DE, US; by Czech name it is
        // Česko, Německo, Rakousko, Spojené státy.
        $austria = $this->woman('Rakousko', 'AT', 'Wien');
        $czech = $this->woman('Česko', 'CZ', 'Praha');
        $germany = $this->woman('Německo', 'DE', 'Berlin');
        $usa = $this->woman('USA', 'US', 'Boston');
        $man = $this->man('Bez lokality');

        $this->list()
            ->sortTable('country')
            ->assertCanSeeTableRecords([$czech, $germany, $austria, $usa, $man], inOrder: true)
            ->sortTable('country', 'desc')
            ->assertCanSeeTableRecords([$usa, $austria, $germany, $czech, $man], inOrder: true);
    }

    public function test_it_sorts_by_city_with_users_without_one_last(): void
    {
        $praha = $this->woman('P', 'CZ', 'Praha');
        $brno = $this->woman('B', 'CZ', 'Brno');
        $opava = $this->woman('O', 'CZ', 'Opava');
        $noCity = $this->woman('Bez města', 'CZ', null);
        $man = $this->man('Muž');

        $this->list()
            ->sortTable('city')
            ->assertCanSeeTableRecords([$brno, $opava, $praha, $noCity, $man], inOrder: true)
            ->sortTable('city', 'desc')
            ->assertCanSeeTableRecords([$praha, $opava, $brno, $noCity, $man], inOrder: true);
    }

    public function test_the_sort_direction_is_never_sql(): void
    {
        $this->woman('X', 'CZ', 'Praha');

        foreach ([[UserLocation::class, 'orderByCity'], [UserLocation::class, 'orderByCountry']] as [$class, $method]) {
            $query = User::query();
            $args = $method === 'orderByCountry'
                ? [$query, 'desc; drop table users', UserLocation::countries()]
                : [$query, 'desc; drop table users'];

            $sql = $class::$method(...$args)->toSql();

            $this->assertStringNotContainsStringIgnoringCase('drop table', $sql);
            $query->get(); // still valid SQL
        }
    }

    // ----------------------------------------------------------------- queries

    public function test_the_list_costs_the_same_number_of_queries_for_few_and_many_users(): void
    {
        $queries = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->list()->assertSuccessful();
            $count = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $count;
        };

        $this->makeMixedUsers(3);
        // The first render also warms one-off caches (permissions, translations).
        $queries();
        $few = $queries();

        $this->makeMixedUsers(6);
        $many = $queries();

        $this->assertSame($few, $many, 'the users list issues queries per row (N+1)');
        $this->assertLessThan(40, $many);
    }

    private function makeMixedUsers(int $howMany): void
    {
        foreach (range(1, $howMany) as $i) {
            $this->membership($this->man("Člen {$i}"), 'active', now()->addDays($i));

            $woman = $this->woman("Dívka {$i}", $i % 2 ? 'CZ' : 'DE', 'Město '.$i);
            $this->subscription($woman, 'active', now()->addDays($i));

            User::factory()->create(['gender' => 'female']);
        }
    }

    // ----------------------------------------------------------- authorization

    public function test_only_an_admin_reaches_the_list_and_sees_the_figures(): void
    {
        $this->man('Pan Člen');

        $this->get('/admin/users')->assertOk()->assertSee('Muži')->assertSee('Ženy')->assertSee('Premium do');

        auth()->logout();
        $this->actingAs(User::factory()->create(['gender' => 'male']))
            ->get('/admin/users')
            ->assertForbidden();
    }
}
