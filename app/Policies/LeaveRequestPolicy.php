<?php

namespace App\Policies;

use App\Models\Employee;
use App\Models\Factory;
use App\Models\LeaveRequest;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Builder;
use STS\FilamentImpersonate\Facades\Impersonation;

class LeaveRequestPolicy
{
    public static function factoryFor(User $user): ?Factory
    {
        $factory = Filament::getTenant();

        return Filament::getCurrentPanel()?->getId() === 'hr' && $factory instanceof Factory
            && $user->canAccessTenant($factory) ? $factory : null;
    }

    public static function activeEmployeeFor(User $user, Factory $factory): Builder
    {
        return Employee::query()->where('factory_id', $factory->id)
            ->where('user_id', $user->id)->where('is_active', true);
    }

    public static function canReview(User $user, Factory $factory): bool
    {
        return $user->hasWorkspacePermission('manage_hr', $factory);
    }

    public function viewAny(User $user): bool
    {
        $factory = self::factoryFor($user);

        return $factory !== null && (self::canReview($user, $factory) || self::activeEmployeeFor($user, $factory)->exists());
    }

    public static function visibleQuery(Builder $query, User $user): Builder
    {
        $factory = self::factoryFor($user);
        if (! $factory) {
            return $query->whereRaw('1 = 0');
        }

        $query->where('leave_requests.factory_id', $factory->id);
        if (self::canReview($user, $factory)) {
            return $query;
        }

        return $query->where('requested_by', $user->id)->whereIn('employee_id', self::activeEmployeeFor($user, $factory)->select('id'));
    }

    public function view(User $user, LeaveRequest $record): bool
    {
        return self::visibleQuery(LeaveRequest::query(), $user)->whereKey($record)->exists();
    }

    public function create(User $user): bool
    {
        $factory = self::factoryFor($user);

        return $factory !== null && ! Impersonation::isImpersonating() && self::activeEmployeeFor($user, $factory)->exists();
    }

    public function decide(User $user, LeaveRequest $record): bool
    {
        $factory = self::factoryFor($user);

        return $factory !== null && ! Impersonation::isImpersonating()
            && $record->factory_id === $factory->id && $record->status === 'pending'
            && $record->requested_by !== $user->id
            && ! self::activeEmployeeFor($user, $factory)->whereKey($record->employee_id)->exists()
            && self::canReview($user, $factory);
    }

    public function withdraw(User $user, LeaveRequest $record): bool
    {
        $factory = self::factoryFor($user);

        return $factory !== null && ! Impersonation::isImpersonating()
            && $record->factory_id === $factory->id && $record->status === 'pending' && $record->requested_by === $user->id
            && self::activeEmployeeFor($user, $factory)->whereKey($record->employee_id)->exists();
    }

    public function update(User $user, LeaveRequest $record): bool
    {
        return false;
    }

    public function delete(User $user, LeaveRequest $record): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
