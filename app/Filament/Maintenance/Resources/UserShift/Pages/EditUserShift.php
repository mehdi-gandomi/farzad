<?php

namespace App\Filament\Maintenance\Resources\UserShift\Pages;

use App\Filament\Maintenance\Resources\UserShift\UserShiftResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditUserShift extends EditRecord
{
    protected static string $resource = UserShiftResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
