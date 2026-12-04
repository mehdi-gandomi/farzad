<?php

namespace App\Filament\Maintenance\Resources\UserShift\Pages;

use App\Filament\Maintenance\Resources\UserShift\UserShiftResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListUserShifts extends ListRecords
{
    protected static string $resource = UserShiftResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
