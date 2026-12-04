<?php

namespace App\Filament\HumanResources\Resources\Employees;

use App\Filament\HumanResources\Resources\Employees\Pages\ManageEmployees;
use App\Models\Employee;
use App\Models\Section;
use App\Models\User;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EmployeeResource extends Resource
{
    protected static ?string $model = Employee::class;

    protected static ?string $modelLabel = 'پروندهٔ پرسنلی';

    protected static ?string $pluralModelLabel = 'پرونده‌های پرسنلی';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('personnel_number')->label('شمارهٔ پرسنلی')->required()->maxLength(60)->scopedUnique(),
            TextInput::make('name')->label('نام و نام خانوادگی')->required()->maxLength(255),
            TextInput::make('job_title')->label('سمت')->maxLength(255),
            Select::make('section_id')->label('بخش')->searchable()
                ->options(fn (): array => Section::where('factory_id', Filament::getTenant()?->getKey())->pluck('name', 'id')->all()),
            Select::make('user_id')->label('حساب کاربری')->searchable()->scopedUnique()
                ->options(fn (): array => User::whereHas('factoryPanelAccesses', fn (Builder $access) => $access
                    ->where('factory_id', Filament::getTenant()?->getKey()))->pluck('name', 'id')->all()),
            DatePicker::make('hired_on')->label('تاریخ استخدام'),
            Toggle::make('is_active')->label('فعال')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('personnel_number')->label('شمارهٔ پرسنلی')->searchable(),
            TextColumn::make('name')->label('نام')->searchable(),
            TextColumn::make('job_title')->label('سمت'),
            TextColumn::make('section.name')->label('بخش'),
            IconColumn::make('is_active')->label('فعال')->boolean(),
        ])->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageEmployees::route('/')];
    }
}
