<?php

use App\Modules\Panels\Http\Controllers\CouponController;
use App\Modules\Panels\Http\Controllers\UnifiedCheckoutController;
use Illuminate\Support\Facades\Route;
use Sazeh\Core\Http\Middleware\AuthorizePage;

/*
|--------------------------------------------------------------------------
| مسیرهای مکمل هسته مالی: مدیریت کوپن‌های تخفیف + پرداخت یکپارچه (PayableContract)
|--------------------------------------------------------------------------
*/
Route::prefix(config('sazeh.panels.platform.prefix', 'admin') . '/coupons')
    ->name('admin.coupons.')
    ->middleware(['web', 'sazeh', 'sazeh.can:panels.manage'])
    ->withoutMiddleware([AuthorizePage::class])
    ->group(function () {
        Route::get('/', [CouponController::class, 'index'])->name('index');
        Route::middleware(['sazeh.can:panels.manage'])->group(function () {
            Route::post('/', [CouponController::class, 'store'])->name('store');
            Route::post('/{coupon}/toggle', [CouponController::class, 'toggle'])->whereNumber('coupon')->name('toggle');
            Route::delete('/{coupon}', [CouponController::class, 'destroy'])->whereNumber('coupon')->name('destroy');
        });
    });

Route::prefix('panels/unified')
    ->name('panels.unified.')
    ->middleware(['web'])
    ->group(function () {
        Route::match(['GET', 'POST'], '/callback', [UnifiedCheckoutController::class, 'callback'])
            ->withoutMiddleware(array_values(array_filter([
                class_exists(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class)
                    ? \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class
                    : null,
                class_exists(\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class)
                    ? \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class
                    : null,
            ])))
            ->name('callback');
        Route::get('/mellat-redirect/{uuid}', [UnifiedCheckoutController::class, 'showMellatRedirect'])->name('mellat-redirect');
        Route::get('/sandbox/{uuid}', [UnifiedCheckoutController::class, 'showSandbox'])->name('sandbox');
        Route::post('/sandbox/{uuid}', [UnifiedCheckoutController::class, 'completeSandbox'])->name('sandbox.complete');
    });
