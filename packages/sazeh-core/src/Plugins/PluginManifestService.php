<?php

namespace Sazeh\Core\Plugins;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Sazeh\Core\Contracts\DomainPluginContract;
use Sazeh\Core\Contracts\ManifestAwarePluginContract;
use Sazeh\Core\Events\EventBusService;

/**
 * مدیریت وضعیت نصب، مانیفست استاندارد، وابستگی‌ها و فعال/غیرفعال‌سازی غیرمخرب افزونه‌ها.
 */
final class PluginManifestService
{
    public const CORE_VERSION = '1.2.0';

    /** @var array<string, bool>|null */
    private ?array $activeMapCache = null;

    public function ensureSchema(): void
    {
        try {
            if (! Schema::hasTable('core_plugin_manifests')) {
                Schema::create('core_plugin_manifests', function (Blueprint $table): void {
                    $table->id();
                    $table->string('plugin_key', 100)->unique();
                    $table->string('name', 180)->nullable();
                    $table->string('version', 40)->default('1.0.0');
                    $table->string('min_core_version', 40)->default('1.0.0');
                    $table->string('plugin_class', 255)->nullable();
                    $table->boolean('is_installed')->default(true);
                    $table->boolean('is_active')->default(true)->index();
                    $table->text('supported_modes')->nullable();
                    $table->text('dependencies')->nullable();
                    $table->text('tables')->nullable();
                    $table->text('permissions')->nullable();
                    $table->text('menus')->nullable();
                    $table->longText('meta')->nullable();
                    $table->timestamp('installed_at')->nullable();
                    $table->timestamps();
                });

                return;
            }

            $cols = array_flip(array_map('strtolower', Schema::getColumnListing('core_plugin_manifests')));
            $addedIsActive = ! isset($cols['is_active']);
            $addedPluginKey = ! isset($cols['plugin_key']);

            $alterDefs = [
                'plugin_key' => static fn (Blueprint $t) => $t->string('plugin_key', 100)->nullable()->index(),
                'name' => static fn (Blueprint $t) => $t->string('name', 180)->nullable(),
                'version' => static fn (Blueprint $t) => $t->string('version', 40)->default('1.0.0'),
                'min_core_version' => static fn (Blueprint $t) => $t->string('min_core_version', 40)->default('1.0.0'),
                'plugin_class' => static fn (Blueprint $t) => $t->string('plugin_class', 255)->nullable(),
                'is_installed' => static fn (Blueprint $t) => $t->boolean('is_installed')->default(true),
                'is_active' => static fn (Blueprint $t) => $t->boolean('is_active')->default(true)->index(),
                'supported_modes' => static fn (Blueprint $t) => $t->text('supported_modes')->nullable(),
                'dependencies' => static fn (Blueprint $t) => $t->text('dependencies')->nullable(),
                'tables' => static fn (Blueprint $t) => $t->text('tables')->nullable(),
                'permissions' => static fn (Blueprint $t) => $t->text('permissions')->nullable(),
                'menus' => static fn (Blueprint $t) => $t->text('menus')->nullable(),
                'meta' => static fn (Blueprint $t) => $t->longText('meta')->nullable(),
                'installed_at' => static fn (Blueprint $t) => $t->timestamp('installed_at')->nullable(),
                'created_at' => static fn (Blueprint $t) => $t->timestamp('created_at')->nullable(),
                'updated_at' => static fn (Blueprint $t) => $t->timestamp('updated_at')->nullable(),
            ];

            foreach ($alterDefs as $col => $adder) {
                if (! isset($cols[$col])) {
                    try {
                        Schema::table('core_plugin_manifests', function (Blueprint $table) use ($adder): void {
                            $adder($table);
                        });
                    } catch (\Throwable) {
                    }
                }
            }

            if ($addedPluginKey && isset($cols['key']) && Schema::hasColumn('core_plugin_manifests', 'plugin_key')) {
                try {
                    DB::table('core_plugin_manifests')
                        ->whereNull('plugin_key')
                        ->update(['plugin_key' => DB::raw('`key`')]);
                } catch (\Throwable) {
                }
            }

            if ($addedIsActive && Schema::hasColumn('core_plugin_manifests', 'is_active')) {
                try {
                    if (isset($cols['enabled'])) {
                        DB::table('core_plugin_manifests')->update(['is_active' => DB::raw('`enabled`')]);
                    } elseif (isset($cols['active'])) {
                        DB::table('core_plugin_manifests')->update(['is_active' => DB::raw('`active`')]);
                    } elseif (isset($cols['status'])) {
                        DB::table('core_plugin_manifests')->where('status', '!=', 'active')->update(['is_active' => 0]);
                    }
                } catch (\Throwable) {
                }
            }
        } catch (\Throwable) {
        }
    }

