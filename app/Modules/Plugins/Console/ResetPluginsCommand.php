<?php

namespace App\Modules\Plugins\Console;

use App\Modules\Backup\Services\BackupService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Sazeh\Core\Plugins\DomainPluginRegistry;
use Sazeh\Core\Plugins\PluginDatabaseManager;

/**
 * پاک‌سازی کامل و ایمن همه پلاگین‌های دامنه برای ساخت یک پلتفرم خالی آماده استفاده‌های بعدی.
 * تمام داده‌ها و ماژول‌های هسته (کاربران، فضاهای کاری، نقش‌های هسته، پلن‌ها، کیف‌پول، رسانه، Auth و بکاپ) حفظ می‌شوند.
 */
class ResetPluginsCommand extends Command
{
    protected $signature = 'sazeh:plugins:reset
                            {--dry-run : فقط نمایش فهرست موارد قابل حذف بدون هیچ تغییر واقعی}
                            {--force : اجرا بدون پرسش تایید تعاملی}
                            {--drop-shared-tables : حذف جداول پلاگین‌هایی که روی دیتابیس مشترک هسته ساخته شده‌اند (بر اساس manifest)}
                            {--keep-db-files : نگه‌داشتن فایل‌های SQLite داخل database/plugins}
                            {--no-backup : صرف‌نظر از گرفتن بکاپ ایمنی پیش از حذف}';

    protected $description = 'حذف کامل همه پلاگین‌های نصب/پیکربندی‌شده و آماده‌سازی پلتفرم خالی (با حفظ کامل هسته و بکاپ ایمنی)';

    /** @var array<int, string> */
    private const CORE_MODULE_KEYS = [
        'auth', 'api', 'backup', 'contact', 'core', 'customer', 'databases',
        'licensing', 'media', 'notifications', 'panels', 'platform',
        'platform_settings', 'plugins', 'public_customer', 'seo', 'settings',
        'users', 'wallet', 'workspace',
    ];

    /** @var array<int, string> */
    private const CORE_TABLE_PREFIXES = [
        'core_', 'ps_', 'panel_', 'platform_', 'sazeh_',
        'password_reset', 'personal_access', 'failed_jobs', 'job_batches',
    ];

    /** @var array<int, string> */
    private const CORE_EXACT_TABLES = [
        'users', 'jobs', 'cache', 'cache_locks', 'sessions', 'migrations',
    ];

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $dropSharedTables = (bool) $this->option('drop-shared-tables');
        $keepDbFiles = (bool) $this->option('keep-db-files');
        $skipBackup = (bool) $this->option('no-backup');

        $inventory = $this->discoverPluginArtifacts();
        $keys = $inventory['keys'];
        $pluginDirs = $inventory['dirs'];
        $sqliteFiles = $keepDbFiles ? [] : $inventory['sqlite_files'];
        $skillDirs = $inventory['skill_dirs'];
        $testFiles = $inventory['test_files'];
        $sharedTables = $dropSharedTables ? $inventory['shared_tables'] : [];
        $mysqlDbs = $inventory['mysql_dbs'];

        $this->line('=== خلاصه پاک‌سازی پلاگین‌ها برای ساخت پلتفرم خالی ===');
        $this->line('کلیدهای پلاگین شناسایی‌شده (' . count($keys) . '): ' . ($keys !== [] ? implode(', ', $keys) : '—'));
        $this->line('پوشه‌های app/Plugins/* (' . count($pluginDirs) . '): ' . ($pluginDirs !== [] ? implode(', ', array_map('basename', $pluginDirs)) : '—'));
        $this->line('فایل‌های SQLite در database/plugins (' . count($sqliteFiles) . '): ' . ($sqliteFiles !== [] ? implode(', ', array_map('basename', $sqliteFiles)) : ($keepDbFiles ? '(حفظ می‌شود)' : '—')));
        $this->line('اسکیل‌های .agent/skills/sazeh-plugin-* (' . count($skillDirs) . '): ' . ($skillDirs !== [] ? implode(', ', array_map('basename', $skillDirs)) : '—'));
        $this->line('تست‌های tests/Feature/*PluginTest.php (' . count($testFiles) . '): ' . ($testFiles !== [] ? implode(', ', array_map('basename', $testFiles)) : '—'));
        if ($dropSharedTables) {
            $this->line('جداول مشترک قابل حذف از دیتابیس هسته (' . count($sharedTables) . '): ' . ($sharedTables !== [] ? implode(', ', $sharedTables) : '—'));
        }
        if ($mysqlDbs !== []) {
            $this->warn('دیتابیس‌های MySQL/MariaDB اختصاصی شناسایی‌شده (به‌صورت خودکار حذف نمی‌شوند):');
            foreach ($mysqlDbs as $mKey => $mDb) {
                $this->warn("  - [{$mKey}] → DROP DATABASE IF EXISTS `{$mDb}`;");
            }
        }

