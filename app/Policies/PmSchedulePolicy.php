<?php

namespace App\Policies;

use App\Models\PmSchedule;
use App\Models\User;
use Filament\Facades\Filament;

class PmSchedulePolicy
{
    public function viewAny(User $actor): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'maintenance'
            && $actor->hasWorkspacePermission('manage_pm_schedules');
    }

    public function create(User $actor): bool
    {
        return $this->viewAny($actor);
    }

    public function view(User $actor, PmSchedule $schedule): bool
    {
        return $this->viewAny($actor) && $schedule->factory_id === Filament::getTenant()?->getKey();
    }

    public function update(User $actor, PmSchedule $schedule): bool
    {
        return $this->view($actor, $schedule);
    }

    public function delete(User $actor, PmSchedule $schedule): bool
    {
        return $this->view($actor, $schedule);
    }

    public function deleteAny(User $actor): bool
    {
        return $this->viewAny($actor);
    }
}
