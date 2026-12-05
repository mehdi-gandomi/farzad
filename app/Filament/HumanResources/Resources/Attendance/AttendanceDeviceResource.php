<?php

namespace App\Filament\HumanResources\Resources\Attendance;

use App\Filament\HumanResources\Resources\Attendance\Pages\ManageAttendanceDevices;
use App\Models\AttendanceDevice;
use BackedEnum;
use DateTimeZone;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

class AttendanceDeviceResource extends AttendanceResource
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFingerPrint;

    protected static ?string $model = AttendanceDevice::class;

    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return __('attendance.device');
    }

    public static function getPluralModelLabel(): string
    {
        return __('attendance.devices');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label(__('attendance.device_code'))->required()->maxLength(60)
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('factory_id', Filament::getTenant()?->getKey())),
            TextInput::make('name')->label(__('attendance.device_name'))->required()->maxLength(255),
            Select::make('timezone')->label(__('attendance.timezone'))->required()->searchable()
                ->options(fn (): array => array_combine(DateTimeZone::listIdentifiers(), DateTimeZone::listIdentifiers()))
                ->default('Asia/Tehran'),
            Toggle::make('is_active')->label(__('attendance.active'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('code')->label(__('attendance.device_code'))->searchable()->sortable(),
            TextColumn::make('name')->label(__('attendance.device_name'))->searchable(),
            TextColumn::make('timezone')->label(__('attendance.timezone')),
            IconColumn::make('is_active')->label(__('attendance.active'))->boolean(),
        ])->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageAttendanceDevices::route('/')];
    }
}
