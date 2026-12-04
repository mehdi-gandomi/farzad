<?php

namespace App\Filament\Maintenance\Resources\WorkRequest\Pages;

use App\Filament\Maintenance\Resources\WorkRequest\WorkRequestResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditWorkRequest extends EditRecord
{
    protected static string $resource = WorkRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
