<?php

namespace App\Filament\Maintenance\Pages;

use App\Filament\Maintenance\Resources\WorkOrder\WorkOrderResource;
use App\Models\Equipment;
use App\Models\Section;
use App\Models\WorkOrder;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MaintenanceCosts extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCurrencyDollar;

    protected static ?string $title = 'هزینهٔ نگهداری';

    protected string $view = 'filament.maintenance.pages.maintenance-costs';

    public static function canAccess(): bool
    {
        return Filament::auth()->user()?->hasWorkspacePermission('view_maintenance_costs') ?? false;
    }

    public function table(Table $table): Table
    {
        $factoryId = Filament::getTenant()?->getKey();

        return $table
            ->query(fn () => WorkOrderResource::scopeEloquentQueryToTenant(WorkOrder::query(), Filament::getTenant())
                ->withSum('labors as labor_cost', 'cost_amount')->withSum('parts as parts_cost', 'cost_amount')
                ->where(fn (Builder $query) => $query->whereHas('labors', fn (Builder $labor) => $labor->whereNotNull('cost_amount'))
                    ->orWhereHas('parts', fn (Builder $parts) => $parts->whereNotNull('cost_amount'))))
            ->columns([
                TextColumn::make('id')->label('دستور کار')->sortable(),
                TextColumn::make('workRequest.equipment.name')->label('تجهیز'),
                TextColumn::make('workRequest.section.name')->label('بخش'),
                TextColumn::make('end_time')->label('پایان کار')->jalaliDateTime('Y/m/d H:i'),
                TextColumn::make('labor_cost')->label('نیروی کار (ریال)')->numeric()->summarize(Sum::make()->label('جمع نیروی کار')),
                TextColumn::make('parts_cost')->label('قطعات (ریال)')->numeric()->summarize(Sum::make()->label('جمع قطعات')),
            ])
            ->filters([
                SelectFilter::make('equipment')->label('تجهیز')
                    ->options(fn () => Equipment::where('factory_id', $factoryId)->pluck('name', 'id')->all())
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null,
                        fn (Builder $orders, $id) => $orders->whereHas('workRequest', fn (Builder $requests) => $requests->where('equipment_id', $id)))),
                SelectFilter::make('section')->label('بخش')
                    ->options(fn () => Section::where('factory_id', $factoryId)->pluck('name', 'id')->all())
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null,
                        fn (Builder $orders, $id) => $orders->whereHas('workRequest', fn (Builder $requests) => $requests->where('section_id', $id)))),
                Filter::make('completed')->label('بازهٔ پایان کار')
                    ->schema([DatePicker::make('from')->jalali()->label('از تاریخ'), DatePicker::make('until')->jalali()->label('تا تاریخ')->afterOrEqual('from')])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn (Builder $orders, $date) => $orders->whereDate('end_time', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $orders, $date) => $orders->whereDate('end_time', '<=', $date))),
            ])->defaultSort('end_time', 'desc');
    }
}
