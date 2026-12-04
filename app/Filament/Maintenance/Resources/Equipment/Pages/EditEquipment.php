<?php

namespace App\Filament\Maintenance\Resources\Equipment\Pages;

use App\Filament\Maintenance\Resources\Equipment\EquipmentResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditEquipment extends EditRecord
{
    protected static string $resource = EquipmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