        if ($dryRun) {
            $this->info('[DRY-RUN] هیچ فایل یا رکوردی تغییر نکرد.');

            return self::SUCCESS;
        }

        $hasAnything = $keys !== [] || $pluginDirs !== [] || $sqliteFiles !== [] || $skillDirs !== [] || $testFiles !== [] || $sharedTables !== [];
        if (! $hasAnything && ! $this->hasAnyPluginSettings()) {
            $this->info('پلتفرم همین الان کاملاً خالی از پلاگین است.');

            return self::SUCCESS;
        }

        if (! $this->option('force')) {
            $confirmed = $this->confirm(
                'آیا مطمئن هستید که همه پلاگین‌ها، تنظیمات اتصال، منوها و مجوزهای آن‌ها حذف شوند؟ (اطلاعات هسته حفظ می‌شود)',
                false
            );
            if (! $confirmed) {
                $this->warn('عملیات لغو شد.');

                return self::SUCCESS;
            }
        }

        // ۱) بکاپ ایمنی خودکار پیش از پاک‌سازی
        if (! $skipBackup && class_exists(BackupService::class) && app()->bound(BackupService::class)) {
            try {
                /** @var BackupService $backup */
                $backup = app(BackupService::class);
                $fmt = class_exists(\ZipArchive::class) ? 'zip' : 'sql';
                $res = $backup->createFullBackup($fmt, false, true, null, false, true);
                $this->info('[BACKUP] نسخه پشتیبان ایمنی ذخیره شد: ' . ($res['filename'] ?? ($res['path'] ?? 'ok')));
            } catch (\Throwable $e) {
                $this->warn('[WARN] بکاپ ایمنی خودکار ناموفق بود: ' . $e->getMessage());
                if (! $this->option('force') && ! $this->confirm('بدون بکاپ ایمنی ادامه داده شود؟', false)) {
                    $this->warn('عملیات لغو شد.');

                    return self::FAILURE;
                }
            }
        }

        // ۲) قطع اتصال PDO دیتابیس‌های اختصاصی (برای آزادسازی قفل فایل SQLite در ویندوز)
        foreach ($keys as $key) {
            $conn = 'plugin_' . $key;
            try {
                DB::disconnect($conn);
                DB::purge($conn);
            } catch (\Throwable) {
            }
        }

        // ۳) پاک‌سازی رکوردهای پلاگین در دیتابیس هسته
        $dbStats = $this->purgeCoreDatabaseRows($keys);
        foreach ($dbStats as $tbl => $cnt) {
            if ($cnt > 0) {
                $this->line("  [DB] {$tbl}: {$cnt} رکورد پاک/به‌روزرسانی شد.");
            }
        }

        // ۴) حذف جداول مشترک پلاگین‌ها در صورت درخواست --drop-shared-tables
        if ($dropSharedTables && $sharedTables !== []) {
            foreach ($sharedTables as $tbl) {
                try {
                    if (Schema::hasTable($tbl)) {
                        Schema::dropIfExists($tbl);
                        $this->line("  [DROP] جدول {$tbl} حذف شد.");
                    }
                } catch (\Throwable $e) {
                    $this->warn("  [WARN] حذف جدول {$tbl} ناموفق بود: " . $e->getMessage());
                }
            }
        }

