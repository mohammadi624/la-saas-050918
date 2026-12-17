<?php

namespace App\Modules\Plugins\Http\Controllers;

use App\Modules\Plugins\Services\LandingContentService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Route;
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
        SeoManager $seo,
        LandingContentService $landingService
    ): mixed {
        $seo->setCanonical(url('/'));

        $configured = $homeResolver->configuredProviderKey();
        if ($configured === 'panels_storefront') {
            foreach (['panels.storefront', 'sazeh.panels.subscribe', 'panels.subscribe.index'] as $panelRoute) {
                if (Route::has($panelRoute)) {
                    return $this->runTargetRoute($panelRoute, $request);
                }
            }
        }

        if ($configured !== 'core_landing' && ! $landingService->shouldOverridePluginHome($settings)) {
            $plugin = $homeResolver->activePlugin();
            if ($plugin !== null) {
                $routeName = trim((string) $plugin->homeRoute());
                if ($routeName !== '' && $routeName !== 'sazeh.root.home' && Route::has($routeName)) {
                    return $this->runTargetRoute($routeName, $request);
                }
            }
        }

        return $this->renderLanding($settings, $operatingMode, $registry, $seo, $landingService);
    }

    /**
     * پیش‌نمایش و نمایش مستقیم صفحه معرفی (/intro) در هر حالت بهره‌برداری.
     */
    public function preview(
        OperatingModeResolver $operatingMode,
        DomainPluginRegistry $registry,
        PlatformSettingsContract $settings,
        SeoManager $seo,
        LandingContentService $landingService
    ): mixed {
        $seo->setCanonical(url('/'));
        return $this->renderLanding($settings, $operatingMode, $registry, $seo, $landingService);
    }

    private function renderLanding(
        PlatformSettingsContract $settings,
        OperatingModeResolver $operatingMode,
        DomainPluginRegistry $registry,
        SeoManager $seo,
        LandingContentService $landingService
    ): mixed {
        $data = $landingService->buildViewData($settings, $operatingMode, $registry);
        $seo->setTitle((string) $data['siteName']);

        return view('plugins::landing', $data);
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
