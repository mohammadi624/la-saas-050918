<?php

use App\Modules\Backup\Http\Controllers\AdminBackupController;
use App\Modules\Backup\Http\Controllers\BackupController;
use Illuminate\Support\Facades\Route;
use Sazeh\Core\Http\Middleware\AuthorizePage;

/*
|--------------------------------------------------------------------------
| پشتیبان‌گیری اختصاصی هر مشتری / خریدار / کاربر (/backup)
|--------------------------------------------------------------------------
*/
Route::prefix('backup')
    ->name('sazeh.backup.')
    ->middleware(['web', 'sazeh'])
    ->withoutMiddleware([AuthorizePage::class])
    ->group(function () {
        Route::get('/', [BackupController::class, 'index'])->name('index');
        Route::post('/download', [BackupController::class, 'download'])->name('download');
        Route::post('/restore', [BackupController::class, 'restore'])->name('restore');
    });

/*
|--------------------------------------------------------------------------
| مرکز پشتیبان‌گیری و بازیابی کامل پلتفرم (/admin/backups)
|--------------------------------------------------------------------------
*/
Route::prefix(config('sazeh.panels.platform.prefix', 'admin') . '/backups')
    ->name('admin.backups.')
    ->middleware(['web', 'sazeh', 'sazeh.can:platform-config.view'])
    ->withoutMiddleware([AuthorizePage::class])
    ->group(function () {
        Route::get('/', [AdminBackupController::class, 'index'])->name('index');
        Route::get('/stored/{file}', [AdminBackupController::class, 'downloadStored'])
            ->where('file', '[A-Za-z0-9._-]+')
            ->name('stored.download');

        Route::middleware(['sazeh.can:platform-config.manage'])->group(function () {
            Route::post('/create', [AdminBackupController::class, 'create'])->name('create');
            Route::post('/customer', [AdminBackupController::class, 'createCustomer'])->name('customer');
            Route::delete('/stored/{file}', [AdminBackupController::class, 'deleteStored'])
                ->where('file', '[A-Za-z0-9._-]+')
                ->name('stored.delete');
            Route::post('/cleanup', [AdminBackupController::class, 'cleanupExpired'])->name('cleanup');
            Route::post('/restore', [AdminBackupController::class, 'restore'])->name('restore');
            Route::post('/restore-plugin', [AdminBackupController::class, 'restorePlugin'])->name('restore.plugin');
        });
    });
