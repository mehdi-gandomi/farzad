<?php

namespace App\Filament\Maintenance\Resources\UserShift\Pages;

use App\Filament\Maintenance\Resources\UserShift\UserShiftResource;
use Filament\Resources\Pages\CreateRecord;

class CreateUserShift extends CreateRecord
{
    protected static string $resource = UserShiftResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
