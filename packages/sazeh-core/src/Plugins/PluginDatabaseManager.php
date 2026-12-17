<?php

namespace Sazeh\Core\Plugins;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PDO;
use Throwable;

/**
 * مدیریت متمرکز دیتابیس اختصاصی افزونه‌های دامنه (MySQL/MariaDB و SQLite).
 *
 * - ذخیره امن و رمزنگاری‌شده تنظیمات در platform_settings (group_name = 'plugin_databases')
 * - ثبت پویای اتصال plugin_<key> در زمان بوت بدون نیاز به ویرایش دستی config/database.php
 * - تست اتصال، ساخت دیتابیس جدید (SQLite و MySQL/MariaDB در صورت داشتن مجوز) و اجرای Migrate اختصاصی
 * - هشدار و محافظت در برابر تغییر دیتابیس روی افزونه‌های دارای داده
 */
class PluginDatabaseManager
{
    public const SETTINGS_GROUP = 'plugin_databases';

    private const CACHE_KEY_ROWS = 'sazeh:plugin_db_rows:v1';

    private const CACHE_TTL_SECONDS = 300;

    /** @var array<int, string> */
    private const ALLOWED_DRIVERS = ['mysql', 'mariadb', 'sqlite'];

    /** @var array<int, string> */
    private const ALLOWED_CHARSETS = ['utf8mb4', 'utf8'];

    /** @var array<int, string> */
    private const ALLOWED_COLLATIONS = [
        'utf8mb4_unicode_ci',
        'utf8mb4_persian_ci',
        'utf8mb4_general_ci',
        'utf8mb4_0900_ai_ci',
        'utf8_unicode_ci',
        'utf8_persian_ci',
    ];

    /** @var array<string, bool> */
    private array $registeredKeys = [];

    private bool $bootLoaded = false;

    public static function sanitizeKey(string $pluginKey): string
    {
        $clean = strtolower(trim($pluginKey));
        if (! preg_match('/^[a-z][a-z0-9_]{0,63}$/', $clean)) {
            throw new \InvalidArgumentException('کلید افزونه نامعتبر است.');
        }

        return $clean;
    }

    public static function connectionName(string $pluginKey): string
    {
        return 'plugin_' . self::sanitizeKey($pluginKey);
    }

    public function defaultSqliteRelativePath(string $pluginKey): string
    {
        return 'database/plugins/' . self::sanitizeKey($pluginKey) . '.sqlite';
    }

    public function isDedicated(string $pluginKey): bool
    {
        try {
            $key = self::sanitizeKey($pluginKey);
        } catch (\InvalidArgumentException) {
            return false;
        }

        if (! $this->bootLoaded) {
            $this->registerAllConnections();
        }

        $connName = 'plugin_' . $key;

        return ! empty($this->registeredKeys[$key]) && is_array(config("database.connections.{$connName}"));
    }

    public function activeConnectionName(string $pluginKey): ?string
    {
        if (! $this->isDedicated($pluginKey)) {
            return null;
        }

        return self::connectionName($pluginKey);
    }

    /**
     * ثبت خودکار تمام اتصالات اختصاصی ذخیره‌شده هنگام بوت برنامه.
     */
    public function registerAllConnections(bool $forceReload = false): void
    {
        if ($this->bootLoaded && ! $forceReload) {
            return;
        }

        $this->bootLoaded = true;

        try {
            $useCache = ! $forceReload && ! app()->runningUnitTests();
            $rows = null;

            if ($useCache) {
                try {
                    $cached = Cache::get(self::CACHE_KEY_ROWS);
                    if (is_array($cached)) {
                        $rows = $cached;
                    }
                } catch (Throwable) {
                }
            }

            if ($rows === null) {
                $defaultConn = (string) config('database.default', 'mysql');
                if (! Schema::connection($defaultConn)->hasTable('platform_settings')) {
                    return;
                }

                $rows = DB::connection($defaultConn)
                    ->table('platform_settings')
                    ->where('scope', 'platform')
                    ->whereNull('scope_id')
                    ->where('group_name', self::SETTINGS_GROUP)
                    ->get(['setting_key', 'setting_value', 'is_encrypted'])
                    ->map(static fn ($r): array => [
                        'setting_key' => (string) ($r->setting_key ?? ''),
                        'setting_value' => $r->setting_value ?? null,
                        'is_encrypted' => (bool) ($r->is_encrypted ?? false),
                    ])
                    ->all();

                if (! app()->runningUnitTests()) {
                    try {
                        Cache::put(self::CACHE_KEY_ROWS, $rows, self::CACHE_TTL_SECONDS);
                    } catch (Throwable) {
                    }
                }
            }

            foreach ($rows as $row) {
                $key = (string) (is_array($row) ? ($row['setting_key'] ?? '') : ($row->setting_key ?? ''));
                if (! preg_match('/^[a-z][a-z0-9_]{0,63}$/', $key)) {
                    continue;
                }

                $rawVal = is_array($row) ? ($row['setting_value'] ?? null) : ($row->setting_value ?? null);
                $isEnc = (bool) (is_array($row) ? ($row['is_encrypted'] ?? false) : ($row->is_encrypted ?? false));
                $cfg = $this->decodeStoredPayload($rawVal, $isEnc);
                if (! is_array($cfg)) {
                    continue;
                }

                if (($cfg['mode'] ?? 'shared') === 'dedicated') {
                    $this->applyRuntimeConnection($key, $cfg);
                } else {
                    $this->removeRuntimeConnection($key);
                }
            }
        } catch (Throwable) {
            // در زمان نصب اولیه یا پیش از اجرای مایگریشن هسته، خطای خاموش ایمن است
        }
    }

    /**
     * بازگرداندن تنظیمات امن برای نمایش در رابط کاربری (هرگز رمز عبور برگردانده نمی‌شود).
     *
     * @return array<string, mixed>
     */
    public function getPublicConfig(string $pluginKey): array
    {
        $key = self::sanitizeKey($pluginKey);
        $raw = $this->loadStoredConfig($key);
        $connName = self::connectionName($key);
        $defaultDriver = (string) config('database.default', 'mysql');
        $coreConn = (array) config("database.connections.{$defaultDriver}", []);

        $mode = ($raw['mode'] ?? 'shared') === 'dedicated' ? 'dedicated' : 'shared';
        $driver = in_array((string) ($raw['driver'] ?? ''), self::ALLOWED_DRIVERS, true)
            ? (string) $raw['driver']
            : (in_array($defaultDriver, self::ALLOWED_DRIVERS, true) ? $defaultDriver : 'mysql');

        $sqliteRel = (string) ($raw['sqlite_path'] ?? $this->defaultSqliteRelativePath($key));
        $sqliteResolved = $this->resolveSafeSqlitePath($sqliteRel, $key);

        return [
            'plugin_key' => $key,
            'connection_name' => $connName,
            'mode' => $mode,
            'is_dedicated' => $mode === 'dedicated' && is_array(config("database.connections.{$connName}")),
            'driver' => $driver,
            'host' => (string) ($raw['host'] ?? ($coreConn['host'] ?? '127.0.0.1')),
            'port' => (int) ($raw['port'] ?? ($coreConn['port'] ?? 3306)),
            'database' => (string) ($raw['database'] ?? ''),
            'username' => (string) ($raw['username'] ?? ''),
            'has_password' => isset($raw['password']) && $raw['password'] !== '',
            'sqlite_path' => $sqliteResolved['ok'] ? $sqliteResolved['relative'] : $this->defaultSqliteRelativePath($key),
            'sqlite_exists' => $sqliteResolved['ok'] && is_file($sqliteResolved['absolute']),
            'sqlite_size_kb' => ($sqliteResolved['ok'] && is_file($sqliteResolved['absolute']))
                ? (int) ceil((int) filesize($sqliteResolved['absolute']) / 1024)
                : 0,
            'charset' => (string) ($raw['charset'] ?? 'utf8mb4'),
            'collation' => (string) ($raw['collation'] ?? 'utf8mb4_unicode_ci'),
            'prefix' => (string) ($raw['prefix'] ?? ''),
            'updated_at' => $raw['updated_at'] ?? null,
            'last_tested_at' => $raw['last_tested_at'] ?? null,
            'last_test_ok' => array_key_exists('last_test_ok', $raw) ? (bool) $raw['last_test_ok'] : null,
            'last_migrated_at' => $raw['last_migrated_at'] ?? null,
        ];
    }

