<?php

namespace App\Filament\Maintenance\Resources\EquipmentFamily\Pages;

use App\Filament\Maintenance\Resources\EquipmentFamily\EquipmentFamilyResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditEquipmentFamily extends EditRecord
{
    protected static string $resource = EquipmentFamilyResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
