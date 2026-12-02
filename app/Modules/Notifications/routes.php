<?php

use App\Modules\Notifications\Http\Controllers\NotificationCenterController;
use Illuminate\Support\Facades\Route;
use Sazeh\Core\Http\Middleware\AuthorizePage;

Route::prefix(config('sazeh.panels.platform.prefix', 'admin') . '/notifications')
    ->name('admin.notifications.')
    ->middleware(['web', 'sazeh', 'sazeh.can:platform-config.view'])
    ->withoutMiddleware([AuthorizePage::class])
    ->group(function () {
        Route::get('/', [NotificationCenterController::class, 'adminIndex'])->name('index');
        Route::post('/test', [NotificationCenterController::class, 'sendTestSms'])
            ->middleware('sazeh.can:platform-config.manage')
            ->name('test');
    });

Route::prefix('notifications')
    ->name('sazeh.notifications.')
    ->middleware(['web', 'sazeh'])
    ->withoutMiddleware([AuthorizePage::class])
    ->group(function () {
        Route::get('/', [NotificationCenterController::class, 'userInbox'])->name('index');
        Route::post('/read-all', [NotificationCenterController::class, 'markAllRead'])->name('read_all');
        Route::post('/{id}/read', [NotificationCenterController::class, 'markRead'])->whereNumber('id')->name('read');
    });
