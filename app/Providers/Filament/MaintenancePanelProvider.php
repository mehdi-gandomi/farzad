<?php

namespace App\Providers\Filament;

use App\Filament\FarzadTheme;
use App\Filament\LocalAvatarProvider;
use App\Filament\Pages\Auth\Login;
use App\Http\Middleware\ApplyInterfaceLocale;
use App\Http\Middleware\EnsureUserHasPanelAccess;
use App\Models\Factory;
use Filament\Facades\Filament;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\MenuItem;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class MaintenancePanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('maintenance')
            ->path('maintenance')
            ->tenant(Factory::class, slugAttribute: 'slug', ownershipRelationship: 'owningFactory')
            ->tenantRoutePrefix('factories')
            ->tenantMenu(false)
            ->databaseNotifications()
            ->renderHook(PanelsRenderHook::GLOBAL_SEARCH_BEFORE, function (): string {
                $factory = Filament::getTenant();
                $user = Filament::auth()->user();

                if (! config('factories.enabled') || ! $factory || ! $user) {
                    return '';
                }

                $panel = Filament::getCurrentPanel();

                return view('components.active-factory', [
                    'factory' => $factory,
                    'factories' => $user->getTenants($panel),
                    'panel' => $panel,
                ])->render();
            })
            ->login(Login::class)
            ->darkMode(false)
            ->sidebarWidth('16rem')
            ->defaultAvatarProvider(LocalAvatarProvider::class)
            ->brandName(__('Maintenance'))
            ->brandLogo(asset('brand/farzad-tile-logo-light.png'))
            ->darkModeBrandLogo(asset('brand/farzad-tile-logo-light.png'))
            ->brandLogoHeight('2.25rem')
            ->userMenuItems([
                'panel-switch' => MenuItem::make()
                    ->label(__('Panel selection'))
                    ->url(fn (): string => route('panel-switch'))
                    ->icon('heroicon-o-squares-2x2'),
            ])
            ->colors(FarzadTheme::colors())
            ->discoverResources(in: app_path('Filament/Maintenance/Resources'), for: 'App\Filament\Maintenance\Resources')
            ->discoverPages(in: app_path('Filament/Maintenance/Pages'), for: 'App\Filament\Maintenance\Pages')
            ->font('Vazir', url: fn (): string => asset('fonts/vazir/vazir.css'), provider: LocalFontProvider::class)
            ->viteTheme('resources/css/filament-admin.css')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Maintenance/Widgets'), for: 'App\Filament\Maintenance\Widgets')
            ->widgets([
                AccountWidget::class,
                // FilamentInfoWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ApplyInterfaceLocale::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
                EnsureUserHasPanelAccess::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