    /**
     * فهرست تمام کلیدهای افزونه‌ای که تنظیم دیتابیس آن‌ها در platform_settings ثبت شده است.
     *
     * @return array<int, string>
     */
    public function listAllStoredKeys(): array
    {
        try {
            $defaultConn = (string) config('database.default', 'mysql');
            if (! Schema::connection($defaultConn)->hasTable('platform_settings')) {
                return [];
            }

            $keys = DB::connection($defaultConn)
                ->table('platform_settings')
                ->where('scope', 'platform')
                ->whereNull('scope_id')
                ->where('group_name', self::SETTINGS_GROUP)
                ->orderBy('setting_key')
                ->pluck('setting_key')
                ->all();

            $clean = [];
            foreach ($keys as $rawKey) {
                $k = strtolower(trim((string) $rawKey));
                if (preg_match('/^[a-z][a-z0-9_]{0,63}$/', $k)) {
                    $clean[] = $k;
                }
            }

            return array_values(array_unique($clean));
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * خلاصه امن دیتابیس اصلی هسته (هرگز نام کاربری یا رمز عبور را برنمی‌گرداند).
     *
     * @return array{connection: string, driver: string, host: string, port: ?int, database: string, charset: string}
     */
    public function getCoreDatabaseSummary(): array
    {
        $connName = (string) config('database.default', 'mysql');
        $cfg = (array) config("database.connections.{$connName}", []);
        $driver = (string) ($cfg['driver'] ?? $connName);
        $rawDb = (string) ($cfg['database'] ?? '');

        if ($driver === 'sqlite') {
            $dbDisplay = $rawDb === ':memory:'
                ? ':memory:'
                : ('database/' . basename(str_replace('\\', '/', $rawDb)));
        } else {
            $dbDisplay = $rawDb !== '' ? $rawDb : '—';
        }

        return [
            'connection' => $connName,
            'driver' => $driver,
            'host' => $driver === 'sqlite' ? 'فایل محلی' : (string) ($cfg['host'] ?? '127.0.0.1'),
            'port' => $driver === 'sqlite' ? null : (isset($cfg['port']) ? (int) $cfg['port'] : 3306),
            'database' => $dbDisplay,
            'charset' => (string) ($cfg['charset'] ?? ($driver === 'sqlite' ? 'UTF-8' : 'utf8mb4')),
        ];
    }

    /**
     * فهرست امن فایل‌های SQLite موجود داخل پوشه database/plugins/ (بدون پیمایش زیرپوشه یا symlink).
     *
     * @return array<int, array{filename: string, relative: string, size_kb: int, modified_at: string}>
     */
    public function listSqliteFiles(): array
    {
        $dir = database_path('plugins');
        if (! is_dir($dir)) {
            return [];
        }

        $realDir = realpath($dir);
        if ($realDir === false) {
            return [];
        }

        $entries = @scandir($realDir);
        if (! is_array($entries)) {
            return [];
        }

        $files = [];
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            if (! preg_match('/^[a-zA-Z0-9._-]+\.(sqlite|sqlite3|db)$/', $entry)) {
                continue;
            }

            $full = $realDir . DIRECTORY_SEPARATOR . $entry;
            if (is_link($full) || ! is_file($full)) {
                continue;
            }

            $realFile = realpath($full);
            if ($realFile === false || ! str_starts_with($realFile, $realDir . DIRECTORY_SEPARATOR)) {
                continue;
            }

            $size = (int) (@filesize($realFile) ?: 0);
            $mtime = (int) (@filemtime($realFile) ?: 0);

            $files[] = [
                'filename' => $entry,
                'relative' => 'database/plugins/' . $entry,
                'size_kb' => (int) ceil($size / 1024),
                'modified_at' => $mtime > 0 ? date('Y-m-d H:i', $mtime) : '—',
            ];
        }

        usort($files, static fn (array $a, array $b): int => strcmp($a['filename'], $b['filename']));

        return $files;
    }

    /**
     * حذف رکورد پیکربندی یک کلید از platform_settings (فایل یا دیتابیس فیزیکی را هرگز حذف نمی‌کند).
     *
     * @return array<string, mixed>
     */
    public function forgetConfig(string $pluginKey, bool $confirmSwitch = false): array
    {
        $key = self::sanitizeKey($pluginKey);
        $existing = $this->loadStoredConfig($key);

        if (($existing['mode'] ?? 'shared') === 'dedicated' && ! $confirmSwitch) {
            $stats = $this->inspectPluginData($key, self::connectionName($key), []);
            if ($stats['total_rows'] > 0) {
                return [
                    'ok' => false,
                    'requires_confirm' => true,
                    'current_stats' => $stats,
                    'error' => "هشدار: در دیتابیس متصل به کلید «{$key}» حدود {$stats['total_rows']} رکورد وجود دارد. حذف این اتصال، فایل/دیتابیس واقعی را پاک نمی‌کند اما اتصال plugin_{$key} غیرفعال می‌شود. برای ادامه تیک تایید را بزنید.",
                ];
            }
        }

        try {
            $defaultConn = (string) config('database.default', 'mysql');
            if (Schema::connection($defaultConn)->hasTable('platform_settings')) {
                DB::connection($defaultConn)
                    ->table('platform_settings')
                    ->where('scope', 'platform')
                    ->whereNull('scope_id')
                    ->where('group_name', self::SETTINGS_GROUP)
                    ->where('setting_key', $key)
                    ->delete();
            }
            $this->forgetRowsCache();
        } catch (Throwable) {
            return [
                'ok' => false,
                'error' => 'خطا در حذف رکورد تنظیمات اتصال دیتابیس.',
            ];
        }

        $this->removeRuntimeConnection($key);
        $this->logAudit('plugin.database.forgotten', $key, []);

        return [
            'ok' => true,
            'message' => "تنظیم اتصال «plugin_{$key}» از پنل حذف شد. دیتابیس/فایل اصلی روی سرور دست‌نخورده باقی مانده است.",
        ];
    }

    /**
     * اعتبارسنجی و محصورسازی مسیر SQLite داخل database/plugins برای جلوگیری از پیمایش مسیر.
     *
     * @return array{ok: bool, relative: string, absolute: string, error: ?string}
     */
    public function resolveSafeSqlitePath(string $input, string $pluginKey): array
    {
        $key = self::sanitizeKey($pluginKey);
        $baseDir = database_path('plugins');
        $normalizedBase = rtrim(str_replace('\\', '/', $baseDir), '/');

        $raw = trim(str_replace('\\', '/', $input));
        if ($raw === '') {
            $raw = $key . '.sqlite';
        }

        if (str_contains($raw, "\0") || str_contains($raw, '..')) {
            return [
                'ok' => false,
                'relative' => '',
                'absolute' => '',
                'error' => 'مسیر فایل SQLite نامعتبر است (کاراکترهای غیرمجاز یا بازگشت به پوشه والد مجاز نیست).',
            ];
        }

        // رد کردن مسیرهای مطلق خارج از database/plugins
        if (preg_match('/^[a-zA-Z]:\//', $raw) || str_starts_with($raw, '/')) {
            $matchesBase = DIRECTORY_SEPARATOR === '\\'
                ? str_starts_with(strtolower($raw), strtolower($normalizedBase . '/'))
                : str_starts_with($raw, $normalizedBase . '/');
            if (! $matchesBase) {
                return [
                    'ok' => false,
                    'relative' => '',
                    'absolute' => '',
                    'error' => 'فایل SQLite افزونه باید صرفاً داخل پوشه database/plugins قرار داشته باشد.',
                ];
            }
            $raw = substr($raw, strlen($normalizedBase) + 1);
        }

        // حذف پیشوند اختیاری database/plugins/
        if (str_starts_with($raw, 'database/plugins/')) {
            $raw = substr($raw, strlen('database/plugins/'));
        }
        $raw = ltrim($raw, '/');

        // فقط نام فایل ایمن در همان پوشه database/plugins
        if ($raw === '' || str_contains($raw, '/') || ! preg_match('/^[a-zA-Z0-9][a-zA-Z0-9_\-.]{0,95}$/', $raw)) {
            return [
                'ok' => false,
                'relative' => '',
                'absolute' => '',
                'error' => 'نام فایل SQLite باید فقط شامل حروف انگلیسی، عدد، خط تیره، زیرخط و نقطه باشد.',
            ];
        }

        $lower = strtolower($raw);
        if (! str_ends_with($lower, '.sqlite') && ! str_ends_with($lower, '.sqlite3') && ! str_ends_with($lower, '.db')) {
            $raw .= '.sqlite';
        }

        $absolute = $normalizedBase . '/' . $raw;
        $relative = 'database/plugins/' . $raw;

        // بررسی نهایی مرز پوشه پس از نرمال‌سازی (در صورت وجود پوشه روی دیسک)
        if (is_dir($baseDir)) {
            $realBase = realpath($baseDir);
            if ($realBase !== false) {
                $realBaseNorm = rtrim(str_replace('\\', '/', $realBase), '/');
                if (is_file($absolute)) {
                    $realFile = realpath($absolute);
                    if ($realFile === false || ! str_starts_with(str_replace('\\', '/', $realFile), $realBaseNorm . '/')) {
                        return [
                            'ok' => false,
                            'relative' => '',
                            'absolute' => '',
                            'error' => 'مسیر نهایی فایل SQLite خارج از محدوده مجاز database/plugins است.',
                        ];
                    }
                }
            }
        }

        return [
            'ok' => true,
            'relative' => $relative,
            'absolute' => str_replace('/', DIRECTORY_SEPARATOR, $absolute),
            'error' => null,
        ];
    }

    /**
     * ذخیره تنظیمات اتصال (با رمزنگاری کامل رمز عبور و هشدار تغییر روی دیتابیس دارای داده).
     *
     * @param  array<string, mixed>  $input
     * @param  array<int, string>  $declaredTables
     * @return array<string, mixed>
     */
    public function saveConfig(string $pluginKey, array $input, array $declaredTables = [], bool $confirmSwitch = false): array
    {
        $key = self::sanitizeKey($pluginKey);
        $existing = $this->loadStoredConfig($key);
        $mode = (($input['mode'] ?? 'shared') === 'dedicated') ? 'dedicated' : 'shared';

        if ($mode === 'shared') {
            return $this->resetToShared($key, $declaredTables, $confirmSwitch);
        }

        $normalized = $this->validateAndNormalizeDedicatedInput($key, $input, $existing);
        if (! $normalized['ok']) {
            return $normalized;
        }

        /** @var array<string, mixed> $cfg */
        $cfg = $normalized['config'];
        $cfg['mode'] = 'dedicated';

        // بررسی تغییر مقصد اتصال و وجود داده روی دیتابیس فعلی
        $isChangingTarget = $this->isConnectionTargetChanged($existing, $cfg);
        if ($isChangingTarget && ! $confirmSwitch) {
            $currentConn = (($existing['mode'] ?? 'shared') === 'dedicated' && $this->isDedicated($key))
                ? self::connectionName($key)
                : null;
            $stats = $this->inspectPluginData($key, $currentConn, $declaredTables);
            if ($stats['total_rows'] > 0) {
                return [
                    'ok' => false,
                    'requires_confirm' => true,
                    'current_stats' => $stats,
                    'error' => "هشدار: روی دیتابیس فعلی افزونه «{$key}» تعداد {$stats['tables_found']} جدول و حدود {$stats['total_rows']} رکورد داده وجود دارد. تغییر دیتابیس، داده‌های قبلی را به‌صورت خودکار منتقل نمی‌کند. در صورت اطمینان گزینه تایید تغییر را بزنید.",
                ];
            }
        }

        // برای SQLite بررسی موجود بودن فایل در حالت «اتصال به دیتابیس موجود»
        if ($cfg['driver'] === 'sqlite' && empty($input['allow_missing_sqlite'])) {
            $sqlitePath = $this->resolveSafeSqlitePath((string) $cfg['sqlite_path'], $key);
            if (! $sqlitePath['ok'] || ! is_file($sqlitePath['absolute'])) {
                return [
                    'ok' => false,
                    'error' => 'فایل SQLite انتخاب‌شده هنوز وجود ندارد. برای ساخت خودکار فایل جدید از دکمه «ساخت دیتابیس جدید» استفاده کنید.',
                ];
            }
        }

        // تست دسترسی پیش از ذخیره نهایی (در صورت عدم درخواست skip_probe)
        $probe = null;
        if (empty($input['skip_probe'])) {
            $probe = $this->probeConfig($key, $cfg, $declaredTables);
            if (! $probe['ok']) {
                return [
                    'ok' => false,
                    'error' => 'اتصال به دیتابیس مقصد برقرار نشد؛ تنظیمات ذخیره نشدند. جزئیات: ' . ($probe['error'] ?? 'خطای نامشخص'),
                    'probe' => $probe,
                ];
            }
            $cfg['last_tested_at'] = now()->toDateTimeString();
            $cfg['last_test_ok'] = true;
        }

        $cfg['updated_at'] = now()->toDateTimeString();
        $cfg['last_migrated_at'] = $existing['last_migrated_at'] ?? null;

        $this->persistEncryptedConfig($key, $cfg);
        $this->applyRuntimeConnection($key, $cfg);
        $this->logAudit('plugin.database.saved', $key, [
            'mode' => 'dedicated',
            'driver' => $cfg['driver'],
            'target' => $cfg['driver'] === 'sqlite' ? $cfg['sqlite_path'] : ($cfg['host'] . ':' . $cfg['port'] . '/' . $cfg['database']),
        ]);

        $msg = "اتصال اختصاصی «plugin_{$key}» با موفقیت رمزنگاری، ذخیره و فعال شد.";
        if ($probe !== null && ($probe['total_tables'] ?? 0) === 0) {
            $msg .= ' دیتابیس خالی است؛ اکنون دکمه «ساخت جداول پلاگین (Migrate)» را بزنید.';
        } elseif ($probe !== null && ($probe['plugin_tables_found'] ?? 0) > 0) {
            $msg .= " ({$probe['plugin_tables_found']} جدول پلاگین در دیتابیس مقصد شناسایی شد.)";
        }

        return [
            'ok' => true,
            'message' => $msg,
            'probe' => $probe,
            'config' => $this->getPublicConfig($key),
        ];
    }

    /**
     * بازگرداندن افزونه به دیتابیس اصلی مشترک پلتفرم.
     *
     * @param  array<int, string>  $declaredTables
     * @return array<string, mixed>
     */
    public function resetToShared(string $pluginKey, array $declaredTables = [], bool $confirmSwitch = false): array
    {
        $key = self::sanitizeKey($pluginKey);
        $existing = $this->loadStoredConfig($key);

        if (($existing['mode'] ?? 'shared') === 'dedicated' && ! $confirmSwitch) {
            $stats = $this->inspectPluginData($key, self::connectionName($key), $declaredTables);
            if ($stats['total_rows'] > 0) {
                return [
                    'ok' => false,
                    'requires_confirm' => true,
                    'current_stats' => $stats,
                    'error' => "هشدار: روی دیتابیس اختصاصی فعلی افزونه «{$key}» حدود {$stats['total_rows']} رکورد وجود دارد. بازگشت به دیتابیس اصلی، فایل/دیتابیس قبلی را حذف نمی‌کند اما داده‌ها منتقل نمی‌شوند. برای ادامه تایید نمایید.",
                ];
            }
        }

        $shared = array_merge($existing, [
            'mode' => 'shared',
            'updated_at' => now()->toDateTimeString(),
        ]);

        $this->persistEncryptedConfig($key, $shared);
        $this->removeRuntimeConnection($key);
        $this->logAudit('plugin.database.reset_shared', $key, ['mode' => 'shared']);

        return [
            'ok' => true,
            'message' => "افزونه «{$key}» به دیتابیس اصلی پلتفرم (حالت مشترک) بازگردانده شد. داده‌های دیتابیس اختصاصی قبلی دست‌نخورده باقی مانده‌اند.",
            'config' => $this->getPublicConfig($key),
        ];
    }

    /**
     * تست اتصال بدون تغییر در اتصال فعال فعلی.
     *
     * @param  array<string, mixed>  $overrideInput
     * @param  array<int, string>  $declaredTables
     * @return array<string, mixed>
     */
    public function testConnection(string $pluginKey, array $overrideInput = [], array $declaredTables = []): array
    {
        $key = self::sanitizeKey($pluginKey);
        $existing = $this->loadStoredConfig($key);

        $mode = (string) ($overrideInput['mode'] ?? ($existing['mode'] ?? 'shared'));
        if ($mode === 'shared') {
            $defaultConn = (string) config('database.default', 'mysql');
            $start = microtime(true);
            try {
                $pdo = DB::connection($defaultConn)->getPdo();
                $version = (string) $pdo->getAttribute(PDO::ATTR_SERVER_VERSION);
                $ms = (int) round((microtime(true) - $start) * 1000);
                $stats = $this->inspectPluginData($key, $defaultConn, $declaredTables);

                return [
                    'ok' => true,
                    'mode' => 'shared',
                    'driver' => (string) config("database.connections.{$defaultConn}.driver", $defaultConn),
                    'version' => $version,
                    'latency_ms' => $ms,
                    'total_tables' => $stats['all_tables_count'],
                    'plugin_tables_found' => $stats['tables_found'],
                    'plugin_rows' => $stats['total_rows'],
                    'is_empty' => $stats['all_tables_count'] === 0,
                    'message' => "اتصال دیتابیس اصلی پلتفرم برقرار است ({$ms}ms · نسخه {$version} · {$stats['tables_found']} جدول افزونه با {$stats['total_rows']} رکورد).",
                ];
            } catch (Throwable $e) {
                return [
                    'ok' => false,
                    'error' => $this->sanitizePdoError($e->getMessage(), null),
                ];
            }
        }

        $normalized = $this->validateAndNormalizeDedicatedInput($key, $overrideInput, $existing);
        if (! $normalized['ok']) {
            return $normalized;
        }

        $probe = $this->probeConfig($key, $normalized['config'], $declaredTables);

        // اگر همان تنظیمات ذخیره‌شده تست شده، زمان آخرین تست را ثبت کن
        if (! empty($existing) && ($existing['mode'] ?? '') === 'dedicated' && ! $this->isConnectionTargetChanged($existing, $normalized['config'])) {
            $existing['last_tested_at'] = now()->toDateTimeString();
            $existing['last_test_ok'] = (bool) $probe['ok'];
            try {
                $this->persistEncryptedConfig($key, $existing);
            } catch (Throwable) {
            }
        }

        return $probe;
    }

    /**
     * ساخت دیتابیس جدید (SQLite یا MySQL/MariaDB) و اتصال خودکار.
     *
     * @param  array<string, mixed>  $input
     * @param  array<int, string>  $declaredTables
     * @return array<string, mixed>
     */
    public function createDatabase(
        string $pluginKey,
        array $input,
        ?object $pluginInstance = null,
        array $declaredTables = [],
        bool $alsoMigrate = true,
        bool $confirmSwitch = false
    ): array {
        $key = self::sanitizeKey($pluginKey);
        $existing = $this->loadStoredConfig($key);

        $normalized = $this->validateAndNormalizeDedicatedInput($key, $input, $existing);
        if (! $normalized['ok']) {
            return $normalized;
        }

        /** @var array<string, mixed> $cfg */
        $cfg = $normalized['config'];
        $cfg['mode'] = 'dedicated';

        // هشدار اگر روی دیتابیس فعلی داده وجود دارد
        if ($this->isConnectionTargetChanged($existing, $cfg) && ! $confirmSwitch) {
            $currentConn = (($existing['mode'] ?? 'shared') === 'dedicated' && $this->isDedicated($key))
                ? self::connectionName($key)
                : null;
            $stats = $this->inspectPluginData($key, $currentConn, $declaredTables);
            if ($stats['total_rows'] > 0) {
                return [
                    'ok' => false,
                    'requires_confirm' => true,
                    'current_stats' => $stats,
                    'error' => "هشدار: روی دیتابیس فعلی افزونه «{$key}» حدود {$stats['total_rows']} رکورد وجود دارد. ساخت و اتصال به دیتابیس جدید، داده‌های قبلی را منتقل نمی‌کند. در صورت اطمینان تایید تغییر را بزنید.",
                ];
            }
        }

        $createdLabel = '';
        $alreadyExisted = false;

        if ($cfg['driver'] === 'sqlite') {
            $resolved = $this->resolveSafeSqlitePath((string) $cfg['sqlite_path'], $key);
            if (! $resolved['ok']) {
                return ['ok' => false, 'error' => $resolved['error']];
            }

            $dir = dirname($resolved['absolute']);
            if (! is_dir($dir) && ! @mkdir($dir, 0750, true) && ! is_dir($dir)) {
                return [
                    'ok' => false,
                    'error' => 'امکان ساخت پوشه database/plugins وجود ندارد. دسترسی نوشتن روی سرور را بررسی کنید.',
                ];
            }

            if (is_file($resolved['absolute'])) {
                $alreadyExisted = true;
            } else {
                if (@touch($resolved['absolute']) === false) {
                    return [
                        'ok' => false,
                        'error' => 'امکان ایجاد فایل SQLite جدید وجود ندارد. مجوز پوشه database/plugins را بررسی کنید.',
                    ];
                }
                @chmod($resolved['absolute'], 0640);
            }

            $createdLabel = $resolved['relative'];
        } else {
            // MySQL / MariaDB — نام دیتابیس و charset/collation قبلاً با allowlist سخت‌گیرانه بررسی شده‌اند
            $dbName = (string) $cfg['database'];
            $charset = (string) $cfg['charset'];
            $collation = (string) $cfg['collation'];
            $password = (string) ($cfg['password'] ?? '');

            try {
                $dsn = sprintf('mysql:host=%s;port=%d;charset=%s', $cfg['host'], (int) $cfg['port'], $charset);
                $pdo = new PDO($dsn, (string) $cfg['username'], $password, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_TIMEOUT => 5,
                ]);

                $stmt = $pdo->prepare('SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = ?');
                $stmt->execute([$dbName]);
                $alreadyExisted = $stmt->fetchColumn() !== false;

                if (! $alreadyExisted) {
                    $sql = sprintf(
                        'CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET %s COLLATE %s',
                        $dbName,
                        $charset,
                        $collation
                    );
                    $pdo->exec($sql);
                }

                $pdo = null;
                $createdLabel = $dbName;
            } catch (Throwable $e) {
                $rawMsg = $e->getMessage();
                $code = (string) $e->getCode();
                if (str_contains($rawMsg, '1044') || str_contains($rawMsg, '1142') || str_contains(strtolower($rawMsg), 'access denied')) {
                    return [
                        'ok' => false,
                        'error' => 'کاربر دیتابیس مجوز ساخت دیتابیس جدید (CREATE DATABASE) را ندارد. روی هاست‌های اشتراکی (cPanel / DirectAdmin) ابتدا دیتابیس خالی را از پنل هاست بسازید و سپس از بخش «اتصال به دیتابیس موجود» آن را متصل کنید.',
                    ];
                }

                return [
                    'ok' => false,
                    'error' => 'خطا در ساخت دیتابیس MySQL/MariaDB (کد ' . $code . '): ' . $this->sanitizePdoError($rawMsg, $password),
                ];
            }
        }

        // ذخیره و فعال‌سازی اتصال جدید
        $cfg['updated_at'] = now()->toDateTimeString();
        $cfg['last_tested_at'] = now()->toDateTimeString();
        $cfg['last_test_ok'] = true;
        $this->persistEncryptedConfig($key, $cfg);
        $this->applyRuntimeConnection($key, $cfg);

        $this->logAudit('plugin.database.created', $key, [
            'driver' => $cfg['driver'],
            'target' => $createdLabel,
            'already_existed' => $alreadyExisted,
        ]);

        $msg = $alreadyExisted
            ? "دیتابیس «{$createdLabel}» از قبل موجود بود و بدون حذف داده‌ها به اتصال «plugin_{$key}» متصل شد."
            : "دیتابیس جدید «{$createdLabel}» ساخته شد و به اتصال «plugin_{$key}» متصل گردید.";

        $migrationResult = null;
        if ($alsoMigrate) {
            $migrationResult = $this->runMigrations($key, $pluginInstance, $declaredTables);
            if ($migrationResult['ok']) {
                $msg .= ' ' . $migrationResult['message'];
            } else {
                $msg .= ' اما اجرای خودکار Migrate با خطا مواجه شد: ' . ($migrationResult['error'] ?? '');
            }
        }

        return [
            'ok' => true,
            'already_existed' => $alreadyExisted,
            'message' => $msg,
            'migration' => $migrationResult,
            'config' => $this->getPublicConfig($key),
        ];
    }

