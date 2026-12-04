<?php

namespace App\Policies;

use App\Models\Factory;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;

abstract class AttendanceWorkspacePolicy
{
    public function viewAny(User $user): bool
    {
        $factory = Filament::getTenant();

        return Filament::getCurrentPanel()?->getId() === 'hr'
            && $factory instanceof Factory
            && $user->hasWorkspacePermission('manage_hr', $factory);
    }

    public function view(User $user, Model $record): bool
    {
        return $this->viewAny($user) && $record->factory_id === Filament::getTenant()?->getKey();
    }

    public function delete(User $user, Model $record): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function replicate(User $user, Model $record): bool
    {
        return false;
    }
}
