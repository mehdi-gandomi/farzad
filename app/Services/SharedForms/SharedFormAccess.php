<?php

namespace App\Services\SharedForms;

use App\Models\Factory;
use App\Models\FactoryPanelAccess;
use App\Models\User;
use App\Policies\LeaveRequestPolicy;
use Filament\Facades\Filament;
use Spatie\Permission\Models\Role;
use STS\FilamentImpersonate\Facades\Impersonation;

class SharedFormAccess
{
    public const PANELS = ['automation' => 'automation', 'maintenance' => 'maintenance', 'hr' => 'hr'];

    /** @return array{Factory, User, string}|null */
    public static function workspace(): ?array
    {
        $panel = Filament::getCurrentPanel()?->getId();
        $factory = Filament::getTenant();
        $user = Filament::auth()->user();
        if (! isset(self::PANELS[$panel]) || ! $factory instanceof Factory || ! $user instanceof User
            || Impersonation::isImpersonating() || ! $user->canAccessTenant($factory)) {
            return null;
        }
        if ($panel === 'hr' && ! $user->hasWorkspacePermission('manage_hr', $factory)
            && ! LeaveRequestPolicy::activeEmployeeFor($user, $factory)->exists()) {
            return null;
        }

        return [$factory, $user, $panel];
    }

    public static function canDesign(): bool
    {
        $context = self::workspace();

        return $context !== null && $context[2] === 'automation'
            && ($context[1]->hasRole('super_admin') || $context[1]->hasWorkspaceRole('automation_manager'));
    }

    public static function currentRoleId(Factory $factory, User $user, string $panel): ?int
    {
        $id = $user->factoryPanelAccesses()->where('factory_id', $factory->id)->where('panel_id', $panel)
            ->whereHas('role', fn ($query) => $query->where('guard_name', 'web')->where('name', '!=', 'super_admin'))
            ->value('role_id');

        return $id === null ? null : (int) $id;
    }

    /** @return array<int, string> */
    public static function roleOptions(Factory $factory, string $panel): array
    {
        if (! isset(self::PANELS[$panel]) || ! $factory->offersPanel(Filament::getPanel($panel))) {
            return [];
        }

        return Role::query()->where('guard_name', 'web')->where('name', '!=', 'super_admin')
            ->whereIn('id', FactoryPanelAccess::query()->where('factory_id', $factory->id)->where('panel_id', $panel)->select('role_id'))
            ->orderBy('name')->pluck('name', 'id')->all();
    }
}