    /**
     * اجرای مایگریشن‌های اختصاصی یک پلاگین روی دیتابیس متصل‌شده (اختصاصی یا مشترک).
     *
     * @param  array<int, string>  $declaredTables
     * @return array<string, mixed>
     */
    public function runMigrations(string $pluginKey, ?object $pluginInstance = null, array $declaredTables = [], bool $strictExplicitConnection = false): array
    {
        $key = self::sanitizeKey($pluginKey);
        $stored = $this->loadStoredConfig($key);
        $useDedicated = ($stored['mode'] ?? 'shared') === 'dedicated';
        $targetConn = $useDedicated ? self::connectionName($key) : (string) config('database.default', 'mysql');

        if ($useDedicated) {
            $this->applyRuntimeConnection($key, $stored);
        }

        $migrationPaths = $this->resolvePluginMigrationPaths($key, $pluginInstance);
        if ($migrationPaths === []) {
            return [
                'ok' => false,
                'error' => "هیچ پوشه مایگریشنی برای افزونه «{$key}» یافت نشد.",
            ];
        }

        // اطمینان از در دسترس بودن اتصال
        try {
            DB::purge($targetConn);
            DB::connection($targetConn)->getPdo();
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'error' => 'پیش از اجرای Migrate اتصال دیتابیس برقرار نشد: ' . $this->sanitizePdoError($e->getMessage(), (string) ($stored['password'] ?? '')),
            ];
        }

