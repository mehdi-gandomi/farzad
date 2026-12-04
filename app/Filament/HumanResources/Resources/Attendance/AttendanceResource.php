<?php

namespace App\Filament\HumanResources\Resources\Attendance;

use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Illuminate\Database\Eloquent\Builder;

abstract class AttendanceResource extends Resource
{
    // All queries and writes below scope explicitly; no unscoped inverse Factory relationship is required.
    protected static bool $isScopedToTenant = false;

    public static function getNavigationGroup(): string
    {
        return __('attendance.group');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('factory_id', Filament::getTenant()?->getKey());
    }
}
