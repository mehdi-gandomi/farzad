<?php

namespace App\Filament\Maintenance\Resources\MaintenanceTask\Pages;

use App\Filament\Maintenance\Resources\MaintenanceTask\MaintenanceTaskResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMaintenanceTasks extends ListRecords
{
    protected static string $resource = MaintenanceTaskResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('وظیفه جدید')];
    }
}
