<?php

namespace App\Filament\Maintenance\Resources\Equipment\RelationManagers;

use App\Filament\Maintenance\Resources\Equipment\EquipmentResource;
use App\Models\Equipment;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class EquipmentWorkHistoryRelationManager extends RelationManager
{
    protected static string $relationship = 'workRequests';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('equipment_history.title');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord instanceof Equipment && EquipmentResource::canView($ownerRecord);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel(__('maintenance_records.work_request'))
            ->pluralModelLabel(__('maintenance_records.work_requests'))
            ->emptyStateHeading(__('maintenance_records.no_work_history'))
            ->modifyQueryUsing(fn (Builder $query) => $query->where('factory_id', $this->getOwnerRecord()->factory_id))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('id')->label(__('equipment_history.request'))->sortable(),
                TextColumn::make('action_type')->label(__('equipment_history.kind'))
                    ->formatStateUsing(fn (?string $state): string => __('equipment_history.'.($state === 'pm' ? 'pm' : 'em'))),
                TextColumn::make('status')->label(__('equipment_history.state'))
                    ->formatStateUsing(fn (string $state): string => __("equipment_history.states.$state")),
                TextColumn::make('workOrder.id')->label(__('equipment_history.order'))->placeholder('—'),
                TextColumn::make('workOrder.end_time')->label(__('equipment_history.finished'))->jalaliDateTime('Y/m/d H:i')->placeholder('—'),
                TextColumn::make('created_at')->label(__('equipment_history.recorded'))->jalaliDateTime('Y/m/d H:i')->sortable(),
            ]);
    }
}
