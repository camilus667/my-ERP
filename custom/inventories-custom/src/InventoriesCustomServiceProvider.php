<?php

namespace Aureus\InventoriesCustom;

use Aureus\InventoriesCustom\Filament\Overrides\BaseCreateProductWithQuickSetup;
use Aureus\InventoriesCustom\Filament\Overrides\BaseEditProductWithQuickSetup;
use Aureus\InventoriesCustom\Filament\Overrides\BaseListProductsWithQuickSetup;
use Aureus\InventoriesCustom\Filament\Overrides\BaseViewProductWithQuickSetup;
use Aureus\InventoriesCustom\Filament\Overrides\CreateProductAttributeWithOrder;
use Aureus\InventoriesCustom\Filament\Overrides\CreateProductCategoryWithColor;
use Aureus\InventoriesCustom\Filament\Overrides\CreateProductWithQuickSetup;
use Aureus\InventoriesCustom\Filament\Overrides\EditProductAttributeWithOrder;
use Aureus\InventoriesCustom\Filament\Overrides\EditProductCategoryWithColor;
use Aureus\InventoriesCustom\Filament\Overrides\EditProductWithQuickSetup;
use Aureus\InventoriesCustom\Filament\Overrides\ListProductCategoriesWithColor;
use Aureus\InventoriesCustom\Filament\Overrides\ListProductsWithQuickSetup;
use Aureus\InventoriesCustom\Filament\Overrides\ListReceiptsClean;
use Aureus\InventoriesCustom\Filament\Overrides\ListScrapsClean;
use Aureus\InventoriesCustom\Filament\Overrides\ListWarehousesClean;
use Aureus\InventoriesCustom\Filament\Overrides\ManageAttributesOrdered;
use Aureus\InventoriesCustom\Filament\Overrides\ManageMovesOrdered;
use Aureus\InventoriesCustom\Filament\Overrides\ManageQuantitiesSimplified;
use Aureus\InventoriesCustom\Filament\Overrides\ManageVariantsOrdered;
use Aureus\InventoriesCustom\Filament\Overrides\OverviewClean;
use Aureus\InventoriesCustom\Filament\Overrides\ReportingManageMovesClean;
use Aureus\InventoriesCustom\Filament\Overrides\ReportingManageQuantitiesClean;
use Aureus\InventoriesCustom\Filament\Overrides\ViewProductAttributeWithOptions;
use Aureus\InventoriesCustom\Filament\Overrides\ViewProductCategoryWithColor;
use Aureus\InventoriesCustom\Filament\Overrides\ViewProductWithQuickSetup;
use Illuminate\Support\ServiceProvider;

