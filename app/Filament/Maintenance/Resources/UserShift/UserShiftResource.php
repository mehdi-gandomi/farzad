<?php

namespace App\Filament\Maintenance\Resources\UserShift;

use App\Filament\Maintenance\QuickAddSelect;
use App\Filament\Maintenance\Resources\Section\SectionResource;
use App\Filament\Maintenance\Resources\Shift\ShiftResource;
use App\Filament\Maintenance\Resources\UserShift\Pages\CreateUserShift;
use App\Filament\Maintenance\Resources\UserShift\Pages\EditUserShift;
use App\Filament\Maintenance\Resources\UserShift\Pages\ListUserShifts;
use App\Models\Section;
use App\Models\Shift;
use App\Models\User;
use App\Models\UserShift;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class UserShiftResource extends Resource
{
    protected static ?string $model = UserShift::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    public static function getNavigationGroup(): ?string
    {
        return Filament::getCurrentPanel()?->getId() === 'hr' ? 'ساختار سازمانی' : 'تنظیمات پایه';
    }

    public static function getNavigationSort(): ?int
    {
        return 32;
    }

    public static function getModelLabel(): string
    {
        return 'تخصیص شیفت';
    }

    public static function getPluralModelLabel(): string
    {
        return 'تخصیص شیفت کارکنان';
    }

    public static function getNavigationLabel(): string
    {
        return 'تخصیص شیفت کارکنان';
    }

    public static function scopeEloquentQueryToTenant(Builder $query, ?Model $tenant): Builder
    {
        $tenant ??= Filament::getTenant();

        return $query->whereHas('section', fn (Builder $sections): Builder => $sections->where('factory_id', $tenant?->getKey()));
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('user_id')
                ->label('کارمند')
                ->options(fn (): array => User::whereHas('factoryPanelAccesses', fn (Builder $access): Builder => $access
                    ->where('factory_id', Filament::getTenant()?->getKey())
                    ->whereIn('panel_id', ['maintenance', 'hr']))->pluck('name', 'id')->all())
                ->searchable()->required(),

            QuickAddSelect::make('section_id')->createFromResource(SectionResource::class)
                ->label('بخش')
                ->options(fn (): array => Section::where('factory_id', Filament::getTenant()?->id)
                    ->pluck('name', 'id')->toArray())
                ->searchable()->required(),

            QuickAddSelect::make('shift_id')->createFromResource(ShiftResource::class)
                ->label('شیفت')
                ->options(fn (): array => Shift::where('factory_id', Filament::getTenant()?->id)
                    ->pluck('name', 'id')->toArray())
                ->searchable()->required(),

            Select::make('shift_type')
                ->label('نوع شیفت')
                ->options(['fixed' => 'ثابت', 'rotating' => 'در گردش'])
                ->default('fixed')->required(),

            DatePicker::make('effective_from')->jalali()->label('از تاریخ')->required(),
            DatePicker::make('effective_until')->jalali()->label('تا تاریخ')->nullable()->afterOrEqual('effective_from'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')->label('کارمند')->searchable(),
                TextColumn::make('section.name')->label('بخش'),
                TextColumn::make('shift.name')->label('شیفت'),
                TextColumn::make('shift_type')
                    ->label('نوع')
                    ->formatStateUsing(fn ($s) => $s === 'fixed' ? 'ثابت' : 'در گردش'),
                TextColumn::make('effective_from')->label('از تاریخ')->jalaliDate('Y/m/d'),
                TextColumn::make('effective_until')->label('تا تاریخ')->jalaliDate('Y/m/d')->placeholder('نامحدود'),
            ])
            ->filters([
                SelectFilter::make('section_id')->label('بخش')
                    ->options(fn (): array => Section::where('factory_id', Filament::getTenant()?->getKey())->pluck('name', 'id')->all()),
                SelectFilter::make('shift_id')->label('شیفت')
                    ->options(fn (): array => Shift::where('factory_id', Filament::getTenant()?->getKey())->pluck('name', 'id')->all()),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUserShifts::route('/'),
            'create' => CreateUserShift::route('/create'),
            'edit' => EditUserShift::route('/{record}/edit'),
        ];
    }
}
