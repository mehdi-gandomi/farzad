<?php

namespace App\Filament\Maintenance\Resources\EquipmentFamily\Pages;

use App\Filament\Maintenance\Resources\EquipmentFamily\EquipmentFamilyResource;
use Filament\Resources\Pages\CreateRecord;

class CreateEquipmentFamily extends CreateRecord
{
    protected static string $resource = EquipmentFamilyResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
