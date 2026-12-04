<?php
namespace App\Policies;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
class MaintenanceInventoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasWorkspacePermission('manage_inventory');
    }
    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }
    public function view(User $user, Model $record): bool
    {
        return $record->factory_id === Filament::getTenant()?->getKey() && $this->viewAny($user);
    }
    public function update(User $user, Model $record): bool
    {
        return $this->view($user, $record);
    }
}
