<?php

namespace App\Policies;

use App\Models\User;
use Filament\Facades\Filament;

class ShiftPolicy
{
    public function viewAny(User $user): bool
    {
        if (Filament::getCurrentPanel()?->getId() === 'hr') {
            return $user->hasWorkspacePermission('manage_hr');
        }

        return $user->hasWorkspaceRole('maintenance_admin') && $user->hasWorkspacePermission('manage_shifts');
    }

    public function view(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function deleteAny(User $user): bool
    {
        return $this->viewAny($user);
    }
}
