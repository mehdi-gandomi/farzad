<?php

namespace App\Filament\Maintenance\Resources\Equipment;

use App\Filament\Maintenance\Resources\Equipment\Pages\CreateEquipment;
use App\Filament\Maintenance\Resources\Equipment\Pages\EditEquipment;
use App\Filament\Maintenance\Resources\Equipment\Pages\ListEquipment;
use App\Filament\Maintenance\Resources\Equipment\RelationManagers\EquipmentDocumentsRelationManager;
use App\Filament\Maintenance\Resources\Equipment\RelationManagers\EquipmentWorkHistoryRelationManager;
use App\Filament\Maintenance\Resources\Equipment\Schemas\EquipmentForm;
use App\Filament\Maintenance\Resources\Equipment\Tables\EquipmentTable;
use App\Models\Equipment;
use BackedEnum;
use Filament\Navigation\NavigationItem;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class EquipmentResource extends Resource
{
    protected static ?string $model = Equipment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getModelLabel(): string
    {
        return __('Equipment');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Equipment');
    }

    public static function getNavigationLabel(): string
    {
        return __('Equipment');
    }

    public static function getNavigationItems(): array
    {
        return [
            ...parent::getNavigationItems(),
            NavigationItem::make('اولویت‌بندی تجهیزات')
                ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                ->url(static::getUrl('index', ['tab' => 'ranked'])),
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return EquipmentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EquipmentTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [EquipmentDocumentsRelationManager::class, EquipmentWorkHistoryRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEquipment::route('/'),
            'create' => CreateEquipment::route('/create'),
            'edit' => EditEquipment::route('/{record}/edit'),
        ];
    }
}
