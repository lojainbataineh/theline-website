<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login;
use App\Http\Middleware\AdminAppSession;
use App\Http\Middleware\SetAdminLocale;
use Filament\Actions\Action;
use Filament\FontProviders\GoogleFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * The shop's web admin (/admin): Arabic by default with an English switch in the user menu. Owners see everything;
 * staff see the orders and the live orders screen (see the policies in app/Policies).
 */
class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            // Filament's login page, stricter inside the dashboard app (App\Filament\Pages\Auth\Login).
            ->login(Login::class)
            ->brandName(fn (): string => __('admin.brand'))
            ->brandLogo(fn (): string => asset('images/admin-logo-dark.png'))
            ->darkModeBrandLogo(fn (): string => asset('images/admin-logo-light.png'))
            ->brandLogoHeight('3.5rem')
            ->favicon(fn (): string => asset('favicon.png'))
            ->colors([
                'primary' => Color::hex('#CE1126'),
                'success' => Color::hex('#007A3D'),
                'gray' => Color::Stone,
            ])
            ->font('Alexandria', provider: GoogleFontProvider::class)
            ->sidebarCollapsibleOnDesktop()
            ->navigationGroups([
                NavigationGroup::make(fn (): string => __('admin.nav.orders')),
                NavigationGroup::make(fn (): string => __('admin.nav.catalog')),
                NavigationGroup::make(fn (): string => __('admin.nav.shop')),
                NavigationGroup::make(fn (): string => __('admin.nav.reports')),
                NavigationGroup::make(fn (): string => __('admin.nav.team')),
            ])
            ->navigationItems([
                NavigationItem::make('live-orders')
                    ->label(fn (): string => __('admin.nav.live'))
                    ->url(fn (): string => route('ops.board'), shouldOpenInNewTab: true)
                    ->icon(Heroicon::OutlinedBellAlert)
                    ->group(fn (): string => __('admin.nav.orders'))
                    ->sort(0),
            ])
            ->userMenuItems([
                Action::make('language')
                    ->label(fn (): string => __('admin.language'))
                    ->icon(Heroicon::OutlinedLanguage)
                    ->url(fn (): string => route('admin.language')),
            ])
            // Baianati's credit line, last on every admin page and on the sign-in page (protocol Step 10b).
            ->renderHook(PanelsRenderHook::FOOTER, fn (): string => Blade::render('<x-powered-by on="auto" />'))
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([])
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                // Inside the dashboard app: 15 minutes without use ends the session (page loads).
                AdminAppSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->middleware([SetAdminLocale::class], isPersistent: true)
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
