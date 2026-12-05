<?php

namespace App\Filament\Resources\Users\Widgets;

use App\Filament\Resources\Users\Pages\ListUsers;
use App\Support\UserPremium;
use Filament\Widgets\Concerns\InteractsWithPageTable;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * "Muži: N (premium M)" and "Ženy: N (premium M)" above the users list.
 *
 * The figures follow what the list shows: with no filter or search they are the
 * totals of all users; with one, they count the users that remain. Men and
 * women are the users with that gender; "premium" is defined in
 * {@see UserPremium} (men: active membership, women: active subscription of
 * the profile). Users without a gender are in neither figure.
 */
class UserGenderStats extends StatsOverviewWidget
{
    use InteractsWithPageTable;

    // Four cheap counts; showing them with the page avoids a skeleton flash.
    protected static ?bool $isLazyLoaded = false;

    protected int|array|null $columns = 2;

    protected function getTablePage(): string
    {
        return ListUsers::class;
    }

    protected function getStats(): array
    {
        $users = $this->getPageTableQuery()->reorder();

        return [
            Stat::make(
                __('filament.attributes.men'),
                $this->figure(
                    (clone $users)->where('users.gender', 'male')->count(),
                    UserPremium::men(clone $users)->count(),
                ),
            ),
            Stat::make(
                __('filament.attributes.women'),
                $this->figure(
                    (clone $users)->where('users.gender', 'female')->count(),
                    UserPremium::women(clone $users)->count(),
                ),
            ),
        ];
    }

    private function figure(int $count, int $premium): string
    {
        return "{$count} (".__('filament.attributes.premium')." {$premium})";
    }
}