        $legacyFiles = [];
        if ($useDedicated) {
            foreach ($migrationPaths as $relPath) {
                $absDir = base_path($relPath);
                if (! is_dir($absDir)) {
                    continue;
                }
                foreach (@glob($absDir . DIRECTORY_SEPARATOR . '*.php') ?: [] as $mf) {
                    $src = (string) @file_get_contents($mf);
                    $hasBareSchema = (bool) preg_match('/\bSchema::(?:create|table|drop|dropIfExists|hasTable|hasColumn|rename)\s*\(/', $src);
                    $hasExplicit = (bool) preg_match('/Schema::connection\s*\(|Db::schema\s*\(|\$this->getConnection\s*\(/', $src);
                    if ($hasBareSchema && ! $hasExplicit) {
                        $legacyFiles[] = basename($mf);
                    }
                }
            }
        }

        if ($useDedicated && $legacyFiles !== [] && $strictExplicitConnection) {
            return [
                'ok' => false,
                'error' => 'اجرای سخت‌گیرانه مایگریشن متوقف شد: فایل‌های زیر از اتصال صریح (Schema::connection یا Db::schema) استفاده نکرده‌اند: ' . implode('، ', $legacyFiles),
                'legacy_migrations' => $legacyFiles,
            ];
        }

        $needsDefaultSwap = $useDedicated && $legacyFiles !== [];
        $previousDefault = DB::getDefaultConnection();
        $outputs = [];
        $migrationWarnings = [];
        if ($needsDefaultSwap) {
            $migrationWarnings[] = 'حالت سازگاری فعال شد (تغییر موقت اتصال پیش‌فرض برای مایگریشن‌های قدیمی بدون Schema::connection): ' . implode('، ', $legacyFiles);
        }