class InventoriesCustomServiceProvider extends ServiceProvider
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
            $this->app->bind(
                \Webkul\Inventory\Filament\Clusters\Configurations\Resources\ProductCategoryResource\Pages\ViewProductCategory::class,
                ViewProductCategoryWithColor::class,
            );
        }

        if (class_exists(\Webkul\Inventory\Filament\Clusters\Configurations\Resources\ProductAttributeResource\Pages\EditProductAttribute::class)) {
            $this->app->bind(
                \Webkul\Inventory\Filament\Clusters\Configurations\Resources\ProductAttributeResource\Pages\CreateProductAttribute::class,
                CreateProductAttributeWithOrder::class,
            );
            $this->app->bind(
                \Webkul\Inventory\Filament\Clusters\Configurations\Resources\ProductAttributeResource\Pages\EditProductAttribute::class,
                EditProductAttributeWithOrder::class,
            );
            $this->app->bind(
                \Webkul\Inventory\Filament\Clusters\Configurations\Resources\ProductAttributeResource\Pages\ViewProductAttribute::class,
                ViewProductAttributeWithOptions::class,
            );
        }

        if (class_exists(\Webkul\Inventory\Filament\Pages\Overview::class)) {
            $this->app->bind(
                \Webkul\Inventory\Filament\Pages\Overview::class,
                OverviewClean::class,
            );
        }

        if (class_exists(\Webkul\Inventory\Filament\Clusters\Operations\Resources\ReceiptResource\Pages\ListReceipts::class)) {
            $this->app->bind(
                \Webkul\Inventory\Filament\Clusters\Operations\Resources\ReceiptResource\Pages\ListReceipts::class,
                ListReceiptsClean::class,
            );
        }

        if (class_exists(\Webkul\Inventory\Filament\Clusters\Operations\Resources\ScrapResource\Pages\ListScraps::class)) {
            $this->app->bind(
                \Webkul\Inventory\Filament\Clusters\Operations\Resources\ScrapResource\Pages\ListScraps::class,
                ListScrapsClean::class,
            );
        }

        if (class_exists(\Webkul\Inventory\Filament\Clusters\Configurations\Resources\WarehouseResource\Pages\ListWarehouses::class)) {
            $this->app->bind(
                \Webkul\Inventory\Filament\Clusters\Configurations\Resources\WarehouseResource\Pages\ListWarehouses::class,
                ListWarehousesClean::class,
            );
        }

        if (class_exists(\Webkul\Inventory\Filament\Clusters\Reporting\Resources\QuantityResource\Pages\ManageQuantities::class)) {
            $this->app->bind(
                \Webkul\Inventory\Filament\Clusters\Reporting\Resources\QuantityResource\Pages\ManageQuantities::class,
                ReportingManageQuantitiesClean::class,
            );
        }

        if (class_exists(\Webkul\Inventory\Filament\Clusters\Reporting\Resources\MoveResource\Pages\ManageMoves::class)) {
            $this->app->bind(
                \Webkul\Inventory\Filament\Clusters\Reporting\Resources\MoveResource\Pages\ManageMoves::class,
                ReportingManageMovesClean::class,
            );
        }

        if (class_exists(\Webkul\Inventory\Filament\Clusters\Products\Resources\ProductResource\Pages\ManageQuantities::class)) {
            $this->app->bind(
                \Webkul\Inventory\Filament\Clusters\Products\Resources\ProductResource\Pages\ListProducts::class,
                ListProductsWithQuickSetup::class,
            );
            $this->app->bind(
                \Webkul\Inventory\Filament\Clusters\Products\Resources\ProductResource\Pages\CreateProduct::class,
                CreateProductWithQuickSetup::class,
            );
            $this->app->bind(
                \Webkul\Inventory\Filament\Clusters\Products\Resources\ProductResource\Pages\ViewProduct::class,
                ViewProductWithQuickSetup::class,
            );
            $this->app->bind(
                \Webkul\Inventory\Filament\Clusters\Products\Resources\ProductResource\Pages\EditProduct::class,
                EditProductWithQuickSetup::class,
            );
            $this->app->bind(
                \Webkul\Inventory\Filament\Clusters\Products\Resources\ProductResource\Pages\ManageQuantities::class,
                ManageQuantitiesSimplified::class,
            );
            $this->app->bind(
                \Webkul\Inventory\Filament\Clusters\Products\Resources\ProductResource\Pages\ManageVariants::class,
                ManageVariantsOrdered::class,
            );
            $this->app->bind(
                \Webkul\Inventory\Filament\Clusters\Products\Resources\ProductResource\Pages\ManageAttributes::class,
                ManageAttributesOrdered::class,
            );
            $this->app->bind(
                \Webkul\Inventory\Filament\Clusters\Products\Resources\ProductResource\Pages\ManageMoves::class,
                ManageMovesOrdered::class,
            );
        }

        if (class_exists(\Webkul\Product\Filament\Resources\ProductResource\Pages\EditProduct::class)) {
            $this->app->bind(
                \Webkul\Product\Filament\Resources\ProductResource\Pages\ListProducts::class,
                BaseListProductsWithQuickSetup::class,
            );
            $this->app->bind(
                \Webkul\Product\Filament\Resources\ProductResource\Pages\CreateProduct::class,
                BaseCreateProductWithQuickSetup::class,
            );
            $this->app->bind(
                \Webkul\Product\Filament\Resources\ProductResource\Pages\ViewProduct::class,
                BaseViewProductWithQuickSetup::class,
            );
            $this->app->bind(
                \Webkul\Product\Filament\Resources\ProductResource\Pages\EditProduct::class,
                BaseEditProductWithQuickSetup::class,
            );
        }
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__ . '/../routes/web.php');
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'inventories-custom');

        $this->registerCleanQuantityCasts();
        $this->registerSpanishLabelOverrides();

        \Filament\Support\Facades\FilamentView::registerRenderHook(
            \Filament\View\PanelsRenderHook::HEAD_END,
            static fn (): \Illuminate\Support\HtmlString => new \Illuminate\Support\HtmlString(
                '<style>'
                . 'li:has(> a[href$="/operations/quantities"]), a[href$="/operations/quantities"], li:has(> a[href$="/operations/deliveries"]), a[href$="/operations/deliveries"], li:has(> a[href$="/configurations/uom-categories"]), a[href$="/configurations/uom-categories"], li:has(> a[href$="/configurations/u-o-m-categories"]), a[href$="/configurations/u-o-m-categories"] { display: none !important; }'
                . '.inv-tabs-row { display: flex !important; align-items: center !important; justify-content: space-between !important; gap: 0.75rem !important; width: 100% !important; flex-wrap: wrap !important; }'
                . '.inv-tabs-row > .fi-tabs, .inv-tabs-row > .fi-sc-tabs, .inv-tabs-row > nav { margin-bottom: 0 !important; flex: 0 1 auto !important; }'
                . '.inv-tabs-row > .inv-subnav-action-slot { margin-left: auto !important; display: inline-flex !important; align-items: center !important; }'
                . '</style>'
            ),
        );

        \Filament\Support\Facades\FilamentView::registerRenderHook(
            \Filament\View\PanelsRenderHook::BODY_END,
            static fn (): \Illuminate\Contracts\View\View => view('inventories-custom::partials.variants-quick-setup-btn'),
        );
    }

    protected function registerSpanishLabelOverrides(): void
    {
        $this->app->booted(function (): void {
            $translator = $this->app->make('translator');
            $translator->load('products', 'enums/attribute-type', 'es');
            $translator->load('products', 'enums/product-type', 'es');
            $translator->load('products', 'filament/resources/product/pages/list-products', 'es');
            $translator->addLines([
                'enums/attribute-type.radio'                                  => 'Botones',
                'enums/attribute-type.select'                                 => 'Lista',
                'enums/attribute-type.color'                                  => 'Color',
                'enums/product-type.goods'                                    => 'Productos',
                'enums/product-type.service'                                  => 'Servicio',
                'filament/resources/product/pages/list-products.tabs.goods'   => 'Productos',
                'filament/resources/product/pages/list-products.tabs.services' => 'Servicios',
                'filament/resources/product/pages/list-products.tabs.archived' => 'Archivados',
                'filament/resources/product/pages/list-products.header-actions.create.label' => 'Nuevo producto',
            ], 'es', 'products');

            $translator->load('table-views', 'filament/concerns/has-table-views', 'es');
            $translator->addLines([
                'filament/concerns/has-table-views.default' => 'Todos',
            ], 'es', 'table-views');

            $translator->load('inventories', 'filament/clusters/reporting', 'es');
            $translator->addLines([
                'filament/clusters/reporting.navigation.title'            => 'Informes',
                'filament/clusters/reporting.navigation.group'            => 'Inventario',
                'filament/clusters/reporting.quantities.navigation.title' => 'Stock actual',
                'filament/clusters/reporting.moves.navigation.title'      => 'Movimientos',
            ], 'es', 'inventories');
        });
    }

    protected function registerCleanQuantityCasts(): void
    {
        $modelCasts = [
            \Webkul\Inventory\Models\ProductQuantity::class => [
                'quantity'                => 'float',
                'reserved_quantity'       => 'float',
                'counted_quantity'        => 'float',
                'difference_quantity'     => 'float',
                'inventory_diff_quantity' => 'float',
            ],
            \Webkul\Inventory\Models\OrderPoint::class => [
                'product_min_qty' => 'float',
                'product_max_qty' => 'float',
                'qty_multiple'    => 'float',
                'qty_to_order'    => 'float',
            ],
            \Webkul\Inventory\Models\Scrap::class => [
                'scrap_qty' => 'float',
            ],
            \Webkul\Product\Models\Packaging::class => [
                'qty' => 'float',
            ],
            \Webkul\Purchase\Models\OrderLine::class => [
                'product_qty'     => 'float',
                'qty_received'    => 'float',
                'qty_invoiced'    => 'float',
                'product_uom_qty' => 'float',
            ],
        ];

        foreach ($modelCasts as $modelClass => $casts) {
            if (class_exists($modelClass)) {
                $modelClass::retrieved(function ($model) use ($casts): void {
                    $model->mergeCasts($casts);
                });
            }
        }
    }
}
