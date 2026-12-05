<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use App\Support\RoleLabels;
use App\Support\UserLocation;
use App\Support\UserPremium;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        // Country and city come from the user's profile (see UserLocation);
        // the list of countries is read once and shared by the column, the
        // filter and the sort so no row asks for its own country name.
        $countries = UserLocation::countries();

        return $table
            // Everything a row shows is loaded here: profile, membership and
            // both "Premium do" expiries ride along as sub-selects, so the page
            // costs the same number of queries for 10 users or 100.
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->with(['profile', 'activeMembership'])
                ->withExists('activeMembership as has_membership')
                ->addSelect(UserPremium::untilSelect()))
            ->columns([
                TextColumn::make('name')
                    ->label(__('filament.attributes.name'))
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('email')
                    ->label(__('filament.attributes.email'))
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                TextColumn::make('phone')
                    ->label(__('filament.attributes.phone'))
                    ->searchable()
                    ->placeholder('—'),

                TextColumn::make('gender')
                    ->label(__('filament.attributes.gender'))
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'male' => 'blue',
                        'female' => 'pink',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'male' => __('filament.attributes.gender_male'),
                        'female' => __('filament.attributes.gender_female'),
                        default => '-',
                    }),

                // The "e-mail verified" column was dropped from the list on the
                // client's request; the flag is still on the edit form and in
                // the "unverified" filter / "verify e-mail" action below.

                TextColumn::make('country')
                    ->label(__('filament.attributes.country'))
                    ->state(fn (User $record) => ($code = $record->profile?->country_code)
                        ? ($countries[$code] ?? $code)
                        : null)
                    ->placeholder('—')
                    ->sortable(query: fn (Builder $query, string $direction) => UserLocation::orderByCountry($query, $direction, $countries)),

                TextColumn::make('city')
                    ->label(__('filament.attributes.city'))
                    ->state(fn (User $record) => $record->profile?->city ?: null)
                    ->placeholder('—')
                    ->sortable(query: fn (Builder $query, string $direction) => UserLocation::orderByCity($query, $direction)),

                // The profile was a yes/no icon; whose profile it is, and
                // whether it is even published, took another screen.
                TextColumn::make('profile_link')
                    ->label(__('filament.attributes.profile'))
                    ->state(fn ($record) => $record->profile->display_name ?? '—')
                    ->description(fn ($record) => $record->profile
                        ? ($record->profile->is_public ? __('filament.attributes.published') : __('filament.attributes.unpublished'))
                        : null)
                    ->url(fn ($record) => $record->profile
                        ? route('filament.admin.resources.profiles.view', $record->profile)
                        : null)
                    ->color(fn ($record) => $record->profile ? 'info' : 'gray'),

                // Whether a member is paying — the reason most support
                // questions about an account get asked.
                TextColumn::make('membership')
                    ->label(__('filament.attributes.membership'))
                    ->state(fn ($record) => $record->hasActiveMembership()
                        ? __('filament.attributes.membership_active')
                        : '—')
                    ->badge()
                    ->color(fn ($record) => $record->hasActiveMembership() ? 'success' : 'gray')
                    ->tooltip(fn ($record) => $record->membershipEndsAt()?->format('d.m.Y'))
                    ->toggleable(),

                // Latest end of the user's active premium: a man's membership
                // or a woman's profile subscription (see UserPremium).
                TextColumn::make('premium_until')
                    ->label(__('filament.attributes.premium_until'))
                    ->state(fn (User $record) => UserPremium::until($record))
                    ->date('d.m.Y')
                    ->placeholder('—'),

                TextColumn::make('roles.name')
                    ->label(__('filament.attributes.roles'))
                    ->badge()
                    // Uloženo zůstává `super_admin`, čte se „Super admin".
                    ->formatStateUsing(fn (?string $state) => RoleLabels::for($state))
                    ->separator(','),

                TextColumn::make('created_at')
                    ->label(__('filament.attributes.created_at'))
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('roles')
                    ->label(__('filament.attributes.roles'))
                    ->relationship('roles', 'name')
                    ->multiple()
                    ->preload(),

                SelectFilter::make('gender')
                    ->label(__('filament.attributes.gender'))
                    ->options([
                        'female' => __('filament.attributes.gender_female'),
                        'male' => __('filament.attributes.gender_male'),
                    ]),

                // Country, and for the Czech Republic also the city; both are
                // the location on the user's profile (see UserLocation).
                Filter::make('location')
                    ->label(__('filament.attributes.location'))
                    ->schema([
                        Select::make('country')
                            ->label(__('filament.attributes.country'))
                            ->options($countries)
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('city', null)),

                        Select::make('city')
                            ->label(__('filament.attributes.city'))
                            ->options(fn () => UserLocation::czechCities())
                            ->searchable()
                            ->visible(fn (Get $get) => $get('country') === UserLocation::CZECHIA),
                    ])
                    ->query(fn (Builder $query, array $data) => UserLocation::filter($query, $data))
                    ->indicateUsing(function (array $data) use ($countries): array {
                        $country = $data['country'] ?? null;

                        if (blank($country)) {
                            return [];
                        }

                        $indicators = [
                            Indicator::make(__('filament.attributes.country').': '.($countries[$country] ?? $country))
                                ->removeField('country'),
                        ];

                        if ($country === UserLocation::CZECHIA && filled($data['city'] ?? null)) {
                            $indicators[] = Indicator::make(__('filament.attributes.city').': '.$data['city'])
                                ->removeField('city');
                        }

                        return $indicators;
                    }),

                Filter::make('unverified')
                    ->label(__('filament.attributes.unverified'))
                    ->query(fn ($query) => $query->whereNull('email_verified_at')),

                Filter::make('without_profile')
                    ->label(__('filament.attributes.without_profile'))
                    ->query(fn ($query) => $query->whereDoesntHave('profile')),
            ])
            ->recordActions([
                // Confirming an address by hand is a routine support task that
                // had no button at all.
                Action::make('verifyEmail')
                    ->label(__('filament.attributes.verify_email'))
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn ($record) => $record->email_verified_at === null)
                    ->action(fn ($record) => $record->forceFill(['email_verified_at' => now()])->save()),

                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
