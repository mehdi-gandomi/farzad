<?php

namespace App\Policies;

use App\Models\EquipmentMeter;
use App\Models\User;
use Filament\Facades\Filament;
use STS\FilamentImpersonate\Facades\Impersonation;

class EquipmentMeterPolicy
{
    public function viewAny(User $actor): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'maintenance'
            && $actor->hasWorkspacePermission('manage_pm_schedules');
    }

    public function create(User $actor): bool
    {
        return $this->viewAny($actor) && ! Impersonation::isImpersonating();
    }

    public function recordReading(User $actor, EquipmentMeter $meter): bool
    {
        return $this->create($actor) && $this->view($actor, $meter);
    }

    public function view(User $actor, EquipmentMeter $meter): bool
    {
        return $this->viewAny($actor) && $meter->factory_id === Filament::getTenant()?->getKey();
    }
}