    public function flushCache(): void
    {
        $this->activeMapCache = null;
    }

    /**
     * استخراج مانیفست استاندارد چه برای افزونه ManifestAware و چه افزونه‌های Legacy.
     *
     * @return array<string, mixed>
     */
    public function resolveManifest(DomainPluginContract $plugin): array
    {
        $schema = $plugin->settingsSchema();
        $defaultName = trim((string) ($schema['label'] ?? $plugin->key()));
        $manifest = [];

        if ($plugin instanceof ManifestAwarePluginContract) {
            $manifest = $plugin->manifest();
        } elseif (method_exists($plugin, 'manifest')) {
            $raw = $plugin->manifest();
            if (is_array($raw)) {
                $manifest = $raw;
            }
        }

        $version = (string) ($manifest['version'] ?? ($plugin instanceof ManifestAwarePluginContract ? $plugin->version() : '1.0.0'));
        $minCore = (string) ($manifest['min_core_version'] ?? ($plugin instanceof ManifestAwarePluginContract ? $plugin->minCoreVersion() : '1.0.0'));
        $rawDeps = $manifest['dependencies'] ?? ($plugin instanceof ManifestAwarePluginContract ? $plugin->dependencies() : []);

        $deps = [];
        if (is_array($rawDeps)) {
            foreach ($rawDeps as $k => $v) {
                if (is_int($k)) {
                    $deps[] = (string) $v;
                } else {
                    $deps[] = (string) $k;
                }
            }
        }

        return [
            'id' => (string) ($manifest['id'] ?? $plugin->key()),
            'name' => trim((string) ($manifest['name'] ?? $defaultName)),
            'version' => $version !== '' ? $version : '1.0.0',
            'min_core_version' => $minCore !== '' ? $minCore : '1.0.0',
            'dependencies' => array_values(array_unique(array_filter($deps))),
            'tables' => is_array($manifest['tables'] ?? null) ? array_values($manifest['tables']) : [],
            'migrations' => is_array($manifest['migrations'] ?? null) ? array_values($manifest['migrations']) : [],
            'permissions' => is_array($manifest['permissions'] ?? null) ? array_values($manifest['permissions']) : [],
            'menus' => is_array($manifest['menus'] ?? null) ? array_values($manifest['menus']) : [],
            'supported_modes' => array_values($plugin->supportedModes()),
            'home_route' => $plugin->homeRoute(),
            'billable_features' => array_keys($plugin->billableFeatures()),
            'payable_types' => array_keys($plugin->payableTypes()),
        ];
    }

