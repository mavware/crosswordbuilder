<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Enums\Theme;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\PulseDashboard;
use App\Models\User;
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
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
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
            ->globalSearch(false)
            ->brandName(function (): string {
                $name = config('app.name');

                return is_string($name) ? $name : '';
            })
            ->brandLogo(fn (): View => view('components.app-logo', ['linked' => false]))
            ->brandLogoHeight('1.75rem')
            ->favicon(fn (): string => asset(Theme::current()->logoFile()))
            ->font(
                fn (): string => Theme::current()->fontFamily(),
                url: fn (): string => Theme::current()->fontUrl(),
            )
            ->serifFont(
                'Cormorant Garamond',
                url: 'https://fonts.bunny.net/css?family=cormorant-garamond:400,400i,500,500i,600,600i',
            )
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
                fn (): string => $this->renderBrandingStyles(),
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
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
                fn (): string => view('filament.components.panel-switcher', ['mobile' => true])->render(),
            )
            ->userMenuItems([
                'profile' => fn (Action $action): Action => $action
                    ->icon(null)
                    ->label(fn (): HtmlString => $this->renderUserMenuProfile()),
                Action::make('favorites')
                    ->label(__('Favorites'))
                    ->icon(Heroicon::OutlinedHeart)
                    ->url(fn (): string => route('favorites.index'))
                    ->sort(1),
                Action::make('constructors')
                    ->label(__('Constructors'))
                    ->icon(Heroicon::OutlinedUsers)
                    ->url(fn (): string => route('constructors.index'))
                    ->sort(2),
                Action::make('help')
                    ->label(__('Help Center'))
                    ->icon(Heroicon::OutlinedQuestionMarkCircle)
                    ->url(fn (): string => route('help.index'))
                    ->sort(3),
                Action::make('support')
                    ->label(__('Support'))
                    ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                    ->url(fn (): string => route('support.index'))
                    ->sort(4),
                Action::make('settings')
                    ->label(__('Settings'))
                    ->icon(Heroicon::OutlinedCog6Tooth)
                    ->url(fn (): string => route('profile.edit'))
                    ->sort(5),
                'logout' => fn (Action $action): Action => $action
                    ->label(__('Log out'))
                    ->icon(Heroicon::OutlinedArrowRightStartOnRectangle),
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

    /**
     * Render theme font, SVG logo tokens, and topbar padding rules so the
     * Filament header matches the user dashboard's proportions and branding.
     */
    private function renderBrandingStyles(): string
    {
        return '<style>'
            .':root { '.Theme::current()->logoCssVariables().' }'
            .'.fi-body { --topbar-height: 3.5rem; }'
            .'.fi-topbar { padding-inline: 0.75rem; }'
            .'@media (min-width: 64rem) { .fi-topbar { padding-inline: 2rem; } .fi-panel-switcher-mobile { display: none !important; } }'
            .'.fi-topbar-start .fi-logo { margin-inline-start: 0; }'
            .'.fi-logo { font-weight: 500; letter-spacing: var(--logo-brand-tracking, normal); -webkit-font-smoothing: auto; -moz-osx-font-smoothing: auto; }'
            .'.fi-body-has-topbar .fi-sidebar-header { padding-inline: 1rem; }'
            .'</style>';
    }

    /**
     * Render the signed-in admin's initials, name, and email inside the
     * Filament user menu header to match the user dashboard's menu.
     */
    private function renderUserMenuProfile(): HtmlString
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return new HtmlString('');
        }

        return new HtmlString(
            '<div style="display: flex; align-items: center; gap: 0.5rem;">'
            .'<div style="display: inline-flex; align-items: center; justify-content: center; width: 2rem; height: 2rem; flex-shrink: 0; border-radius: 0.375rem; background: color-mix(in srgb, var(--gray-500) 18%, transparent); font-size: 0.75rem; font-weight: 600;">'.e($user->initials()).'</div>'
            .'<div style="min-width: 0; flex: 1; text-align: start; line-height: 1.25;">'
            .'<div style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-weight: 600;">'.e($user->name).'</div>'
            .'<div style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 0.75rem; font-weight: 400; color: var(--gray-500);">'.e($user->email).'</div>'
            .'</div>'
            .'</div>'
        );
    }
}
