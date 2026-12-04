<?php

namespace App\Filament\Maintenance\Resources\MaintenanceTask;

use App\Filament\Maintenance\QuickAddSelect;
use App\Filament\Maintenance\Resources\EquipmentFamily\EquipmentFamilyResource;
use App\Filament\Maintenance\Resources\MaintenanceTask\Pages\CreateMaintenanceTask;
use App\Filament\Maintenance\Resources\MaintenanceTask\Pages\EditMaintenanceTask;
use App\Filament\Maintenance\Resources\MaintenanceTask\Pages\ListMaintenanceTasks;
use App\Models\EquipmentFamily;
use App\Models\MaintenanceTask;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MaintenanceTaskResource extends Resource
{
    protected static ?string $model = MaintenanceTask::class;

    protected static bool $isScopedToTenant = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedListBullet;

    public static function getNavigationGroup(): ?string
    {
        return 'تنظیمات نت';
    }

    public static function getNavigationSort(): ?int
    {
        return 10;
    }

    public static function getModelLabel(): string
    {
        return 'وظیفه نگهداری';
    }

    public static function getPluralModelLabel(): string
    {
        return 'وظایف نگهداری';
    }

    public static function getNavigationLabel(): string
    {
        return 'وظایف نگهداری';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            QuickAddSelect::make('equipment_family_id')->createFromResource(EquipmentFamilyResource::class)
                ->label('خانواده تجهیز')
                ->options(fn (): array => EquipmentFamily::orderBy('name')->pluck('name', 'id')->all())
                ->searchable()
                ->required(),

            Select::make('pm_level')
                ->label('سطح PM')
                ->options([
                    'PM3' => 'PM3 (کوتاه‌مدت)',
                    'PM4' => 'PM4 (میان‌مدت)',
                    'PM8' => 'PM8 (بلندمدت)',
                ])
                ->required(),

            Select::make('inspection_group')
                ->label('گروه بازرسی')
                ->options([
                    'lubrication' => 'روغنکاری',
                    'cooling' => 'خنک‌کاری',
                    'mechanical' => 'مکانیکی',
                    'electrical' => 'الکتریکی',
                    'cleaning' => 'تمیزکاری',
                    'safety' => 'ایمنی',
                    'calibration' => 'کالیبراسیون',
                    'other' => 'سایر',
                ])
                ->required(),

            TextInput::make('title')
                ->label('عنوان وظیفه / آیتم بازرسی')
                ->required()
                ->maxLength(255),

            TextInput::make('estimated_minutes')
                ->label('زمان تخمینی (دقیقه)')
                ->numeric()
                ->minValue(1),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('equipmentFamily.name')
                    ->label('خانواده تجهیز')
                    ->searchable(),
                TextColumn::make('pm_level')
                    ->label('سطح PM')
                    ->badge(),
                TextColumn::make('inspection_group')
                    ->label('گروه')
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'lubrication' => 'روغنکاری',
                        'cooling' => 'خنک‌کاری',
                        'mechanical' => 'مکانیکی',
                        'electrical' => 'الکتریکی',
                        'cleaning' => 'تمیزکاری',
                        'safety' => 'ایمنی',
                        'calibration' => 'کالیبراسیون',
                        default => 'سایر',
                    }),
                TextColumn::make('title')
                    ->label('عنوان وظیفه')
                    ->searchable(),
                TextColumn::make('estimated_minutes')
                    ->label('زمان (دقیقه)')
                    ->placeholder('—'),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMaintenanceTasks::route('/'),
            'create' => CreateMaintenanceTask::route('/create'),
            'edit' => EditMaintenanceTask::route('/{record}/edit'),
        ];
    }
}
