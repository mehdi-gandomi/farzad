<?php

namespace App\Filament\Maintenance\Resources\PmSchedule\Pages;

use App\Filament\Maintenance\Resources\PmSchedule\PmScheduleResource;
use App\Models\Equipment;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;

class CreatePmSchedule extends CreateRecord
{
    protected static string $resource = PmScheduleResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['factory_id'] = Filament::getTenant()?->id;
        $data['equipment_family_id'] = Equipment::where('factory_id', $data['factory_id'])
            ->findOrFail($data['equipment_id'])->equipment_family_id;

        if ($data['frequency_type'] === 'meter_based') {
            $data['next_due_at'] = null;
        } else {
            unset($data['equipment_meter_id'], $data['meter_due_value']);
        }

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
