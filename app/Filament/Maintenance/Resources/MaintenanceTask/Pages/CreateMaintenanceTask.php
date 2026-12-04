<?php

namespace App\Filament\Maintenance\Resources\MaintenanceTask\Pages;

use App\Filament\Maintenance\Resources\MaintenanceTask\MaintenanceTaskResource;
use Filament\Resources\Pages\CreateRecord;

class CreateMaintenanceTask extends CreateRecord
{
    protected static string $resource = MaintenanceTaskResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
