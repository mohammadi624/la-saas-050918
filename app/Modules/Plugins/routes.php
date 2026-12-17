<?php

use App\Modules\Plugins\Http\Controllers\AdminPluginsController;
use App\Modules\Plugins\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;
use Sazeh\Core\Http\Middleware\AuthorizePage;

$platformPrefix = config('sazeh.panels.platform.prefix', 'admin');

Route::prefix($platformPrefix . '/plugins')
    ->name('admin.plugins.')
    ->middleware(['web', 'sazeh', 'sazeh.can:platform-config.view'])
    ->withoutMiddleware([AuthorizePage::class])
    ->group(function () {
        Route::get('/', [AdminPluginsController::class, 'index'])->name('index');

        Route::middleware('sazeh.can:platform-config.manage')->group(function () {
            Route::post('/{key}/toggle', [AdminPluginsController::class, 'toggle'])
                ->where('key', '[a-z][a-z0-9_]*')
                ->name('toggle');

            Route::post('/{key}/database', [AdminPluginsController::class, 'saveDatabase'])
                ->where('key', '[a-z][a-z0-9_]*')
                ->name('database.save');

            Route::post('/{key}/database/test', [AdminPluginsController::class, 'testDatabase'])
                ->where('key', '[a-z][a-z0-9_]*')
                ->name('database.test');

            Route::post('/{key}/database/create', [AdminPluginsController::class, 'createDatabase'])
                ->where('key', '[a-z][a-z0-9_]*')
                ->name('database.create');

            Route::post('/{key}/database/migrate', [AdminPluginsController::class, 'migrateDatabase'])
                ->where('key', '[a-z][a-z0-9_]*')
                ->name('database.migrate');

            Route::post('/{key}/database/reset', [AdminPluginsController::class, 'resetDatabase'])
                ->where('key', '[a-z][a-z0-9_]*')
                ->name('database.reset');
            Route::post('/role-start-pages', [AdminPluginsController::class, 'saveRoleStartPage'])
                ->name('role_start_pages.save');
        });
    });

Route::prefix($platformPrefix . '/databases')
    ->name('admin.databases.')
    ->middleware(['web', 'sazeh', 'sazeh.can:platform-config.view'])
    ->withoutMiddleware([AuthorizePage::class])
    ->group(function () {
        Route::get('/', [AdminPluginsController::class, 'databases'])->name('index');

        Route::middleware('sazeh.can:platform-config.manage')->group(function () {
            Route::post('/save', [AdminPluginsController::class, 'saveDatabaseByForm'])->name('save');
            Route::post('/test', [AdminPluginsController::class, 'testDatabaseByForm'])->name('test');
            Route::post('/create', [AdminPluginsController::class, 'createDatabaseByForm'])->name('create');
            Route::post('/{key}/forget', [AdminPluginsController::class, 'forgetDatabase'])
                ->where('key', '[a-z][a-z0-9_]*')
                ->name('forget');
        });
    });

$workspacePrefix = trim((string) config('sazeh.panels.workspace.prefix', 'panel'), '/');
Route::post($workspacePrefix . '/role-start-pages', [AdminPluginsController::class, 'saveWorkspaceRoleStartPage'])
    ->middleware(['web', 'sazeh'])
    ->withoutMiddleware([AuthorizePage::class])
    ->name('sazeh.role_start_pages.save');

if (! Route::has('sazeh.landing.preview')) {
    Route::get('/intro', [HomeController::class, 'preview'])
        ->middleware(['web'])
        ->name('sazeh.landing.preview');
}

if (! Route::has('sazeh.root.home')) {
    Route::get('/', [HomeController::class, 'index'])
        ->middleware(['web'])
        ->name('sazeh.root.home');
}
