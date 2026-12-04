<?php

namespace App\Filament\HumanResources\Resources\Attendance\Pages;

use App\Filament\HumanResources\Resources\Attendance\AttendanceDeviceResource;
use Filament\Actions\CreateAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ManageRecords;

class ManageAttendanceDevices extends ManageRecords
{
    protected static string $resource = AttendanceDeviceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->mutateDataUsing(fn (array $data): array => [
                ...$data,
                'factory_id' => Filament::getTenant()->getKey(),
            ]),
        ];
    }
}
