<?php

namespace App\Filament\Resources\Profiles\Pages;

use App\Filament\Resources\Profiles\Concerns\SyncsServicePrices;
use App\Filament\Resources\Profiles\ProfileResource;
use App\Models\Profile;
use App\Support\Availability;
use App\Support\ProfileContentState;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

/** @property Profile $record */
class EditProfile extends EditRecord
{
    use SyncsServicePrices;

    protected static string $resource = ProfileResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['servicePrices'] = $this->readServicePrices($this->record);

        // Coerce whichever of the three historical shapes this row was written
        // in into the canonical one the form is built around.
        $data['availability_hours'] = Availability::normalize($this->record->availability_hours);

        // Jazyky jsou uložené jako „cs, en“, ale výběr s více hodnotami chce
        // pole. Filament 4.17 převádí ne-pole na [] ještě před
        // formatStateUsing(), takže by uložení v administraci jazyky smazalo.
        if (is_string($data['content']['languages'] ?? null)) {
            $data['content']['languages'] = array_values(array_filter(
                array_map('trim', explode(',', $data['content']['languages']))
            ));
        }

        return $data;
    }

    protected function afterSave(): void
    {
        $this->writeServicePrices($this->record);
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $currentLocale = app()->getLocale();

        // Handle translatable fields - preserve existing translations for other locales
        if (isset($data['display_name'])) {
            $existingTranslations = $this->record->getTranslations('display_name');
            $existingTranslations[$currentLocale] = $data['display_name'];
            $data['display_name'] = $existingTranslations;
        }

        if (isset($data['about'])) {
            $existingTranslations = $this->record->getTranslations('about');
            $existingTranslations[$currentLocale] = $data['about'];
            $data['about'] = $existingTranslations;
        }

        $data['content'] = ProfileContentState::merge($this->record->content, $data['content'] ?? []);

        // Drops days left blank, so an empty row is absent rather than stored
        // as an open-ended range.
        $data['availability_hours'] = Availability::normalize($data['availability_hours'] ?? null);

        // Not a column; held aside and written to the pivot in afterSave().
        return $this->extractServicePrices($data);
    }
}
