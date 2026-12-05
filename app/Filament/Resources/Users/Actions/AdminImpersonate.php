<?php

namespace App\Filament\Resources\Users\Actions;

use App\Models\User;
use Filament\Facades\Filament;
use STS\FilamentImpersonate\Actions\Impersonate;

class AdminImpersonate extends Impersonate
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->label(fn (): string => __('admin-impersonation.action'))
            ->requiresConfirmation()
            ->modalDescription(fn (): string => __('admin-impersonation.confirm'))
            ->guard('web')
            ->redirectTo(fn (): string => route('panel-switch'))
            ->backTo(fn (): string => route('filament.admin.resources.users.index'))
            ->withoutSpa();
    }

    protected function canImpersonate($target): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'admin'
            && $target instanceof User
            && parent::canImpersonate($target)
            && collect(Filament::getPanels())->contains($target->canAccessPanel(...));
    }
}