        // ۵) حذف فایل‌های پلاگین، SQLite، اسکیل‌ها و تست‌ها
        foreach ($pluginDirs as $dir) {
            if (@File::deleteDirectory($dir)) {
                $this->line('  [DEL] ' . str_replace(base_path() . DIRECTORY_SEPARATOR, '', $dir));
            } else {
                $this->warn('  [WARN] امکان حذف کامل پوشه نبود (احتمال قفل فایل در ویندوز): ' . $dir);
            }
        }

        foreach ($sqliteFiles as $sf) {
            foreach ([$sf, $sf . '-wal', $sf . '-shm', $sf . '-journal'] as $candidate) {
                if (is_file($candidate)) {
                    if (@unlink($candidate)) {
                        $this->line('  [DEL] ' . str_replace(base_path() . DIRECTORY_SEPARATOR, '', $candidate));
                    } else {
                        $this->warn('  [WARN] فایل SQLite قفل است و دستی حذف شود: ' . $candidate);
                    }
                }
            }
        }

        foreach ($skillDirs as $sd) {
            if (@File::deleteDirectory($sd)) {
                $this->line('  [DEL] ' . str_replace(base_path() . DIRECTORY_SEPARATOR, '', $sd));
            }
        }

        foreach ($testFiles as $tf) {
            if (is_file($tf) && @unlink($tf)) {
                $this->line('  [DEL] ' . str_replace(base_path() . DIRECTORY_SEPARATOR, '', $tf));
            }
        }

        // اطمینان از باقی‌ماندن پوشه خالی app/Plugins
        File::ensureDirectoryExists(base_path('app/Plugins'));

        // ۶) پاک‌سازی کش‌های لاراول
        try {
            Cache::flush();
        } catch (\Throwable) {
        }
        foreach (['view:clear', 'route:clear', 'config:clear'] as $artCmd) {
            try {
                $this->callSilent($artCmd);
            } catch (\Throwable) {
            }
        }

        $this->newLine();
        $this->info('پلتفرم با موفقیت از همه پلاگین‌ها پاک‌سازی شد و آماده استفاده به‌عنوان نسخه پایه خالی است.');
        if ($mysqlDbs !== []) {
            $this->warn('در صورت نیاز، دیتابیس‌های MySQL/MariaDB بالا را دستی در phpMyAdmin یا MySQL حذف کنید.');
        }

