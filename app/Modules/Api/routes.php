<?php

use App\Modules\Api\Http\Controllers\ApiV1Controller;
use Illuminate\Support\Facades\Route;
use Sazeh\Core\Http\Middleware\AuthorizePage;

Route::prefix('api/v1')
    ->name('api.v1.')
    ->group(function () {
        Route::get('/health', [ApiV1Controller::class, 'health'])->name('health');
        Route::post('/license/verify', [ApiV1Controller::class, 'verifyLicense'])
            ->middleware(['throttle:60,1'])
            ->name('license.verify');
        Route::get('/plugins', [ApiV1Controller::class, 'plugins'])
            ->middleware(['web', 'sazeh', 'sazeh.can:platform-config.view'])
            ->withoutMiddleware([AuthorizePage::class])
            ->name('plugins.index');
    });