        try {
            // فقط در صورت وجود مایگریشن قدیمی بدون اتصال صریح، اتصال پیش‌فرض موقتاً تغییر می‌کند (در مایگریشن‌های استاندارد ۲.۰ کاملاً امن برای Octane است)
            if ($needsDefaultSwap) {
                DB::setDefaultConnection($targetConn);
            }

            foreach ($migrationPaths as $relPath) {
                $exitCode = Artisan::call('migrate', [
                    '--database' => $targetConn,
                    '--path' => $relPath,
                    '--force' => true,
                ]);
                $out = trim((string) Artisan::output());
                if ($out !== '') {
                    $outputs[] = $out;
                }
                if ($exitCode !== 0) {
                    return [
                        'ok' => false,
                        'error' => "اجرای مایگریشن در مسیر {$relPath} با کد خطای {$exitCode} متوقف شد.",
                        'output' => implode("\n", $outputs),
                    ];
                }
            }
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'error' => 'خطا هنگام ساخت جداول پلاگین: ' . $this->sanitizePdoError($e->getMessage(), (string) ($stored['password'] ?? '')),
                'output' => implode("\n", $outputs),
            ];
        } finally {
            if ($needsDefaultSwap) {
                DB::setDefaultConnection($previousDefault);
            }
        }

        $stats = $this->inspectPluginData($key, $targetConn, $declaredTables);

        if ($stored !== []) {
            $stored['last_migrated_at'] = now()->toDateTimeString();
            try {
                $this->persistEncryptedConfig($key, $stored);
            } catch (Throwable) {
            }
        }

        $this->logAudit('plugin.database.migrated', $key, [
            'connection' => $targetConn,
            'tables_found' => $stats['tables_found'],
        ]);

        return [
            'ok' => true,
            'connection' => $targetConn,
            'stats' => $stats,
            'warnings' => $migrationWarnings,
            'output' => implode("\n", $outputs),
            'message' => "جداول افزونه با موفقیت روی اتصال «{$targetConn}» ساخته/به‌روزرسانی شدند ({$stats['tables_found']} جدول افزونه آماده است).",
        ];
    }

    /**
     * بررسی تعداد جداول و رکوردهای موجود یک پلاگین روی یک اتصال مشخص.
     *
     * @param  array<int, string>  $declaredTables
     * @return array{reachable: bool, all_tables_count: int, tables_found: int, total_rows: int, error: ?string}
     */
    public function inspectPluginData(string $pluginKey, ?string $connectionName = null, array $declaredTables = []): array
    {
        $defaultConn = (string) config('database.default', 'mysql');
        $conn = $connectionName ?: $defaultConn;
        $isSharedCore = ($connectionName === null || $connectionName === '' || $connectionName === $defaultConn);
        $safeKey = strtolower(trim($pluginKey));

        try {
            $db = DB::connection($conn);
            $driver = (string) $db->getDriverName();
            $existingTables = [];

            if ($driver === 'sqlite') {
                $rows = $db->select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'");
                foreach ($rows as $r) {
                    $existingTables[] = (string) ($r->name ?? '');
                }
            } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
                $dbName = (string) $db->getDatabaseName();
                $rows = $db->select('SELECT TABLE_NAME AS name FROM information_schema.TABLES WHERE TABLE_SCHEMA = ?', [$dbName]);
                foreach ($rows as $r) {
                    $existingTables[] = (string) ($r->name ?? '');
                }
            }

            $existingLookup = array_flip($existingTables);
            $allCount = count(array_filter($existingTables, static fn (string $t): bool => $t !== '' && $t !== 'migrations'));

            $safeDeclared = [];
            foreach ($declaredTables as $t) {
                $t = trim((string) $t);
                if ($t !== '' && preg_match('/^[a-zA-Z0-9_]{1,64}$/', $t)) {
                    $safeDeclared[] = $t;
                }
            }

            if ($safeDeclared !== []) {
                $matched = array_values(array_filter(
                    $safeDeclared,
                    static fn (string $t): bool => isset($existingLookup[$t])
                ));
            } elseif ($isSharedCore) {
                // در دیتابیس مشترک هسته، وقتی افزونه نصب نیست یا جدولی اعلام نکرده،
                // هرگز جداول سایر افزونه‌ها یا هسته را به پای این کلید نشمار!
                $keyPrefix = preg_match('/^[a-z][a-z0-9_]{0,63}$/', $safeKey) ? ($safeKey . '_') : null;
                $matched = $keyPrefix !== null
                    ? array_values(array_filter(
                        $existingTables,
                        static fn (string $t): bool => $t !== '' && str_starts_with($t, $keyPrefix)
                    ))
                    : [];
            } else {
                // در دیتابیس اختصاصی جداگانه، همه جداول (به‌جز migrations) متعلق به همین اتصال هستند
                $matched = array_values(array_filter(
                    $existingTables,
                    static fn (string $t): bool => $t !== '' && $t !== 'migrations'
                ));
            }

            $totalRows = 0;
            foreach ($matched as $tbl) {
                try {
                    $totalRows += (int) $db->table($tbl)->count();
                } catch (Throwable) {
                }
            }

            return [
                'reachable' => true,
                'all_tables_count' => $allCount,
                'tables_found' => count($matched),
                'tables_count' => count($matched),
                'total_rows' => $totalRows,
                'error' => null,
            ];
        } catch (Throwable $e) {
            return [
                'reachable' => false,
                'all_tables_count' => 0,
                'tables_found' => 0,
                'tables_count' => 0,
                'total_rows' => 0,
                'error' => $this->sanitizePdoError($e->getMessage(), null),
            ];
        }
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $existing
     * @return array<string, mixed>
     */
    private function validateAndNormalizeDedicatedInput(string $key, array $input, array $existing): array
    {
        $driver = strtolower(trim((string) ($input['driver'] ?? ($existing['driver'] ?? 'mysql'))));
        if (! in_array($driver, self::ALLOWED_DRIVERS, true)) {
            return ['ok' => false, 'error' => 'درایور دیتابیس انتخاب‌شده پشتیبانی نمی‌شود (فقط MySQL، MariaDB و SQLite مجاز است).'];
        }

        $prefix = trim((string) ($input['prefix'] ?? ($existing['prefix'] ?? '')));
        if ($prefix !== '' && ! preg_match('/^[a-zA-Z0-9_]{1,16}$/', $prefix)) {
            return ['ok' => false, 'error' => 'پیشوند جدول فقط می‌تواند شامل حروف انگلیسی، عدد و زیرخط (حداکثر ۱۶ کاراکتر) باشد.'];
        }

        if ($driver === 'sqlite') {
            $rawPath = (string) ($input['sqlite_path'] ?? ($existing['sqlite_path'] ?? $this->defaultSqliteRelativePath($key)));
            $resolved = $this->resolveSafeSqlitePath($rawPath, $key);
            if (! $resolved['ok']) {
                return ['ok' => false, 'error' => $resolved['error']];
            }

            return [
                'ok' => true,
                'config' => [
                    'driver' => 'sqlite',
                    'sqlite_path' => $resolved['relative'],
                    'prefix' => $prefix,
                    'host' => (string) ($existing['host'] ?? '127.0.0.1'),
                    'port' => (int) ($existing['port'] ?? 3306),
                    'database' => (string) ($existing['database'] ?? ''),
                    'username' => (string) ($existing['username'] ?? ''),
                    'password' => (string) ($existing['password'] ?? ''),
                    'charset' => (string) ($existing['charset'] ?? 'utf8mb4'),
                    'collation' => (string) ($existing['collation'] ?? 'utf8mb4_unicode_ci'),
                ],
            ];
        }

        // MySQL / MariaDB validation
        $host = trim((string) ($input['host'] ?? ($existing['host'] ?? '127.0.0.1')));
        if ($host === '' || ! preg_match('/^[a-zA-Z0-9.\-_:]{1,253}$/', $host)) {
            return ['ok' => false, 'error' => 'آدرس هاست دیتابیس نامعتبر است.'];
        }

        $port = (int) ($input['port'] ?? ($existing['port'] ?? 3306));
        if ($port < 1 || $port > 65535) {
            return ['ok' => false, 'error' => 'شماره پورت باید بین ۱ تا ۶۵۵۳۵ باشد.'];
        }

        $database = trim((string) ($input['database'] ?? ($existing['database'] ?? '')));
        if ($database === '' || ! preg_match('/^[a-zA-Z0-9_]{1,64}$/', $database)) {
            return ['ok' => false, 'error' => 'نام دیتابیس الزامی است و فقط می‌تواند شامل حروف انگلیسی، عدد و زیرخط (حداکثر ۶۴ کاراکتر) باشد.'];
        }

        $username = trim((string) ($input['username'] ?? ($existing['username'] ?? '')));
        if ($username === '' || strlen($username) > 128 || preg_match('/[\r\n\0]/', $username)) {
            return ['ok' => false, 'error' => 'نام کاربری دیتابیس الزامی و نامعتبر است.'];
        }

        $clearPassword = filter_var($input['clear_password'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $incomingPassword = array_key_exists('password', $input) ? (string) ($input['password'] ?? '') : '';
        if ($clearPassword) {
            $password = '';
        } elseif ($incomingPassword !== '') {
            $password = $incomingPassword;
        } else {
            $password = (string) ($existing['password'] ?? '');
        }

        $charset = trim((string) ($input['charset'] ?? ($existing['charset'] ?? 'utf8mb4')));
        if (! in_array($charset, self::ALLOWED_CHARSETS, true)) {
            $charset = 'utf8mb4';
        }

        $collation = trim((string) ($input['collation'] ?? ($existing['collation'] ?? 'utf8mb4_unicode_ci')));
        if (! in_array($collation, self::ALLOWED_COLLATIONS, true) || ! str_starts_with($collation, $charset . '_')) {
            $collation = $charset === 'utf8' ? 'utf8_unicode_ci' : 'utf8mb4_unicode_ci';
        }

        return [
            'ok' => true,
            'config' => [
                'driver' => $driver,
                'host' => $host,
                'port' => $port,
                'database' => $database,
                'username' => $username,
                'password' => $password,
                'charset' => $charset,
                'collation' => $collation,
                'prefix' => $prefix,
                'sqlite_path' => (string) ($existing['sqlite_path'] ?? $this->defaultSqliteRelativePath($key)),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $cfg
     * @param  array<int, string>  $declaredTables
     * @return array<string, mixed>
     */
    private function probeConfig(string $key, array $cfg, array $declaredTables): array
    {
        $probeName = '__sazeh_probe_' . $key . '_' . bin2hex(random_bytes(4));
        $password = (string) ($cfg['password'] ?? '');

        if (($cfg['driver'] ?? '') === 'sqlite') {
            $resolved = $this->resolveSafeSqlitePath((string) ($cfg['sqlite_path'] ?? ''), $key);
            if (! $resolved['ok']) {
                return ['ok' => false, 'error' => $resolved['error']];
            }
            if (! is_file($resolved['absolute'])) {
                return [
                    'ok' => false,
                    'missing_database' => true,
                    'error' => "فایل SQLite در مسیر «{$resolved['relative']}» هنوز وجود ندارد. از دکمه «ساخت دیتابیس جدید» استفاده کنید.",
                ];
            }
        }

        $laravelCfg = $this->buildLaravelConnectionArray($key, $cfg);
        if ($laravelCfg === null) {
            return ['ok' => false, 'error' => 'پیکربندی اتصال نامعتبر است.'];
        }

        config(["database.connections.{$probeName}" => $laravelCfg]);
        $start = microtime(true);

        try {
            $pdo = DB::connection($probeName)->getPdo();
            $version = (string) $pdo->getAttribute(PDO::ATTR_SERVER_VERSION);
            $ms = (int) round((microtime(true) - $start) * 1000);
            $stats = $this->inspectPluginData($key, $probeName, $declaredTables);

            $statusHint = $stats['all_tables_count'] === 0
                ? 'دیتابیس خالی و آماده اجرای Migrate است.'
                : "{$stats['all_tables_count']} جدول کل · {$stats['tables_found']} جدول افزونه ({$stats['total_rows']} رکورد).";

            return [
                'ok' => true,
                'mode' => 'dedicated',
                'driver' => $cfg['driver'],
                'version' => $version,
                'latency_ms' => $ms,
                'total_tables' => $stats['all_tables_count'],
                'plugin_tables_found' => $stats['tables_found'],
                'plugin_rows' => $stats['total_rows'],
                'is_empty' => $stats['all_tables_count'] === 0,
                'message' => "اتصال با موفقیت برقرار شد ({$ms}ms · نسخه {$version}). {$statusHint}",
            ];
        } catch (Throwable $e) {
            $rawMsg = $e->getMessage();
            $missingDb = str_contains($rawMsg, '1049') || str_contains(strtolower($rawMsg), 'unknown database');
            $friendly = $missingDb
                ? "دیتابیس «{$cfg['database']}» روی سرور یافت نشد (خطای 1049). می‌توانید با دکمه «ساخت دیتابیس جدید» آن را بسازید یا ابتدا از پنل هاست ایجاد کنید."
                : $this->sanitizePdoError($rawMsg, $password);

            return [
                'ok' => false,
                'missing_database' => $missingDb,
                'error' => $friendly,
            ];
        } finally {
            try {
                DB::purge($probeName);
            } catch (Throwable) {
            }
            $all = (array) config('database.connections', []);
            unset($all[$probeName]);
            config(['database.connections' => $all]);
        }
    }

    /**
     * @param  array<string, mixed>  $cfg
     * @return array<string, mixed>|null
     */
    private function buildLaravelConnectionArray(string $key, array $cfg): ?array
    {
        $driver = (string) ($cfg['driver'] ?? '');
        if ($driver === 'sqlite') {
            $resolved = $this->resolveSafeSqlitePath((string) ($cfg['sqlite_path'] ?? ''), $key);
            if (! $resolved['ok']) {
                return null;
            }

            return [
                'driver' => 'sqlite',
                'url' => null,
                'database' => $resolved['absolute'],
                'prefix' => (string) ($cfg['prefix'] ?? ''),
                'foreign_key_constraints' => true,
            ];
        }

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $base = (array) config('database.connections.mysql', []);

            return array_merge($base, [
                'driver' => $driver,
                'url' => null,
                'host' => (string) ($cfg['host'] ?? '127.0.0.1'),
                'port' => (string) ((int) ($cfg['port'] ?? 3306)),
                'database' => (string) ($cfg['database'] ?? ''),
                'username' => (string) ($cfg['username'] ?? ''),
                'password' => (string) ($cfg['password'] ?? ''),
                'charset' => (string) ($cfg['charset'] ?? 'utf8mb4'),
                'collation' => (string) ($cfg['collation'] ?? 'utf8mb4_unicode_ci'),
                'prefix' => (string) ($cfg['prefix'] ?? ''),
                'prefix_indexes' => true,
                'strict' => true,
                'engine' => null,
                'options' => [
                    PDO::ATTR_TIMEOUT => 5,
                ],
            ]);
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $cfg
     */
    private function applyRuntimeConnection(string $key, array $cfg): void
    {
        $connName = 'plugin_' . $key;
        $laravelCfg = $this->buildLaravelConnectionArray($key, $cfg);
        if ($laravelCfg === null) {
            return;
        }

        config(["database.connections.{$connName}" => $laravelCfg]);
        try {
            DB::purge($connName);
        } catch (Throwable) {
        }
        $this->registeredKeys[$key] = true;
    }

    private function removeRuntimeConnection(string $key): void
    {
        $connName = 'plugin_' . $key;
        try {
            DB::purge($connName);
        } catch (Throwable) {
        }
        $all = (array) config('database.connections', []);
        unset($all[$connName]);
        config(['database.connections' => $all]);
        unset($this->registeredKeys[$key]);
    }

    /**
     * @return array<string, mixed>
     */
    private function loadStoredConfig(string $key): array
    {
        try {
            $defaultConn = (string) config('database.default', 'mysql');
            if (! Schema::connection($defaultConn)->hasTable('platform_settings')) {
                return [];
            }

            $row = DB::connection($defaultConn)
                ->table('platform_settings')
                ->where('scope', 'platform')
                ->whereNull('scope_id')
                ->where('group_name', self::SETTINGS_GROUP)
                ->where('setting_key', $key)
                ->first(['setting_value', 'is_encrypted']);

            if (! $row) {
                return [];
            }

            return $this->decodeStoredPayload($row->setting_value ?? null, (bool) ($row->is_encrypted ?? false)) ?? [];
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @param  array<string, mixed>  $cfg
     */
    private function persistEncryptedConfig(string $key, array $cfg): void
    {
        $defaultConn = (string) config('database.default', 'mysql');
        $json = json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $encrypted = Crypt::encryptString($json);
        $now = now();

        $table = DB::connection($defaultConn)->table('platform_settings');
        $exists = $table
            ->where('scope', 'platform')
            ->whereNull('scope_id')
            ->where('group_name', self::SETTINGS_GROUP)
            ->where('setting_key', $key)
            ->exists();

        if ($exists) {
            DB::connection($defaultConn)->table('platform_settings')
                ->where('scope', 'platform')
                ->whereNull('scope_id')
                ->where('group_name', self::SETTINGS_GROUP)
                ->where('setting_key', $key)
                ->update([
                    'setting_value' => $encrypted,
                    'setting_type' => 'json',
                    'is_encrypted' => 1,
                    'description' => "تنظیمات اتصال دیتابیس افزونه {$key}",
                    'updated_at' => $now,
                ]);
        } else {
            DB::connection($defaultConn)->table('platform_settings')->insert([
                'scope' => 'platform',
                'scope_id' => null,
                'group_name' => self::SETTINGS_GROUP,
                'setting_key' => $key,
                'setting_value' => $encrypted,
                'setting_type' => 'json',
                'is_encrypted' => 1,
                'description' => "تنظیمات اتصال دیتابیس افزونه {$key}",
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $this->forgetRowsCache();
    }

    private function forgetRowsCache(): void
    {
        try {
            Cache::forget(self::CACHE_KEY_ROWS);
        } catch (Throwable) {
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function decodeStoredPayload(?string $raw, bool $isEncrypted): ?array
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        try {
            $json = $isEncrypted ? Crypt::decryptString($raw) : $raw;
            $decoded = json_decode($json, true);

            return is_array($decoded) ? $decoded : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     */
    private function isConnectionTargetChanged(array $old, array $new): bool
    {
        $oldMode = (string) ($old['mode'] ?? 'shared');
        $newMode = (string) ($new['mode'] ?? 'shared');
        if ($oldMode !== $newMode) {
            return true;
        }
        if ($newMode === 'shared') {
            return false;
        }
        if (($old['driver'] ?? '') !== ($new['driver'] ?? '')) {
            return true;
        }
        if (($new['driver'] ?? '') === 'sqlite') {
            return (string) ($old['sqlite_path'] ?? '') !== (string) ($new['sqlite_path'] ?? '');
        }

        return (string) ($old['host'] ?? '') !== (string) ($new['host'] ?? '')
            || (int) ($old['port'] ?? 3306) !== (int) ($new['port'] ?? 3306)
            || (string) ($old['database'] ?? '') !== (string) ($new['database'] ?? '');
    }

    /**
     * @return array<int, string>
     */
    private function resolvePluginMigrationPaths(string $key, ?object $pluginInstance): array
    {
        $basePath = rtrim(str_replace('\\', '/', base_path()), '/');
        $pluginRoot = null;
        $relDirs = ['database/migrations'];

        if ($pluginInstance !== null) {
            try {
                $ref = new \ReflectionObject($pluginInstance);
                $file = $ref->getFileName();
                if ($file !== false) {
                    $pluginRoot = rtrim(str_replace('\\', '/', dirname($file)), '/');
                }
                if (method_exists($pluginInstance, 'manifest')) {
                    $manifest = (array) $pluginInstance->manifest();
                    if (! empty($manifest['migrations']) && is_array($manifest['migrations'])) {
                        $relDirs = array_values(array_filter(array_map('strval', $manifest['migrations'])));
                    }
                }
            } catch (Throwable) {
            }
        }

        if ($pluginRoot === null) {
            $studly = str_replace(' ', '', ucwords(str_replace(['_', '-'], ' ', $key)));
            $candidate = $basePath . '/app/Plugins/' . $studly;
            if (is_dir($candidate)) {
                $pluginRoot = $candidate;
            }
        }

        if ($pluginRoot === null || ! str_starts_with($pluginRoot, $basePath . '/app/Plugins/')) {
            return [];
        }

        $paths = [];
        foreach ($relDirs as $dir) {
            $dir = trim(str_replace('\\', '/', $dir), '/');
            if ($dir === '' || str_contains($dir, '..')) {
                continue;
            }
            $abs = $pluginRoot . '/' . $dir;
            if (is_dir($abs)) {
                $relFromBase = ltrim(substr($abs, strlen($basePath)), '/');
                $paths[] = $relFromBase;
            }
        }

        return array_values(array_unique($paths));
    }

    private function sanitizePdoError(string $message, ?string $secret): string
    {
        $clean = trim($message);
        if ($secret !== null && $secret !== '') {
            $clean = str_replace($secret, '******', $clean);
        }
        $clean = preg_replace('/password=[^;\s]+/i', 'password=******', $clean) ?? $clean;
        if (mb_strlen($clean) > 260) {
            $clean = mb_substr($clean, 0, 260) . '...';
        }

        return $clean;
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    private function logAudit(string $action, string $pluginKey, array $meta = []): void
    {
        try {
            $cls = 'Sazeh\\Core\\Audit\\AuditLogger';
            if (class_exists($cls) && app()->bound($cls)) {
                $logger = app($cls);
                if (method_exists($logger, 'log')) {
                    $logger->log($action, 'plugin', null, array_merge(['plugin_key' => $pluginKey], $meta));
                }
            }
        } catch (Throwable) {
        }
    }
}
