<?php

use App\Http\Middleware\SetLocale;
use Aureus\PosModern\Http\Controllers\PosModernApprovalController;
use Aureus\PosModern\Http\Controllers\PosModernBootController;
use Aureus\PosModern\Http\Controllers\PosModernOrderDetailController;
use Aureus\PosModern\Http\Controllers\PosModernQuotationController;
use Aureus\PosModern\Http\Controllers\PosModernTerminalController;
use Filament\Http\Middleware\Authenticate;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;

$posModernMiddleware = array_values(array_filter([
    'web',
    class_exists(SetLocale::class) ? SetLocale::class : null,
    Authenticate::class,
    SubstituteBindings::class,
]));

Route::middleware($posModernMiddleware)
    ->group(function (): void {
        Route::get('pos', [PosModernTerminalController::class, 'index'])->name('pos.terminal');
        Route::get('pos-modern', function (\Illuminate\Http\Request $request) {
            $qs = $request->getQueryString();

            return redirect('/pos' . ($qs ? '?' . $qs : ''), 301);
        })->name('pos-modern.terminal');
        Route::get('pos-modern/assets/{file}', [PosModernTerminalController::class, 'asset'])->name('pos-modern.asset');
        Route::get('pos-modern/media/{path}', [PosModernTerminalController::class, 'media'])
            ->where('path', '.*')
            ->name('pos-modern.media');
    });

Route::name('pos-modern.api.')
    ->prefix('pos-modern/api')
    ->middleware($posModernMiddleware)
    ->group(function (): void {
        Route::get('configs/{config}/boot', [PosModernBootController::class, 'boot'])->name('configs.boot');
        Route::put('configs/{config}/settings', [PosModernBootController::class, 'updateSettings'])->name('configs.settings');
        Route::post('configs/{config}/verify-pin', [PosModernBootController::class, 'verifyPin'])->name('configs.verify-pin');

        Route::get('discounts', [PosModernBootController::class, 'discounts'])->name('discounts.index');

        Route::get('partners', [PosModernTerminalController::class, 'partners'])->name('partners.index');
        Route::post('partners', [PosModernTerminalController::class, 'storePartner'])->name('partners.store');
        Route::post('profile/avatar', [PosModernTerminalController::class, 'updateAvatar'])->name('profile.avatar');

        Route::get('quotations', [PosModernQuotationController::class, 'index'])->name('quotations.index');
        Route::get('quotations/{order}', [PosModernQuotationController::class, 'show'])->name('quotations.show');
        Route::post('quotations', [PosModernQuotationController::class, 'store'])->name('quotations.store');

        Route::get('approvals', [PosModernApprovalController::class, 'index'])->name('approvals.index');
        Route::post('approvals', [PosModernApprovalController::class, 'store'])->name('approvals.store');

        Route::get('sessions/{sessionId}/orders', [PosModernOrderDetailController::class, 'sessionOrders'])->name('sessions.orders');
        Route::get('orders/{orderId}', [PosModernOrderDetailController::class, 'show'])->name('orders.show');
    });
