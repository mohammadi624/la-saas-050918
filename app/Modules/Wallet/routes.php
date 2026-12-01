<?php

use App\Modules\Wallet\Http\Controllers\AdminWalletReportController;
use App\Modules\Wallet\Http\Controllers\WalletController;
use Illuminate\Support\Facades\Route;
use Sazeh\Core\Http\Middleware\AuthorizePage;

/*
|--------------------------------------------------------------------------
| کیف پول، کد معرف و درخواست تسویه (برای مالک، خریدار و کاربر)
|--------------------------------------------------------------------------
*/
Route::prefix('wallet')
    ->name('sazeh.wallet.')
    ->middleware(['web', 'auth', \App\Modules\PublicCustomer\Http\Middleware\RedirectPureCustomerToPortal::class, 'sazeh'])
    ->withoutMiddleware([AuthorizePage::class])
    ->group(function () {
        Route::get('/', [WalletController::class, 'index'])->name('index');
        Route::post('/payout', [WalletController::class, 'requestPayout'])->name('payout');
        Route::post('/bank', [WalletController::class, 'saveBankInfo'])->name('bank');
    });

/*
|--------------------------------------------------------------------------
| مدیریت تسویه حساب و گزارش‌های جامع معرف (پنل مالک سایت)
|--------------------------------------------------------------------------
*/
Route::prefix(config('sazeh.panels.platform.prefix', 'admin') . '/wallet-reports')
    ->name('admin.wallet-reports.')
    ->middleware(['web', 'sazeh', 'sazeh.can:platform-config.view'])
    ->withoutMiddleware([AuthorizePage::class])
    ->group(function () {
        Route::get('/', [AdminWalletReportController::class, 'index'])->name('index');
        Route::get('/export', [AdminWalletReportController::class, 'exportCsv'])->name('export');

        Route::middleware(['sazeh.can:platform-config.manage'])->group(function () {
            Route::post('/payouts/{payout}/approve', [AdminWalletReportController::class, 'approvePayout'])
                ->whereNumber('payout')
                ->name('payouts.approve');
            Route::post('/payouts/{payout}/reject', [AdminWalletReportController::class, 'rejectPayout'])
                ->whereNumber('payout')
                ->name('payouts.reject');
            Route::post('/transactions/{tx}/release', [AdminWalletReportController::class, 'releaseTransaction'])
                ->whereNumber('tx')
                ->name('transactions.release');
            Route::post('/transactions/release-all', [AdminWalletReportController::class, 'releaseAllPending'])
                ->name('transactions.release-all');
        });
    });
