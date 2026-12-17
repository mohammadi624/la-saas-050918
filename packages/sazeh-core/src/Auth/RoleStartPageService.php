<?php

namespace Sazeh\Core\Auth;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Sazeh\Core\Modules\ModuleRegistry;
use Sazeh\Core\Tenancy\CurrentContext;

/**
 * مدیریت «صفحه شروع اختصاصی هر نقش» پس از ورود (بدون نیاز به مایگریشن جدید).
 *
 * قواعد در جدول هسته‌ای platform_settings با group_name = 'role_start_pages' ذخیره می‌شوند:
 *  - role:<id>        → اولویت اول: یک نقش مشخص در یک فضای کاری یا پنل مدیریت
 *  - workspace:<key>  → اولویت دوم: الگوی پیش‌فرض برای همه نقش‌های فضای کاری با این کلید
 *  - platform:<key>   → اولویت دوم: الگوی پیش‌فرض برای نقش‌های پنل پلتفرم با این کلید
 */
class RoleStartPageService
{
    public const SETTINGS_GROUP = 'role_start_pages';

    private const CACHE_KEY = 'sazeh:role_start_pages:v1';

    private const CACHE_TTL_SECONDS = 300;

    /**
     * @return array<string, string>  map of scopeKey => routeName
     */
    public function allRules(): array
    {
        $useCache = ! app()->runningUnitTests();
        if ($useCache) {
            try {
                $cached = Cache::get(self::CACHE_KEY);
                if (is_array($cached)) {
                    return $cached;
                }
            } catch (\Throwable) {
            }
        }

        try {
            $conn = $this->defaultConnection();
            if (! Schema::connection($conn)->hasTable('platform_settings')) {
                return [];
            }

            $rows = DB::connection($conn)
                ->table('platform_settings')
                ->where('scope', 'platform')
                ->whereNull('scope_id')
                ->where('group_name', self::SETTINGS_GROUP)
                ->orderBy('setting_key')
                ->get(['setting_key', 'setting_value']);

            $rules = [];
            foreach ($rows as $row) {
                $k = trim((string) ($row->setting_key ?? ''));
                $v = trim((string) ($row->setting_value ?? ''));
                if ($k !== '' && $v !== '' && $this->isValidScopeKey($k) && $this->isValidRouteName($v)) {
                    $rules[$k] = $v;
                }
            }

            if ($useCache) {
                try {
                    Cache::put(self::CACHE_KEY, $rules, self::CACHE_TTL_SECONDS);
                } catch (\Throwable) {
                }
            }

            return $rules;
        } catch (\Throwable) {
            return [];
        }
    }

    private function forgetRulesCache(): void
    {
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (\Throwable) {
        }
    }

    public function getRule(string $scopeKey): ?string
    {
        $normalized = $this->normalizeScopeKey($scopeKey);
        if (! $this->isValidScopeKey($normalized)) {
            return null;
        }

        $rules = $this->allRules();

        return $rules[$normalized] ?? null;
    }

    /**
     * ذخیره یا حذف (در صورت خالی بودن $routeName) صفحه شروع یک نقش یا کلید نقش.
     */
    public function setRule(string $scopeKey, ?string $routeName): void
    {
        $normalized = $this->normalizeScopeKey($scopeKey);
        if (! $this->isValidScopeKey($normalized)) {
            throw new \InvalidArgumentException('شناسه نقش نامعتبر است (قالب مجاز: role:<id> یا workspace:<key> یا platform:<key>).');
        }

        $conn = $this->defaultConnection();
        if (! Schema::connection($conn)->hasTable('platform_settings')) {
            throw new \RuntimeException('جدول platform_settings در دیتابیس هسته یافت نشد.');
        }

        $cleanRoute = $routeName !== null ? trim($routeName) : '';
        $query = DB::connection($conn)
            ->table('platform_settings')
            ->where('scope', 'platform')
            ->whereNull('scope_id')
            ->where('group_name', self::SETTINGS_GROUP)
            ->where('setting_key', $normalized);

        if ($cleanRoute === '') {
            $query->delete();
            $this->forgetRulesCache();

            return;
        }

        if (! $this->isValidRouteName($cleanRoute)) {
            throw new \InvalidArgumentException('نام مسیر (route) صفحه شروع نامعتبر است.');
        }

        $now = now();
        $exists = (clone $query)->exists();
        if ($exists) {
            $update = [
                'setting_value' => $cleanRoute,
                'setting_type' => 'string',
                'is_encrypted' => 0,
                'description' => "صفحه شروع اختصاصی پس از ورود برای {$normalized}",
            ];
            if (Schema::connection($conn)->hasColumn('platform_settings', 'updated_at')) {
                $update['updated_at'] = $now;
            }
            $query->update($update);
        } else {
            $insert = [
                'scope' => 'platform',
                'scope_id' => null,
                'group_name' => self::SETTINGS_GROUP,
                'setting_key' => $normalized,
                'setting_value' => $cleanRoute,
                'setting_type' => 'string',
                'is_encrypted' => 0,
                'description' => "صفحه شروع اختصاصی پس از ورود برای {$normalized}",
            ];
            if (Schema::connection($conn)->hasColumn('platform_settings', 'created_at')) {
                $insert['created_at'] = $now;
            }
            if (Schema::connection($conn)->hasColumn('platform_settings', 'updated_at')) {
                $insert['updated_at'] = $now;
            }
            DB::connection($conn)->table('platform_settings')->insert($insert);
        }

        $this->forgetRulesCache();
    }

