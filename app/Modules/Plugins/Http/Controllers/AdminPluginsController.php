<?php

namespace App\Modules\Plugins\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;
use Sazeh\Core\Plugins\DomainPluginRegistry;
use Sazeh\Core\Plugins\HomeResolverService;
use Sazeh\Core\Plugins\PluginManifestService;
use Sazeh\Core\Support\OperatingModeResolver;

class AdminPluginsController extends Controller
{
    public function __construct(
        private readonly DomainPluginRegistry $registry,
        private readonly OperatingModeResolver $operatingMode,
        private readonly HomeResolverService $homeResolver,
        private readonly PluginManifestService $manifests,
    ) {
    }

    public function index(): View
    {
        $this->manifests->syncFromRegistry($this->registry);
        $manifestRows = $this->manifests->allManifests();
        $currentMode = $this->operatingMode->mode();
        $plugins = [];

        foreach ($this->registry->all() as $key => $plugin) {
            $modes = $plugin->supportedModes();
            $supportsCurrent = $modes === [] || in_array($currentMode, $modes, true);
            $homeRoute = $plugin->homeRoute();
            $homeUrl = ($homeRoute !== null && $homeRoute !== '' && Route::has($homeRoute))
                ? route($homeRoute)
                : null;
            $schema = $plugin->settingsSchema();
            $settingsGroup = 'plugin_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $key);
            $manifest = $manifestRows->get($key);
            $resolved = $this->manifests->resolveManifest($plugin);
            $isActive = $manifest ? (bool) ($manifest->is_active ?? $this->manifests->isActive($key)) : $this->manifests->isActive($key);
            $depCheck = $this->manifests->checkDependencies($key, $this->registry);

            $plugins[] = [
                'key' => $key,
                'class' => get_class($plugin),
                'version' => (string) ($manifest->version ?? $resolved['version']),
                'min_core_version' => (string) ($manifest->min_core_version ?? $resolved['min_core_version']),
                'dependencies' => $resolved['dependencies'],
                'dep_check' => $depCheck,
                'dependents' => $this->manifests->dependentsOf($key),
                'is_active' => $isActive,
                'supported_modes' => $modes,
                'supports_current' => $supportsCurrent,
                'home_route' => $homeRoute,
                'home_url' => $homeUrl,
                'has_settings' => ! empty($schema['fields']),
                'settings_group' => $settingsGroup,
                'settings_label' => (string) ($schema['label'] ?? $key),
                'billable_features' => $plugin->billableFeatures(),
                'payable_types' => $plugin->payableTypes(),
                'public_roles' => $plugin->publicActorRoles(),
                'domain_events' => $plugin->domainEvents(),
            ];
        }

        return view('plugins::index', [
            'plugins' => $plugins,
            'currentMode' => $currentMode,
            'coreVersion' => PluginManifestService::CORE_VERSION,
            'homeInfo' => $this->homeResolver->describe(),
            'allBillableFeatures' => $this->registry->allBillableFeatures(),
            'allPayableTypes' => $this->registry->allPayableTypes(),
        ]);
    }

    public function toggle(Request $request, string $key): RedirectResponse
    {
        if (! $this->registry->has($key)) {
            return back()->with('error', 'افزونه مورد نظر در رجیستری یافت نشد.');
        }

        $currentlyActive = $this->manifests->isActive($key);
        $target = $request->has('active') ? $request->boolean('active') : ! $currentlyActive;

        if ($target) {
            $dep = $this->manifests->checkDependencies($key, $this->registry);
            if (! $dep['ok']) {
                $parts = [];
                if ($dep['core_incompatible'] !== null) {
                    $parts[] = "حداقل نسخه هسته موردنیاز: {$dep['core_incompatible']}";
                }
                if ($dep['missing'] !== []) {
                    $parts[] = 'افزونه‌های نصب‌نشده: ' . implode('، ', $dep['missing']);
                }
                if ($dep['inactive'] !== []) {
                    $parts[] = 'افزونه‌های غیرفعال پیش‌نیاز: ' . implode('، ', $dep['inactive']);
                }

                return back()->with('error', 'امکان فعال‌سازی وجود ندارد — ' . implode(' | ', $parts));
            }
        } elseif (! $request->boolean('force')) {
            $dependents = $this->manifests->dependentsOf($key);
            if ($dependents !== []) {
                return back()->with('error', 'افزونه‌های فعال زیر به این افزونه وابسته هستند: ' . implode('، ', $dependents));
            }
        }

        $this->manifests->setActive($key, $target);

        $msg = $target
            ? "افزونه «{$key}» با موفقیت فعال شد و تنظیمات آن به پنل اضافه گردید."
            : "افزونه «{$key}» غیرفعال شد (فایل‌ها و داده‌های دیتابیس حفظ شده‌اند).";

        return back()->with('success', $msg);
    }
}
