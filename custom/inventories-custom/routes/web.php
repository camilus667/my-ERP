<?php

use App\Http\Middleware\SetLocale;
use Aureus\InventoriesCustom\Http\Controllers\ProductVariantsController;
use Aureus\SaasManager\Http\Middleware\IdentifyTenant;
use Filament\Http\Middleware\Authenticate;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;

$middleware = array_values(array_filter([
    'web',
    class_exists(IdentifyTenant::class) ? IdentifyTenant::class : null,
    class_exists(SetLocale::class) ? SetLocale::class : null,
    Authenticate::class,
    SubstituteBindings::class,
]));

Route::middleware($middleware)
    ->prefix('inventories-custom')
    ->name('inventories-custom.')
    ->group(function (): void {
        Route::get('products/{product}/variants', [ProductVariantsController::class, 'index'])
            ->name('products.variants');
    });
