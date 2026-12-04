<?php

namespace App\Providers;

use App\Http\Responses\PanelLoginResponse;
use App\Models\SparePart;
use App\Models\Supplier;
use App\Policies\MaintenanceInventoryPolicy;
use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use BezhanSalleh\PanelSwitch\PanelSwitch;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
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
        FilamentShield::enforcePolicies();
        Gate::policy(Supplier::class, MaintenanceInventoryPolicy::class);
        Gate::policy(SparePart::class, MaintenanceInventoryPolicy::class);

        PanelSwitch::configureUsing(function (PanelSwitch $panelSwitch): void {
            $panelSwitch
                ->simple()
                ->icons([
                    'admin' => 'heroicon-o-squares-2x2',
                    'maintenance' => 'heroicon-o-wrench-screwdriver',
                ])
                ->labels([
                    'admin' => __('Farzad Tile Factory'),
                    'maintenance' => __('Maintenance'),
                ]);
        });
    }
}
