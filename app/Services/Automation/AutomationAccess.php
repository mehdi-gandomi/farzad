<?php

namespace App\Services\Automation;

use App\Models\AutomationLetter;
use App\Models\Factory;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Builder;
use STS\FilamentImpersonate\Facades\Impersonation;

class AutomationAccess
{
    public const ROLES = ['automation_clerk', 'automation_manager'];

    public static function allows(User $user, Factory $factory): bool
    {
        $panel = Filament::getPanel('automation');

        return ! Impersonation::isImpersonating() && $factory->offersPanel($panel)
            && (config('factories.enabled') || $factory->slug === Factory::DEFAULT_SLUG)
            && ($user->hasRole('super_admin')
                || self::eligibleUsers($factory)->whereKey($user->getKey())->exists());
    }

    public static function eligibleUsers(Factory $factory): Builder
    {
        return User::query()->whereHas('factoryPanelAccesses', fn (Builder $access) => $access
            ->where('factory_id', $factory->getKey())->where('panel_id', 'automation')
            ->whereHas('role', fn (Builder $role) => $role->where('guard_name', 'web')->whereIn('name', self::ROLES)));
    }

    public static function currentFactory(): ?Factory
    {
        $tenant = Filament::getTenant();

        return Filament::getCurrentPanel()?->getId() === 'automation' && $tenant instanceof Factory ? $tenant : null;
    }

    public static function visibleLetters(Builder $query, User $user, Factory $factory): Builder
    {
        if (! self::allows($user, $factory)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('automation_letters.factory_id', $factory->id)
            ->where(function (Builder $letters) use ($user, $factory): void {
                $letters->where('author_id', $user->id)
                    ->orWhere(function (Builder $registered) use ($user): void {
                        $registered->where('status', '!=', AutomationLetter::DRAFT)
                            ->where(fn (Builder $participating) => $participating->where('assignee_id', $user->id)
                                ->orWhereHas('events', fn (Builder $events) => $events->where('recipient_id', $user->id)));
                    });
                if ($user->hasRole('super_admin') || $user->factoryPanelAccesses()
                    ->where('factory_id', $factory->id)->where('panel_id', 'automation')
                    ->whereHas('role', fn (Builder $role) => $role->where('name', 'automation_manager')->where('guard_name', 'web'))->exists()) {
                    $letters->orWhere(fn (Builder $internal) => $internal->where('confidentiality', 'internal')
                        ->where('status', '!=', AutomationLetter::DRAFT));
                }
            });
    }
}
