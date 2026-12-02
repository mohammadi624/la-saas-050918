<?php

use App\Modules\Seo\Http\Controllers\SeoController;
use Illuminate\Support\Facades\Route;

Route::get('/robots.txt', [SeoController::class, 'robots'])
    ->middleware(['web'])
    ->name('sazeh.seo.robots');

Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])
    ->middleware(['web'])
    ->name('sazeh.seo.sitemap');
