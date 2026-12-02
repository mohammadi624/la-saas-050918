<?php

use App\Plugins\RealEstate\Http\Controllers\RealEstateController;
use Illuminate\Support\Facades\Route;
use Sazeh\Core\Http\Middleware\AuthorizePage;

Route::get('/p/real-estate', [RealEstateController::class, 'home'])
    ->middleware(['web'])
    ->name('real_estate.home');

Route::prefix('real-estate')
    ->name('real_estate.')
    ->middleware(['web', 'sazeh', 'sazeh.subscribed'])
    ->withoutMiddleware([AuthorizePage::class])
    ->group(function () {
        Route::get('/', [RealEstateController::class, 'workspace'])->name('workspace');
        Route::post('/sample-checkout', [RealEstateController::class, 'createSampleCheckout'])->name('checkout');
    });