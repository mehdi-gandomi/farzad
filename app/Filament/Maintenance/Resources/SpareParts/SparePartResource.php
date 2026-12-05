<?php

namespace App\Filament\Maintenance\Resources\SpareParts;

use App\Filament\Maintenance\MaintenanceUpload;
use App\Filament\Maintenance\QuickAddSelect;
use App\Filament\Maintenance\Resources\SpareParts\Pages\ManageSpareParts;
use App\Filament\Maintenance\Resources\Suppliers\SupplierResource;
use App\Models\SparePart;
use App\Models\Supplier;
use App\Models\Warehouse;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SparePartResource extends Resource
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static ?string $model = SparePart::class;

    protected static ?string $modelLabel = 'قطعه یدکی';

    protected static ?string $pluralModelLabel = 'قطعات یدکی';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withSum('approvedReservations', 'quantity');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('نام')->required()->maxLength(255),
            TextInput::make('code')->label('کد قطعه')->required()->maxLength(60)->scopedUnique(),
            QuickAddSelect::make('supplier_id')->createFromResource(SupplierResource::class)->label('تأمین‌کننده')->searchable()
                ->options(fn (): array => Supplier::where('factory_id', Filament::getTenant()?->getKey())->pluck('name', 'id')->all()),
            TextInput::make('unit')->label('واحد شمارش')->maxLength(50),
            TextInput::make('barcode')->label('بارکد')->maxLength(100),
            TextInput::make('unit_cost')->label('بهای واحد (ریال)')->integer()->minValue(0),
            TextInput::make('minimum_quantity')->label('حداقل موجودی')->integer()->minValue(0)->maxValue(2147483647),
            Textarea::make('description')->label('توضیحات')->columnSpanFull(),
            MaintenanceUpload::make('attachment_paths', 'عکس و فایل قطعه', 'parts'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('code')->label('کد')->searchable(),
            TextColumn::make('name')->label('نام')->searchable(),
            TextColumn::make('supplier.name')->label('تأمین‌کننده'),
            TextColumn::make('quantity')->label(__('interface.physical_stock'))->sortable()
                ->color(fn (SparePart $record): ?string => $record->minimum_quantity !== null && $record->quantity < $record->minimum_quantity ? 'warning' : null),
            TextColumn::make('available_quantity')->label(__('interface.available_stock'))
                ->state(fn (SparePart $record): int => $record->availableQuantity()),
            TextColumn::make('minimum_quantity')->label('حداقل موجودی')->sortable()->placeholder('—'),
            TextColumn::make('stock_shortage')->label('کسری تا حداقل')
                ->state(fn (SparePart $record): ?int => $record->minimum_quantity === null
                    ? null
                    : max(0, $record->minimum_quantity - $record->quantity))
                ->placeholder('—'),
            TextColumn::make('unit')->label('واحد شمارش')->placeholder('—'),
            TextColumn::make('barcode')->label('بارکد')->searchable()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('unit_cost')->label('بهای واحد (ریال)')->numeric()->toggleable(isToggledHiddenByDefault: true),
        ])->filters([
            Filter::make('low_stock')->label('کمبود موجودی')
                ->query(fn (Builder $query): Builder => $query->whereColumn('quantity', '<', 'minimum_quantity')),
            SelectFilter::make('supplier_id')->label('تأمین‌کننده')->searchable()
                ->options(fn (): array => Supplier::where('factory_id', Filament::getTenant()?->getKey())
                    ->orderBy('name')->pluck('name', 'id')->all()),
        ])->recordActions([
            EditAction::make(),
            Action::make('movement')->label('ورود یا خروج')
                ->authorize(fn (SparePart $record): bool => static::canEdit($record))
                ->schema([
                    Select::make('warehouse_id')->label(__('warehouse.name'))->options(fn (): array => Warehouse::options())->default(0)->required(),
                    TextInput::make('quantity_change')->label('تغییر موجودی (مثبت برای ورود، منفی برای خروج)')
                        ->integer()->minValue(-2147483647)->maxValue(2147483647)->required(),
                    Textarea::make('notes')->label('توضیحات'),
                ])
                ->action(fn (SparePart $record, array $data) => $record->recordMovement(
                    (int) $data['quantity_change'], Filament::auth()->user(), $data['notes'] ?? null, Warehouse::selected($data['warehouse_id'] ?? null),
                )),
            Action::make('transfer')->label(__('warehouse.transfer'))
                ->authorize(fn (SparePart $record): bool => static::canEdit($record))
                ->schema([
                    Select::make('source_warehouse_id')->label(__('warehouse.source'))->options(fn (): array => Warehouse::options())->default(0)->required(),
                    Select::make('target_warehouse_id')->label(__('warehouse.target'))->options(fn (): array => Warehouse::options())->required(),
                    TextInput::make('quantity')->label(__('warehouse.quantity'))->integer()->minValue(1)->maxValue(2147483647)->required(),
                    Textarea::make('notes')->label(__('warehouse.notes')),
                ])
                ->action(fn (SparePart $record, array $data) => $record->transfer(
                    (int) $data['quantity'], Warehouse::selected($data['source_warehouse_id']),
                    Warehouse::selected($data['target_warehouse_id']), Filament::auth()->user(), $data['notes'] ?? null,
                )),
            Action::make('balances')->label(__('warehouse.balances'))
                ->authorize(fn (SparePart $record): bool => static::canView($record))
                ->modalSubmitAction(false)
                ->schema([
                    RepeatableEntry::make('balances')->hiddenLabel()
                        ->state(fn (SparePart $record): array => collect(Warehouse::options($record->factory_id))
                            ->map(function (string $name, int $id) use ($record): array {
                                $warehouse = Warehouse::selected($id);

                                return ['name' => $name, 'physical' => $record->quantityAt($warehouse), 'available' => $record->availableQuantityAt($warehouse)];
                            })->values()->all())
                        ->schema([
                            TextEntry::make('name')->label(__('warehouse.name')),
                            TextEntry::make('physical')->label(__('interface.physical_stock')),
                            TextEntry::make('available')->label(__('interface.available_stock')),
                        ])->columns(3),
                ]),
            Action::make('history')->label('گردش موجودی')
                ->authorize(fn (SparePart $record): bool => static::canView($record))
                ->modalSubmitAction(false)
                ->schema([
                    RepeatableEntry::make('movements')->label('گردش‌ها')
                        ->state(fn (SparePart $record) => $record->movements()->with(['recorder', 'warehouse'])->latest('id')->limit(100)->get())
                        ->schema([
                            TextEntry::make('warehouse.name')->label(__('warehouse.name'))->placeholder(__('warehouse.main')),
                            TextEntry::make('transfer_reference')->label(__('warehouse.transfer_reference'))->placeholder('—'),
                            TextEntry::make('quantity_change')->label('تغییر'),
                            TextEntry::make('created_at')->label('زمان')->jalaliDateTime('Y/m/d H:i'),
                            TextEntry::make('recorder.name')->label('ثبت‌کننده')->placeholder('—'),
                            TextEntry::make('notes')->label('توضیحات'),
                        ])->columns(4),
                ]),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageSpareParts::route('/')];
    }
}
