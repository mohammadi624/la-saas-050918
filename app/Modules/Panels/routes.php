<?php

use App\Modules\Panels\Http\Controllers\WorkspacePlanController;
use App\Modules\Panels\PanelController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| مسیرهای پنل مالک سایت (/admin/panels)
|--------------------------------------------------------------------------
*/
Route::prefix(config('sazeh.panels.platform.prefix', 'admin') . '/panels')->name('panels.')->group(function () {
    Route::middleware('sazeh')->group(function () {
        Route::get('/', [PanelController::class, 'index'])->name('index');
        Route::get('/create', [PanelController::class, 'create'])->name('create');
        Route::get('/{panel}/edit', [PanelController::class, 'edit'])->whereNumber('panel')->name('edit');
    });

    Route::middleware(['sazeh.context', 'sazeh.can:panels.manage'])->group(function () {
        Route::post('/', [PanelController::class, 'store'])->name('store');
        Route::put('/{panel}', [PanelController::class, 'update'])->whereNumber('panel')->name('update');
        Route::post('/{panel}/toggle', [PanelController::class, 'toggle'])->whereNumber('panel')->name('toggle');
        Route::delete('/{panel}', [PanelController::class, 'destroy'])->whereNumber('panel')->name('destroy');
    });
});

/*
|--------------------------------------------------------------------------
| مسیرهای خریدار اشتراک — مشاهده پلن‌ها، خرید، احراز هویت OTP و تمدید (/panel/panels)
|--------------------------------------------------------------------------
*/
Route::prefix(config('sazeh.panels.workspace.prefix', 'panel') . '/panels')
    ->name('panels.')
    ->group(function () {
        Route::middleware('sazeh')->group(function () {
            Route::get('/', [WorkspacePlanController::class, 'index'])->name('subscribe.index');
            Route::get('/orders/{order}/invoice', [WorkspacePlanController::class, 'showInvoice'])
                ->whereNumber('order')
                ->name('orders.invoice');
        });

        Route::middleware(['sazeh.context', 'sazeh.can:panels.subscribe'])->group(function () {
            Route::post('/profile/complete', [WorkspacePlanController::class, 'completeProfile'])
                ->name('profile.complete');
            Route::post('/otp/send', [WorkspacePlanController::class, 'sendPurchaseOtp'])
                ->name('otp.send');
            Route::post('/otp/verify', [WorkspacePlanController::class, 'verifyPurchaseOtp'])
                ->name('otp.verify');
            Route::post('/promo/preview', [WorkspacePlanController::class, 'previewPromo'])
                ->name('promo.preview');
            Route::post('/{panel}/checkout', [WorkspacePlanController::class, 'checkout'])
                ->whereNumber('panel')
                ->name('subscribe.checkout');
            Route::post('/orders/{order}/retry', [WorkspacePlanController::class, 'retryOrder'])
                ->whereNumber('order')
                ->name('orders.retry');
        });

        // بازگشت بانک‌ها (GET یا POST بین‌سایتی بدون وابستگی به auth/CSRF)
        Route::middleware(['web'])->group(function () {
            Route::match(['GET', 'POST'], '/payment/callback', [WorkspacePlanController::class, 'callback'])
                ->withoutMiddleware(array_values(array_filter([
                    class_exists(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class)
                        ? \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class
                        : null,
                    class_exists(\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class)
                        ? \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class
                        : null,
                ])))
                ->name('payment.callback');
        });

        Route::middleware(['web', 'auth'])->group(function () {
            Route::get('/payment/mellat-redirect/{transaction}', [WorkspacePlanController::class, 'showMellatRedirect'])
                ->whereNumber('transaction')
                ->name('payment.mellat-redirect');
            Route::get('/sandbox/{transaction}', [WorkspacePlanController::class, 'showSandbox'])
                ->whereNumber('transaction')
                ->name('payment.sandbox');
            Route::post('/sandbox/{transaction}', [WorkspacePlanController::class, 'completeSandbox'])
                ->whereNumber('transaction')
                ->name('payment.sandbox.complete');
        });
    });
