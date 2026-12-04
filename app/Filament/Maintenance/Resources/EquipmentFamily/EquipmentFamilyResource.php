<?php

namespace App\Filament\Maintenance\Resources\EquipmentFamily;

use App\Filament\Maintenance\Resources\EquipmentFamily\Pages\CreateEquipmentFamily;
use App\Filament\Maintenance\Resources\EquipmentFamily\Pages\EditEquipmentFamily;
use App\Filament\Maintenance\Resources\EquipmentFamily\Pages\ListEquipmentFamilies;
use App\Models\EquipmentFamily;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EquipmentFamilyResource extends Resource
{
    protected static ?string $model = EquipmentFamily::class;

    protected static bool $isScopedToTenant = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleGroup;

    public static function getNavigationGroup(): ?string
    {
        return 'تنظیمات نت';
    }

    public static function getNavigationSort(): ?int
    {
        return 20;
    }

    public static function getModelLabel(): string
    {
        return 'خانواده تجهیز';
    }

    public static function getPluralModelLabel(): string
    {
        return 'خانواده‌های تجهیز';
    }

    public static function getNavigationLabel(): string
    {
        return 'خانواده‌های تجهیز';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('نام')->required()->maxLength(255),
            TextInput::make('code')->label('کد')->required()->unique(ignoreRecord: true)->maxLength(20),
            Textarea::make('description')->label('توضیحات')->rows(2),
            TextInput::make('group_name')->label('گروه خانواده')->maxLength(100),
            KeyValue::make('technical_data')->label('داده‌های فنی')->keyLabel('ویژگی')->valueLabel('مقدار'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('کد')->searchable()->sortable(),
                TextColumn::make('name')->label('نام')->searchable(),
                TextColumn::make('group_name')->label('گروه خانواده')->searchable()->sortable(),
                TextColumn::make('failureModes_count')->counts('failureModes')->label('تعداد حالات خرابی'),
                TextColumn::make('equipment_count')->counts('equipment')->label('تعداد دستگاه'),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEquipmentFamilies::route('/'),
            'create' => CreateEquipmentFamily::route('/create'),
            'edit' => EditEquipmentFamily::route('/{record}/edit'),
        ];
    }
}
