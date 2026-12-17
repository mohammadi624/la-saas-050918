<?php

namespace App\Modules\Plugins;

use Sazeh\Core\Modules\Module;
use Sazeh\Core\Plugins\DomainPluginRegistry;
use Sazeh\Core\Plugins\PluginManifestService;

/**
 * ماژول مدیریت افزونه‌های دامنه، صفحه اصلی و منوی گروه «پلاگین‌ها».
 */
class PluginsModule extends Module
{
    public function key(): string
    {
        return 'plugins';
    }

    public function title(): string
    {
        return 'پلاگین‌ها';
    }

    public function permissions(): array
    {
        $perms = [];
        $seen = [];

        try {
            if (app()->bound(DomainPluginRegistry::class) && app()->bound(PluginManifestService::class)) {
                $registry = app(DomainPluginRegistry::class);
                $manifests = app(PluginManifestService::class);
                foreach ($registry->active() as $pluginKey => $plugin) {
                    $resolved = $manifests->resolveManifest($plugin);
                    foreach ($resolved['permissions'] ?? [] as $permDef) {
                        $pKey = is_array($permDef) ? (string) ($permDef['key'] ?? '') : (string) $permDef;
                        $pKey = trim($pKey);
                        if ($pKey === '' || isset($seen[$pKey])
                            || preg_match('/^(platform-config|panels|members|roles|menus|users|billing|workspaces|backup|media|wallet|notifications|seo|license|pages)\./', $pKey)) {
                            continue;
                        }
                        $seen[$pKey] = true;
                        $perms[] = [
                            'panel' => is_array($permDef) && in_array(($permDef['panel'] ?? ''), ['platform', 'workspace'], true)
                                ? (string) $permDef['panel']
                                : 'workspace',
                            'key' => $pKey,
                            'label' => is_array($permDef)
                                ? (string) ($permDef['label'] ?? ($resolved['name'] . ': ' . $pKey))
                                : ($resolved['name'] . ': ' . $pKey),
                            'is_write' => is_array($permDef) ? (bool) ($permDef['is_write'] ?? false) : false,
                            'feature' => is_array($permDef) ? ($permDef['feature'] ?? null) : null,
                        ];
                    }
                }
            }
        } catch (\Throwable) {
        }

        return $perms;
    }

    public function pages(): array
    {
        $pages = [
            ['route' => 'admin.plugins.index', 'panel' => 'platform', 'title' => 'افزونه‌های دامنه', 'permission' => 'platform-config.view'],
        ];
        $seenRoutes = ['admin.plugins.index' => true];

        try {
            if (app()->bound(DomainPluginRegistry::class) && app()->bound(PluginManifestService::class)) {
                $registry = app(DomainPluginRegistry::class);
                $manifests = app(PluginManifestService::class);
                foreach ($registry->active() as $pluginKey => $plugin) {
                    $resolved = $manifests->resolveManifest($plugin);
                    foreach ($resolved['menus'] ?? [] as $m) {
                        $r = trim((string) ($m['route'] ?? ''));
                        if ($r === '' || isset($seenRoutes[$r])) {
                            continue;
                        }
                        $seenRoutes[$r] = true;
                        $pages[] = [
                            'route' => $r,
                            'panel' => in_array(($m['panel'] ?? 'workspace'), ['platform', 'workspace', 'any'], true)
                                ? (string) $m['panel']
                                : 'workspace',
                            'title' => (string) ($m['title'] ?? $resolved['name']),
                            'permission' => $m['permission'] ?? null,
                        ];
                    }

                    $defaultRoute = $pluginKey . '.workspace';
                    if (! isset($seenRoutes[$defaultRoute]) && \Illuminate\Support\Facades\Route::has($defaultRoute)) {
                        $seenRoutes[$defaultRoute] = true;
                        $pages[] = [
                            'route' => $defaultRoute,
                            'panel' => 'workspace',
                            'title' => (string) $resolved['name'],
                            'permission' => null,
                        ];
                    }
                }
            }
        } catch (\Throwable) {
        }

        return $pages;
    }

    public function features(): array
    {
        $features = [];

        try {
            if (app()->bound(DomainPluginRegistry::class) && app()->bound(PluginManifestService::class)) {
                $registry = app(DomainPluginRegistry::class);
                $manifests = app(PluginManifestService::class);
                foreach ($registry->all() as $pluginKey => $plugin) {
                    $resolved = $manifests->resolveManifest($plugin);
                    $features['plugin.' . $pluginKey] = 'افزونه: ' . (string) $resolved['name'];
                    foreach ($plugin->billableFeatures() as $fKey => $meta) {
                        if (is_string($meta)) {
                            $features[(string) $fKey] = $meta;
                        } elseif (is_array($meta)) {
                            $rk = (string) ($meta['key'] ?? (is_string($fKey) ? $fKey : $pluginKey));
                            $features[$rk] = (string) ($meta['label'] ?? $rk);
                        }
                    }
                }
            }
        } catch (\Throwable) {
        }

        return $features;
    }

    public function menu(): array
    {
        $menus = [
            ['key' => 'p.plugins.group', 'panel' => 'platform', 'title' => 'پلاگین‌ها', 'icon' => 'box', 'type' => 'group', 'sort' => 43],
            ['key' => 'p.plugins', 'panel' => 'platform', 'parent' => 'p.plugins.group', 'title' => 'افزونه‌های دامنه', 'icon' => 'box', 'route' => 'admin.plugins.index', 'sort' => 1],
            ['key' => 'w.plugins.group', 'panel' => 'workspace', 'title' => 'پلاگین‌ها', 'icon' => 'box', 'type' => 'group', 'sort' => 40],
        ];

        try {
            if (app()->bound(DomainPluginRegistry::class) && app()->bound(PluginManifestService::class)) {
                $registry = app(DomainPluginRegistry::class);
                $manifests = app(PluginManifestService::class);
                foreach ($registry->all() as $pluginKey => $plugin) {
                    $resolved = $manifests->resolveManifest($plugin);
                    foreach ($resolved['menus'] ?? [] as $m) {
                        $mPanel = ($m['panel'] ?? 'workspace') === 'platform' ? 'platform' : 'workspace';
                        $menus[] = [
                            'key' => (string) $m['key'],
                            'panel' => $mPanel,
                            'parent' => $m['parent'] ?: ($mPanel === 'platform' ? 'p.plugins.group' : 'w.plugins.group'),
                            'title' => (string) $m['title'],
                            'icon' => (string) ($m['icon'] ?? 'box'),
                            'route' => $m['route'] ?? null,
                            'url' => $m['url'] ?? null,
                            'permission' => $m['permission'] ?? null,
                            'sort' => (int) ($m['order'] ?? 10),
                        ];
                    }
                }
            }
        } catch (\Throwable) {
        }

        return $menus;
    }

    public function views(): ?string
    {
        return __DIR__ . '/views';
    }

    public function routes(): ?string
    {
        return null;
    }
}
