<?php

namespace App\Plugins\RealEstate;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Sazeh\Core\Plugins\DomainPluginRegistry;

class RealEstateServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(RealEstatePlugin::class);
    }

    public function boot(): void
    {
        if ($this->app->bound(DomainPluginRegistry::class)) {
            $this->app->make(DomainPluginRegistry::class)->register(RealEstatePlugin::class);
        }

        $viewsDir = __DIR__ . '/views';
        if (is_dir($viewsDir)) {
            $this->loadViewsFrom($viewsDir, 'plugin_real_estate');
        }

        $routesFile = __DIR__ . '/routes.php';
        if (file_exists($routesFile) && ! Route::has('real_estate.home')) {
            $this->loadRoutesFrom($routesFile);
        }
    }
}