    /**
     * تعیین نام مسیر (route) بر اساس اولویت:
     * 1) نقش دقیق (role:<id>)
     * 2) الگوی کلید نقش در همان پنل (workspace:<key> یا platform:<key>)
     */
    public function getRouteForRole(?object $role, string $panel): ?string
    {
        if ($role === null) {
            return null;
        }

        $panelClean = strtolower(trim($panel));
        if (! in_array($panelClean, ['workspace', 'platform'], true)) {
            return null;
        }

        $rules = $this->allRules();
        $roleId = isset($role->id) ? (int) $role->id : 0;
        if ($roleId > 0 && isset($rules['role:' . $roleId])) {
            return $rules['role:' . $roleId];
        }

        $roleKey = isset($role->key) ? strtolower(trim((string) $role->key)) : '';
        if ($roleKey !== '' && isset($rules[$panelClean . ':' . $roleKey])) {
            return $rules[$panelClean . ':' . $roleKey];
        }

        return null;
    }

    /**
     * اگر url.intended وجود نداشته باشد و برای نقش فعال یک صفحه شروع مجاز و معتبر تعریف شده باشد،
     * URL کامل آن را برمی‌گرداند؛ در غیر این صورت null تا StartPage هسته تصمیم بگیرد.
     */
    public function resolveUrlForContext(CurrentContext $ctx, ?string $intended = null): ?string
    {
        if (is_string($intended) && trim($intended) !== '') {
            return null;
        }

        try {
            if (! $ctx->has()) {
                return null;
            }

            $panel = (string) $ctx->panel();
            $role = $ctx->role();
            $routeName = $this->getRouteForRole($role, $panel);
            if ($routeName === null || ! Route::has($routeName)) {
                return null;
            }

            if (! $this->isParameterlessGetRoute($routeName)) {
                return null;
            }

            if (class_exists(ModuleRegistry::class) && app()->bound(ModuleRegistry::class)) {
                /** @var ModuleRegistry $registry */
                $registry = app(ModuleRegistry::class);
                $page = $registry->page($routeName);
                if (is_array($page)) {
                    $pagePanel = (string) ($page['panel'] ?? '');
                    if ($pagePanel !== '' && $pagePanel !== $panel) {
                        return null;
                    }
                    $perm = $page['permission'] ?? null;
                    if (is_string($perm) && trim($perm) !== '') {
                        $grantsAll = (bool) ($role->grants_all ?? false);
                        $isWsOwner = ($panel === 'workspace') && method_exists($ctx, 'isWorkspaceOwner') && $ctx->isWorkspaceOwner();
                        if (! $grantsAll && ! $isWsOwner && ! $ctx->can($perm)) {
                            return null;
                        }
                    }
                }
            }

            return route($routeName);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * فهرست صفحات قابل انتخاب برای صفحه شروع (بدون پارامتر اجباری در URL).
     *
     * @return array<int, array{route: string, title: string, panel: string, module: string, permission: ?string}>
     */
    public function listAvailablePages(?string $panelFilter = null): array
    {
        $items = [];
        try {
            if (! class_exists(ModuleRegistry::class) || ! app()->bound(ModuleRegistry::class)) {
                return [];
            }

            /** @var ModuleRegistry $registry */
            $registry = app(ModuleRegistry::class);
            $modules = method_exists($registry, 'all') ? $registry->all() : [];
            $seen = [];

            foreach ($modules as $module) {
                if (! is_object($module) || ! method_exists($module, 'pages')) {
                    continue;
                }
                $modTitle = method_exists($module, 'title') ? (string) $module->title() : '';
                foreach ((array) $module->pages() as $page) {
                    if (! is_array($page)) {
                        continue;
                    }
                    $routeName = trim((string) ($page['route'] ?? ''));
                    $panel = trim((string) ($page['panel'] ?? 'workspace'));
                    if ($routeName === '' || isset($seen[$routeName])) {
                        continue;
                    }
                    if ($panelFilter !== null && $panel !== $panelFilter) {
                        continue;
                    }
                    if (! Route::has($routeName) || ! $this->isParameterlessGetRoute($routeName)) {
                        continue;
                    }
                    $seen[$routeName] = true;
                    $items[] = [
                        'route' => $routeName,
                        'title' => (string) ($page['title'] ?? $routeName),
                        'panel' => $panel,
                        'module' => $modTitle,
                        'permission' => isset($page['permission']) && $page['permission'] !== '' ? (string) $page['permission'] : null,
                    ];
                }
            }

            usort($items, static function (array $a, array $b): int {
                return ($a['panel'] <=> $b['panel']) ?: strcmp($a['title'], $b['title']);
            });
        } catch (\Throwable) {
            return [];
        }

        return $items;
    }

    public function isValidScopeKey(string $scopeKey): bool
    {
        return (bool) preg_match('/^(role:[1-9]\d{0,15}|(workspace|platform):[a-z][a-z0-9_.-]{0,63})$/', $scopeKey);
    }

    public function normalizeScopeKey(string $scopeKey): string
    {
        return strtolower(trim($scopeKey));
    }

    public function isValidRouteName(string $routeName): bool
    {
        return (bool) preg_match('/^[a-zA-Z0-9._-]{2,120}$/', $routeName);
    }

    private function isParameterlessGetRoute(string $routeName): bool
    {
        $route = Route::getRoutes()->getByName($routeName);
        if ($route === null) {
            return false;
        }
        $methods = $route->methods();
        if (! in_array('GET', $methods, true)) {
            return false;
        }
        $uri = (string) $route->uri();
        if (preg_match('/\{[^}?]+\}/', $uri)) {
            return false;
        }

        return true;
    }

    private function defaultConnection(): string
    {
        return (string) config('database.default', 'mysql');
    }
}
