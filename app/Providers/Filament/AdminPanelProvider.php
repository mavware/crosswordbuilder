<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Enums\Theme;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\PulseDashboard;
use Filament\Actions\Action;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Contracts\View\View;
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
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->brandName(function (): string {
                $name = config('app.name');

                return is_string($name) ? $name : '';
            })
            ->brandLogo(fn (): View => view('components.app-logo', ['linked' => false]))
            ->brandLogoHeight('1.75rem')
            ->favicon(fn (): string => asset(Theme::current()->logoFile()))
            ->colors([
                'primary' => Color::Amber,
            ])
            // Nightwatch can't be embedded, so link out to it beside Pulse.
            ->navigationItems([
                NavigationItem::make('Nightwatch')
                    ->url(function (): string {
                        $url = config('services.nightwatch.dashboard_url');

                        return is_string($url) ? $url : '';
                    }, shouldOpenInNewTab: true)
                    ->icon(Heroicon::OutlinedEye)
                    ->sort(2),
                // The manifest indexes the per-length JSON shards served by the API.
                NavigationItem::make('Word List JSON')
                    ->url(fn (): string => route('api.v1.words.manifest'), shouldOpenInNewTab: true)
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->sort(3),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->discoverClusters(in: app_path('Filament/Clusters'), for: 'App\Filament\Clusters')
            ->renderHook(
                PanelsRenderHook::STYLES_AFTER,
                fn (): string => '<link rel="stylesheet" href="'.e(Theme::current()->brandFontUrl()).'"><style>:root { '.Theme::current()->logoCssVariables().' }</style>',
            )
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => PulseDashboard::renderAssets(),
                scopes: [PulseDashboard::class, Dashboard::class],
            )
            ->renderHook(
                PanelsRenderHook::SIDEBAR_LOGO_AFTER,
                fn (): string => view('filament.components.panel-switcher')->render(),
            )
            ->renderHook(
                PanelsRenderHook::TOPBAR_LOGO_AFTER,
                fn (): string => view('filament.components.panel-switcher')->render(),
            )
            ->usermenuitems([
                Action::make('Dashboard')
                    ->icon('heroicon-o-home')
                    ->url('/dashboard'),
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
                FilamentInfoWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
