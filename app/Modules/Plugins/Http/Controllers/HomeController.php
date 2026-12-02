<?php

namespace App\Modules\Plugins\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;
use Sazeh\Core\Contracts\PlatformSettingsContract;
use Sazeh\Core\Plugins\DomainPluginRegistry;
use Sazeh\Core\Plugins\HomeResolverService;
use Sazeh\Core\Seo\SeoManager;
use Sazeh\Core\Support\OperatingModeResolver;

class HomeController extends Controller
{
    public function index(
        Request $request,
        HomeResolverService $homeResolver,
        OperatingModeResolver $operatingMode,
        DomainPluginRegistry $registry,
        PlatformSettingsContract $settings,
        SeoManager $seo
    ): mixed {
        $seo->setCanonical(url('/'));
        $configured = $homeResolver->configuredProviderKey();

        if ($configured === 'panels_storefront') {
            if (Route::has('panels.storefront')) {
                return $this->runTargetRoute('panels.storefront', $request);
            }
            if (Route::has('sazeh.panels.subscribe')) {
                return redirect()->route('sazeh.panels.subscribe');
            }
        }

        $plugin = $homeResolver->activePlugin();
        if ($plugin !== null) {
            $routeName = trim((string) $plugin->homeRoute());
            if ($routeName !== '' && $routeName !== 'sazeh.root.home' && Route::has($routeName)) {
                return $this->runTargetRoute($routeName, $request);
            }
        }

        $siteName = (string) $settings->get('general', 'site_name', config('app.name', 'پلتفرم سازه'));
        $seo->setTitle($siteName);

        return view('plugins::landing', [
            'siteName' => $siteName,
            'operatingMode' => $operatingMode->mode(),
            'allowsPublicCustomers' => $operatingMode->allowsPublicCustomers(),
            'panelsEnabled' => $operatingMode->isPanelsEnabled(),
            'activePlugins' => $registry->active(),
            'primaryColor' => (string) config('sazeh.panels.platform.color', '#3157c8'),
        ]);
    }

    private function runTargetRoute(string $routeName, Request $request): mixed
    {
        try {
            $targetRoute = Route::getRoutes()->getByName($routeName);
            if ($targetRoute !== null && empty($targetRoute->parameterNames())) {
                $targetRoute->bind($request);

                return $targetRoute->run();
            }
        } catch (\Throwable) {
        }

        return redirect()->route($routeName);
    }
}
