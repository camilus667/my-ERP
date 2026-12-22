<?php

namespace Aureus\SaasManager\Filament;

use Aureus\SaasManager\Services\BrandingService;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\Tables\Table;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Webkul\FullCalendar\FullCalendarPlugin;

class SuperAdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        $middlewares = [
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            StartSession::class,
            AuthenticateSession::class,
            ShareErrorsFromSession::class,
            PreventRequestForgery::class,
            SubstituteBindings::class,
            DisableBladeIconComponents::class,
            DispatchServingFilamentEvent::class,
        ];

        if (class_exists(\App\Http\Middleware\SetLocale::class)) {
            $middlewares[] = \App\Http\Middleware\SetLocale::class;
        }

        return $panel
            ->id('super-admin')
            ->path('super-admin')
            ->authGuard('super_admin')
            ->theme(asset('css/filament/admin/theme.css').'?v='.filemtime(public_path('css/filament/admin/theme.css')))
            ->login()
            ->favicon(asset('images/favicon.ico'))
            ->brandName('Aureus SaaS Central')
            ->brandLogo(asset('images/logo.svg'))
            ->brandLogoHeight('2rem')
            ->sidebarWidth('6.5rem')
            ->maxContentWidth(Width::Full)
            ->simplePageMaxContentWidth(Width::Small)
            ->colors([
                'primary' => Color::Blue,
            ])
            ->unsavedChangesAlerts()
            ->plugin(
                FullCalendarPlugin::make()
                    ->setConfig([
                        'height' => 535,
                        'expandRows' => true,
                    ])
            )
            ->bootUsing(function (Panel $panel): void {
                app()->setLocale('es');
                $panel->colors(BrandingService::getFilamentColors());

                $branding = BrandingService::getBranding();
                if (! empty($branding['light_logo'])) {
                    $panel->brandLogo(\Illuminate\Support\Facades\Storage::disk('public')->url($branding['light_logo']));
                }
                if (! empty($branding['dark_logo'])) {
                    $panel->darkModeBrandLogo(\Illuminate\Support\Facades\Storage::disk('public')->url($branding['dark_logo']));
                }
                if (! empty($branding['favicon'])) {
                    $panel->favicon(\Illuminate\Support\Facades\Storage::disk('public')->url($branding['favicon']));
                }
                if (! empty($branding['logo_height'])) {
                    $panel->brandLogoHeight($branding['logo_height']);
                }
                Table::configureUsing(fn (Table $table): Table => $table
                    ->loadingSkeleton()
                    ->filtersFormWidth(Width::Large));
            })
            ->discoverResources(
                in: __DIR__ . '/Resources',
                for: 'Aureus\\SaasManager\\Filament\\Resources'
            )
            ->discoverPages(
                in: __DIR__ . '/Pages',
                for: 'Aureus\\SaasManager\\Filament\\Pages'
            )
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(
                in: __DIR__ . '/Widgets',
                for: 'Aureus\\SaasManager\\Filament\\Widgets'
            )
            ->middleware($middlewares)
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
