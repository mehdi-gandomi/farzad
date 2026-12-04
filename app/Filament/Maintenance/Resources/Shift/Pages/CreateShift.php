<?php

namespace App\Filament\Maintenance\Resources\Shift\Pages;

use App\Filament\Maintenance\Resources\Shift\ShiftResource;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;

class CreateShift extends CreateRecord
{
    protected static string $resource = ShiftResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['factory_id'] = Filament::getTenant()?->id;

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
