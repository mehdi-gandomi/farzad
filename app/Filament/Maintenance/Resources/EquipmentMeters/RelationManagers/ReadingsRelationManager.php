<?php

namespace App\Filament\Maintenance\Resources\EquipmentMeters\RelationManagers;

use App\Filament\Maintenance\Resources\EquipmentMeters\EquipmentMeterResource;
use App\Models\EquipmentMeter;
use App\Services\Cmms\JalaliCalendarRange;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ReadingsRelationManager extends RelationManager
{
    protected static string $relationship = 'readings';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord instanceof EquipmentMeter && EquipmentMeterResource::canView($ownerRecord);
    }

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('meter.readings');
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel(__('maintenance_records.meter_reading'))
            ->pluralModelLabel(__('maintenance_records.meter_readings'))
            ->emptyStateHeading(__('maintenance_records.no_meter_readings'))
            ->columns([
                TextColumn::make('value')->label(__('meter.value')),
                TextColumn::make('observed_at')->label(__('meter.observed_at'))->jalaliDateTime('Y/m/d H:i', timezone: JalaliCalendarRange::TIMEZONE)->sortable(),
                TextColumn::make('recorder.name')->label(__('meter.reader'))->placeholder('—'),
            ])->defaultSort('observed_at', 'desc');
    }
}
