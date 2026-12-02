<?php

namespace App\Modules\Plugins\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;
use Sazeh\Core\Contracts\PlatformSettingsContract;
use Sazeh\Core\Plugins\DomainPluginRegistry;
use Sazeh\Core\Plugins\HomeResolverService;
use Sazeh\Core\Support\OperatingModeResolver;

class HomeController extends Controller
{
    public function index(
        HomeResolverService $homeResolver,
        OperatingModeResolver $operatingMode,
        DomainPluginRegistry $registry,
        PlatformSettingsContract $settings
    ): RedirectResponse|View {
        $configured = $homeResolver->configuredProviderKey();

        // ۱) اگر حالت بهره‌برداری صراحتاً روی ویترین پنل‌ها تنظیم شده باشد
        if ($configured === 'panels_storefront') {
            if (Route::has('panels.storefront')) {
                return redirect()->route('panels.storefront');
            }
            if (Route::has('sazeh.panels.subscribe')) {
                return redirect()->route('sazeh.panels.subscribe');
            }
        }

        // ۲) اگر یک افزونه دامنه فعال با homeRoute معتبر وجود دارد (و حالت core_landing انتخاب نشده)
        $plugin = $homeResolver->activePlugin();
        if ($plugin !== null) {
            $routeName = trim((string) $plugin->homeRoute());
            if ($routeName !== '' && $routeName !== 'sazeh.root.home' && Route::has($routeName)) {
                return redirect()->route($routeName);
            }
        }

        // ۳) صفحه فرود پیش‌فرض هسته (HTTP 200 بدون نیاز به دستکاری routes/web.php)
        return view('plugins::landing', [
            'siteName' => (string) $settings->get('general', 'site_name', config('app.name', 'پلتفرم سازه')),
            'operatingMode' => $operatingMode->mode(),
            'allowsPublicCustomers' => $operatingMode->allowsPublicCustomers(),
            'panelsEnabled' => $operatingMode->isPanelsEnabled(),
            'activePlugins' => $registry->active(),
            'primaryColor' => (string) config('sazeh.panels.platform.color', '#3157c8'),
        ]);
    }
}
