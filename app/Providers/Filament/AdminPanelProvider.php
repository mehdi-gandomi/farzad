<?php

namespace App\Providers\Filament;

use App\Filament\FarzadTheme;
use App\Filament\LocalAvatarProvider;
use App\Filament\Pages\Auth\Login;
use App\Http\Middleware\ApplyInterfaceLocale;
use App\Http\Middleware\EnsureUserHasPanelAccess;
use App\Models\User;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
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

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('admin')
            ->path('admin')
            ->renderHook(PanelsRenderHook::GLOBAL_SEARCH_BEFORE, function (): string {
                $user = Filament::auth()->user();
                $panel = Filament::getCurrentPanel();

                if (! config('factories.enabled') || ! $user instanceof User || ! $panel || ! $user->canAccessPanel($panel)) {
                    return '';
                }

                $factories = $user->getTenants($panel);
                $factory = $user->preferredFactory($factories);

                return $factory ? view('components.active-factory', compact('factory', 'factories', 'panel'))->render() : '';
            })
            ->login(Login::class)
            ->darkMode(false)
            ->sidebarWidth('16rem')
            ->defaultAvatarProvider(LocalAvatarProvider::class)
            ->brandName(__('Farzad Tile Factory'))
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
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->font('Vazir', url: fn (): string => asset('fonts/vazir/vazir.css'), provider: LocalFontProvider::class)
            ->viteTheme('resources/css/filament-admin.css')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
                // FilamentInfoWidget::class,
            ])
            ->plugins([
                FilamentShieldPlugin::make(),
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
