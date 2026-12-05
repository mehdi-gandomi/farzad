<?php

namespace App\Providers;

use App\Filament\WorkspacePanelIcons;
use App\Http\Responses\PanelLoginResponse;
use App\Models\SparePart;
use App\Models\Supplier;
use App\Policies\MaintenanceInventoryPolicy;
use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use BezhanSalleh\PanelSwitch\PanelSwitch;
use Filament\Actions\Action;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Forms\Components\DateTimePicker;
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

        DateTimePicker::configureUsing(function (DateTimePicker $picker): void {
            if (! app()->isLocale('fa') || ! $picker->hasDate()) {
                return;
            }

            $picker
                ->jalali(weekdaysShort: false)
                ->displayFormat(fn (DateTimePicker $component): string => match (true) {
                    ! $component->hasTime() => 'Y/m/d',
                    $component->hasSeconds() => 'Y/m/d H:i:s',
                    default => 'Y/m/d H:i',
                })
                ->closeOnDateSelection(fn (DateTimePicker $component): bool => ! $component->hasTime())
                ->placeholder(fn (DateTimePicker $component): string => (string) $component->getLabel() ?: __('interface.select_date'))
                ->prefixIcon('heroicon-o-calendar-days')
                ->suffixAction(
                    Action::make('clearDate')
                        ->icon('heroicon-o-x-mark')
                        ->label(__('interface.clear_date'))
                        ->tooltip(__('interface.clear_date'))
                        ->visible(fn (DateTimePicker $component): bool => ! $component->isRequired() && ! $component->isDisabled() && ! $component->isReadOnly())
                        ->action(function (DateTimePicker $component): void {
                            $component->state(null);
                        }),
                );
        });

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
