<?php

use Illuminate\Support\Facades\Route;
use Saas\PlatformConfig\Http\Controllers\Admin\PlatformConfigController;
use Sazeh\Core\Http\Middleware\AuthorizePage;

/*
|--------------------------------------------------------------------------
| Platform Configuration Routes
|--------------------------------------------------------------------------
*/

Route::group([
    'prefix' => config('platform-config.route_prefix', 'admin/platform-config'),
    'middleware' => [
        'web',
        'sazeh',
        'sazeh.can:platform-config.view',
    ],
], function () {

    Route::get('/', [PlatformConfigController::class, 'index'])
        ->name('admin.platform-config.index');

    Route::withoutMiddleware([AuthorizePage::class])->group(function () {

        Route::get('/overview', [PlatformConfigController::class, 'overview'])
            ->name('admin.platform-config.overview');

        Route::get('/export', [PlatformConfigController::class, 'exportMasked'])
            ->name('admin.platform-config.export');

        Route::middleware([
            'sazeh.can:platform-config.manage',
        ])->group(function () {

            Route::put('/settings/{group}', [
                PlatformConfigController::class,
                'updateSettings',
            ])->name('admin.platform-config.settings.update');

            Route::post('/settings/{group}/reset', [
                PlatformConfigController::class,
                'resetGroup',
            ])->name('admin.platform-config.settings.reset');

            Route::post('/billing/preview', [
                PlatformConfigController::class,
                'previewBilling',
            ])->name('admin.platform-config.billing.preview');

            Route::put('/gateways', [
                PlatformConfigController::class,
                'updateGateways',
            ])->name('admin.platform-config.gateways.update');

            Route::post('/gateways/test', [
                PlatformConfigController::class,
                'testGateway',
            ])->name('admin.platform-config.gateways.test');

            Route::put('/panel-purchase', [
                PlatformConfigController::class,
                'updatePanelPurchase',
            ])->name('admin.platform-config.panel-purchase.update');
        });

        Route::middleware([
            'sazeh.can:platform-config.manage-registration',
        ])->group(function () {

            Route::put('/registration-policy', [
                PlatformConfigController::class,
                'updateRegistrationPolicy',
            ])->name('admin.platform-config.registration-policy.update');

            Route::put('/registration-fields', [
                PlatformConfigController::class,
                'updateRegistrationFields',
            ])->name('admin.platform-config.registration-fields.update');
        });
    });
});
