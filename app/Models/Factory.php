<?php

namespace App\Models;

use Database\Factories\FactoryFactory;
use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'disabled_panels'])]
class Factory extends Model
{
    /** @use HasFactory<FactoryFactory> */
    use HasFactory;

    public const DEFAULT_SLUG = 'tile';

    protected function casts(): array
    {
        return ['disabled_panels' => 'array'];
    }

    /** @return array<string, string> */
    public static function operationalPanelOptions(): array
    {
        return collect(Filament::getPanels())
            ->filter(fn (Panel $panel): bool => $panel->getTenantModel() === self::class)
            ->map(fn (Panel $panel): string => (string) $panel->getBrandName())
            ->all();
    }

    public function offersPanel(Panel $panel): bool
    {
        return ! in_array($panel->getId(), $this->disabled_panels ?? [], true);
    }

    /** @param Builder<Factory> $query */
    #[Scope]
    protected function offeringPanel(Builder $query, Panel $panel): void
    {
        $query->where(fn (Builder $query) => $query
            ->whereNull('disabled_panels')
            ->orWhereJsonDoesntContain('disabled_panels', $panel->getId()));
    }

    public function equipment(): HasMany
    {
        return $this->hasMany(Equipment::class);
    }

    public function equipmentMeters(): HasMany
    {
        return $this->hasMany(EquipmentMeter::class);
    }

    public function workRequests(): HasMany
    {
        return $this->hasMany(WorkRequest::class);
    }

    public function automationLetters(): HasMany
    {
        return $this->hasMany(AutomationLetter::class);
    }

    public function panelAccesses(): HasMany
    {
        return $this->hasMany(FactoryPanelAccess::class);
    }
}
