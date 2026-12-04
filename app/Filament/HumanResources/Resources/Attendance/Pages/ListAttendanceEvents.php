<?php

namespace App\Filament\HumanResources\Resources\Attendance\Pages;

use App\Filament\HumanResources\Resources\Attendance\AttendanceEventResource;
use Filament\Resources\Pages\ListRecords;

class ListAttendanceEvents extends ListRecords
{
    protected static string $resource = AttendanceEventResource::class;
}
