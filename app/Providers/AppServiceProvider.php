<?php

namespace App\Providers;

use App\Filament\WorkspacePanelIcons;
use App\Http\Responses\PanelLoginResponse;
use App\Models\SparePart;
use App\Models\Supplier;
use App\Policies\MaintenanceInventoryPolicy;
use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use BezhanSalleh\PanelSwitch\PanelSwitch;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(LoginResponse::class, PanelLoginResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Auth::provider('login-enabled-eloquent', fn ($app, array $config) => (new EloquentUserProvider($app['hash'], $config['model']))
            ->withQuery(fn (Builder $query) => $query->where('login_enabled', true)));

        foreach ([PanelsRenderHook::TOPBAR_END, PanelsRenderHook::AUTH_LOGIN_FORM_AFTER] as $hook) {
            FilamentView::registerRenderHook($hook, fn () => config('interface.show_language_picker')
                ? view('components.interface-locale')
                : '');
        }

        FilamentShield::enforcePolicies();
        Gate::policy(Supplier::class, MaintenanceInventoryPolicy::class);
        Gate::policy(SparePart::class, MaintenanceInventoryPolicy::class);

        PanelSwitch::configureUsing(function (PanelSwitch $panelSwitch): void {
            $panelSwitch
                ->simple()
                ->icons(WorkspacePanelIcons::MAP)
                ->labels(fn (): array => [
                    'admin' => __('Farzad Tile Factory'),
                    'maintenance' => __('Maintenance'),
                    'automation' => __('automation.panel'),
                    'hr' => __('Human Resources'),
                ]);
        });
    }
}
