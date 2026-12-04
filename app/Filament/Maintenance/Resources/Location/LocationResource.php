<?php

namespace App\Filament\Maintenance\Resources\Location;

use App\Filament\Maintenance\QuickAddSelect;
use App\Filament\Maintenance\Resources\Location\Pages\CreateLocation;
use App\Filament\Maintenance\Resources\Location\Pages\EditLocation;
use App\Filament\Maintenance\Resources\Location\Pages\ListLocations;
use App\Models\Location;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LocationResource extends Resource
{
    protected static ?string $tenantOwnershipRelationshipName = 'factory';

    protected static ?string $model = Location::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    public static function getNavigationGroup(): ?string
    {
        return 'تنظیمات نت';
    }

    public static function getNavigationSort(): ?int
    {
        return 21;
    }

    public static function getModelLabel(): string
    {
        return 'مکان';
    }

    public static function getPluralModelLabel(): string
    {
        return 'مکان‌ها';
    }

    public static function getNavigationLabel(): string
    {
        return 'مکان‌ها';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('factory_id', Filament::getTenant()?->id);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            ...static::locationFields(),
            QuickAddSelect::make('parent_id')
                ->createFromResource(static::class, fn (Schema $schema): Schema => $schema->components(static::locationFields()))
                ->label('مکان والد')
                ->options(fn (?Location $record): array => static::parentOptions($record))
                ->searchable()
                ->nullable(),
            FileUpload::make('floor_plan_path')->label('تصویر نقشه مکان')
                ->disk('local')->visibility('private')->preventFilePathTampering()
                ->directory(fn (): string => 'maintenance/'.Filament::getTenant()->getKey().'/floor-plans')
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(10240)
                ->downloadable()->columnSpanFull(),
        ]);
    }

    private static function locationFields(): array
    {
        return [
            TextInput::make('name')->label('نام مکان')->required()->maxLength(255),
            TextInput::make('code')->label('کد')->maxLength(20),
            TextInput::make('address')->label('نشانی')->maxLength(255),
        ];
    }

    private static function parentOptions(?Location $record): array
    {
        $locations = Location::where('factory_id', Filament::getTenant()?->getKey())
            ->orderBy('name')->get(['id', 'name', 'parent_id']);

        if ($record === null) {
            return $locations->pluck('name', 'id')->all();
        }

        $children = $locations->groupBy('parent_id');
        $excluded = [];
        $pending = [$record->getKey()];

        while ($pending !== []) {
            $id = array_pop($pending);

            if (isset($excluded[$id])) {
                continue;
            }

            $excluded[$id] = true;
            foreach ($children->get($id, []) as $child) {
                $pending[] = $child->getKey();
            }
        }

        return array_diff_key($locations->pluck('name', 'id')->all(), $excluded);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('نام')->searchable(),
                TextColumn::make('code')->label('کد')->placeholder('—'),
                TextColumn::make('address')->label('نشانی')->searchable()->placeholder('—'),
                TextColumn::make('parent.name')->label('مکان والد')->placeholder('—'),
                TextColumn::make('equipment_count')->counts('equipment')->label('دستگاه‌ها'),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLocations::route('/'),
            'create' => CreateLocation::route('/create'),
            'edit' => EditLocation::route('/{record}/edit'),
        ];
    }
}
