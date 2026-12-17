<?php

namespace Sazeh\Core\Plugins;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Sazeh\Core\Contracts\DomainPluginContract;
use Sazeh\Core\Contracts\ManifestAwarePluginContract;
use Sazeh\Core\Events\EventBusService;

/**
 * مدیریت وضعیت نصب، مانیفست استاندارد، اتصال دیتابیس مجزا، وابستگی‌ها،
 * منوی گروه «پلاگین‌ها» و فعال/غیرفعال‌سازی غیرمخرب افزونه‌ها.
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
                    $table->text('description')->nullable();
                    $table->string('icon', 64)->nullable();
                    $table->string('category', 64)->nullable();
                    $table->string('composer_package', 140)->nullable();
                    $table->string('db_connection', 64)->nullable();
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
                'description' => static fn (Blueprint $t) => $t->text('description')->nullable(),
                'icon' => static fn (Blueprint $t) => $t->string('icon', 64)->nullable(),
                'category' => static fn (Blueprint $t) => $t->string('category', 64)->nullable(),
                'composer_package' => static fn (Blueprint $t) => $t->string('composer_package', 140)->nullable(),
                'db_connection' => static fn (Blueprint $t) => $t->string('db_connection', 64)->nullable(),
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
     * تعیین نام اتصال دیتابیس امن برای یک پلاگین (با اولویت دیتابیس اختصاصی پلاگین و بازگشت امن به دیتابیس پیش‌فرض).
     */
    public static function resolvePluginConnection(string $pluginKey, ?string $preferred = null): string
    {
        $defaultConn = (string) config('database.default', 'mysql');
        $connections = (array) config('database.connections', []);

        $candidates = array_values(array_filter(array_unique([
            $preferred !== null ? trim($preferred) : '',
            'plugin_' . trim($pluginKey),
            'plugins',
        ])));

        foreach ($candidates as $cand) {
            if ($cand === '' || $cand === 'default') {
                continue;
            }
            $cfg = $connections[$cand] ?? null;
            if (is_array($cfg) && ! empty($cfg['driver']) && (! empty($cfg['database']) || ($cfg['database'] ?? null) === ':memory:')) {
                return $cand;
            }
        }

        return $defaultConn;
    }

    /**
     * فهرست اتصالات دیتابیس مجزا که برای پلاگین‌ها پیکربندی شده‌اند.
     *
     * @return string[]
     */
    public function configuredPluginConnections(?DomainPluginRegistry $registry = null): array
    {
        $defaultConn = (string) config('database.default', 'mysql');
        $defaultDb = (string) config("database.connections.{$defaultConn}.database", '');
        $connections = (array) config('database.connections', []);
        $found = [];

        foreach ($connections as $name => $cfg) {
            $nameStr = (string) $name;
            if ($nameStr === $defaultConn) {
                continue;
            }
            if (($nameStr === 'plugins' || str_starts_with($nameStr, 'plugin_'))
                && is_array($cfg)
                && ! empty($cfg['driver'])
                && (! empty($cfg['database']) || ($cfg['database'] ?? null) === ':memory:')) {
                $dbName = (string) ($cfg['database'] ?? '');
                if ($dbName !== '' && ($dbName !== $defaultDb || $dbName === ':memory:')) {
                    $found[$nameStr] = $nameStr;
                }
            }
        }

        if ($registry !== null) {
            foreach ($registry->all() as $plugin) {
                $resolved = $this->resolveManifest($plugin);
                $conn = (string) ($resolved['db_connection'] ?? '');
                if ($conn !== '' && $conn !== $defaultConn && isset($connections[$conn])) {
                    $found[$conn] = $conn;
                }
            }
        }

        return array_values($found);
    }

    /**
     * استخراج مانیفست استاندارد چه برای افزونه ManifestAware و چه افزونه‌های Legacy.
     *
     * @return array<string, mixed>
     */
    public function resolveManifest(DomainPluginContract $plugin): array
    {
        $key = trim($plugin->key());
        $schema = $plugin->settingsSchema();
        $defaultName = trim((string) ($schema['label'] ?? $key));
        if (str_starts_with($defaultName, 'افزونه:')) {
            $altName = trim(mb_substr($defaultName, mb_strlen('افزونه:')));
            if ($altName !== '') {
                $defaultName = $altName;
            }
        }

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

        $preferredConn = $manifest['connection'] ?? $manifest['db_connection'] ?? (method_exists($plugin, 'dbConnection') ? $plugin->dbConnection() : null);
        $resolvedConn = self::resolvePluginConnection($key, is_string($preferredConn) ? $preferredConn : null);

        $rawMenus = is_array($manifest['menus'] ?? null) ? array_values($manifest['menus']) : [];
        $menus = [];
        foreach ($rawMenus as $idx => $m) {
            if (! is_array($m)) {
                continue;
            }
            $route = isset($m['route']) ? trim((string) $m['route']) : null;
            $url = isset($m['url']) ? trim((string) $m['url']) : null;
            $mPanel = in_array(($m['panel'] ?? 'workspace'), ['platform', 'workspace'], true)
                ? (string) $m['panel']
                : 'workspace';
            $mKey = trim((string) ($m['key'] ?? (($mPanel === 'platform' ? 'p.' : 'w.') . $key . ($idx > 0 ? '.' . ($idx + 1) : ''))));
            $menus[] = [
                'key' => $mKey,
                'panel' => $mPanel,
                'title' => trim((string) ($m['title'] ?? $manifest['name'] ?? $defaultName)) ?: $key,
                'icon' => trim((string) ($m['icon'] ?? $manifest['icon'] ?? 'box')) ?: 'box',
                'type' => (string) ($m['type'] ?? ($url ? 'external' : 'page')),
                'route' => $route !== '' ? $route : null,
                'url' => $url !== '' ? $url : null,
                'permission' => isset($m['permission']) && trim((string) $m['permission']) !== '' ? trim((string) $m['permission']) : null,
                'order' => (int) ($m['order'] ?? $m['sort'] ?? (10 + $idx)),
                'parent' => isset($m['parent']) ? trim((string) $m['parent']) : null,
            ];
        }

        return [
            'id' => (string) ($manifest['id'] ?? $key),
            'name' => trim((string) ($manifest['name'] ?? $defaultName)) ?: $key,
            'description' => trim((string) ($manifest['description'] ?? $schema['description'] ?? '')),
            'icon' => trim((string) ($manifest['icon'] ?? $schema['icon'] ?? 'box')) ?: 'box',
            'category' => trim((string) ($manifest['category'] ?? 'domain')) ?: 'domain',
            'composer_package' => trim((string) ($manifest['composer_package'] ?? ('sazeh-plugin/' . Str::kebab($key)))),
            'connection' => $resolvedConn,
            'db_connection' => $resolvedConn,
            'version' => $version !== '' ? $version : '1.0.0',
            'min_core_version' => $minCore !== '' ? $minCore : '1.0.0',
            'dependencies' => array_values(array_unique(array_filter($deps))),
            'tables' => is_array($manifest['tables'] ?? null) ? array_values($manifest['tables']) : [],
            'migrations' => is_array($manifest['migrations'] ?? null) ? array_values($manifest['migrations']) : [],
            'permissions' => is_array($manifest['permissions'] ?? null) ? array_values($manifest['permissions']) : [],
            'menus' => $menus,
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
                    'billable_features' => $resolved['billable_features'],
                    'billable_features_count' => count($resolved['billable_features']),
                    'payable_types_count' => count($resolved['payable_types']),
                    'migrations' => $resolved['migrations'],
                    'connection' => $resolved['db_connection'],
                    'category' => $resolved['category'],
                    'composer_package' => $resolved['composer_package'],
                ], JSON_UNESCAPED_UNICODE);

                $common = [
                    'name' => mb_substr((string) $resolved['name'], 0, 175),
                    'description' => $resolved['description'] !== '' ? $resolved['description'] : null,
                    'icon' => mb_substr((string) $resolved['icon'], 0, 64),
                    'category' => mb_substr((string) $resolved['category'], 0, 64),
                    'composer_package' => mb_substr((string) $resolved['composer_package'], 0, 140),
                    'db_connection' => mb_substr((string) $resolved['db_connection'], 0, 64),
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

                if (Schema::hasColumn('core_plugin_manifests', 'home_route')) {
                    $common['home_route'] = ! empty($resolved['home_route'])
                        ? mb_substr((string) $resolved['home_route'], 0, 120)
                        : null;
                }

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
            $this->syncPluginMenus($registry);
        } catch (\Throwable) {
        }
    }

    /**
     * تضمین وجود ستون plugin_key و گروه‌های منوی «پلاگین‌ها» و همگام‌سازی تمام پلاگین‌ها زیر این منو.
     */
    public function ensurePluginMenuSchema(): void
    {
        try {
            if (! Schema::hasTable('core_menu_items')) {
                return;
            }
            if (! Schema::hasColumn('core_menu_items', 'plugin_key')) {
                Schema::table('core_menu_items', function (Blueprint $table): void {
                    $table->string('plugin_key', 100)->nullable()->index();
                });
            }
        } catch (\Throwable) {
        }
    }

    public function syncPluginMenus(?DomainPluginRegistry $registry = null): void
    {
        $this->ensurePluginMenuSchema();
        if (! Schema::hasTable('core_menu_items')) {
            return;
        }

        try {
            $now = now();
            $hasDeletedAt = Schema::hasColumn('core_menu_items', 'deleted_at');
            $hasPluginKeyCol = Schema::hasColumn('core_menu_items', 'plugin_key');
            $changed = false;

            $ensureGroup = function (string $panel, string $key, string $title, int $sort) use ($now, $hasDeletedAt, $hasPluginKeyCol, &$changed): ?int {
                $q = DB::table('core_menu_items')->where('panel', $panel)->where('key', $key);
                $row = $q->first(['id', 'type', 'deleted_at']);
                if ($row) {
                    if ($hasDeletedAt && $row->deleted_at !== null) {
                        return null; // مدیر عمداً حذف کرده است
                    }
                    if (($row->type ?? '') !== 'group') {
                        DB::table('core_menu_items')->where('id', $row->id)->update(['type' => 'group', 'route' => null, 'updated_at' => $now]);
                        $changed = true;
                    }
                    return (int) $row->id;
                }

                $payload = [
                    'panel' => $panel,
                    'key' => $key,
                    'parent_id' => null,
                    'title' => $title,
                    'icon' => 'box',
                    'type' => 'group',
                    'route' => null,
                    'url' => null,
                    'html_page_id' => null,
                    'permission' => null,
                    'new_tab' => 0,
                    'is_active' => 1,
                    'is_system' => 0,
                    'sort' => $sort,
                    'module' => 'plugins',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                if ($hasPluginKeyCol) {
                    $payload['plugin_key'] = null;
                }
                if ($hasDeletedAt) {
                    $payload['deleted_at'] = null;
                }

                $changed = true;
                return (int) DB::table('core_menu_items')->insertGetId($payload);
            };

            $platformGroupId = $ensureGroup('platform', 'p.plugins.group', 'پلاگین‌ها', 43);
            $workspaceGroupId = $ensureGroup('workspace', 'w.plugins.group', 'پلاگین‌ها', 40);

            // قرار دادن صفحه مدیریت افزونه‌های دامنه در زیرمجموعه منوی «پلاگین‌ها» پنل مدیریت
            if ($platformGroupId !== null) {
                $pPluginsQ = DB::table('core_menu_items')
                    ->where('panel', 'platform')
                    ->where('key', 'p.plugins');
                if ($hasDeletedAt) {
                    $pPluginsQ->whereNull('deleted_at');
                }
                $pPlugins = $pPluginsQ->first(['id', 'parent_id']);
                if ($pPlugins && $pPlugins->parent_id === null) {
                    DB::table('core_menu_items')->where('id', $pPlugins->id)->update([
                        'parent_id' => $platformGroupId,
                        'sort' => 1,
                        'updated_at' => $now,
                    ]);
                    $changed = true;
                } elseif (! $pPlugins && ! DB::table('core_menu_items')->where('panel', 'platform')->where('key', 'p.plugins')->exists()) {
                    $payload = [
                        'panel' => 'platform',
                        'key' => 'p.plugins',
                        'parent_id' => $platformGroupId,
                        'title' => 'مدیریت افزونه‌ها',
                        'icon' => 'box',
                        'type' => 'page',
                        'route' => 'admin.plugins.index',
                        'url' => null,
                        'html_page_id' => null,
                        'permission' => 'platform-config.view',
                        'new_tab' => 0,
                        'is_active' => 1,
                        'is_system' => 0,
                        'sort' => 1,
                        'module' => 'plugins',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                    if ($hasPluginKeyCol) {
                        $payload['plugin_key'] = null;
                    }
                    if ($hasDeletedAt) {
                        $payload['deleted_at'] = null;
                    }
                    DB::table('core_menu_items')->insert($payload);
                    $changed = true;
                }
            }

            if ($registry === null && app()->bound(DomainPluginRegistry::class)) {
                $registry = app(DomainPluginRegistry::class);
            }

            if ($registry !== null) {
                foreach ($registry->all() as $pluginKey => $plugin) {
                    $resolved = $this->resolveManifest($plugin);
                    $isActive = $this->isActive($pluginKey);
                    $menus = $resolved['menus'];

                    if ($menus === [] && Route::has($pluginKey . '.workspace')) {
                        $menus = [[
                            'key' => 'w.' . $pluginKey,
                            'panel' => 'workspace',
                            'title' => (string) $resolved['name'],
                            'icon' => (string) ($resolved['icon'] ?? 'box'),
                            'type' => 'page',
                            'route' => $pluginKey . '.workspace',
                            'url' => null,
                            'permission' => null,
                            'order' => 10,
                            'parent' => null,
                        ]];
                    }

                    usort($menus, static function (array $a, array $b): int {
                        $aRoot = empty($a['parent']) || in_array($a['parent'], ['p.plugins.group', 'w.plugins.group'], true);
                        $bRoot = empty($b['parent']) || in_array($b['parent'], ['p.plugins.group', 'w.plugins.group'], true);
                        return ($bRoot <=> $aRoot) ?: ((int) ($a['order'] ?? 10) <=> (int) ($b['order'] ?? 10));
                    });

                    foreach ($menus as $m) {
                        $mPanel = $m['panel'] ?? 'workspace';
                        $mKey = $m['key'] ?? ('w.' . $pluginKey);
                        $defaultParentId = $mPanel === 'platform' ? $platformGroupId : $workspaceGroupId;
                        $targetParentId = $defaultParentId;
                        $customParentKey = trim((string) ($m['parent'] ?? ''));
                        if ($customParentKey !== '') {
                            $pq = DB::table('core_menu_items')
                                ->where('panel', $mPanel)
                                ->where('key', $customParentKey);
                            if ($hasDeletedAt) {
                                $pq->whereNull('deleted_at');
                            }
                            $resolvedParentId = $pq->value('id');
                            if ($resolvedParentId !== null) {
                                $targetParentId = (int) $resolvedParentId;
                            }
                        }

                        $existingQ = DB::table('core_menu_items')
                            ->where('panel', $mPanel)
                            ->where('key', $mKey);
                        $existing = $existingQ->first(['id', 'parent_id', 'is_active', 'deleted_at']);

                        if ($existing) {
                            if ($hasDeletedAt && $existing->deleted_at !== null) {
                                continue;
                            }
                            $updates = [];
                            if ($existing->parent_id === null && $targetParentId !== null) {
                                $updates['parent_id'] = $targetParentId;
                            }
                            if ((int) $existing->is_active !== ($isActive ? 1 : 0)) {
                                $updates['is_active'] = $isActive ? 1 : 0;
                            }
                            if ($hasPluginKeyCol) {
                                $updates['plugin_key'] = $pluginKey;
                            }
                            if ($updates !== []) {
                                $updates['updated_at'] = $now;
                                DB::table('core_menu_items')->where('id', $existing->id)->update($updates);
                                $changed = true;
                            }
                            continue;
                        }

                        $payload = [
                            'panel' => $mPanel,
                            'key' => mb_substr((string) $mKey, 0, 64),
                            'parent_id' => $targetParentId,
                            'title' => mb_substr((string) ($m['title'] ?? $resolved['name']), 0, 120),
                            'icon' => mb_substr((string) ($m['icon'] ?? 'box'), 0, 64),
                            'type' => (string) ($m['type'] ?? 'page'),
                            'route' => $m['route'] ?? null,
                            'url' => $m['url'] ?? null,
                            'html_page_id' => null,
                            'permission' => $m['permission'] ?? null,
                            'new_tab' => (($m['type'] ?? 'page') === 'external') ? 1 : 0,
                            'is_active' => $isActive ? 1 : 0,
                            'is_system' => 0,
                            'sort' => (int) ($m['order'] ?? 10),
                            'module' => mb_substr('plugin:' . $pluginKey, 0, 64),
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                        if ($hasPluginKeyCol) {
                            $payload['plugin_key'] = $pluginKey;
                        }
                        if ($hasDeletedAt) {
                            $payload['deleted_at'] = null;
                        }

                        DB::table('core_menu_items')->insert($payload);
                        $changed = true;
                    }
                }
            }

            if ($changed) {
                $this->bumpMenuCacheVersion();
            }
        } catch (\Throwable) {
        }
    }

    private function bumpMenuCacheVersion(): void
    {
        try {
            if (class_exists(\Sazeh\Core\Menu\MenuService::class)) {
                \Sazeh\Core\Menu\MenuService::bump();
                return;
            }
            $ver = (int) Cache::get('sazeh:version', 1);
            Cache::forever('sazeh:version', $ver + 1);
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

        // همگام‌سازی وضعیت آیتم‌های منوی این افزونه (بستن در صورت غیرفعال شدن، باز کردن در صورت فعال شدن)
        try {
            if (Schema::hasTable('core_menu_items')) {
                $q = DB::table('core_menu_items')->where(function ($w) use ($key): void {
                    $w->where('module', 'plugin:' . $key);
                    if (Schema::hasColumn('core_menu_items', 'plugin_key')) {
                        $w->orWhere('plugin_key', $key);
                    }
                });
                if (Schema::hasColumn('core_menu_items', 'deleted_at')) {
                    $q->whereNull('deleted_at');
                }
                $q->update([
                    'is_active' => $active ? 1 : 0,
                    'updated_at' => $now,
                ]);
                $this->bumpMenuCacheVersion();
            }
        } catch (\Throwable) {
        }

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
