<?php

namespace App\Http\Responses;

use App\Models\User;
use Filament\Auth\Http\Responses\Contracts\LoginResponse as LoginResponseContract;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Livewire\Features\SupportRedirects\Redirector;

class PanelLoginResponse implements LoginResponseContract
{
    public function toResponse($request): RedirectResponse|Redirector
    {
        $user = Filament::auth()->user();
        abort_unless($user instanceof User, 403);

        session()->forget('url.intended');
        $currentPanel = Filament::getCurrentPanel();

        if ($currentPanel?->getId() === 'admin' && $user->hasRole('super_admin')) {
            return redirect()->to($currentPanel->getUrl());
        }

        $panel = $currentPanel?->hasTenancy()
            ? $currentPanel
            : collect(Filament::getPanels())->first($user->canAccessPanel(...));

        abort_unless($panel && $user->canAccessPanel($panel), 403);

        if ($factory = $user->getDefaultTenant($panel)) {
            return redirect()->to($panel->getUrl($factory));
        }

        return redirect()->route('panel-switch');
    }
}
