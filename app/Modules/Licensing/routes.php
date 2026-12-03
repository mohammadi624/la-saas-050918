<?php

use App\Modules\Licensing\Http\Controllers\AdminLicenseController;
use Illuminate\Support\Facades\Route;
use Sazeh\Core\Http\Middleware\AuthorizePage;

Route::prefix(config('sazeh.panels.platform.prefix', 'admin') . '/license')
    ->name('admin.license.')
    ->middleware(['web', 'sazeh', 'sazeh.can:platform-config.view'])
    ->withoutMiddleware([AuthorizePage::class])
    ->group(function () {
        Route::get('/', [AdminLicenseController::class, 'index'])->name('index');
        Route::middleware(['sazeh.can:platform-config.manage'])->group(function () {
            Route::post('/', [AdminLicenseController::class, 'store'])->name('store');
            Route::post('/{key}/renew', [AdminLicenseController::class, 'renew'])->name('renew');
            Route::post('/{key}/suspend', [AdminLicenseController::class, 'suspend'])->name('suspend');
            Route::post('/{key}/transfer', [AdminLicenseController::class, 'transfer'])->name('transfer');
        });
    });
