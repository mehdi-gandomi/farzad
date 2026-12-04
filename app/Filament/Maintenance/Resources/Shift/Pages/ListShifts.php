<?php

namespace App\Filament\Maintenance\Resources\Shift\Pages;

use App\Filament\Maintenance\Resources\Shift\ShiftResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListShifts extends ListRecords
{
    protected static string $resource = ShiftResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
