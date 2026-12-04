<?php

namespace App\Filament\Maintenance\Resources\Equipment\Pages;

use App\Filament\Maintenance\Resources\Equipment\EquipmentResource;
use App\Models\Equipment;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateEquipment extends CreateRecord
{
    protected static string $resource = EquipmentResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $data['factory_id'] = Filament::getTenant()->getKey();

        return Equipment::createWithCode($data);
    }
}
