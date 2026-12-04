<?php

namespace App\Filament\Maintenance\Resources\Section;

use App\Filament\Maintenance\Resources\Section\Pages\CreateSection;
use App\Filament\Maintenance\Resources\Section\Pages\EditSection;
use App\Filament\Maintenance\Resources\Section\Pages\ListSections;
use App\Models\Section;
use App\Models\User;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SectionResource extends Resource
{
    protected static ?string $model = Section::class;

    protected static ?string $tenantOwnershipRelationshipName = 'factory';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice;

    public static function getNavigationGroup(): ?string
    {
        return Filament::getCurrentPanel()?->getId() === 'hr' ? 'ساختار سازمانی' : 'تنظیمات پایه';
    }

    public static function getNavigationSort(): ?int
    {
        return 30;
    }

    public static function getModelLabel(): string
    {
        return 'بخش';
    }

    public static function getPluralModelLabel(): string
    {
        return 'بخش‌ها و واحدها';
    }

    public static function getNavigationLabel(): string
    {
        return 'بخش‌ها و واحدها';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('factory_id', Filament::getTenant()?->id);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('نام بخش')->required()->maxLength(255),
            TextInput::make('code')->label('کد')->maxLength(20),
            Select::make('work_type')
                ->label('نوع کار')
                ->options([
                    'electrical' => 'برقی',
                    'mechanical' => 'مکانیکی',
                    'facilities' => 'تاسیسات',
                    'other' => 'سایر',
                ]),
            Select::make('manager_id')
                ->label('مسئول بخش')
                ->options(fn (): array => User::whereHas('factoryPanelAccesses', fn (Builder $access) => $access
                    ->where('factory_id', Filament::getTenant()?->getKey()))->pluck('name', 'id')->all())
                ->searchable()
                ->nullable(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('نام بخش')->searchable(),
                TextColumn::make('code')->label('کد')->placeholder('—'),
                TextColumn::make('work_type')
                    ->label('نوع کار')
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'electrical' => 'برقی', 'mechanical' => 'مکانیکی',
                        'facilities' => 'تاسیسات', default => 'سایر',
                    })
                    ->placeholder('—'),
                TextColumn::make('manager.name')->label('مسئول')->placeholder('—'),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSections::route('/'),
            'create' => CreateSection::route('/create'),
            'edit' => EditSection::route('/{record}/edit'),
        ];
    }
}
