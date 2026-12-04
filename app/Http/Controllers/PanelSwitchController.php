<?php

namespace App\Http\Controllers;

use App\Models\Factory;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class PanelSwitchController extends Controller
{
    public function __invoke(): View|RedirectResponse
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return redirect()->to(Filament::getDefaultPanel()->getLoginUrl());
        }

        $panels = collect(Filament::getPanels())
            ->filter($user->canAccessPanel(...))
            ->flatMap(fn (Panel $panel) => $panel->hasTenancy()
                ? $user->getTenants($panel)->map(fn (Factory $factory): array => [
                    'id' => $panel->getId(),
                    'name' => $panel->getBrandName(),
                    'factory' => config('factories.enabled') ? $factory->name : null,
                    'url' => $panel->getUrl($factory),
                ])
                : [[
                    'id' => $panel->getId(),
                    'name' => $panel->getBrandName(),
                    'factory' => null,
                    'url' => $panel->getUrl(),
                ]])
            ->values()
            ->all();

        return view('panel-switch.index', [
            'panels' => $panels,
            'userName' => $user->name,
        ]);
    }
}
