<?php

namespace App\Filament\Resources\Factories\Schemas;

use App\Models\Factory;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class FactoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->label(__('Name'))->required()->maxLength(255),
                TextInput::make('slug')->label(__('Factory code'))->required()->maxLength(64)
                    ->disabled(fn (?Factory $record): bool => $record?->slug === Factory::DEFAULT_SLUG)
                    ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')->unique(ignoreRecord: true),
                CheckboxList::make('disabled_panels')
                    ->label(__('Disabled panels'))
                    ->helperText(__('Leave empty to enable all operational panels for this factory.'))
                    ->options(fn (): array => Factory::operationalPanelOptions()),
            ]);
    }
}
