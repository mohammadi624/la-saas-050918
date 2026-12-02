<?php

use App\Modules\Plugins\Http\Controllers\AdminPluginsController;
use App\Modules\Plugins\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;
use Sazeh\Core\Http\Middleware\AuthorizePage;

Route::prefix(config('sazeh.panels.platform.prefix', 'admin') . '/plugins')
    ->name('admin.plugins.')
    ->middleware(['web', 'sazeh', 'sazeh.can:platform-config.view'])
    ->withoutMiddleware([AuthorizePage::class])
    ->group(function () {
        Route::get('/', [AdminPluginsController::class, 'index'])->name('index');
        Route::post('/{key}/toggle', [AdminPluginsController::class, 'toggle'])
            ->middleware('sazeh.can:platform-config.manage')
            ->name('toggle');
    });

if (! Route::has('sazeh.root.home')) {
    Route::get('/', [HomeController::class, 'index'])
        ->middleware(['web'])
        ->name('sazeh.root.home');
}