    public function syncFromRegistry(DomainPluginRegistry $registry): void
    {
        $this->ensureSchema();
        if (! Schema::hasTable('core_plugin_manifests')) {
            return;
        }

        try {
            $now = now();
            $existing = DB::table('core_plugin_manifests')
                ->pluck('id', 'plugin_key')
                ->all();

            foreach ($registry->all() as $key => $plugin) {
                $resolved = $this->resolveManifest($plugin);
                $modesJson = json_encode($resolved['supported_modes'], JSON_UNESCAPED_UNICODE);
                $depsJson = json_encode($resolved['dependencies'], JSON_UNESCAPED_UNICODE);
                $tablesJson = json_encode($resolved['tables'], JSON_UNESCAPED_UNICODE);
                $permsJson = json_encode($resolved['permissions'], JSON_UNESCAPED_UNICODE);
                $menusJson = json_encode($resolved['menus'], JSON_UNESCAPED_UNICODE);
                $metaJson = json_encode([
                    'home_route' => $resolved['home_route'],
                    'billable_features_count' => count($resolved['billable_features']),
                    'payable_types_count' => count($resolved['payable_types']),
                    'migrations' => $resolved['migrations'],
                ], JSON_UNESCAPED_UNICODE);

                $common = [
                    'name' => mb_substr((string) $resolved['name'], 0, 175),
                    'version' => mb_substr((string) $resolved['version'], 0, 40),
                    'min_core_version' => mb_substr((string) $resolved['min_core_version'], 0, 40),
                    'plugin_class' => get_class($plugin),
                    'supported_modes' => $modesJson,
                    'dependencies' => $depsJson,
                    'tables' => $tablesJson,
                    'permissions' => $permsJson,
                    'menus' => $menusJson,
                    'meta' => $metaJson,
                    'updated_at' => $now,
                ];

                if (isset($existing[$key])) {
                    DB::table('core_plugin_manifests')
                        ->where('plugin_key', $key)
                        ->update($common);
                } else {
                    DB::table('core_plugin_manifests')->insert(array_merge($common, [
                        'plugin_key' => $key,
                        'is_installed' => 1,
                        'is_active' => 1,
                        'installed_at' => $now,
                        'created_at' => $now,
                    ]));
                }
            }

            $this->flushCache();
        } catch (\Throwable) {
        }
    }

    /**
     * بررسی پیش‌نیازهای نصب/فعال‌سازی (نسخه هسته + افزونه‌های وابسته).
     *
     * @return array{ok:bool, missing:string[], inactive:string[], core_incompatible:?string}
     */
    public function checkDependencies(string $pluginKey, ?DomainPluginRegistry $registry = null): array
    {
        $this->ensureSchema();
        $missing = [];
        $inactive = [];
        $coreIncompatible = null;

        $deps = [];
        $minCore = '1.0.0';

        $plugin = $registry?->get($pluginKey);
        if ($plugin !== null) {
            $resolved = $this->resolveManifest($plugin);
            $deps = $resolved['dependencies'];
            $minCore = (string) $resolved['min_core_version'];
        } elseif (Schema::hasTable('core_plugin_manifests')) {
            $row = DB::table('core_plugin_manifests')->where('plugin_key', $pluginKey)->first();
            if ($row) {
                $minCore = (string) ($row->min_core_version ?? '1.0.0');
                $decoded = json_decode((string) ($row->dependencies ?? '[]'), true);
                if (is_array($decoded)) {
                    $deps = array_values(array_map('strval', $decoded));
                }
            }
        }

        if ($minCore !== '' && version_compare(self::CORE_VERSION, $minCore, '<')) {
            $coreIncompatible = $minCore;
        }

        foreach ($deps as $depKey) {
            $existsInRegistry = $registry !== null && $registry->has($depKey);
            $existsInDb = Schema::hasTable('core_plugin_manifests')
                && DB::table('core_plugin_manifests')->where('plugin_key', $depKey)->exists();

            if (! $existsInRegistry && ! $existsInDb) {
                $missing[] = $depKey;
                continue;
            }

            if (! $this->isActive($depKey)) {
                $inactive[] = $depKey;
            }
        }

        return [
            'ok' => $missing === [] && $inactive === [] && $coreIncompatible === null,
            'missing' => $missing,
            'inactive' => $inactive,
            'core_incompatible' => $coreIncompatible,
        ];
    }

