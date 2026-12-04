<?php

namespace App\Filament\Maintenance\Resources\Shift;

use App\Filament\Maintenance\Resources\Shift\Pages\CreateShift;
use App\Filament\Maintenance\Resources\Shift\Pages\EditShift;
use App\Filament\Maintenance\Resources\Shift\Pages\ListShifts;
use App\Models\Shift;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ShiftResource extends Resource
{
    protected static ?string $model = Shift::class;

    protected static ?string $tenantOwnershipRelationshipName = 'factory';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    public static function getNavigationGroup(): ?string
    {
        return Filament::getCurrentPanel()?->getId() === 'hr' ? 'ساختار سازمانی' : 'تنظیمات پایه';
    }

    public static function getNavigationSort(): ?int
    {
        return 31;
    }

    public static function getModelLabel(): string
    {
        return 'شیفت';
    }

    public static function getPluralModelLabel(): string
    {
        return 'شیفت‌ها';
    }

    public static function getNavigationLabel(): string
    {
        return 'شیفت‌ها';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('factory_id', Filament::getTenant()?->id);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('نام شیفت')->required()->maxLength(100),
            TimePicker::make('start_time')->label('ساعت شروع')->required()->seconds(false),
            TimePicker::make('end_time')->label('ساعت پایان')->required()->seconds(false),
            Toggle::make('crosses_midnight')->label('از نیمه‌شب عبور می‌کند (شیفت شب)')->default(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('نام شیفت'),
                TextColumn::make('start_time')->label('شروع'),
                TextColumn::make('end_time')->label('پایان'),
                IconColumn::make('crosses_midnight')->label('عبور از نیمه‌شب')->boolean(),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListShifts::route('/'),
            'create' => CreateShift::route('/create'),
            'edit' => EditShift::route('/{record}/edit'),
        ];
    }
}
