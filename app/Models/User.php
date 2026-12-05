<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Services\Automation\AutomationAccess;
use Database\Factories\UserFactory;
use Filament\Facades\Filament;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasDefaultTenant;
use Filament\Models\Contracts\HasTenants;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'username', 'email', 'password', 'login_enabled'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasDefaultTenant, HasTenants
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    protected $attributes = ['login_enabled' => true, 'uses_temporary_password' => false];

    protected static function booted(): void
    {
        static::updating(function (self $user): void {
            if ($user->isDirty('login_enabled') && ! $user->login_enabled) {
                $user->setRememberToken(null);
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'login_enabled' => 'boolean',
            'uses_temporary_password' => 'boolean',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if (! $this->login_enabled) {
            return false;
        }

        return $panel->getTenantModel() === Factory::class
            ? $this->accessibleFactories($panel)->exists()
            : $this->hasRole('super_admin');
    }

    public function employeeProfiles(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    public function factoryPanelAccesses(): HasMany
    {
        return $this->hasMany(FactoryPanelAccess::class);
    }

    public function getTenants(Panel $panel): Collection
    {
        return $this->accessibleFactories($panel)->orderBy('id')->get();
    }

    /**
     * @return Builder<Factory>
     */
    private function accessibleFactories(Panel $panel): Builder
    {
        return Factory::query()
            ->when(! config('factories.enabled'), fn (Builder $query) => $query->where('slug', Factory::DEFAULT_SLUG))
            ->when($panel->getTenantModel() === Factory::class, fn (Builder $query) => $query->offeringPanel($panel))
            ->when(! $this->hasRole('super_admin'), fn ($query) => $query->whereIn(
                'id',
                $this->factoryPanelAccesses()->where('panel_id', $panel->getId())
                    ->when($panel->getId() === 'automation', fn ($access) => $access
                        ->whereHas('role', fn ($role) => $role->where('guard_name', 'web')
                            ->whereIn('name', AutomationAccess::ROLES)))
                    ->select('factory_id'),
            ));
    }

    public function getDefaultTenant(Panel $panel): ?Model
    {
        $factories = $this->getTenants($panel);

        return $this->preferredFactory($factories);
    }

    /** @param Collection<int, Factory> $factories */
    public function preferredFactory(Collection $factories): ?Factory
    {
        return $factories->firstWhere('id', session()->get('active_factory.'.$this->getAuthIdentifier()))
            ?? $factories->firstWhere('slug', Factory::DEFAULT_SLUG)
            ?? $factories->first();
    }

    public function rememberFactory(Factory $factory): void
    {
        session()->put('active_factory.'.$this->getAuthIdentifier(), $factory->getKey());
    }

    public function canAccessTenant(Model $tenant): bool
    {
        $panel = Filament::getCurrentPanel();

        return $panel !== null && $tenant instanceof Factory
            && $this->accessibleFactories($panel)->whereKey($tenant)->exists();
    }

    public function hasWorkspaceRole(string ...$roles): bool
    {
        return $this->factoryPanelAccesses()
            ->where('factory_id', Filament::getTenant()?->getKey())
            ->where('panel_id', Filament::getCurrentPanel()?->getId())
            ->whereHas('role', fn ($query) => $query->whereIn('name', $roles)->where('guard_name', 'web'))
            ->exists();
    }

    public function sectionIdForFactory(?Factory $factory): ?int
    {
        if (! $factory) {
            return null;
        }

        $profile = $this->employeeProfiles()->where('factory_id', $factory->id)->first(['section_id', 'is_active']);
        if ($profile !== null && ! $profile->is_active) {
            return null;
        }

        $sectionId = $profile !== null ? $profile->section_id : $this->section_id;

        return $sectionId !== null && Section::whereKey($sectionId)->where('factory_id', $factory->id)->exists()
            ? (int) $sectionId : null;
    }

    public function managesMaintenanceSection(?int $sectionId): bool
    {
        $factory = Filament::getTenant();

        return $factory instanceof Factory && $sectionId !== null && $this->sectionIdForFactory($factory) === $sectionId
            && $this->hasWorkspaceRole('section_manager')
            && Section::query()->whereKey($sectionId)->where('manager_id', $this->getKey())
                ->where('factory_id', $factory->getKey())->exists();
    }

    public function hasWorkspacePermission(string $permission, ?Factory $factory = null): bool
    {
        $factory ??= Filament::getTenant();
        $panel = Filament::getCurrentPanel();

        return $factory instanceof Factory && $panel !== null
            && $factory->offersPanel($panel)
            && (config('factories.enabled') || $factory->slug === Factory::DEFAULT_SLUG) && (
                $this->hasRole('super_admin')
                || $this->factoryPanelAccesses()
                    ->where('panel_id', $panel->getId())
                    ->where('factory_id', $factory->getKey())
                    ->whereHas('role', fn ($query) => $query->where('guard_name', 'web')
                        ->where('name', '!=', 'super_admin')
                        ->whereHas('permissions', fn ($query) => $query->where('name', $permission)->where('guard_name', 'web')))
                    ->exists()
            );
    }

    public function canImpersonate(): bool
    {
        return $this->login_enabled && $this->hasRole('super_admin');
    }

    public function canBeImpersonated(): bool
    {
        return $this->login_enabled && ! $this->hasRole('super_admin');
    }
}