    /**
     * فهرست افزونه‌های فعال که به افزونه فعلی وابسته هستند.
     *
     * @return string[]
     */
    public function dependentsOf(string $pluginKey): array
    {
        $this->ensureSchema();
        if (! Schema::hasTable('core_plugin_manifests')
            || ! Schema::hasColumn('core_plugin_manifests', 'is_active')
            || ! Schema::hasColumn('core_plugin_manifests', 'dependencies')) {
            return [];
        }

        try {
            $dependents = [];
            $rows = DB::table('core_plugin_manifests')
                ->where('is_active', 1)
                ->where('plugin_key', '!=', $pluginKey)
                ->get(['plugin_key', 'dependencies']);

            foreach ($rows as $row) {
                $deps = json_decode((string) ($row->dependencies ?? '[]'), true);
                if (is_array($deps) && in_array($pluginKey, array_map('strval', $deps), true)) {
                    $dependents[] = (string) $row->plugin_key;
                }
            }

            return $dependents;
        } catch (\Throwable) {
            return [];
        }
    }

    public function isActive(string $pluginKey): bool
    {
        $key = trim($pluginKey);
        if ($key === '') {
            return false;
        }

        $map = $this->loadActiveMap();
        if (! array_key_exists($key, $map)) {
            return true;
        }

        return $map[$key];
    }

    public function setActive(string $pluginKey, bool $active): bool
    {
        $key = trim($pluginKey);
        if ($key === '') {
            return false;
        }

        $this->ensureSchema();
        if (! Schema::hasTable('core_plugin_manifests')) {
            return false;
        }

        $now = now();
        $exists = DB::table('core_plugin_manifests')->where('plugin_key', $key)->exists();
        if ($exists) {
            DB::table('core_plugin_manifests')
                ->where('plugin_key', $key)
                ->update([
                    'is_active' => $active ? 1 : 0,
                    'updated_at' => $now,
                ]);
        } else {
            DB::table('core_plugin_manifests')->insert([
                'plugin_key' => $key,
                'name' => $key,
                'version' => '1.0.0',
                'min_core_version' => '1.0.0',
                'is_installed' => 1,
                'is_active' => $active ? 1 : 0,
                'installed_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $this->flushCache();

        if (class_exists(\Saas\PlatformConfig\PlatformConfigServiceProvider::class)) {
            \Saas\PlatformConfig\PlatformConfigServiceProvider::syncPluginsToPlatformConfig();
        }

        if (class_exists(EventBusService::class) && app()->bound(EventBusService::class)) {
            $eventName = $active ? EventBusService::PLUGIN_ACTIVATED : EventBusService::PLUGIN_DEACTIVATED;
            app(EventBusService::class)->publish($eventName, [
                'plugin_key' => $key,
                'is_active' => $active,
            ], $eventName . ':' . $key . ':' . $now->timestamp);
        }

        return true;
    }

    public function allManifests(): Collection
    {
        $this->ensureSchema();
        if (! Schema::hasTable('core_plugin_manifests')) {
            return collect();
        }

        return DB::table('core_plugin_manifests')
            ->orderBy('id')
            ->get()
            ->keyBy('plugin_key');
    }

    /** @return array<string, bool> */
    private function loadActiveMap(): array
    {
        if ($this->activeMapCache !== null) {
            return $this->activeMapCache;
        }

        try {
            if (! Schema::hasTable('core_plugin_manifests')) {
                return $this->activeMapCache = [];
            }

            $rows = DB::table('core_plugin_manifests')
                ->pluck('is_active', 'plugin_key')
                ->all();

            $map = [];
            foreach ($rows as $k => $v) {
                $map[(string) $k] = (bool) $v;
            }

            return $this->activeMapCache = $map;
        } catch (\Throwable) {
            return $this->activeMapCache = [];
        }
    }
}
