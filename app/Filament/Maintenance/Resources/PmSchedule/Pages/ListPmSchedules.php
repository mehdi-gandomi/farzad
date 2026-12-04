<?php

namespace App\Filament\Maintenance\Resources\PmSchedule\Pages;

use App\Filament\Maintenance\Resources\PmSchedule\PmScheduleResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPmSchedules extends ListRecords
{
    protected static string $resource = PmScheduleResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('برنامه PM جدید')];
    }
}
