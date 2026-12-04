<?php

namespace App\Filament\Maintenance\Resources\EquipmentMeters;

use App\Filament\Maintenance\Resources\EquipmentMeters\Pages\ManageEquipmentMeters;
use App\Filament\Maintenance\Resources\EquipmentMeters\Pages\ViewEquipmentMeter;
use App\Filament\Maintenance\Resources\EquipmentMeters\RelationManagers\ReadingsRelationManager;
use App\Models\Equipment;
use App\Models\EquipmentMeter;
use App\Models\Factory;
use App\Models\User;
use App\Services\Cmms\JalaliCalendarRange;
use App\Services\Cmms\RecordEquipmentMeterReading;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class EquipmentMeterResource extends Resource
{
    protected static ?string $model = EquipmentMeter::class;

    protected static ?string $tenantOwnershipRelationshipName = 'factory';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    public static function getNavigationGroup(): ?string
    {
        return __('برنامه‌ریزی');
    }

    public static function getModelLabel(): string
    {
        return __('meter.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('meter.title');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('factory_id', Filament::getTenant()?->getKey());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('equipment_id')->label(__('دستگاه'))
                ->options(fn (): array => Equipment::query()->where('factory_id', Filament::getTenant()?->getKey())
                    ->orderBy('name')->pluck('name', 'id')->all())
                ->searchable()->required(),
            TextInput::make('name')->label(__('meter.name'))->required()->maxLength(120)
                ->scopedUnique(modifyQueryUsing: fn (Builder $query, Get $get) => $query->where('equipment_id', $get('equipment_id'))),
            TextInput::make('unit')->label(__('meter.unit'))->helperText(__('meter.unit_help'))->required()->maxLength(32),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('equipment.name')->label(__('دستگاه')),
            TextEntry::make('name')->label(__('meter.name')),
            TextEntry::make('current_value')->label(__('meter.current'))->placeholder('—'),
            TextEntry::make('unit')->label(__('meter.unit')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('equipment.name')->label(__('دستگاه'))->searchable(),
            TextColumn::make('name')->label(__('meter.name'))->searchable(),
            TextColumn::make('current_value')->label(__('meter.current'))->placeholder('—'),
            TextColumn::make('unit')->label(__('meter.unit')),
            TextColumn::make('last_read_at')->label(__('meter.observed_at'))->jalaliDateTime('Y/m/d H:i', timezone: JalaliCalendarRange::TIMEZONE)->sortable()->placeholder('—'),
        ])->recordActions([self::readAction(), ViewAction::make()->label(__('meter.readings'))]);
    }

    public static function readAction(): Action
    {
        return Action::make('recordReading')
            ->label(__('meter.record'))
            ->authorize('recordReading')
            ->schema([
                TextInput::make('value')->label(__('meter.value'))->integer()
                    ->minValue(0)->maxValue(EquipmentMeter::MAX_VALUE)->required(),
                DateTimePicker::make('observed_at')->jalali()->label(__('meter.observed_at'))
                    ->displayFormat('Y/m/d H:i')->timezone(JalaliCalendarRange::TIMEZONE)->seconds(false)
                    ->default(fn () => now())->maxDate(fn () => now())->required(),
            ])->action(function (EquipmentMeter $record, array $data, Action $action): void {
                $factory = Filament::getTenant();
                $actor = Filament::auth()->user();
                abort_unless($factory instanceof Factory && $actor instanceof User, 403);

                Gate::forUser($actor)->authorize('recordReading', $record);

                try {
                    app(RecordEquipmentMeterReading::class)->handle(
                        $factory, $record->id, $actor, (int) $data['value'], CarbonImmutable::parse($data['observed_at'], config('app.timezone')),
                    );
                } catch (ValidationException $exception) {
                    Notification::make()->warning()->title($exception->validator->errors()->first())->send();
                    $action->halt();
                }

                Notification::make()->success()->title(__('meter.registered'))->send();
            });
    }

    public static function getRelations(): array
    {
        return [ReadingsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageEquipmentMeters::route('/'),
            'view' => ViewEquipmentMeter::route('/{record}'),
        ];
    }
}