        return self::SUCCESS;
    }

    /**
     * @return array{
     *   keys: array<int, string>,
     *   dirs: array<int, string>,
     *   sqlite_files: array<int, string>,
     *   skill_dirs: array<int, string>,
     *   test_files: array<int, string>,
     *   shared_tables: array<int, string>,
     *   mysql_dbs: array<string, string>
     * }
     */
    private function discoverPluginArtifacts(): array
    {
        $keySet = [];
        $sharedTableSet = [];
        $mysqlDbs = [];

        $addKey = function (?string $raw) use (&$keySet): void {
            $k = strtolower(trim((string) $raw));
            if ($k === '' || ! preg_match('/^[a-z][a-z0-9_]{0,63}$/', $k)) {
                return;
            }
            if (in_array($k, self::CORE_MODULE_KEYS, true)) {
                return;
            }
            $keySet[$k] = true;
        };

        // 1) app/Plugins/*
        $dirs = [];
        $pluginsRoot = base_path('app/Plugins');
        if (is_dir($pluginsRoot)) {
            foreach (@scandir($pluginsRoot) ?: [] as $entry) {
                if ($entry === '.' || $entry === '..') {
                    continue;
                }
                $full = $pluginsRoot . DIRECTORY_SEPARATOR . $entry;
                if (! is_dir($full)) {
                    continue;
                }
                $dirs[] = $full;
                $snake = strtolower((string) preg_replace('/(?<!^)[A-Z]/', '_$0', $entry));
                $addKey($snake);
                $pluginFile = $full . DIRECTORY_SEPARATOR . $entry . 'Plugin.php';
                if (is_file($pluginFile)) {
                    $src = (string) @file_get_contents($pluginFile);
                    if (preg_match("/function\s+key\s*\([^)]*\)[^{]*\{[^}]*return\s+['\"]([a-z0-9_]+)['\"]/s", $src, $km)) {
                        $addKey($km[1]);
                    }
                }
            }
        }

        // 2) DomainPluginRegistry
        if (class_exists(DomainPluginRegistry::class) && app()->bound(DomainPluginRegistry::class)) {
            try {
                foreach (app(DomainPluginRegistry::class)->all() as $rk => $plug) {
                    $addKey((string) $rk);
                    if (is_object($plug) && method_exists($plug, 'manifest')) {
                        $m = (array) $plug->manifest();
                        foreach ((array) ($m['tables'] ?? []) as $tbl) {
                            $this->collectSafeSharedTable((string) $tbl, $sharedTableSet);
                        }
                    }
                }
            } catch (\Throwable) {
            }
        }

        // 3) core_plugin_manifests
        try {
            if (Schema::hasTable('core_plugin_manifests')) {
                $cols = ['plugin_key'];
                if (Schema::hasColumn('core_plugin_manifests', 'manifest')) {
                    $cols[] = 'manifest';
                }
                foreach (DB::table('core_plugin_manifests')->get($cols) as $row) {
                    $addKey((string) ($row->plugin_key ?? ''));
                    if (isset($row->manifest) && is_string($row->manifest)) {
                        $dec = json_decode($row->manifest, true);
                        if (is_array($dec) && ! empty($dec['tables']) && is_array($dec['tables'])) {
                            foreach ($dec['tables'] as $tbl) {
                                $this->collectSafeSharedTable((string) $tbl, $sharedTableSet);
                            }
                        }
                    }
                }
            }
        } catch (\Throwable) {
        }

        // 4) platform_settings (plugin_databases + plugin_<key>)
        try {
            if (Schema::hasTable('platform_settings')) {
                $dbRows = DB::table('platform_settings')
                    ->where('group_name', 'plugin_databases')
                    ->pluck('setting_key')
                    ->all();
                foreach ($dbRows as $dk) {
                    $addKey((string) $dk);
                }

                $groups = DB::table('platform_settings')
                    ->where('group_name', 'like', 'plugin\_%')
                    ->distinct()
                    ->pluck('group_name')
                    ->all();
                foreach ($groups as $g) {
                    $gs = (string) $g;
                    if ($gs === 'plugin_databases') {
                        continue;
                    }
                    $addKey(substr($gs, 7));
                }
            }
        } catch (\Throwable) {
        }

        // Check MySQL/MariaDB dedicated configs (without exposing passwords)
        if (class_exists(PluginDatabaseManager::class) && app()->bound(PluginDatabaseManager::class)) {
            try {
                /** @var PluginDatabaseManager $mgr */
                $mgr = app(PluginDatabaseManager::class);
                foreach (array_keys($keySet) as $k) {
                    $pub = $mgr->getPublicConfig($k);
                    $drv = strtolower((string) ($pub['driver'] ?? ''));
                    $dbName = trim((string) ($pub['database'] ?? ''));
                    if (in_array($drv, ['mysql', 'mariadb'], true) && $dbName !== '' && preg_match('/^[a-zA-Z0-9_$-]{1,64}$/', $dbName)) {
                        $mysqlDbs[$k] = $dbName;
                    }
                }
            } catch (\Throwable) {
            }
        }

        // 5) database/plugins/*.sqlite
        $sqliteFiles = [];
        $dbPlugDir = database_path('plugins');
        if (is_dir($dbPlugDir)) {
            foreach (@glob($dbPlugDir . DIRECTORY_SEPARATOR . '*.sqlite') ?: [] as $sf) {
                if (is_file($sf)) {
                    $sqliteFiles[] = $sf;
                    $addKey(pathinfo($sf, PATHINFO_FILENAME));
                }
            }
        }

        // 6) .agent/skills/sazeh-plugin-* (NEVER touch sazeh-pilot-core!)
        $skillDirs = [];
        $skillsRoot = base_path('.agent/skills');
        if (is_dir($skillsRoot)) {
            foreach (@glob($skillsRoot . DIRECTORY_SEPARATOR . 'sazeh-plugin-*') ?: [] as $sd) {
                if (is_dir($sd) && basename($sd) !== 'sazeh-pilot-core') {
                    $skillDirs[] = $sd;
                }
            }
        }

        // 7) tests/Feature/*PluginTest.php (NEVER touch SazehPilotCoreTest.php!)
        $testFiles = [];
        $testsRoot = base_path('tests/Feature');
        if (is_dir($testsRoot)) {
            foreach (@glob($testsRoot . DIRECTORY_SEPARATOR . '*PluginTest.php') ?: [] as $tf) {
                if (is_file($tf) && basename($tf) !== 'SazehPilotCoreTest.php') {
                    $testFiles[] = $tf;
                }
            }
        }

        $keys = array_keys($keySet);
        sort($keys);
        $sharedTables = array_keys($sharedTableSet);
        sort($sharedTables);

        return [
            'keys' => $keys,
            'dirs' => $dirs,
            'sqlite_files' => $sqliteFiles,
            'skill_dirs' => $skillDirs,
            'test_files' => $testFiles,
            'shared_tables' => $sharedTables,
            'mysql_dbs' => $mysqlDbs,
        ];
    }

    /**
     * @param array<string, bool> $bucket
     */
    private function collectSafeSharedTable(string $table, array &$bucket): void
    {
        $t = trim($table);
        if ($t === '' || ! preg_match('/^[a-zA-Z][a-zA-Z0-9_]{1,63}$/', $t)) {
            return;
        }
        $lower = strtolower($t);
        if (in_array($lower, self::CORE_EXACT_TABLES, true)) {
            return;
        }
        foreach (self::CORE_TABLE_PREFIXES as $pref) {
            if (str_starts_with($lower, $pref)) {
                return;
            }
        }
        try {
            if (Schema::hasTable($t)) {
                $bucket[$t] = true;
            }
        } catch (\Throwable) {
        }
    }

    private function hasAnyPluginSettings(): bool
    {
        try {
            if (Schema::hasTable('core_plugin_manifests') && DB::table('core_plugin_manifests')->exists()) {
                return true;
            }
            if (Schema::hasTable('platform_settings')
                && DB::table('platform_settings')
                    ->where(static function ($q): void {
                        $q->where('group_name', 'plugin_databases')
                            ->orWhere('group_name', 'like', 'plugin\_%');
                    })
                    ->exists()) {
                return true;
            }
        } catch (\Throwable) {
        }

        return false;
    }

    /**
     * @param array<int, string> $keys
     * @return array<string, int>
     */
    private function purgeCoreDatabaseRows(array $keys): array
    {
        $stats = [];

        if (Schema::hasTable('core_plugin_manifests')) {
            $stats['core_plugin_manifests'] = DB::table('core_plugin_manifests')->delete();
        }

        if (Schema::hasTable('platform_settings')) {
            $n = DB::table('platform_settings')
                ->where(static function ($q) use ($keys): void {
                    $q->where('group_name', 'plugin_databases');
                    foreach ($keys as $k) {
                        $q->orWhere('group_name', 'plugin_' . $k);
                    }
                })
                ->delete();

            // بازگرداندن صفحه اصلی ریشه (/) به حالت پیش‌فرض در صورت اتصال به پلاگین حذف‌شده
            $homeUpdated = DB::table('platform_settings')
                ->where('group_name', 'operating_mode')
                ->where('setting_key', 'home_provider')
                ->where(static function ($q) use ($keys): void {
                    $q->where('setting_value', 'like', 'plugin:%');
                    if ($keys !== []) {
                        $q->orWhereIn('setting_value', $keys);
                    }
                })
                ->update(['setting_value' => 'core_landing']);

            // حذف قواعد صفحه شروع نقش که به route پلاگین حذف‌شده اشاره دارند
            $rspDeleted = 0;
            if ($keys !== []) {
                $rspRows = DB::table('platform_settings')
                    ->where('group_name', 'role_start_pages')
                    ->get(['id', 'setting_value']);
                $badIds = [];
                foreach ($rspRows as $r) {
                    $val = strtolower(trim((string) ($r->setting_value ?? '')));
                    foreach ($keys as $k) {
                        if (str_starts_with($val, $k . '.') || str_starts_with($val, 'admin.' . $k . '.')) {
                            $badIds[] = $r->id;
                            break;
                        }
                    }
                }
                if ($badIds !== []) {
                    $rspDeleted = DB::table('platform_settings')->whereIn('id', $badIds)->delete();
                }
            }

            $stats['platform_settings'] = $n + $homeUpdated + $rspDeleted;
        }

        if ($keys === []) {
            return $stats;
        }

        if (Schema::hasTable('core_menu_items')) {
            $hasModule = Schema::hasColumn('core_menu_items', 'module');
            $hasKey = Schema::hasColumn('core_menu_items', 'key');
            $stats['core_menu_items'] = DB::table('core_menu_items')
                ->where(static function ($q) use ($keys, $hasModule, $hasKey): void {
                    $applied = false;
                    if ($hasModule) {
                        $q->whereIn('module', $keys);
                        $applied = true;
                    }
                    if ($hasKey) {
                        foreach ($keys as $k) {
                            $method = $applied ? 'orWhere' : 'where';
                            $q->{$method}('key', 'w.' . $k);
                            $applied = true;
                            $q->orWhere('key', 'like', 'w.' . $k . '.%');
                            $q->orWhere('key', 'p.' . $k);
                            $q->orWhere('key', 'like', 'p.' . $k . '.%');
                        }
                    }
                })
                ->delete();
        }

        if (Schema::hasTable('core_permissions')) {
            $permCol = Schema::hasColumn('core_permissions', 'key') ? 'key' : (Schema::hasColumn('core_permissions', 'name') ? 'name' : null);
            if ($permCol !== null) {
                $permIds = DB::table('core_permissions')
                    ->where(static function ($q) use ($keys, $permCol): void {
                        foreach ($keys as $idx => $k) {
                            $method = $idx === 0 ? 'where' : 'orWhere';
                            $q->{$method}($permCol, 'like', $k . '.%');
                        }
                    })
                    ->pluck('id')
                    ->all();

                if ($permIds !== []) {
                    if (Schema::hasTable('core_role_permission') && Schema::hasColumn('core_role_permission', 'permission_id')) {
                        $stats['core_role_permission'] = DB::table('core_role_permission')
                            ->whereIn('permission_id', $permIds)
                            ->delete();
                    }
                    $stats['core_permissions'] = DB::table('core_permissions')
                        ->whereIn('id', $permIds)
                        ->delete();
                }
            }
        }

        foreach (['core_plan_features', 'core_workspace_features'] as $featTable) {
            if (Schema::hasTable($featTable) && Schema::hasColumn($featTable, 'feature')) {
                $stats[$featTable] = DB::table($featTable)
                    ->where(static function ($q) use ($keys): void {
                        foreach ($keys as $idx => $k) {
                            $method = $idx === 0 ? 'where' : 'orWhere';
                            $q->{$method}('feature', 'plugin.' . $k);
                            $q->orWhere('feature', 'like', str_replace('_', '\\_', $k) . '\\_%');
                        }
                    })
                    ->delete();
            }
        }

        if (Schema::hasTable('ps_plans') && Schema::hasColumn('ps_plans', 'modules')) {
            $updatedPlans = 0;
            $keyFlip = array_flip($keys);
            foreach (DB::table('ps_plans')->get(['id', 'modules']) as $plan) {
                $raw = $plan->modules;
                if (! is_string($raw) || trim($raw) === '') {
                    continue;
                }
                $arr = json_decode($raw, true);
                if (! is_array($arr)) {
                    continue;
                }
                $filtered = array_values(array_filter($arr, static function ($item) use ($keyFlip): bool {
                    $s = strtolower(trim((string) $item));

                    return ! isset($keyFlip[$s]);
                }));
                if (count($filtered) !== count($arr)) {
                    DB::table('ps_plans')
                        ->where('id', $plan->id)
                        ->update(['modules' => json_encode($filtered, JSON_UNESCAPED_UNICODE)]);
                    $updatedPlans++;
                }
            }
            $stats['ps_plans'] = $updatedPlans;
        }

        return $stats;
    }
}
