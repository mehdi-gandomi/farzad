<?php

namespace App\Filament\Maintenance\Resources\Warehouses;

use App\Filament\Maintenance\Resources\Warehouses\Pages\ManageWarehouses;
use App\Models\Warehouse;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class WarehouseResource extends Resource
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static ?string $model = Warehouse::class;

    public static function getModelLabel(): string
    {
        return __('warehouse.name');
    }

    public static function getPluralModelLabel(): string
    {
        return __('warehouse.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label(__('warehouse.code'))->required()->maxLength(60)->scopedUnique(),
            TextInput::make('name')->label(__('warehouse.warehouse_label'))->required()->maxLength(255),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('code')->label(__('warehouse.code'))->searchable(),
            TextColumn::make('name')->label(__('warehouse.warehouse_label'))->searchable(),
        ])->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageWarehouses::route('/')];
    }
}
