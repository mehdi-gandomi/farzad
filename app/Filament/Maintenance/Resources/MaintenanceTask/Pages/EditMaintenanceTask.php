<?php

namespace App\Filament\Maintenance\Resources\MaintenanceTask\Pages;

use App\Filament\Maintenance\Resources\MaintenanceTask\MaintenanceTaskResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMaintenanceTask extends EditRecord
{
    protected static string $resource = MaintenanceTaskResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
