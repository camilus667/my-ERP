<?php

namespace Aureus\PosModern;

use Aureus\PosModern\Filament\Overrides\EditConfigClean;
use Aureus\PosModern\Filament\Overrides\PosCreateCustomerClean;
use Aureus\PosModern\Filament\Overrides\PosDashboardClean;
use Aureus\PosModern\Filament\Overrides\PosEditCustomerClean;
use Aureus\PosModern\Filament\Overrides\PosListCustomersClean;
use Aureus\PosModern\Filament\Overrides\PosListOrdersClean;
use Aureus\PosModern\Filament\Overrides\PosListProductsClean;
use Aureus\PosModern\Filament\Overrides\PosRegistersClean;
use Aureus\PosModern\Filament\Overrides\PosViewCustomerClean;
use Aureus\PosModern\Filament\Resources\PosModernApprovalResource;
use Aureus\PosModern\Filament\Resources\PosModernDiscountResource;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Illuminate\Support\ServiceProvider;

class PosModernServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        if (class_exists(\Webkul\PointOfSale\Filament\Admin\Pages\Dashboard::class)) {
            $this->app->bind(
                \Webkul\PointOfSale\Filament\Admin\Pages\Dashboard::class,
                PosDashboardClean::class,
            );
        }

        if (class_exists(\Webkul\PointOfSale\Filament\Admin\Pages\Registers::class)) {
            $this->app->bind(
                \Webkul\PointOfSale\Filament\Admin\Pages\Registers::class,
                PosRegistersClean::class,
            );
        }

        if (class_exists(\Webkul\PointOfSale\Filament\Admin\Clusters\Configurations\Resources\ConfigResource\Pages\EditConfig::class)) {
            $this->app->bind(
                \Webkul\PointOfSale\Filament\Admin\Clusters\Configurations\Resources\ConfigResource\Pages\EditConfig::class,
                EditConfigClean::class,
            );
        }

        if (class_exists(\Webkul\PointOfSale\Filament\Admin\Clusters\Products\Resources\ProductResource\Pages\ListProducts::class)) {
            $this->app->bind(
                \Webkul\PointOfSale\Filament\Admin\Clusters\Products\Resources\ProductResource\Pages\ListProducts::class,
                PosListProductsClean::class,
            );
        }

        if (class_exists(\Webkul\PointOfSale\Filament\Admin\Clusters\Orders\Resources\CustomerResource\Pages\ListCustomers::class)) {
            $this->app->bind(
                \Webkul\PointOfSale\Filament\Admin\Clusters\Orders\Resources\CustomerResource\Pages\ListCustomers::class,
                PosListCustomersClean::class,
            );
        }

        if (class_exists(\Webkul\PointOfSale\Filament\Admin\Clusters\Orders\Resources\CustomerResource\Pages\CreateCustomer::class)) {
            $this->app->bind(
                \Webkul\PointOfSale\Filament\Admin\Clusters\Orders\Resources\CustomerResource\Pages\CreateCustomer::class,
                PosCreateCustomerClean::class,
            );
        }

        if (class_exists(\Webkul\PointOfSale\Filament\Admin\Clusters\Orders\Resources\CustomerResource\Pages\EditCustomer::class)) {
            $this->app->bind(
                \Webkul\PointOfSale\Filament\Admin\Clusters\Orders\Resources\CustomerResource\Pages\EditCustomer::class,
                PosEditCustomerClean::class,
            );
        }

        if (class_exists(\Webkul\PointOfSale\Filament\Admin\Clusters\Orders\Resources\CustomerResource\Pages\ViewCustomer::class)) {
            $this->app->bind(
                \Webkul\PointOfSale\Filament\Admin\Clusters\Orders\Resources\CustomerResource\Pages\ViewCustomer::class,
                PosViewCustomerClean::class,
            );
        }

        if (class_exists(\Webkul\PointOfSale\Filament\Admin\Clusters\Orders\Resources\OrderResource\Pages\ListOrders::class)) {
            $this->app->bind(
                \Webkul\PointOfSale\Filament\Admin\Clusters\Orders\Resources\OrderResource\Pages\ListOrders::class,
                PosListOrdersClean::class,
            );
        }

        Panel::configureUsing(function (Panel $panel): void {
            if ($panel->getId() === 'admin') {
                $panel->resources([
                    PosModernDiscountResource::class,
                    PosModernApprovalResource::class,
                ]);

                $panel->navigationItems([
                    NavigationItem::make('POS')
                        ->url('/pos', shouldOpenInNewTab: true)
                        ->icon('heroicon-o-device-phone-mobile')
                        ->group('Point of Sale')
                        ->sort(1),
                ]);
            }
        });
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
        $this->loadRoutesFrom(__DIR__ . '/../routes/web.php');
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'pos-modern');

        if (class_exists(\Filament\Support\Facades\FilamentView::class) && class_exists(\Filament\View\PanelsRenderHook::class)) {
            \Filament\Support\Facades\FilamentView::registerRenderHook(
                \Filament\View\PanelsRenderHook::HEAD_END,
                static function (): string {
                    $path = request()->path();
                    if (! str_starts_with($path, 'admin/point-of-sale/orders/customers/')) {
                        return '';
                    }

                    return '<style>.fi-tabs a[href$="/contacts"],.fi-tabs a[href$="/addresses"],.fi-tabs a[href$="/bank-accounts"],.fi-tabs a[href$="/invoices"],nav.fi-page-sub-navigation-tabs a[href$="/contacts"],nav.fi-page-sub-navigation-tabs a[href$="/addresses"],nav.fi-page-sub-navigation-tabs a[href$="/bank-accounts"],nav.fi-page-sub-navigation-tabs a[href$="/invoices"]{display:none !important;}</style>';
                },
            );
        }
    }
}
