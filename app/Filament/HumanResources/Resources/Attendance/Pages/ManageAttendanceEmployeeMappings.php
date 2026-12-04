<?php

namespace App\Filament\HumanResources\Resources\Attendance\Pages;

use App\Filament\HumanResources\Resources\Attendance\AttendanceEmployeeMappingResource;
use Filament\Actions\CreateAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ManageRecords;

class ManageAttendanceEmployeeMappings extends ManageRecords
{
    protected static string $resource = AttendanceEmployeeMappingResource::class;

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
