<?php

namespace Aureus\PosModern;

use Aureus\PosModern\Filament\Overrides\CreateProductCategoryWithColor;
use Aureus\PosModern\Filament\Overrides\EditProductCategoryWithColor;
use Aureus\PosModern\Filament\Overrides\ListProductCategoriesWithColor;
use Aureus\PosModern\Filament\Resources\PosModernDiscountResource;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Illuminate\Support\ServiceProvider;

class PosModernServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        if (class_exists(\Webkul\Inventory\Filament\Clusters\Configurations\Resources\ProductCategoryResource\Pages\ListProductCategories::class)) {
            $this->app->bind(
                \Webkul\Inventory\Filament\Clusters\Configurations\Resources\ProductCategoryResource\Pages\ListProductCategories::class,
                ListProductCategoriesWithColor::class,
            );
            $this->app->bind(
                \Webkul\Inventory\Filament\Clusters\Configurations\Resources\ProductCategoryResource\Pages\CreateProductCategory::class,
                CreateProductCategoryWithColor::class,
            );
            $this->app->bind(
                \Webkul\Inventory\Filament\Clusters\Configurations\Resources\ProductCategoryResource\Pages\EditProductCategory::class,
                EditProductCategoryWithColor::class,
            );
        }

        Panel::configureUsing(function (Panel $panel): void {
            if ($panel->getId() === 'admin') {
                $panel->resources([
                    PosModernDiscountResource::class,
                ]);

                $panel->navigationItems([
                    NavigationItem::make('POS Moderno')
                        ->url('/pos-modern', shouldOpenInNewTab: true)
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
    }
}
