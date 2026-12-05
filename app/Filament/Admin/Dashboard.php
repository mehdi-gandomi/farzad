<?php

namespace App\Filament\Admin;

use App\Models\Factory;
use App\Models\User;
use App\Services\AdminOverview;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

class Dashboard extends BaseDashboard
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBarSquare;

    protected string $view = 'filament.admin.dashboard';

    public static function getNavigationLabel(): string|Htmlable
    {
        return __('admin-overview.heading');
    }

    public function getTitle(): string|Htmlable
    {
        return __('admin-overview.heading');
    }

    protected function getViewData(): array
    {
        $panel = Filament::getCurrentPanel();
        $user = Filament::auth()->user();
        abort_unless($panel?->getId() === 'admin' && $user instanceof User && $user->canAccessPanel($panel), 403);

        $factorySelectionEnabled = config('factories.enabled');
        $factories = $user->getTenants($panel);
        $selected = $user->preferredFactory($factories);
        $requestedScope = request()->query('scope');
        $allFactories = $factorySelectionEnabled && $selected && match ($requestedScope) {
            'all' => true,
            'factory' => false,
            default => ! session()->get('admin_overview.prefer_factory.'.$user->getAuthIdentifier(), false),
        };
        $reportFactories = $allFactories ? $factories : $factories->filter(fn (Factory $factory): bool => $factory->is($selected));

        return [
            'allFactories' => $allFactories,
            'selectedFactory' => $selected,
            'factorySelectionEnabled' => $factorySelectionEnabled,
            'overview' => app(AdminOverview::class)->forFactories($reportFactories),
        ];
    }
}
