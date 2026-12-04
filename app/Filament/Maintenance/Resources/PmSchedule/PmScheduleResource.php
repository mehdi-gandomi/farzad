<?php

namespace App\Filament\Maintenance\Resources\PmSchedule;

use App\Filament\Maintenance\QuickAddSelect;
use App\Filament\Maintenance\Resources\Equipment\EquipmentResource;
use App\Filament\Maintenance\Resources\Equipment\Schemas\EquipmentForm;
use App\Filament\Maintenance\Resources\PmSchedule\Pages\CreatePmSchedule;
use App\Filament\Maintenance\Resources\PmSchedule\Pages\EditPmSchedule;
use App\Filament\Maintenance\Resources\PmSchedule\Pages\ListPmSchedules;
use App\Models\Equipment;
use App\Models\PmSchedule;
use App\Models\Section;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PmScheduleResource extends Resource
{
    protected static ?string $model = PmSchedule::class;

    protected static ?string $tenantOwnershipRelationshipName = 'factory';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    public static function getNavigationGroup(): ?string
    {
        return 'برنامه‌ریزی';
    }

    public static function getNavigationSort(): ?int
    {
        return 11;
    }

    public static function getModelLabel(): string
    {
        return 'برنامه PM';
    }

    public static function getPluralModelLabel(): string
    {
        return 'برنامه‌های PM';
    }

    public static function getNavigationLabel(): string
    {
        return 'برنامه‌های PM';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('factory_id', Filament::getTenant()?->id);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            QuickAddSelect::make('equipment_id')->createFromResource(
                EquipmentResource::class,
                fn (Schema $schema): Schema => EquipmentForm::configure($schema, requireFamily: true),
                Equipment::createWithCode(...),
            )
                ->label('دستگاه')
                ->options(fn (): array => Equipment::where('factory_id', Filament::getTenant()?->id)
                    ->whereNotNull('equipment_family_id')
                    ->get()
                    ->mapWithKeys(fn (Equipment $e) => [$e->id => "{$e->code} — {$e->name}"])
                    ->toArray())
                ->searchable()
                ->helperText('ابتدا برای تجهیز، خانواده تعیین کنید.')
                ->required(),

            Select::make('section_id')
                ->label(__('interface.responsible_section'))
                ->options(fn (): array => Section::where('factory_id', Filament::getTenant()?->getKey())->orderBy('name')->pluck('name', 'id')->all())
                ->searchable(),

            TextInput::make('title')
                ->label('عنوان برنامه')
                ->required()
                ->maxLength(255),

            Select::make('pm_level')
                ->label('سطح PM')
                ->options([
                    'PM3' => 'PM3 — کوتاه‌مدت (روزانه/هفتگی)',
                    'PM4' => 'PM4 — میان‌مدت (ماهانه)',
                    'PM8' => 'PM8 — بلندمدت (فصلی/سالانه)',
                ])
                ->required(),

            Select::make('frequency_type')
                ->label('نوع تناوب')
                ->options([
                    'daily' => 'روزانه',
                    'weekly' => 'هفتگی',
                    'monthly' => 'ماهانه',
                    'hours_based' => 'ساعتی (زمان سپری‌شده)',
                ])
                ->required(),

            TextInput::make('frequency_value')
                ->label('هر چند (عدد)')
                ->integer()
                ->minValue(1)
                ->required()
                ->helperText('مثلاً: 7 برای هر 7 روز'),

            DateTimePicker::make('next_due_at')->jalali()->displayFormat('Y/m/d H:i')
                ->label('سررسید بعدی')->seconds(false)->required(),

            Toggle::make('is_active')
                ->label('فعال')
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('equipment.code')->label('کد دستگاه')->searchable(),
                TextColumn::make('equipment.name')->label('دستگاه')->searchable(),
                TextColumn::make('section.name')->label(__('interface.responsible_section'))->placeholder('—'),
                TextColumn::make('title')->label('عنوان')->searchable(),
                BadgeColumn::make('pm_level')->label('سطح PM')
                    ->colors(['primary' => 'PM3', 'warning' => 'PM4', 'danger' => 'PM8']),
                TextColumn::make('frequency_type')
                    ->label('تناوب')
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'daily' => 'روزانه',
                        'weekly' => 'هفتگی',
                        'monthly' => 'ماهانه',
                        'hours_based' => 'ساعتی',
                        default => $state,
                    }),
                TextColumn::make('frequency_value')->label('فاصلهٔ تکرار'),
                TextColumn::make('next_due_at')->label('سررسید بعدی')->jalaliDateTime('Y/m/d H:i')->sortable()->placeholder('—'),
                TextColumn::make('last_generated_at')->label('آخرین تولید دستور کار')->jalaliDateTime('Y/m/d H:i')->sortable()->placeholder('—'),
                IconColumn::make('is_active')->label('فعال')->boolean(),
            ])
            ->defaultSort('next_due_at')
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPmSchedules::route('/'),
            'create' => CreatePmSchedule::route('/create'),
            'edit' => EditPmSchedule::route('/{record}/edit'),
        ];
    }
}
