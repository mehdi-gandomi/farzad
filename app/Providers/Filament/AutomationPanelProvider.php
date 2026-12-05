<?php

namespace App\Providers\Filament;

use App\Filament\Automation\Pages\SharedFormDesigner;
use App\Filament\Automation\Pages\SharedForms;
use App\Filament\Automation\Resources\Letters\AutomationLetterResource;
use App\Filament\FarzadTheme;
use App\Filament\LocalAvatarProvider;
use App\Filament\Pages\Auth\Login;
use App\Http\Controllers\Automation\LetterAttachmentController;
use App\Http\Middleware\ApplyInterfaceLocale;
use App\Http\Middleware\EnsureAutomationAccess;
use App\Http\Middleware\EnsureUserHasPanelAccess;
use App\Models\Factory;
use Filament\Facades\Filament;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\MenuItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AutomationPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('automation')
            ->path('automation')
            ->tenant(Factory::class, slugAttribute: 'slug', ownershipRelationship: 'owningFactory')
            ->tenantRoutePrefix('factories')
            ->tenantMenu(false)
            ->tenantMiddleware([EnsureAutomationAccess::class], isPersistent: true)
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
            ->brandName(fn (): string => __('automation.panel'))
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
            ->databaseNotifications()
            ->resources([AutomationLetterResource::class])
            ->pages([SharedForms::class, SharedFormDesigner::class])
            ->tenantRoutes(fn () => Route::get('letters/{letter}/attachments/{attachment}', LetterAttachmentController::class)
                ->middleware('auth')->whereNumber('attachment')->name('letters.attachment'))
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
