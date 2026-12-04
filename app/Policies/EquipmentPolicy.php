<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Equipment;
use App\Models\Factory;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\HandlesAuthorization;

class EquipmentPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasWorkspacePermission('ViewAny:Equipment');
    }

    public function view(User $authUser, Equipment $equipment): bool
    {
        return $this->belongsToActiveFactory($equipment) && $authUser->hasWorkspacePermission('View:Equipment');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasWorkspacePermission('Create:Equipment');
    }

    public function update(User $authUser, Equipment $equipment): bool
    {
        return $this->belongsToActiveFactory($equipment) && $authUser->hasWorkspacePermission('Update:Equipment');
    }

    public function delete(User $authUser, Equipment $equipment): bool
    {
        return $this->belongsToActiveFactory($equipment) && $authUser->hasWorkspacePermission('Delete:Equipment')
            && ! $equipment->workRequests()->exists();
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasWorkspacePermission('DeleteAny:Equipment');
    }

    public function restore(User $authUser, Equipment $equipment): bool
    {
        return $this->belongsToActiveFactory($equipment) && $authUser->hasWorkspacePermission('Restore:Equipment');
    }

    public function forceDelete(User $authUser, Equipment $equipment): bool
    {
        return $this->belongsToActiveFactory($equipment) && $authUser->hasWorkspacePermission('ForceDelete:Equipment');
    }

    public function forceDeleteAny(User $authUser): bool
    {
        return $authUser->hasWorkspacePermission('ForceDeleteAny:Equipment');
    }

    public function restoreAny(User $authUser): bool
    {
        return $authUser->hasWorkspacePermission('RestoreAny:Equipment');
    }

    public function replicate(User $authUser, Equipment $equipment): bool
    {
        return $this->belongsToActiveFactory($equipment) && $authUser->hasWorkspacePermission('Replicate:Equipment');
    }

    public function reorder(User $authUser): bool
    {
        return $authUser->hasWorkspacePermission('Reorder:Equipment');
    }

    private function belongsToActiveFactory(Equipment $equipment): bool
    {
        $factory = Filament::getTenant();

        return $factory instanceof Factory && (int) $equipment->factory_id === $factory->getKey();
    }
}
