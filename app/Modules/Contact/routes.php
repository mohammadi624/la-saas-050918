<?php

use App\Modules\Contact\Http\Controllers\ContactPageController;
use Illuminate\Support\Facades\Route;
use Sazeh\Core\Http\Middleware\AuthorizePage;

/*
|--------------------------------------------------------------------------
| صفحات عمومی ارتباط با ما (مالک سایت و هر خریدار پنل)
|--------------------------------------------------------------------------
*/
Route::middleware('web')->group(function () {
    Route::get('/contact', [ContactPageController::class, 'publicPlatform'])->name('contact.public.platform');
    Route::get('/w/{slug}/contact', [ContactPageController::class, 'publicWorkspace'])->name('contact.public.workspace');
});

/*
|--------------------------------------------------------------------------
| مدیریت صفحه ارتباط مالک سایت (/admin/contact)
|--------------------------------------------------------------------------
*/
Route::prefix(config('sazeh.panels.platform.prefix', 'admin') . '/contact')
    ->name('contact.platform.')
    ->middleware(['web', 'sazeh'])
    ->withoutMiddleware([AuthorizePage::class])
    ->group(function () {
        Route::get('/', [ContactPageController::class, 'platformManage'])->name('manage');
        Route::put('/page', [ContactPageController::class, 'updatePlatformPage'])->name('page.update');
        Route::post('/items', [ContactPageController::class, 'storePlatformItem'])->name('items.store');
        Route::put('/items/{item}', [ContactPageController::class, 'updatePlatformItem'])->whereNumber('item')->name('items.update');
        Route::post('/items/{item}/toggle', [ContactPageController::class, 'togglePlatformItem'])->whereNumber('item')->name('items.toggle');
        Route::delete('/items/{item}', [ContactPageController::class, 'destroyPlatformItem'])->whereNumber('item')->name('items.destroy');
    });

/*
|--------------------------------------------------------------------------
| مدیریت صفحه ارتباط اختصاصی خریدار پنل (/panel/contact)
|--------------------------------------------------------------------------
*/
Route::prefix(config('sazeh.panels.workspace.prefix', 'panel') . '/contact')
    ->name('contact.workspace.')
    ->middleware(['web', 'sazeh'])
    ->withoutMiddleware([AuthorizePage::class])
    ->group(function () {
        Route::get('/', [ContactPageController::class, 'workspaceManage'])->name('manage');
        Route::put('/page', [ContactPageController::class, 'updateWorkspacePage'])->name('page.update');
        Route::post('/items', [ContactPageController::class, 'storeWorkspaceItem'])->name('items.store');
        Route::put('/items/{item}', [ContactPageController::class, 'updateWorkspaceItem'])->whereNumber('item')->name('items.update');
        Route::post('/items/{item}/toggle', [ContactPageController::class, 'toggleWorkspaceItem'])->whereNumber('item')->name('items.toggle');
        Route::delete('/items/{item}', [ContactPageController::class, 'destroyWorkspaceItem'])->whereNumber('item')->name('items.destroy');
    });
