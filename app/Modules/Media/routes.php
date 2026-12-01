<?php

use App\Modules\Media\Http\Controllers\AdminMediaController;
use App\Modules\Media\Http\Controllers\MediaController;
use Illuminate\Support\Facades\Route;
use Sazeh\Core\Http\Middleware\AuthorizePage;

Route::prefix('media')
    ->name('sazeh.media.')
    ->middleware(['web', 'sazeh'])
    ->withoutMiddleware([AuthorizePage::class])
    ->group(function () {
        Route::get('/', [MediaController::class, 'index'])->name('index');
        Route::get('/picker-json', [MediaController::class, 'pickerJson'])->name('picker-json');
        Route::post('/upload', [MediaController::class, 'upload'])->name('upload');
        Route::get('/{id}/preview', [MediaController::class, 'preview'])->whereNumber('id')->name('preview');
        Route::get('/{id}/download', [MediaController::class, 'download'])->whereNumber('id')->name('download');
        Route::delete('/{id}', [MediaController::class, 'destroy'])->whereNumber('id')->name('destroy');
    });

Route::prefix(config('sazeh.panels.platform.prefix', 'admin') . '/media')
    ->name('admin.media.')
    ->middleware(['web', 'sazeh', 'sazeh.can:platform-config.view'])
    ->withoutMiddleware([AuthorizePage::class])
    ->group(function () {
        Route::get('/', [AdminMediaController::class, 'index'])->name('index');
        Route::middleware(['sazeh.can:platform-config.manage'])->group(function () {
            Route::post('/workspaces/{workspaceId}/quota', [AdminMediaController::class, 'updateWorkspaceQuota'])
                ->whereNumber('workspaceId')
                ->name('workspace-quota');
            Route::post('/queue/run', [AdminMediaController::class, 'runQueue'])->name('queue.run');
            Route::post('/queue/retry', [AdminMediaController::class, 'retryFailedQueue'])->name('queue.retry');
            Route::post('/queue/flush', [AdminMediaController::class, 'flushFailedQueue'])->name('queue.flush');
            Route::delete('/{id}', [AdminMediaController::class, 'destroy'])->whereNumber('id')->name('destroy');
        });
    });
