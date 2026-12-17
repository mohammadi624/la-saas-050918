<?php

namespace App\Modules\Plugins\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;
use Sazeh\Core\Plugins\DomainPluginRegistry;
use Sazeh\Core\Plugins\HomeResolverService;
use Sazeh\Core\Plugins\PluginDatabaseManager;
use Sazeh\Core\Plugins\PluginManifestService;
use Sazeh\Core\Support\OperatingModeResolver;

class AdminPluginsController extends Controller
{
    public function __construct(
        private readonly DomainPluginRegistry $registry,
        private readonly OperatingModeResolver $operatingMode,
        private readonly HomeResolverService $homeResolver,
        private readonly PluginManifestService $manifests,
        private readonly PluginDatabaseManager $dbManager,
    ) {
    }

    public function index(): View
    {
        $this->dbManager->registerAllConnections();
        $this->manifests->syncFromRegistry($this->registry);
        $manifestRows = $this->manifests->allManifests();
        $currentMode = $this->operatingMode->mode();
        $plugins = [];
        $dedicatedCount = 0;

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

            $declaredTables = is_array($resolved['tables'] ?? null) ? $resolved['tables'] : [];
            $dbPublic = $this->dbManager->getPublicConfig($key);
            $activeConn = $dbPublic['is_dedicated'] ? $dbPublic['connection_name'] : null;
            $dbStats = $this->dbManager->inspectPluginData($key, $activeConn, $declaredTables);
            if ($dbPublic['mode'] === 'dedicated') {
                $dedicatedCount++;
            }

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
                'declared_tables_count' => count($declaredTables),
                'db' => $dbPublic,
                'db_stats' => $dbStats,
            ];
        }

        return view('plugins::index', [
            'plugins' => $plugins,
            'currentMode' => $currentMode,
            'coreVersion' => PluginManifestService::CORE_VERSION,
            'homeInfo' => $this->homeResolver->describe(),
            'allBillableFeatures' => $this->registry->allBillableFeatures(),
            'allPayableTypes' => $this->registry->allPayableTypes(),
            'dedicatedDbCount' => $dedicatedCount,
            'roleStartRules' => $this->roleStartPageService()->allRules(),
            'roleStartPages' => $this->roleStartPageService()->listAvailablePages(),
            'roleStartRoles' => $this->loadConfigurableRoles(),
            'coreDbDriver' => (string) config('database.default', 'mysql'),
            'openDbKey' => (string) session('open_db_plugin', request()->query('db', '')),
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

    public function databases(): View
    {
        $this->dbManager->registerAllConnections();

        $installedPlugins = $this->registry->all();
        $manifestRows = $this->manifests->allManifests();
        $storedKeys = $this->dbManager->listAllStoredKeys();

        $allKeys = array_values(array_unique(array_merge(
            array_keys($installedPlugins),
            $storedKeys
        )));
        sort($allKeys);

        $connections = [];
        $dedicatedCount = 0;
        $linkedSqliteRelatives = [];

        foreach ($allKeys as $key) {
            $plugin = $installedPlugins[$key] ?? null;
            $isInstalled = $plugin !== null;
            $resolved = $isInstalled ? $this->manifests->resolveManifest($plugin) : [];
            $manifest = $manifestRows->get($key);
            $declaredTables = is_array($resolved['tables'] ?? null) ? $resolved['tables'] : [];

            $dbPublic = $this->dbManager->getPublicConfig($key);
            $activeConn = $dbPublic['is_dedicated'] ? $dbPublic['connection_name'] : null;
            $dbStats = $this->dbManager->inspectPluginData($key, $activeConn, $declaredTables);

            if ($dbPublic['mode'] === 'dedicated') {
                $dedicatedCount++;
                if ($dbPublic['driver'] === 'sqlite' && ! empty($dbPublic['sqlite_path'])) {
                    $linkedSqliteRelatives[$dbPublic['sqlite_path']] = $key;
                }
            }

            $label = $isInstalled
                ? (string) (($plugin->settingsSchema()['label'] ?? null) ?: ($resolved['name'] ?? $key))
                : $key;

            $connections[] = [
                'key' => $key,
                'label' => $label,
                'is_installed' => $isInstalled,
                'is_active' => $isInstalled
                    ? ($manifest ? (bool) ($manifest->is_active ?? $this->manifests->isActive($key)) : $this->manifests->isActive($key))
                    : false,
                'declared_tables_count' => count($declaredTables),
                'db' => $dbPublic,
                'db_stats' => $dbStats,
            ];
        }

        $sqliteFiles = [];
        foreach ($this->dbManager->listSqliteFiles() as $file) {
            $file['linked_key'] = $linkedSqliteRelatives[$file['relative']] ?? null;
            $sqliteFiles[] = $file;
        }

        $coreDb = $this->dbManager->getCoreDatabaseSummary();

        return view('plugins::databases', [
            'coreDb' => $coreDb,
            'connections' => $connections,
            'installedKeys' => array_keys($installedPlugins),
            'installedCount' => count($installedPlugins),
            'dedicatedCount' => $dedicatedCount,
            'sqliteFiles' => $sqliteFiles,
            'openDbPlugin' => (string) (session('open_db_plugin') ?? request()->query('db', '')),
            'defaultMysqlHost' => $coreDb['driver'] === 'sqlite' ? '127.0.0.1' : $coreDb['host'],
            'defaultMysqlPort' => $coreDb['port'] ?? 3306,
        ]);
    }

    public function saveDatabaseByForm(Request $request): RedirectResponse|JsonResponse
    {
        $request->merge(['redirect_to' => 'databases']);
        $key = $this->extractSafeFormKey($request);
        if ($key === null) {
            return $this->respondDbResult($request, '', [
                'ok' => false,
                'error' => 'کلید افزونه نامعتبر است. فقط حروف کوچک انگلیسی، عدد و زیرخط (_) مجاز است و باید با حرف شروع شود (مثال: billing یا crm).',
            ]);
        }

        return $this->saveDatabase($request, $key);
    }

    public function testDatabaseByForm(Request $request): RedirectResponse|JsonResponse
    {
        $request->merge(['redirect_to' => 'databases']);
        $key = $this->extractSafeFormKey($request);
        if ($key === null) {
            return $this->respondDbResult($request, '', [
                'ok' => false,
                'error' => 'کلید افزونه نامعتبر است. فقط حروف کوچک انگلیسی، عدد و زیرخط (_) مجاز است و باید با حرف شروع شود.',
            ]);
        }

        return $this->testDatabase($request, $key);
    }

    public function createDatabaseByForm(Request $request): RedirectResponse|JsonResponse
    {
        $request->merge(['redirect_to' => 'databases']);
        $key = $this->extractSafeFormKey($request);
        if ($key === null) {
            return $this->respondDbResult($request, '', [
                'ok' => false,
                'error' => 'کلید افزونه نامعتبر است. فقط حروف کوچک انگلیسی، عدد و زیرخط (_) مجاز است و باید با حرف شروع شود.',
            ]);
        }

        return $this->createDatabase($request, $key);
    }

    public function forgetDatabase(Request $request, string $key): RedirectResponse|JsonResponse
    {
        $request->merge(['redirect_to' => 'databases']);
        try {
            $safeKey = PluginDatabaseManager::sanitizeKey($key);
        } catch (\InvalidArgumentException) {
            return $this->respondDbResult($request, '', ['ok' => false, 'error' => 'کلید افزونه نامعتبر است.']);
        }

        $result = $this->dbManager->forgetConfig($safeKey, $request->boolean('confirm_switch'));

        return $this->respondDbResult($request, $safeKey, $result);
    }

    public function saveDatabase(Request $request, string $key): RedirectResponse|JsonResponse
    {
        try {
            $safeKey = PluginDatabaseManager::sanitizeKey($key);
        } catch (\InvalidArgumentException) {
            return $this->respondDbResult($request, '', ['ok' => false, 'error' => 'کلید افزونه نامعتبر است.']);
        }

        $plugin = $this->registry->has($safeKey) ? $this->registry->get($safeKey) : null;
        $resolved = $plugin ? $this->manifests->resolveManifest($plugin) : [];
        $tables = is_array($resolved['tables'] ?? null) ? $resolved['tables'] : [];

        $payload = $request->only([
            'mode', 'driver', 'host', 'port', 'database',
            'username', 'password', 'clear_password',
            'sqlite_path', 'charset', 'collation', 'prefix',
        ]);

        $result = $this->dbManager->saveConfig(
            $safeKey,
            $payload,
            $tables,
            $request->boolean('confirm_switch')
        );

        return $this->respondDbResult($request, $safeKey, $result);
    }

    public function testDatabase(Request $request, string $key): RedirectResponse|JsonResponse
    {
        try {
            $safeKey = PluginDatabaseManager::sanitizeKey($key);
        } catch (\InvalidArgumentException) {
            return $this->respondDbResult($request, '', ['ok' => false, 'error' => 'کلید افزونه نامعتبر است.']);
        }

        $plugin = $this->registry->has($safeKey) ? $this->registry->get($safeKey) : null;
        $resolved = $plugin ? $this->manifests->resolveManifest($plugin) : [];
        $tables = is_array($resolved['tables'] ?? null) ? $resolved['tables'] : [];

        $payload = $request->only([
            'mode', 'driver', 'host', 'port', 'database',
            'username', 'password', 'clear_password',
            'sqlite_path', 'charset', 'collation', 'prefix',
        ]);

        $result = $this->dbManager->testConnection($safeKey, $payload, $tables);

        return $this->respondDbResult($request, $safeKey, $result);
    }

    public function createDatabase(Request $request, string $key): RedirectResponse|JsonResponse
    {
        try {
            $safeKey = PluginDatabaseManager::sanitizeKey($key);
        } catch (\InvalidArgumentException) {
            return $this->respondDbResult($request, '', ['ok' => false, 'error' => 'کلید افزونه نامعتبر است.']);
        }

        $plugin = $this->registry->has($safeKey) ? $this->registry->get($safeKey) : null;
        $resolved = $plugin ? $this->manifests->resolveManifest($plugin) : [];
        $tables = is_array($resolved['tables'] ?? null) ? $resolved['tables'] : [];

        $payload = $request->only([
            'driver', 'host', 'port', 'database',
            'username', 'password', 'clear_password',
            'sqlite_path', 'charset', 'collation', 'prefix',
        ]);

        $shouldMigrate = $plugin !== null && $request->boolean('also_migrate', true);

        $result = $this->dbManager->createDatabase(
            $safeKey,
            $payload,
            $plugin,
            $tables,
            $shouldMigrate,
            $request->boolean('confirm_switch')
        );

        if ($plugin === null && ! empty($result['ok'])) {
            $result['message'] = ($result['message'] ?? '') . ' (این افزونه هنوز نصب نشده است؛ پس از نصب در app/Plugins می‌توانید از همین صفحه دکمه Migrate را بزنید.)';
        }

        return $this->respondDbResult($request, $safeKey, $result);
    }

    public function migrateDatabase(Request $request, string $key): RedirectResponse|JsonResponse
    {
        try {
            $safeKey = PluginDatabaseManager::sanitizeKey($key);
        } catch (\InvalidArgumentException) {
            return $this->respondDbResult($request, '', ['ok' => false, 'error' => 'کلید افزونه نامعتبر است.']);
        }

        $plugin = $this->registry->has($safeKey) ? $this->registry->get($safeKey) : null;
        if (! $plugin) {
            return $this->respondDbResult($request, $safeKey, [
                'ok' => false,
                'error' => "دیتابیس آماده است، اما هنوز افزونه‌ای با کلید «{$safeKey}» در app/Plugins/ نصب نشده است. پس از نصب افزونه، Migrate را اجرا کنید.",
            ], 422);
        }

        $resolved = $this->manifests->resolveManifest($plugin);
        $tables = is_array($resolved['tables'] ?? null) ? $resolved['tables'] : [];

        $result = $this->dbManager->runMigrations($safeKey, $plugin, $tables);

        return $this->respondDbResult($request, $safeKey, $result);
    }

    public function resetDatabase(Request $request, string $key): RedirectResponse|JsonResponse
    {
        try {
            $safeKey = PluginDatabaseManager::sanitizeKey($key);
        } catch (\InvalidArgumentException) {
            return $this->respondDbResult($request, '', ['ok' => false, 'error' => 'کلید افزونه نامعتبر است.']);
        }

        $plugin = $this->registry->has($safeKey) ? $this->registry->get($safeKey) : null;
        $resolved = $plugin ? $this->manifests->resolveManifest($plugin) : [];
        $tables = is_array($resolved['tables'] ?? null) ? $resolved['tables'] : [];

        $result = $this->dbManager->resetToShared($safeKey, $tables, $request->boolean('confirm_switch'));

        return $this->respondDbResult($request, $safeKey, $result);
    }

    private function extractSafeFormKey(Request $request): ?string
    {
        $raw = strtolower(trim((string) $request->input('plugin_key', '')));
        if ($raw === '') {
            return null;
        }

        try {
            return PluginDatabaseManager::sanitizeKey($raw);
        } catch (\InvalidArgumentException) {
            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function respondDbResult(Request $request, string $key, array $result, int $errorStatus = 422): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($result, ! empty($result['ok']) ? 200 : $errorStatus);
        }

        $flashType = ! empty($result['ok']) ? 'success' : 'error';
        $message = ! empty($result['ok'])
            ? (string) ($result['message'] ?? 'عملیات با موفقیت انجام شد.')
            : (string) ($result['error'] ?? 'عملیات ناموفق بود.');

        $targetRoute = $request->input('redirect_to') === 'databases'
            ? 'admin.databases.index'
            : 'admin.plugins.index';

        $params = $key !== '' ? ['db' => $key] : [];

        $response = redirect()
            ->route($targetRoute, $params)
            ->with('open_db_plugin', $key)
            ->with($flashType, $message);

        if (empty($result['ok'])) {
            $response->withInput($request->except(['password', '_token']));
        }

        return $response;
    }

    public function saveRoleStartPage(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'scope_key' => ['required', 'string', 'max:80', 'regex:/^(role:[1-9]\d{0,15}|(workspace|platform):[a-z][a-z0-9_.-]{0,63})$/i'],
            'start_route' => ['nullable', 'string', 'max:120', 'regex:/^[a-zA-Z0-9._-]*$/'],
        ], [
            'scope_key.required' => 'لطفاً نقش یا کلید نقش را انتخاب کنید.',
            'scope_key.regex' => 'شناسه نقش نامعتبر است.',
            'start_route.regex' => 'نام مسیر (route) نامعتبر است.',
        ]);

        $scopeKey = strtolower(trim((string) $data['scope_key']));
        $startRoute = trim((string) ($data['start_route'] ?? ''));

        if ($startRoute !== '' && ! Route::has($startRoute)) {
            return redirect()
                ->route('admin.plugins.index')
                ->with('error', "مسیر «{$startRoute}» در سیستم ثبت نشده است.");
        }

        try {
            $this->roleStartPageService()->setRule($scopeKey, $startRoute !== '' ? $startRoute : null);
        } catch (\Throwable $e) {
            return redirect()
                ->route('admin.plugins.index')
                ->with('error', 'خطا در ذخیره صفحه شروع نقش: ' . $e->getMessage());
        }

        $msg = $startRoute !== ''
            ? "صفحه شروع اختصاصی برای «{$scopeKey}» روی «{$startRoute}» ذخیره شد."
            : "صفحه شروع اختصاصی «{$scopeKey}» حذف شد و به حالت خودکار بازگشت.";

        return redirect()->route('admin.plugins.index')->with('success', $msg);
    }

    /**
     * ذخیره صفحه شروع اختصاصی برای نقش‌های فضای کاری جاری توسط مالک یا مدیر نقش‌های همان فضا.
     */
    public function saveWorkspaceRoleStartPage(Request $request): RedirectResponse
    {
        if (! app()->bound(\Sazeh\Core\Tenancy\CurrentContext::class)) {
            abort(403);
        }
        /** @var \Sazeh\Core\Tenancy\CurrentContext $ctx */
        $ctx = app(\Sazeh\Core\Tenancy\CurrentContext::class);
        $ws = $ctx->workspace();
        $isAllowed = $ctx->has()
            && $ctx->panel() === 'workspace'
            && $ws !== null
            && ((method_exists($ctx, 'isWorkspaceOwner') && $ctx->isWorkspaceOwner()) || $ctx->can('roles.manage'));
        if (! $isAllowed) {
            abort(403, 'دسترسی تغییر صفحه شروع نقش‌های این فضای کاری را ندارید.');
        }

        $data = $request->validate([
            'role_id' => ['required', 'integer', 'min:1'],
            'start_route' => ['nullable', 'string', 'max:120', 'regex:/^[a-zA-Z0-9._-]*$/'],
        ]);

        $roleId = (int) $data['role_id'];
        $ownsRole = \Illuminate\Support\Facades\Schema::hasTable('core_roles')
            && \Illuminate\Support\Facades\DB::table('core_roles')
                ->where('id', $roleId)
                ->where('panel', 'workspace')
                ->where('workspace_id', (int) $ws->id)
                ->exists();
        if (! $ownsRole) {
            return back()->with('error', 'نقش انتخاب‌شده متعلق به فضای کاری شما نیست.');
        }

        $startRoute = trim((string) ($data['start_route'] ?? ''));
        if ($startRoute !== '') {
            if (! Route::has($startRoute)) {
                return back()->with('error', 'صفحه شروع انتخاب‌شده معتبر نیست.');
            }
            $wsPages = array_column($this->roleStartPageService()->listAvailablePages('workspace'), 'route');
            if ($wsPages !== [] && ! in_array($startRoute, $wsPages, true)) {
                return back()->with('error', 'فقط صفحات متعلق به پنل فضای کاری قابل انتخاب هستند.');
            }
        }

        try {
            $this->roleStartPageService()->setRule('role:' . $roleId, $startRoute !== '' ? $startRoute : null);
        } catch (\Throwable $e) {
            return back()->with('error', 'خطا در ذخیره صفحه شروع نقش: ' . $e->getMessage());
        }

        return back()->with('success', $startRoute !== ''
            ? 'صفحه شروع اختصاصی این نقش با موفقیت ذخیره شد.'
            : 'صفحه شروع این نقش به حالت پیش‌فرض خودکار بازگشت.');
    }

    private function roleStartPageService(): \Sazeh\Core\Auth\RoleStartPageService
    {
        return app(\Sazeh\Core\Auth\RoleStartPageService::class);
    }

    /**
     * @return array<int, array{scope_key: string, label: string, panel: string}>
     */
    private function loadConfigurableRoles(): array
    {
        $options = [];
        try {
            if (! \Illuminate\Support\Facades\Schema::hasTable('core_roles')) {
                return [];
            }

            $wsNames = [];
            if (\Illuminate\Support\Facades\Schema::hasTable('core_workspaces')) {
                $wsNames = \Illuminate\Support\Facades\DB::table('core_workspaces')
                    ->pluck('name', 'id')
                    ->all();
            }

            $rows = \Illuminate\Support\Facades\DB::table('core_roles')
                ->orderBy('panel')
                ->orderBy('workspace_id')
                ->orderBy('id')
                ->limit(250)
                ->get(['id', 'panel', 'workspace_id', 'key', 'title']);

            $seenTemplates = [];
            foreach ($rows as $r) {
                $panel = (string) ($r->panel ?? 'workspace');
                $key = strtolower(trim((string) ($r->key ?? '')));
                $title = (string) ($r->title ?? $key);
                if ($key !== '') {
                    $tplKey = $panel . ':' . $key;
                    if (! isset($seenTemplates[$tplKey])) {
                        $seenTemplates[$tplKey] = true;
                        $panelLabel = $panel === 'platform' ? 'الگوی پلتفرم' : 'الگوی همه فضاها';
                        $options[] = [
                            'scope_key' => $tplKey,
                            'label' => "[{$panelLabel}] کلید {$key} ({$title})",
                            'panel' => $panel,
                        ];
                    }
                }
            }

            foreach ($rows as $r) {
                $panel = (string) ($r->panel ?? 'workspace');
                $wsId = $r->workspace_id !== null ? (int) $r->workspace_id : 0;
                $wsLabel = $panel === 'platform'
                    ? 'پنل مدیریت کل'
                    : ('فضای کاری: ' . ($wsNames[$wsId] ?? ('#' . $wsId)));
                $options[] = [
                    'scope_key' => 'role:' . (int) $r->id,
                    'label' => "{$wsLabel} — " . (string) ($r->title ?? $r->key) . " ({$r->key})",
                    'panel' => $panel,
                ];
            }
        } catch (\Throwable) {
            return [];
        }

        return $options;
    }
}
