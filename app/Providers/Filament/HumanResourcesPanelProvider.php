<?php

namespace App\Providers\Filament;

use App\Filament\FarzadTheme;
use App\Filament\HumanResources\Pages\SharedForms;
use App\Filament\LocalAvatarProvider;
use App\Filament\Maintenance\Resources\Section\SectionResource;
use App\Filament\Maintenance\Resources\Shift\ShiftResource;
use App\Filament\Maintenance\Resources\UserShift\UserShiftResource;
use App\Filament\Pages\Auth\Login;
use App\Http\Middleware\ApplyInterfaceLocale;
use App\Http\Middleware\EnsureHumanResourcesAccess;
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

class HumanResourcesPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('hr')
            ->path('hr')
            ->tenant(Factory::class, slugAttribute: 'slug', ownershipRelationship: 'owningFactory')
            ->tenantRoutePrefix('factories')
            ->tenantMenu(false)
            ->tenantMiddleware([EnsureHumanResourcesAccess::class], isPersistent: true)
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
            ->brandName(fn (): string => __('Human Resources'))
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

            ->font('Vazir', url: fn (): string => asset('fonts/vazir/vazir.css'), provider: LocalFontProvider::class)
            ->viteTheme('resources/css/filament-admin.css')
            ->discoverResources(in: app_path('Filament/HumanResources/Resources'), for: 'App\Filament\HumanResources\Resources')
            ->resources([SectionResource::class, ShiftResource::class, UserShiftResource::class])
            ->pages([
                Dashboard::class,
                SharedForms::class,
            ])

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
