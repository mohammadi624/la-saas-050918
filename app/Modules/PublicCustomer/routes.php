<?php

use App\Modules\PublicCustomer\Http\Controllers\AdminPublicCustomerController;
use App\Modules\PublicCustomer\Http\Controllers\CustomerAuthController;
use App\Modules\PublicCustomer\Http\Controllers\CustomerPortalController;
use Illuminate\Support\Facades\Route;
use Sazeh\Core\Http\Middleware\AuthorizePage;

Route::prefix('customer')
    ->name('customer.')
    ->middleware(['web'])
    ->group(function () {
        Route::get('/login', [CustomerAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [CustomerAuthController::class, 'loginPassword'])->middleware('throttle:30,1')->name('login.password');
        Route::post('/login/otp', [CustomerAuthController::class, 'otpRequest'])->middleware('throttle:10,1')->name('login.otp');
        Route::post('/login/otp/verify', [CustomerAuthController::class, 'otpVerify'])->middleware('throttle:30,1')->name('login.otp.verify');

        Route::get('/register', [CustomerAuthController::class, 'showRegister'])->name('register');
        Route::post('/register', [CustomerAuthController::class, 'storeRegister'])->middleware('throttle:10,1')->name('register.store');

        Route::post('/logout', [CustomerAuthController::class, 'logout'])->middleware('auth')->name('logout');

        Route::middleware(['sazeh.public_customer'])->group(function () {
            Route::get('/', [CustomerPortalController::class, 'dashboard'])->name('dashboard');
            Route::get('/profile', [CustomerPortalController::class, 'profile'])->name('profile');
            Route::post('/profile', [CustomerPortalController::class, 'updateProfile'])->name('profile.update');

            Route::get('/wallet', [CustomerPortalController::class, 'wallet'])->name('wallet');
            Route::post('/wallet/bank', [CustomerPortalController::class, 'saveBankInfo'])->name('wallet.bank');
            Route::post('/wallet/payout', [CustomerPortalController::class, 'requestPayout'])->name('wallet.payout');

            Route::get('/security', [CustomerPortalController::class, 'security'])->name('security');
            Route::post('/security/password', [CustomerPortalController::class, 'updatePassword'])->name('security.password');

            Route::get('/upgrade', [CustomerPortalController::class, 'showUpgrade'])->name('upgrade');
            Route::post('/upgrade', [CustomerPortalController::class, 'upgradeToWorkspace'])->name('upgrade.store');
        });
    });

Route::prefix(config('sazeh.panels.platform.prefix', 'admin') . '/public-customers')
    ->name('admin.public-customers.')
    ->middleware(['web', 'sazeh', 'sazeh.can:platform-config.view'])
    ->withoutMiddleware([AuthorizePage::class])
    ->group(function () {
        Route::get('/', [AdminPublicCustomerController::class, 'index'])->name('index');
        Route::post('/{userId}/toggle-status', [AdminPublicCustomerController::class, 'toggleStatus'])
            ->whereNumber('userId')
            ->middleware('sazeh.can:platform-config.manage')
            ->name('toggle-status');
    });
