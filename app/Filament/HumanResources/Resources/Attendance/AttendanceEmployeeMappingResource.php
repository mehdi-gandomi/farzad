<?php

namespace App\Filament\HumanResources\Resources\Attendance;

use App\Filament\HumanResources\Resources\Attendance\Pages\ManageAttendanceEmployeeMappings;
use App\Models\AttendanceDevice;
use App\Models\AttendanceEmployeeMapping;
use App\Models\Employee;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;

class AttendanceEmployeeMappingResource extends AttendanceResource
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static ?string $model = AttendanceEmployeeMapping::class;

    protected static ?int $navigationSort = 3;

    public static function getModelLabel(): string
    {
        return __('attendance.mapping');
    }

    public static function getPluralModelLabel(): string
    {
        return __('attendance.mappings');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('attendance_device_id')->label(__('attendance.device'))->required()->searchable()->live()
                ->disabledOn('edit')
                ->options(fn (): array => AttendanceDevice::query()->where('factory_id', Filament::getTenant()?->getKey())->orderBy('name')->pluck('name', 'id')->all())
                ->scopedExists(AttendanceDevice::class, 'id', modifyQueryUsing: fn (Builder $query): Builder => $query->where('factory_id', Filament::getTenant()?->getKey())),
            Select::make('employee_id')->label(__('attendance.employee'))->required()->searchable()
                ->disabledOn('edit')
                ->options(fn (): array => Employee::query()->where('factory_id', Filament::getTenant()?->getKey())->orderBy('name')->get()
                    ->mapWithKeys(fn (Employee $employee): array => [$employee->id => $employee->name.' · '.$employee->personnel_number])->all())
                ->scopedExists(Employee::class, 'id', modifyQueryUsing: fn (Builder $query): Builder => $query->where('factory_id', Filament::getTenant()?->getKey())),
            TextInput::make('external_employee_id')->label(__('attendance.external_employee_id'))->required()->maxLength(100)
                ->disabledOn('edit')
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule->where('attendance_device_id', $get('attendance_device_id'))),
            Toggle::make('is_active')->label(__('attendance.active'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('device.name')->label(__('attendance.device'))->sortable(),
            TextColumn::make('employee.name')->label(__('attendance.employee'))->searchable(),
            TextColumn::make('employee.personnel_number')->label(__('attendance.personnel_number'))->searchable(),
            TextColumn::make('external_employee_id')->label(__('attendance.external_employee_id'))->searchable(),
            IconColumn::make('is_active')->label(__('attendance.active'))->boolean(),
        ])->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageAttendanceEmployeeMappings::route('/')];
    }
}
