<?php

namespace App\Filament\Maintenance\Resources\EquipmentFamily\Pages;

use App\Filament\Maintenance\Resources\EquipmentFamily\EquipmentFamilyResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListEquipmentFamilies extends ListRecords
{
    protected static string $resource = EquipmentFamilyResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
