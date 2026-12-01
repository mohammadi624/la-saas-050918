<?php

namespace App\Modules\Backup\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Saas\PlatformConfig\Services\SettingsService;

final class BackupService
{
    /** جداول موقت که نیازی به ذخیره داده‌شان در بکاپ نیست (فقط ساختار نگه داشته می‌شود) */
    private const TRANSIENT_DATA_TABLES = [
        'cache',
        'cache_locks',
        'sessions',
        'jobs',
        'failed_jobs',
        'job_batches',
    ];

    public function __construct(
        private readonly SettingsService $settings,
    ) {
    }

    public function storageDir(): string
    {
        $dir = storage_path('app/sazeh-backups');
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $ht = $dir . DIRECTORY_SEPARATOR . '.htaccess';
        if (!file_exists($ht)) {
            @file_put_contents($ht, "Deny from all\n");
        }
        return $dir;
    }

    public function environmentInfo(): array
    {
        $host = '';
        try {
            $host = request() ? (string) request()->getHost() : '';
        } catch (\Throwable) {
        }

        $isLocal = app()->environment('local', 'testing')
            || in_array(strtolower($host), ['127.0.0.1', 'localhost', '::1', ''], true)
            || str_ends_with(strtolower($host), '.test')
            || str_ends_with(strtolower($host), '.local');

        $driver = DB::connection()->getDriverName();
        $dbName = (string) DB::connection()->getDatabaseName();
        $mode = (string) $this->settings->get('operating_mode', 'tenancy_mode', 'saas_multi_tenant');

        $modeLabels = [
            'single_owner' => 'تک‌نفره (بدون فروش پنل)',
            'single_team' => 'تک‌مجموعه و تیم (۱ فضا + کاربران)',
            'saas_multi_tenant' => 'پلتفرم SaaS (خریدار پنل + کاربرانشان)',
            'marketplace' => 'مارکت‌پلیس / تجمیع‌کننده',
        ];

        $schedule = (string) $this->settings->get('maintenance', 'backup_schedule', 'daily');
        $scheduleLabels = [
            'daily' => 'روزانه',
            'weekly' => 'هفتگی',
            'monthly' => 'ماهانه',
        ];

        $retentionDays = max(1, min(3650, (int) $this->settings->get('maintenance', 'backup_retention_days', 14)));
        $includeFiles = filter_var($this->settings->get('maintenance', 'backup_include_files', true), FILTER_VALIDATE_BOOLEAN);
        $includeCode = filter_var($this->settings->get('maintenance', 'backup_include_code', false), FILTER_VALIDATE_BOOLEAN);

        $freeSpaceBytes = @disk_free_space(storage_path('app'));
        $freeMb = is_numeric($freeSpaceBytes) ? round(((float) $freeSpaceBytes) / 1048576, 1) : null;

        return [
            'is_local' => $isLocal,
            'env_type' => $isLocal ? 'local' : 'host',
            'env_label' => $isLocal ? 'محیط لوکال (Local)' : 'سرور / هاست (Production)',
            'host' => $host ?: php_uname('n'),
            'os_family' => PHP_OS_FAMILY,
            'php_version' => PHP_VERSION,
            'db_driver' => $driver,
            'db_name' => $driver === 'sqlite' ? basename($dbName) : $dbName,
            'operating_mode' => $mode,
            'operating_mode_label' => $modeLabels[$mode] ?? $mode,
            'zip_available' => class_exists(\ZipArchive::class),
            'schedule' => $schedule,
            'schedule_label' => $scheduleLabels[$schedule] ?? $schedule,
            'retention_days' => $retentionDays,
            'include_files' => $includeFiles,
            'include_code' => $includeCode,
            'free_space_mb' => $freeMb,
            'storage_dir' => $this->storageDir(),
        ];
    }

    /**
     * لیست کل جداول دیتابیس در MySQL / MariaDB / SQLite / PostgreSQL (بدون نیاز به exec)
     *
     * @return list<string>
     */
    public function listDatabaseTables(): array
    {
        $conn = DB::connection();
        $driver = $conn->getDriverName();
        $tables = [];

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $rows = $conn->select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
            foreach ($rows as $row) {
                $arr = (array) $row;
                $first = reset($arr);
                if (is_string($first) && $first !== '') {
                    $tables[] = $first;
                }
            }
        } elseif ($driver === 'sqlite') {
            $rows = $conn->select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name");
            foreach ($rows as $row) {
                if (!empty($row->name)) {
                    $tables[] = (string) $row->name;
                }
            }
        } elseif ($driver === 'pgsql') {
            $rows = $conn->select("SELECT tablename FROM pg_tables WHERE schemaname = 'public' ORDER BY tablename");
            foreach ($rows as $row) {
                if (!empty($row->tablename)) {
                    $tables[] = (string) $row->tablename;
                }
            }
        }

        sort($tables);
        return $tables;
    }

    public function createFullBackup(
        string $format = 'zip',
        bool $includeFiles = true,
        bool $saveToArchive = false,
        ?int $actorId = null,
        bool $includeCode = false
    ): array {
        @set_time_limit(0);
        $format = in_array($format, ['zip', 'sql', 'json'], true) ? $format : 'zip';
        if ($format === 'zip' && !class_exists(\ZipArchive::class)) {
            throw new \RuntimeException('افزونه ZipArchive روی PHP فعال نیست؛ از فرمت SQL یا JSON استفاده کنید.');
        }

        $env = $this->environmentInfo();
        $stamp = date('Ymd-His');
        $prefix = "sazeh-full-{$env['env_type']}-{$env['operating_mode']}-{$stamp}";
        $tables = $this->listDatabaseTables();

        $tmpDir = $this->makeTempDir();
        $sqlPath = $tmpDir . DIRECTORY_SEPARATOR . 'database.sql';
        $jsonPath = $tmpDir . DIRECTORY_SEPARATOR . 'data.json';

        $stats = $this->writeFullSqlFile($sqlPath, $tables, $env, $actorId);
        $this->writeFullJsonFile($jsonPath, $tables, $env, $stats, $actorId);

        $targetDir = $saveToArchive ? $this->storageDir() : $tmpDir;
        $ext = $format;
        $finalFilename = "{$prefix}.{$ext}";
        $finalPath = $targetDir . DIRECTORY_SEPARATOR . $finalFilename;

        if ($format === 'sql') {
            @copy($sqlPath, $finalPath);
        } elseif ($format === 'json') {
            @copy($jsonPath, $finalPath);
        } else {
            $zip = new \ZipArchive();
            if ($zip->open($finalPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
                $this->removeDir($tmpDir);
                throw new \RuntimeException('امکان ایجاد فایل ZIP وجود ندارد.');
            }

            $manifest = [
                'backup_type' => 'platform_full',
                'created_at' => now()->toIso8601String(),
                'actor_id' => $actorId,
                'environment' => $env,
                'tables_count' => count($tables),
                'total_rows' => $stats['total_rows'],
                'files_included' => $includeFiles,
                'code_included' => $includeCode,
            ];

            $zip->addFromString(
                'manifest.json',
                json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}'
            );
            $zip->addFile($sqlPath, 'database.sql');
            $zip->addFile($jsonPath, 'data.json');
            $zip->addFromString('README-RESTORE.txt', $this->fullRestoreReadme($env, $includeCode));

            if ($includeFiles) {
                $this->addDirectoryToZip($zip, storage_path('app/public'), 'files/storage_public');
                $this->addDirectoryToZip($zip, public_path('uploads'), 'files/public_uploads');
                $this->addDirectoryToZip($zip, resource_path('views/pages'), 'files/file_pages');
            }

            if ($includeCode) {
                $this->addSourceCodeToZip($zip);
            }

            $zip->close();
        }

        if ($saveToArchive) {
            $this->removeDir($tmpDir);
        } else {
            // پاک‌کردن فایل‌های میانی در صورت دانلود مستقیم؛ فایل نهایی پس از ارسال پاک می‌شود
            foreach ([$sqlPath, $jsonPath] as $tf) {
                if ($tf !== $finalPath && file_exists($tf)) {
                    @unlink($tf);
                }
            }
        }

        return [
            'path' => $finalPath,
            'filename' => $finalFilename,
            'format' => $format,
            'size' => @filesize($finalPath) ?: 0,
            'tables_count' => count($tables),
            'total_rows' => $stats['total_rows'],
            'temp_dir' => $saveToArchive ? null : $tmpDir,
        ];
    }

    /**
     * خلاصه آمار داده‌های قابل بکاپ برای هر مشتری/خریدار
     */
    public function getCustomerBackupSummary(int $userId): array
    {
        $ownedWorkspaces = $this->getOwnedWorkspaces($userId);
        $ownedWsIds = $ownedWorkspaces->pluck('id')->map(fn ($v) => (int) $v)->all();

        $membersCount = 0;
        if (Schema::hasTable('core_memberships')) {
            $membersCount = $ownedWsIds !== []
                ? (int) DB::table('core_memberships')->whereIn('workspace_id', $ownedWsIds)->count()
                : (int) DB::table('core_memberships')->where('user_id', $userId)->count();
        }

        $ordersCount = 0;
        if (Schema::hasTable('panel_orders')) {
            $ordersCount = (int) DB::table('panel_orders')
                ->where(function ($q) use ($userId, $ownedWsIds) {
                    $q->where('user_id', $userId);
                    if ($ownedWsIds !== []) {
                        $q->orWhereIn('workspace_id', $ownedWsIds);
                    }
                })
                ->count();
        }

        $walletTxCount = 0;
        $payoutCount = 0;
        $accountId = Schema::hasTable('core_public_accounts')
            ? (int) DB::table('core_public_accounts')->where('user_id', $userId)->value('id')
            : 0;
        if ($accountId > 0) {
            if (Schema::hasTable('core_wallet_transactions')) {
                $walletTxCount = (int) DB::table('core_wallet_transactions')->where('public_account_id', $accountId)->count();
            }
            if (Schema::hasTable('core_payout_requests')) {
                $payoutCount = (int) DB::table('core_payout_requests')->where('public_account_id', $accountId)->count();
            }
        }

        $referralsCount = (Schema::hasTable('users') && Schema::hasColumn('users', 'referred_by_user_id'))
            ? (int) DB::table('users')->where('referred_by_user_id', $userId)->count()
            : 0;

        return [
            'owned_workspaces' => $ownedWorkspaces,
            'owned_workspace_ids' => $ownedWsIds,
            'members_count' => $membersCount,
            'orders_count' => $ordersCount,
            'wallet_tx_count' => $walletTxCount,
            'payouts_count' => $payoutCount,
            'referrals_count' => $referralsCount,
        ];
    }

    /**
     * تولید بکاپ ایزوله و اختصاصی برای یک مشتری / خریدار پنل (فقط اطلاعات متعلق به خودش)
     */
    public function createCustomerBackup(
        int $userId,
        ?int $workspaceId = null,
        string $format = 'zip',
        ?int $actorId = null
    ): array {
        @set_time_limit(0);
        $format = in_array($format, ['zip', 'sql', 'json'], true) ? $format : 'zip';
        if ($format === 'zip' && !class_exists(\ZipArchive::class)) {
            throw new \RuntimeException('افزونه ZipArchive روی PHP فعال نیست؛ از فرمت SQL یا JSON استفاده کنید.');
        }

        $dataset = $this->collectCustomerDataset($userId, $workspaceId);
        $env = $this->environmentInfo();
        $stamp = date('Ymd-His');
        $wsSuffix = $workspaceId ? "-ws{$workspaceId}" : '';
        $prefix = "sazeh-customer-u{$userId}{$wsSuffix}-{$stamp}";

        $tmpDir = $this->makeTempDir();
        $finalFilename = "{$prefix}.{$format}";
        $finalPath = $tmpDir . DIRECTORY_SEPARATOR . $finalFilename;

        $manifest = [
            'backup_type' => 'customer_isolated',
            'created_at' => now()->toIso8601String(),
            'user_id' => $userId,
            'workspace_id' => $workspaceId,
            'actor_id' => $actorId ?? $userId,
            'env_type' => $env['env_type'],
            'operating_mode' => $env['operating_mode'],
            'counts' => array_map(fn ($rows) => count($rows), $dataset['tables']),
        ];

        $jsonPayload = [
            'manifest' => $manifest,
            'tables' => $dataset['tables'],
        ];

        if ($format === 'json') {
            file_put_contents(
                $finalPath,
                json_encode($jsonPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}'
            );
        } elseif ($format === 'sql') {
            $this->writeCustomerSqlFile($finalPath, $dataset['tables'], $manifest, $env);
        } else {
            $sqlPath = $tmpDir . DIRECTORY_SEPARATOR . 'customer-data.sql';
            $jsonPath = $tmpDir . DIRECTORY_SEPARATOR . 'customer-data.json';

            $this->writeCustomerSqlFile($sqlPath, $dataset['tables'], $manifest, $env);
            file_put_contents(
                $jsonPath,
                json_encode($jsonPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}'
            );

            $zip = new \ZipArchive();
            if ($zip->open($finalPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
                $this->removeDir($tmpDir);
                throw new \RuntimeException('امکان ایجاد فایل ZIP مشتری وجود ندارد.');
            }

            $zip->addFromString(
                'manifest.json',
                json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}'
            );
            $zip->addFile($jsonPath, 'customer-data.json');
            $zip->addFile($sqlPath, 'customer-data.sql');

            foreach ([
                'panel_orders' => 'csv/orders.csv',
                'panel_transactions' => 'csv/transactions.csv',
                'core_wallet_transactions' => 'csv/wallet-transactions.csv',
                'core_payout_requests' => 'csv/payout-requests.csv',
                'core_memberships' => 'csv/memberships.csv',
                'referred_users_summary' => 'csv/referrals.csv',
            ] as $tblKey => $csvEntry) {
                $rows = $dataset['tables'][$tblKey] ?? [];
                if ($rows !== []) {
                    $zip->addFromString($csvEntry, $this->rowsToCsvString($rows));
                }
            }

            // فایل‌های اختصاصی فضای کاری مالک (در صورت وجود)
            foreach ($dataset['owned_workspace_ids'] as $wsId) {
                $this->addDirectoryToZip(
                    $zip,
                    storage_path("app/public/workspaces/{$wsId}"),
                    "files/workspace-{$wsId}"
                );
            }

            $zip->addFromString(
                'README.txt',
                "پشتیبان اختصاصی اطلاعات حساب کاربری و فضای کاری شما\nتاریخ تولید: " . now()->format('Y-m-d H:i:s') . "\n"
            );
            $zip->close();

            @unlink($sqlPath);
            @unlink($jsonPath);
        }

        return [
            'path' => $finalPath,
            'filename' => $finalFilename,
            'format' => $format,
            'size' => @filesize($finalPath) ?: 0,
            'counts' => $manifest['counts'],
            'temp_dir' => $tmpDir,
        ];
    }

    public function listStoredBackups(): array
    {
        $dir = $this->storageDir();
        $retentionDays = max(1, (int) $this->settings->get('maintenance', 'backup_retention_days', 14));
        $cutoff = time() - ($retentionDays * 86400);
        $items = [];

        foreach (@scandir($dir) ?: [] as $fn) {
            if ($fn === '.' || $fn === '..' || $fn === '.htaccess') {
                continue;
            }
            $full = $dir . DIRECTORY_SEPARATOR . $fn;
            if (!is_file($full)) {
                continue;
            }
            $ext = strtolower(pathinfo($fn, PATHINFO_EXTENSION));
            if (!in_array($ext, ['zip', 'sql', 'json'], true)) {
                continue;
            }
            $mtime = @filemtime($full) ?: time();
            $size = @filesize($full) ?: 0;
            $items[] = [
                'filename' => $fn,
                'format' => $ext,
                'scope' => str_starts_with($fn, 'sazeh-customer-') ? 'customer' : 'full',
                'is_safety' => str_starts_with($fn, 'pre-restore-'),
                'size_bytes' => $size,
                'size_human' => $this->formatBytes($size),
                'created_ts' => $mtime,
                'created_at' => date('Y-m-d H:i:s', $mtime),
                'is_expired' => $mtime < $cutoff,
            ];
        }

        usort($items, static fn (array $a, array $b) => $b['created_ts'] <=> $a['created_ts']);
        return $items;
    }

    public function resolveStoredBackupPath(string $filename): ?string
    {
        $clean = basename(trim($filename));
        if ($clean === '' || !preg_match('/^[a-zA-Z0-9._-]+\.(zip|sql|json)$/i', $clean)) {
            return null;
        }
        $full = $this->storageDir() . DIRECTORY_SEPARATOR . $clean;
        return is_file($full) ? $full : null;
    }

    public function deleteStoredBackup(string $filename): bool
    {
        $path = $this->resolveStoredBackupPath($filename);
        if (!$path) {
            return false;
        }
        return @unlink($path);
    }

    public function cleanupExpiredBackups(?int $retentionDays = null): int
    {
        $days = $retentionDays ?? max(1, (int) $this->settings->get('maintenance', 'backup_retention_days', 14));
        $cutoff = time() - ($days * 86400);
        $deleted = 0;

        foreach ($this->listStoredBackups() as $item) {
            if ($item['created_ts'] < $cutoff && !$item['is_safety']) {
                if ($this->deleteStoredBackup($item['filename'])) {
                    $deleted++;
                }
            }
        }

        return $deleted;
    }

    /**
     * بازیابی ایمن کل بکاپ (ابتدا بکاپ ایمنی از وضعیت فعلی ذخیره می‌شود)
     */
    public function restoreFromFile(string $filePath, string $extension, ?int $actorId = null): array
    {
        @set_time_limit(0);
        if (!is_file($filePath)) {
            throw new \RuntimeException('فایل بکاپ یافت نشد.');
        }

        $ext = strtolower(trim($extension));
        if (!in_array($ext, ['zip', 'sql', 'json'], true)) {
            throw new \InvalidArgumentException('فرمت بکاپ باید ZIP، SQL یا JSON باشد.');
        }

        // بکاپ ایمنی خودکار پیش از هر بازیابی
        $safety = $this->createFullBackup('sql', false, true, $actorId);
        $safetyNewName = 'pre-restore-' . date('Ymd-His') . '.sql';
        $safetyNewPath = $this->storageDir() . DIRECTORY_SEPARATOR . $safetyNewName;
        @rename($safety['path'], $safetyNewPath);

        $tmpDir = null;
        $restoredStatements = 0;
        $restoredTables = 0;

        try {
            if ($ext === 'zip') {
                if (!class_exists(\ZipArchive::class)) {
                    throw new \RuntimeException('افزونه ZipArchive برای باز کردن بکاپ ZIP فعال نیست.');
                }
                $tmpDir = $this->makeTempDir();
                $this->extractZipSafely($filePath, $tmpDir);

                $sqlCandidate = $tmpDir . DIRECTORY_SEPARATOR . 'database.sql';
                $jsonCandidate = $tmpDir . DIRECTORY_SEPARATOR . 'data.json';

                if (is_file($sqlCandidate)) {
                    $restoredStatements = $this->executeSqlFile($sqlCandidate);
                } elseif (is_file($jsonCandidate)) {
                    $res = $this->restoreJsonFile($jsonCandidate);
                    $restoredTables = $res['tables'];
                    $restoredStatements = $res['rows'];
                } else {
                    throw new \RuntimeException('در داخل فایل ZIP هیچ فایل database.sql یا data.json یافت نشد.');
                }

                // بازیابی فایل‌های آپلودشده در صورت وجود داخل آرشیو
                $extractedPublic = $tmpDir . DIRECTORY_SEPARATOR . 'files' . DIRECTORY_SEPARATOR . 'storage_public';
                if (is_dir($extractedPublic)) {
                    $this->copyDirectory($extractedPublic, storage_path('app/public'));
                }
            } elseif ($ext === 'sql') {
                $restoredStatements = $this->executeSqlFile($filePath);
            } else {
                $res = $this->restoreJsonFile($filePath);
                $restoredTables = $res['tables'];
                $restoredStatements = $res['rows'];
            }
        } finally {
            if ($tmpDir) {
                $this->removeDir($tmpDir);
            }
        }

        try {
            Cache::flush();
        } catch (\Throwable) {
        }

        return [
            'safety_backup' => $safetyNewName,
            'statements' => $restoredStatements,
            'tables' => $restoredTables,
        ];
    }

    /**
     * بازیابی ایمن و غیرمالی بکاپ برای خود مشتری/خریدار اشتراک
     * بخش‌های مالی (کیف پول، تسویه، سفارش‌ها، پرداخت‌ها، پلن و وضعیت اشتراک، رمز عبور و نقش مدیر کل) هرگز تغییر نمی‌کنند.
     */
    public function restoreCustomerNonFinancialBackup(
        int $userId,
        string $filePath,
        string $extension,
        ?int $targetWorkspaceId = null,
        array $sections = []
    ): array {
        @set_time_limit(0);
        if ($userId <= 0 || !is_file($filePath)) {
            throw new \RuntimeException('فایل پشتیبان برای بازیابی یافت نشد.');
        }

        $ext = strtolower(trim($extension));
        if ($ext === 'sql') {
            throw new \InvalidArgumentException('برای حفظ امنیت و جلوگیری از تغییر داده‌های مالی، بازیابی توسط خریدار فقط با فایل ZIP یا JSON بکاپ اختصاصی مجاز است.');
        }
        if (!in_array($ext, ['zip', 'json'], true)) {
            throw new \InvalidArgumentException('فرمت فایل باید ZIP یا JSON باشد.');
        }

        $ownedAll = $this->getOwnedWorkspaces($userId);
        $ownedWsIds = $ownedAll->pluck('id')->map(fn ($v) => (int) $v)->all();

        if ($targetWorkspaceId !== null && $targetWorkspaceId > 0) {
            if (!in_array($targetWorkspaceId, $ownedWsIds, true)) {
                throw new \RuntimeException('شما مالک فضای کاری انتخاب‌شده نیستید و مجاز به بازیابی روی آن نمی‌باشید.');
            }
            $allowedWsIds = [$targetWorkspaceId];
        } else {
            $allowedWsIds = $ownedWsIds;
        }

        $optProfile = (bool) ($sections['profile'] ?? true);
        $optWorkspace = (bool) ($sections['workspace_settings'] ?? true);
        $optContact = (bool) ($sections['contact_page'] ?? true);
        $optRolesMembers = (bool) ($sections['roles_members'] ?? true);
        $optFiles = (bool) ($sections['files'] ?? true);

        $tmpDir = null;
        $jsonPath = $filePath;

        try {
            if ($ext === 'zip') {
                if (!class_exists(\ZipArchive::class)) {
                    throw new \RuntimeException('افزونه ZipArchive برای خواندن بکاپ ZIP فعال نیست؛ فایل JSON را آپلود کنید.');
                }
                $tmpDir = $this->makeTempDir();
                $this->extractZipSafely($filePath, $tmpDir);

                $candidate = $tmpDir . DIRECTORY_SEPARATOR . 'customer-data.json';
                if (!is_file($candidate)) {
                    throw new \RuntimeException('درون این فایل ZIP فایل استاندارد customer-data.json یافت نشد (بکاپ باید از بخش پشتیبان‌گیری مشتری تهیه شده باشد).');
                }
                $jsonPath = $candidate;
            }

            $raw = @file_get_contents($jsonPath);
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            if (!is_array($decoded) || !isset($decoded['tables']) || !is_array($decoded['tables'])) {
                throw new \RuntimeException('ساختار فایل JSON نامعتبر است.');
            }
            $manifestType = (string) ($decoded['manifest']['backup_type'] ?? '');
            if ($manifestType !== '' && $manifestType !== 'customer_isolated') {
                throw new \RuntimeException('این فایل مربوط به بکاپ کل سایت است؛ خریدار فقط می‌تواند بکاپ اختصاصی خودش را بازیابی کند.');
            }

            // ذخیره خودکار نسخه ایمنی قبل از تغییر داده‌های فعلی مشتری
            $safetySnap = $this->createCustomerBackup($userId, $targetWorkspaceId, 'json', $userId);
            $safetyFilename = 'customer-pre-restore-u' . $userId . '-' . date('Ymd-His') . '.json';
            $safetyDest = $this->storageDir() . DIRECTORY_SEPARATOR . $safetyFilename;
            @copy($safetySnap['path'], $safetyDest);
            if (!empty($safetySnap['temp_dir'])) {
                $this->removeDir($safetySnap['temp_dir']);
            }

            $tables = $decoded['tables'];
            $stats = [
                'profile_updated' => false,
                'workspaces_updated' => 0,
                'settings_restored' => 0,
                'contact_pages_restored' => 0,
                'roles_restored' => 0,
                'members_restored' => 0,
                'files_restored' => 0,
                'safety_backup' => $safetyFilename,
            ];

            DB::transaction(function () use (
                $userId,
                $allowedWsIds,
                $tables,
                $optProfile,
                $optWorkspace,
                $optContact,
                $optRolesMembers,
                &$stats
            ): void {
                // ۱) پروفایل غیرمالی خود کاربر (بدون دست‌زدن به رمز، نقش، موبایل، ایمیل، وضعیت و موجودی)
                if ($optProfile && !empty($tables['users']) && is_array($tables['users']) && Schema::hasTable('users')) {
                    $uRow = (array) ($tables['users'][0] ?? []);
                    $safeUserCols = [
                        'name', 'first_name', 'last_name', 'father_name', 'national_code',
                        'birth_date', 'gender', 'phone', 'country', 'province', 'city',
                        'postal_code', 'address',
                    ];
                    $update = [];
                    foreach ($safeUserCols as $col) {
                        if (array_key_exists($col, $uRow) && Schema::hasColumn('users', $col)) {
                            $update[$col] = $uRow[$col];
                        }
                    }
                    if ($update !== []) {
                        if (Schema::hasColumn('users', 'updated_at')) {
                            $update['updated_at'] = now();
                        }
                        DB::table('users')->where('id', $userId)->update($update);
                        $stats['profile_updated'] = true;
                    }
                }

                if ($allowedWsIds === []) {
                    return;
                }

                $resolveTargetWs = static function (?int $rowWsId) use ($allowedWsIds): ?int {
                    if ($rowWsId !== null && in_array($rowWsId, $allowedWsIds, true)) {
                        return $rowWsId;
                    }
                    if (count($allowedWsIds) === 1) {
                        return $allowedWsIds[0];
                    }
                    return null;
                };

                // ۲) نام و تنظیمات غیرمالی فضای کاری (بدون دست‌زدن به plan_id، status، owner_id)
                if ($optWorkspace) {
                    if (!empty($tables['core_workspaces']) && is_array($tables['core_workspaces']) && Schema::hasTable('core_workspaces')) {
                        foreach ($tables['core_workspaces'] as $wsRow) {
                            $wsArr = (array) $wsRow;
                            $tWsId = $resolveTargetWs(isset($wsArr['id']) ? (int) $wsArr['id'] : null);
                            if (!$tWsId) {
                                continue;
                            }
                            $wsUpdate = [];
                            if (isset($wsArr['name']) && trim((string) $wsArr['name']) !== '') {
                                $wsUpdate['name'] = mb_substr(trim((string) $wsArr['name']), 0, 190);
                            }
                            if (array_key_exists('settings', $wsArr) && Schema::hasColumn('core_workspaces', 'settings')) {
                                $wsUpdate['settings'] = $wsArr['settings'];
                            }
                            if ($wsUpdate !== []) {
                                $wsUpdate['updated_at'] = now();
                                DB::table('core_workspaces')
                                    ->where('id', $tWsId)
                                    ->where('owner_id', $userId)
                                    ->update($wsUpdate);
                                $stats['workspaces_updated']++;
                            }
                        }
                    }

                    if (!empty($tables['platform_settings']) && is_array($tables['platform_settings']) && Schema::hasTable('platform_settings')) {
                        foreach ($tables['platform_settings'] as $stRow) {
                            $st = (array) $stRow;
                            if (($st['scope'] ?? '') !== 'workspace') {
                                continue;
                            }
                            $tWsId = $resolveTargetWs(isset($st['scope_id']) ? (int) $st['scope_id'] : null);
                            $grp = trim((string) ($st['group_name'] ?? ''));
                            $key = trim((string) ($st['setting_key'] ?? ''));
                            if (!$tWsId || $grp === '' || $key === '') {
                                continue;
                            }
                            $exists = DB::table('platform_settings')
                                ->where('scope', 'workspace')
                                ->where('scope_id', $tWsId)
                                ->where('group_name', $grp)
                                ->where('setting_key', $key)
                                ->exists();
                            $payload = [
                                'setting_value' => $st['setting_value'] ?? null,
                                'setting_type' => $st['setting_type'] ?? 'string',
                                'is_encrypted' => (int) ($st['is_encrypted'] ?? 0),
                                'description' => $st['description'] ?? null,
                                'updated_at' => now(),
                            ];
                            if ($exists) {
                                DB::table('platform_settings')
                                    ->where('scope', 'workspace')
                                    ->where('scope_id', $tWsId)
                                    ->where('group_name', $grp)
                                    ->where('setting_key', $key)
                                    ->update($payload);
                            } else {
                                $payload['scope'] = 'workspace';
                                $payload['scope_id'] = $tWsId;
                                $payload['group_name'] = $grp;
                                $payload['setting_key'] = $key;
                                $payload['created_at'] = now();
                                DB::table('platform_settings')->insert($payload);
                            }
                            $stats['settings_restored']++;
                        }
                    }
                }

                // ۳) صفحه ارتباط با ما و آیتم‌های تماس فضای کاری
                if ($optContact && !empty($tables['core_contact_pages']) && is_array($tables['core_contact_pages']) && Schema::hasTable('core_contact_pages')) {
                    $itemsByOldPage = [];
                    if (!empty($tables['core_contact_items']) && is_array($tables['core_contact_items'])) {
                        foreach ($tables['core_contact_items'] as $ciRow) {
                            $ci = (array) $ciRow;
                            $oldPid = (int) ($ci['contact_page_id'] ?? 0);
                            if ($oldPid > 0) {
                                $itemsByOldPage[$oldPid][] = $ci;
                            }
                        }
                    }

                    foreach ($tables['core_contact_pages'] as $cpRow) {
                        $cp = (array) $cpRow;
                        if (($cp['scope'] ?? '') !== 'workspace') {
                            continue;
                        }
                        $tWsId = $resolveTargetWs(isset($cp['workspace_id']) ? (int) $cp['workspace_id'] : null);
                        if (!$tWsId) {
                            continue;
                        }

                        $existingPage = DB::table('core_contact_pages')
                            ->where('scope', 'workspace')
                            ->where('workspace_id', $tWsId)
                            ->first();

                        $pageData = [
                            'title' => $cp['title'] ?? 'ارتباط با مجموعه ما',
                            'subtitle' => $cp['subtitle'] ?? null,
                            'address' => $cp['address'] ?? null,
                            'working_hours' => $cp['working_hours'] ?? null,
                            'is_enabled' => (int) ($cp['is_enabled'] ?? 1),
                            'updated_at' => now(),
                        ];

                        if ($existingPage) {
                            $targetPageId = (int) $existingPage->id;
                            DB::table('core_contact_pages')->where('id', $targetPageId)->update($pageData);
                        } else {
                            $pageData['scope'] = 'workspace';
                            $pageData['workspace_id'] = $tWsId;
                            $pageData['created_at'] = now();
                            $targetPageId = (int) DB::table('core_contact_pages')->insertGetId($pageData);
                        }

                        $oldPageId = (int) ($cp['id'] ?? 0);
                        if (Schema::hasTable('core_contact_items') && isset($itemsByOldPage[$oldPageId])) {
                            DB::table('core_contact_items')->where('contact_page_id', $targetPageId)->delete();
                            foreach ($itemsByOldPage[$oldPageId] as $ci) {
                                DB::table('core_contact_items')->insert([
                                    'contact_page_id' => $targetPageId,
                                    'kind' => $ci['kind'] ?? 'phone',
                                    'platform_key' => $ci['platform_key'] ?? null,
                                    'label' => $ci['label'] ?? '',
                                    'phone' => $ci['phone'] ?? null,
                                    'extension' => $ci['extension'] ?? null,
                                    'url' => $ci['url'] ?? null,
                                    'logo_url' => $ci['logo_url'] ?? null,
                                    'is_active' => (int) ($ci['is_active'] ?? 1),
                                    'sort_order' => (int) ($ci['sort_order'] ?? 0),
                                    'created_at' => now(),
                                    'updated_at' => now(),
                                ]);
                            }
                        }

                        $stats['contact_pages_restored']++;
                    }
                }

                // ۴) نقش‌های غیرسیستمی و اعضای تیم فضای کاری (بدون دست‌زدن به grants_all یا مالکیت فضا)
                if ($optRolesMembers && Schema::hasTable('core_roles')) {
                    $roleIdMap = [];
                    if (!empty($tables['core_roles']) && is_array($tables['core_roles'])) {
                        foreach ($tables['core_roles'] as $rRow) {
                            $r = (array) $rRow;
                            $tWsId = $resolveTargetWs(isset($r['workspace_id']) ? (int) $r['workspace_id'] : null);
                            $rKey = trim((string) ($r['key'] ?? ''));
                            if (!$tWsId || $rKey === '') {
                                continue;
                            }
                            $oldRoleId = (int) ($r['id'] ?? 0);
                            $existingRole = DB::table('core_roles')
                                ->where('panel', 'workspace')
                                ->where('workspace_id', $tWsId)
                                ->where('key', $rKey)
                                ->first();

                            if ($existingRole) {
                                if (!(bool) ($existingRole->is_system ?? false)) {
                                    DB::table('core_roles')->where('id', $existingRole->id)->update([
                                        'title' => $r['title'] ?? $existingRole->title,
                                        'description' => $r['description'] ?? $existingRole->description,
                                        'grants_all' => 0,
                                        'start_route' => $r['start_route'] ?? $existingRole->start_route,
                                        'updated_at' => now(),
                                    ]);
                                }
                                if ($oldRoleId > 0) {
                                    $roleIdMap[$oldRoleId] = (int) $existingRole->id;
                                }
                            } else {
                                if ((bool) ($r['is_system'] ?? false) || (bool) ($r['grants_all'] ?? false)) {
                                    continue;
                                }
                                $newRoleId = (int) DB::table('core_roles')->insertGetId([
                                    'panel' => 'workspace',
                                    'workspace_id' => $tWsId,
                                    'scope_key' => $r['scope_key'] ?? ('ws_' . $tWsId . '_' . $rKey),
                                    'key' => $rKey,
                                    'title' => $r['title'] ?? $rKey,
                                    'description' => $r['description'] ?? null,
                                    'grants_all' => 0,
                                    'is_system' => 0,
                                    'start_route' => $r['start_route'] ?? null,
                                    'module' => $r['module'] ?? null,
                                    'created_at' => now(),
                                    'updated_at' => now(),
                                ]);
                                if ($oldRoleId > 0) {
                                    $roleIdMap[$oldRoleId] = $newRoleId;
                                }
                                $stats['roles_restored']++;
                            }
                        }
                    }

                    if (!empty($tables['core_memberships']) && is_array($tables['core_memberships']) && Schema::hasTable('core_memberships')) {
                        foreach ($tables['core_memberships'] as $mRow) {
                            $m = (array) $mRow;
                            $tWsId = $resolveTargetWs(isset($m['workspace_id']) ? (int) $m['workspace_id'] : null);
                            $memberUserId = (int) ($m['user_id'] ?? 0);
                            if (!$tWsId || $memberUserId <= 0 || $memberUserId === $userId) {
                                continue;
                            }
                            if (!DB::table('users')->where('id', $memberUserId)->exists()) {
                                continue;
                            }
                            $oldRoleId = (int) ($m['role_id'] ?? 0);
                            $mappedRoleId = $roleIdMap[$oldRoleId] ?? null;
                            if ($mappedRoleId === null && $oldRoleId > 0) {
                                $validRole = DB::table('core_roles')
                                    ->where('id', $oldRoleId)
                                    ->where('panel', 'workspace')
                                    ->where(function ($q) use ($tWsId) {
                                        $q->where('workspace_id', $tWsId)->orWhereNull('workspace_id');
                                    })
                                    ->where('grants_all', 0)
                                    ->value('id');
                                $mappedRoleId = $validRole ? (int) $validRole : null;
                            }
                            if ($mappedRoleId === null) {
                                continue;
                            }

                            $memberStatus = in_array((string) ($m['status'] ?? 'active'), ['active', 'suspended'], true)
                                ? (string) $m['status']
                                : 'active';

                            $existsMem = DB::table('core_memberships')
                                ->where('workspace_id', $tWsId)
                                ->where('user_id', $memberUserId)
                                ->first();

                            if ($existsMem) {
                                DB::table('core_memberships')->where('id', $existsMem->id)->update([
                                    'role_id' => $mappedRoleId,
                                    'status' => $memberStatus,
                                    'deleted_at' => $m['deleted_at'] ?? null,
                                    'updated_at' => now(),
                                ]);
                            } else {
                                DB::table('core_memberships')->insert([
                                    'workspace_id' => $tWsId,
                                    'user_id' => $memberUserId,
                                    'role_id' => $mappedRoleId,
                                    'status' => $memberStatus,
                                    'invited_by' => $userId,
                                    'created_at' => now(),
                                    'updated_at' => now(),
                                    'deleted_at' => $m['deleted_at'] ?? null,
                                ]);
                            }
                            $stats['members_restored']++;
                        }
                    }
                }
            });

            // ۵) بازیابی فایل‌های امن فضای کاری (در صورت آپلود ZIP و وجود پوشه files/workspace-{id})
            if ($ext === 'zip' && $optFiles && $tmpDir && $allowedWsIds !== []) {
                $safeExts = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf', 'txt', 'csv', 'json', 'doc', 'docx', 'xls', 'xlsx'];
                foreach ($allowedWsIds as $wsId) {
                    $srcWsDir = $tmpDir . DIRECTORY_SEPARATOR . 'files' . DIRECTORY_SEPARATOR . 'workspace-' . $wsId;
                    if (!is_dir($srcWsDir)) {
                        continue;
                    }
                    $realSrc = realpath($srcWsDir);
                    if (!$realSrc) {
                        continue;
                    }
                    $dstWsDir = storage_path("app/public/workspaces/{$wsId}");
                    $it = new \RecursiveIteratorIterator(
                        new \RecursiveDirectoryIterator($realSrc, \FilesystemIterator::SKIP_DOTS)
                    );
                    foreach ($it as $file) {
                        /** @var \SplFileInfo $file */
                        if (!$file->isFile()) {
                            continue;
                        }
                        $fExt = strtolower($file->getExtension());
                        if (!in_array($fExt, $safeExts, true)) {
                            continue;
                        }
                        $realFile = $file->getRealPath();
                        if (!$realFile) {
                            continue;
                        }
                        $srcPrefix = rtrim(str_replace('\\', '/', $realSrc), '/') . '/';
                        $normFile = str_replace('\\', '/', $realFile);
                        if (!str_starts_with($normFile, $srcPrefix)) {
                            continue;
                        }
                        $rel = ltrim(substr($normFile, strlen($srcPrefix)), '/');
                        if ($rel === '' || str_contains($rel, '..')) {
                            continue;
                        }
                        $targetFile = $dstWsDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
                        $targetParent = dirname($targetFile);
                        if (!is_dir($targetParent)) {
                            @mkdir($targetParent, 0755, true);
                        }
                        if (@copy($realFile, $targetFile)) {
                            $stats['files_restored']++;
                        }
                    }
                }
            }

            if (Schema::hasTable('core_audit_logs') && $allowedWsIds !== []) {
                try {
                    DB::table('core_audit_logs')->insert([
                        'workspace_id' => $allowedWsIds[0],
                        'actor_id' => $userId,
                        'action' => 'workspace.backup.restore_non_financial',
                        'subject_type' => 'workspace_backup',
                        'subject_id' => $allowedWsIds[0],
                        'meta' => json_encode($stats, JSON_UNESCAPED_UNICODE),
                        'ip' => request()?->ip(),
                        'user_agent' => mb_substr((string) (request()?->userAgent() ?? ''), 0, 250),
                        'created_at' => now(),
                    ]);
                } catch (\Throwable) {
                }
            }

            return $stats;
        } finally {
            if ($tmpDir) {
                $this->removeDir($tmpDir);
            }
        }
    }

    private function getOwnedWorkspaces(int $userId)
    {
        if (!Schema::hasTable('core_workspaces')) {
            return collect();
        }
        return DB::table('core_workspaces')
            ->where('owner_id', $userId)
            ->orderBy('id')
            ->get();
    }

    private function collectCustomerDataset(int $userId, ?int $workspaceId = null): array
    {
        $ownedAll = $this->getOwnedWorkspaces($userId);
        if ($workspaceId !== null && $workspaceId > 0) {
            $owned = $ownedAll->where('id', $workspaceId)->values();
            if ($owned->isEmpty()) {
                throw new \RuntimeException('شما مالک فضای کاری انتخاب‌شده نیستید و مجاز به دریافت بکاپ آن نمی‌باشید.');
            }
        } else {
            $owned = $ownedAll;
        }
        $ownedWsIds = $owned->pluck('id')->map(fn ($v) => (int) $v)->all();

        $tables = [];

        if (Schema::hasTable('users')) {
            $u = DB::table('users')->where('id', $userId)->first();
            if ($u) {
                $arr = (array) $u;
                unset($arr['password'], $arr['remember_token'], $arr['two_factor_secret']);
                $tables['users'] = [$arr];
            }
        }

        $accountId = 0;
        if (Schema::hasTable('core_public_accounts')) {
            $accRows = DB::table('core_public_accounts')->where('user_id', $userId)->get();
            if ($accRows->isNotEmpty()) {
                $accountId = (int) $accRows->first()->id;
                $tables['core_public_accounts'] = $accRows->map(fn ($r) => (array) $r)->all();
            }
        }

        if ($accountId > 0) {
            if (Schema::hasTable('core_wallets')) {
                $tables['core_wallets'] = DB::table('core_wallets')
                    ->where('public_account_id', $accountId)
                    ->get()->map(fn ($r) => (array) $r)->all();
            }
            if (Schema::hasTable('core_wallet_transactions')) {
                $tables['core_wallet_transactions'] = DB::table('core_wallet_transactions')
                    ->where('public_account_id', $accountId)
                    ->orderBy('id')
                    ->get()->map(fn ($r) => (array) $r)->all();
            }
            if (Schema::hasTable('core_payout_requests')) {
                $tables['core_payout_requests'] = DB::table('core_payout_requests')
                    ->where('public_account_id', $accountId)
                    ->orderBy('id')
                    ->get()->map(fn ($r) => (array) $r)->all();
            }
        }

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'referred_by_user_id')) {
            $refs = DB::table('users')
                ->where('referred_by_user_id', $userId)
                ->orderBy('id')
                ->get(['id', 'name', 'created_at']);
            $tables['referred_users_summary'] = $refs->map(fn ($r) => (array) $r)->all();
        }

        if ($ownedWsIds !== []) {
            $tables['core_workspaces'] = $owned->map(fn ($r) => (array) $r)->all();

            if (Schema::hasTable('core_memberships')) {
                $tables['core_memberships'] = DB::table('core_memberships')
                    ->whereIn('workspace_id', $ownedWsIds)
                    ->orderBy('id')
                    ->get()->map(fn ($r) => (array) $r)->all();
            }
            if (Schema::hasTable('core_roles')) {
                $tables['core_roles'] = DB::table('core_roles')
                    ->whereIn('workspace_id', $ownedWsIds)
                    ->orderBy('id')
                    ->get()->map(fn ($r) => (array) $r)->all();
            }
            if (Schema::hasTable('core_contact_pages')) {
                $pages = DB::table('core_contact_pages')
                    ->where('scope', 'workspace')
                    ->whereIn('workspace_id', $ownedWsIds)
                    ->get();
                $tables['core_contact_pages'] = $pages->map(fn ($r) => (array) $r)->all();
                $pageIds = $pages->pluck('id')->all();
                if ($pageIds !== [] && Schema::hasTable('core_contact_items')) {
                    $tables['core_contact_items'] = DB::table('core_contact_items')
                        ->whereIn('contact_page_id', $pageIds)
                        ->orderBy('id')
                        ->get()->map(fn ($r) => (array) $r)->all();
                }
            }
            if (Schema::hasTable('platform_settings')) {
                $tables['platform_settings'] = DB::table('platform_settings')
                    ->where('scope', 'workspace')
                    ->whereIn('scope_id', $ownedWsIds)
                    ->get()->map(fn ($r) => (array) $r)->all();
            }
            if (Schema::hasTable('core_audit_logs')) {
                $tables['core_audit_logs'] = DB::table('core_audit_logs')
                    ->whereIn('workspace_id', $ownedWsIds)
                    ->orderByDesc('id')
                    ->limit(2000)
                    ->get()->map(fn ($r) => (array) $r)->all();
            }
        } elseif (Schema::hasTable('core_memberships')) {
            $tables['core_memberships'] = DB::table('core_memberships')
                ->where('user_id', $userId)
                ->get()->map(fn ($r) => (array) $r)->all();
        }

        if (Schema::hasTable('panel_orders')) {
            $tables['panel_orders'] = DB::table('panel_orders')
                ->where(function ($q) use ($userId, $ownedWsIds) {
                    $q->where('user_id', $userId);
                    if ($ownedWsIds !== []) {
                        $q->orWhereIn('workspace_id', $ownedWsIds);
                    }
                })
                ->orderBy('id')
                ->get()->map(fn ($r) => (array) $r)->all();
        }

        if (Schema::hasTable('panel_transactions')) {
            $tables['panel_transactions'] = DB::table('panel_transactions')
                ->where(function ($q) use ($userId, $ownedWsIds) {
                    $q->where('user_id', $userId);
                    if ($ownedWsIds !== []) {
                        $q->orWhereIn('workspace_id', $ownedWsIds);
                    }
                })
                ->orderBy('id')
                ->get()->map(fn ($r) => (array) $r)->all();
        }

        // پشتیبانی خودکار از جداول افزونه‌های دامنه که دارای ستون workspace_id هستند
        if ($ownedWsIds !== []) {
            $alreadyCovered = [
                'core_workspaces', 'core_memberships', 'core_roles',
                'core_contact_pages', 'core_audit_logs', 'panel_orders', 'panel_transactions',
            ];
            foreach ($this->listDatabaseTables() as $tbl) {
                if (in_array($tbl, $alreadyCovered, true)) {
                    continue;
                }
                if (Schema::hasColumn($tbl, 'workspace_id')) {
                    $rows = DB::table($tbl)->whereIn('workspace_id', $ownedWsIds)->get();
                    if ($rows->isNotEmpty()) {
                        $tables[$tbl] = $rows->map(fn ($r) => (array) $r)->all();
                    }
                }
            }
        }

        return [
            'tables' => $tables,
            'owned_workspace_ids' => $ownedWsIds,
        ];
    }

    private function writeFullSqlFile(string $path, array $tables, array $env, ?int $actorId): array
    {
        $fh = fopen($path, 'wb');
        if (!$fh) {
            throw new \RuntimeException('امکان نوشتن فایل SQL موقت وجود ندارد.');
        }

        $driver = $env['db_driver'];
        $isMysql = in_array($driver, ['mysql', 'mariadb'], true);

        fwrite($fh, "-- =====================================================\n");
        fwrite($fh, "-- Sazeh Full Backup SQL\n");
        fwrite($fh, "-- Generated: " . now()->toIso8601String() . "\n");
        fwrite($fh, "-- Environment: {$env['env_label']}\n");
        fwrite($fh, "-- Operating Mode: {$env['operating_mode']}\n");
        fwrite($fh, "-- Driver: {$driver}\n");
        fwrite($fh, "-- Actor ID: " . ($actorId ?? 0) . "\n");
        fwrite($fh, "-- =====================================================\n\n");

        if ($isMysql) {
            fwrite($fh, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\nSET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n\n");
        } elseif ($driver === 'sqlite') {
            fwrite($fh, "PRAGMA foreign_keys = OFF;\nBEGIN TRANSACTION;\n\n");
        }

        $totalRows = 0;

        foreach ($tables as $table) {
            $qTable = $this->quoteIdentifier($table, $driver);
            fwrite($fh, "-- ----------------------------\n-- Table: {$table}\n-- ----------------------------\n");
            fwrite($fh, "DROP TABLE IF EXISTS {$qTable};\n");

            $createSql = $this->getCreateTableSql($table, $driver);
            if ($createSql !== null) {
                fwrite($fh, $createSql . ";\n\n");
            }

            if (in_array($table, self::TRANSIENT_DATA_TABLES, true)) {
                continue;
            }

            $columns = Schema::getColumnListing($table);
            if ($columns === []) {
                continue;
            }
            $quotedCols = implode(', ', array_map(fn ($c) => $this->quoteIdentifier($c, $driver), $columns));

            $offset = 0;
            $chunkSize = 200;
            while (true) {
                $rows = DB::table($table)->offset($offset)->limit($chunkSize)->get();
                if ($rows->isEmpty()) {
                    break;
                }
                $valuesSql = [];
                foreach ($rows as $row) {
                    $arr = (array) $row;
                    $vals = [];
                    foreach ($columns as $col) {
                        $vals[] = $this->quoteSqlValue($arr[$col] ?? null, $driver);
                    }
                    $valuesSql[] = '(' . implode(', ', $vals) . ')';
                    $totalRows++;
                }
                fwrite($fh, "INSERT INTO {$qTable} ({$quotedCols}) VALUES\n" . implode(",\n", $valuesSql) . ";\n");
                $offset += $chunkSize;
                if ($rows->count() < $chunkSize) {
                    break;
                }
            }
            fwrite($fh, "\n");
        }

        if ($isMysql) {
            fwrite($fh, "SET FOREIGN_KEY_CHECKS = 1;\n");
        } elseif ($driver === 'sqlite') {
            fwrite($fh, "COMMIT;\nPRAGMA foreign_keys = ON;\n");
        }

        fclose($fh);
        return ['total_rows' => $totalRows];
    }

    private function writeFullJsonFile(string $path, array $tables, array $env, array $stats, ?int $actorId): void
    {
        $fh = fopen($path, 'wb');
        if (!$fh) {
            throw new \RuntimeException('امکان نوشتن فایل JSON موقت وجود ندارد.');
        }

        $manifest = [
            'backup_type' => 'platform_full',
            'created_at' => now()->toIso8601String(),
            'actor_id' => $actorId,
            'environment' => $env,
            'tables_count' => count($tables),
            'total_rows' => $stats['total_rows'],
        ];

        fwrite($fh, "{\n");
        fwrite($fh, '  "manifest": ' . (json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}') . ",\n");
        fwrite($fh, "  \"tables\": {\n");

        $tableCount = count($tables);
        foreach (array_values($tables) as $idx => $table) {
            $commaTable = ($idx < $tableCount - 1) ? ',' : '';
            fwrite($fh, '    ' . json_encode($table) . ': [');

            if (!in_array($table, self::TRANSIENT_DATA_TABLES, true)) {
                $offset = 0;
                $chunkSize = 250;
                $firstRow = true;
                while (true) {
                    $rows = DB::table($table)->offset($offset)->limit($chunkSize)->get();
                    if ($rows->isEmpty()) {
                        break;
                    }
                    foreach ($rows as $r) {
                        $prefix = $firstRow ? "\n      " : ",\n      ";
                        $firstRow = false;
                        fwrite($fh, $prefix . (json_encode((array) $r, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}'));
                    }
                    $offset += $chunkSize;
                    if ($rows->count() < $chunkSize) {
                        break;
                    }
                }
                if (!$firstRow) {
                    fwrite($fh, "\n    ");
                }
            }

            fwrite($fh, ']' . $commaTable . "\n");
        }

        fwrite($fh, "  }\n}\n");
        fclose($fh);
    }

    private function writeCustomerSqlFile(string $path, array $tablesData, array $manifest, array $env): void
    {
        $driver = $env['db_driver'];
        $isMysql = in_array($driver, ['mysql', 'mariadb'], true);
        $fh = fopen($path, 'wb');
        if (!$fh) {
            throw new \RuntimeException('امکان ایجاد فایل SQL مشتری وجود ندارد.');
        }

        fwrite($fh, "-- Sazeh Isolated Customer Backup SQL\n");
        fwrite($fh, "-- User ID: {$manifest['user_id']} | Created: {$manifest['created_at']}\n");
        fwrite($fh, "-- Operating Mode: {$manifest['operating_mode']}\n\n");
        if ($isMysql) {
            fwrite($fh, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n");
        }

        foreach ($tablesData as $table => $rows) {
            if ($table === 'referred_users_summary' || empty($rows)) {
                continue;
            }
            $first = (array) $rows[0];
            $cols = array_keys($first);
            $qTable = $this->quoteIdentifier($table, $driver);
            $qCols = implode(', ', array_map(fn ($c) => $this->quoteIdentifier($c, $driver), $cols));
            $insertVerb = $isMysql ? 'INSERT IGNORE INTO' : ($driver === 'sqlite' ? 'INSERT OR IGNORE INTO' : 'INSERT INTO');

            fwrite($fh, "-- {$table} (" . count($rows) . " rows)\n");
            foreach (array_chunk($rows, 150) as $chunk) {
                $valBlocks = [];
                foreach ($chunk as $r) {
                    $arr = (array) $r;
                    $vals = [];
                    foreach ($cols as $c) {
                        $vals[] = $this->quoteSqlValue($arr[$c] ?? null, $driver);
                    }
                    $valBlocks[] = '(' . implode(', ', $vals) . ')';
                }
                $suffix = $driver === 'pgsql' ? ' ON CONFLICT DO NOTHING' : '';
                fwrite($fh, "{$insertVerb} {$qTable} ({$qCols}) VALUES\n" . implode(",\n", $valBlocks) . $suffix . ";\n\n");
            }
        }

        if ($isMysql) {
            fwrite($fh, "SET FOREIGN_KEY_CHECKS = 1;\n");
        }
        fclose($fh);
    }

    private function getCreateTableSql(string $table, string $driver): ?string
    {
        $conn = DB::connection();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $qTable = $this->quoteIdentifier($table, $driver);
            $rows = $conn->select("SHOW CREATE TABLE {$qTable}");
            if (!empty($rows)) {
                $arr = (array) $rows[0];
                return $arr['Create Table'] ?? (end($arr) ?: null);
            }
        } elseif ($driver === 'sqlite') {
            $row = $conn->selectOne("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = ?", [$table]);
            return $row && !empty($row->sql) ? (string) $row->sql : null;
        }
        return null;
    }

    private function quoteIdentifier(string $name, string $driver): string
    {
        $clean = str_replace(['`', '"'], '', $name);
        return $driver === 'pgsql' ? "\"{$clean}\"" : "`{$clean}`";
    }

    private function quoteSqlValue(mixed $val, string $driver): string
    {
        if ($val === null) {
            return 'NULL';
        }
        if (is_bool($val)) {
            return $driver === 'pgsql' ? ($val ? 'TRUE' : 'FALSE') : ($val ? '1' : '0');
        }
        if (is_int($val) || is_float($val)) {
            return (string) $val;
        }
        $str = (string) $val;
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $escaped = str_replace(
                ["\\", "\0", "\n", "\r", "'", "\"", "\x1a"],
                ["\\\\", "\\0", "\\n", "\\r", "\\'", "\\\"", "\\Z"],
                $str
            );
            return "'{$escaped}'";
        }
        return "'" . str_replace("'", "''", $str) . "'";
    }

    private function executeSqlFile(string $sqlPath): int
    {
        $content = @file_get_contents($sqlPath);
        if (!is_string($content) || trim($content) === '') {
            throw new \RuntimeException('فایل SQL خالی است.');
        }

        $conn = DB::connection();
        $driver = $conn->getDriverName();
        $statements = $this->splitSqlStatements($content);
        $executed = 0;

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $conn->unprepared('SET FOREIGN_KEY_CHECKS = 0;');
        } elseif ($driver === 'sqlite') {
            $conn->unprepared('PRAGMA foreign_keys = OFF;');
        }

        try {
            foreach ($statements as $stmt) {
                $trimmed = trim($stmt);
                if ($trimmed === '') {
                    continue;
                }
                $conn->unprepared($trimmed);
                $executed++;
            }
        } finally {
            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                $conn->unprepared('SET FOREIGN_KEY_CHECKS = 1;');
            } elseif ($driver === 'sqlite') {
                $conn->unprepared('PRAGMA foreign_keys = ON;');
            }
        }

        return $executed;
    }

    private function restoreJsonFile(string $jsonPath): array
    {
        $raw = @file_get_contents($jsonPath);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($decoded) || !isset($decoded['tables']) || !is_array($decoded['tables'])) {
            throw new \RuntimeException('ساختار فایل JSON بکاپ معتبر نیست (کلید tables یافت نشد).');
        }

        $conn = DB::connection();
        $driver = $conn->getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $conn->unprepared('SET FOREIGN_KEY_CHECKS = 0;');
        } elseif ($driver === 'sqlite') {
            $conn->unprepared('PRAGMA foreign_keys = OFF;');
        }

        $restoredTables = 0;
        $restoredRows = 0;

        try {
            foreach ($decoded['tables'] as $table => $rows) {
                if (!is_string($table) || !is_array($rows) || !Schema::hasTable($table)) {
                    continue;
                }
                if (in_array($table, self::TRANSIENT_DATA_TABLES, true)) {
                    continue;
                }
                DB::table($table)->delete();
                foreach (array_chunk($rows, 200) as $chunk) {
                    $cleanChunk = array_map(fn ($r) => (array) $r, $chunk);
                    DB::table($table)->insert($cleanChunk);
                    $restoredRows += count($cleanChunk);
                }
                $restoredTables++;
            }
        } finally {
            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                $conn->unprepared('SET FOREIGN_KEY_CHECKS = 1;');
            } elseif ($driver === 'sqlite') {
                $conn->unprepared('PRAGMA foreign_keys = ON;');
            }
        }

        return ['tables' => $restoredTables, 'rows' => $restoredRows];
    }

    /**
     * @return list<string>
     */
    private function splitSqlStatements(string $sql): array
    {
        $stmts = [];
        $buf = '';
        $len = strlen($sql);
        $inQuote = null;
        $inLineComment = false;
        $inBlockComment = false;

        for ($i = 0; $i < $len; $i++) {
            $ch = $sql[$i];
            $nx = $i + 1 < $len ? $sql[$i + 1] : '';

            if ($inLineComment) {
                if ($ch === "\n") {
                    $inLineComment = false;
                }
                continue;
            }
            if ($inBlockComment) {
                if ($ch === '*' && $nx === '/') {
                    $inBlockComment = false;
                    $i++;
                }
                continue;
            }
            if ($inQuote !== null) {
                $buf .= $ch;
                if ($ch === '\\' && $i + 1 < $len) {
                    $buf .= $sql[++$i];
                    continue;
                }
                if ($ch === $inQuote) {
                    if ($inQuote === "'" && $nx === "'") {
                        $buf .= $sql[++$i];
                    } else {
                        $inQuote = null;
                    }
                }
                continue;
            }

            if ($ch === '-' && $nx === '-') {
                $inLineComment = true;
                $i++;
                continue;
            }
            if ($ch === '/' && $nx === '*') {
                $inBlockComment = true;
                $i++;
                continue;
            }
            if ($ch === "'" || $ch === '"') {
                $inQuote = $ch;
                $buf .= $ch;
                continue;
            }
            if ($ch === ';') {
                if (trim($buf) !== '') {
                    $stmts[] = $buf;
                }
                $buf = '';
                continue;
            }
            $buf .= $ch;
        }
        if (trim($buf) !== '') {
            $stmts[] = $buf;
        }
        return $stmts;
    }

    private function rowsToCsvString(array $rows): string
    {
        if ($rows === []) {
            return '';
        }
        $fh = fopen('php://temp', 'r+');
        fwrite($fh, "\xEF\xBB\xBF");
        $headers = array_keys((array) $rows[0]);
        fputcsv($fh, $headers);
        foreach ($rows as $row) {
            $arr = (array) $row;
            $line = [];
            foreach ($headers as $h) {
                $v = $arr[$h] ?? '';
                $line[] = is_scalar($v) || $v === null ? (string) ($v ?? '') : json_encode($v, JSON_UNESCAPED_UNICODE);
            }
            fputcsv($fh, $line);
        }
        rewind($fh);
        $csv = stream_get_contents($fh) ?: '';
        fclose($fh);
        return $csv;
    }

    private function addSourceCodeToZip(\ZipArchive $zip): void
    {
        $codeDirs = ['app', 'packages', 'bootstrap', 'config', 'database', 'resources', 'routes', 'public'];
        $skipFragments = ['/vendor/', '/node_modules/', '/.git/', '/bootstrap/cache/', '/storage/', '/sazeh-backups/'];

        foreach ($codeDirs as $dirName) {
            $fullDir = base_path($dirName);
            $realBase = is_dir($fullDir) ? realpath($fullDir) : false;
            if (!$realBase) {
                continue;
            }
            $it = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($realBase, \FilesystemIterator::SKIP_DOTS)
            );
            foreach ($it as $file) {
                /** @var \SplFileInfo $file */
                if (!$file->isFile()) {
                    continue;
                }
                $filePath = $file->getRealPath();
                if (!$filePath) {
                    continue;
                }
                $norm = str_replace('\\', '/', $filePath);
                $skip = false;
                foreach ($skipFragments as $frag) {
                    if (str_contains($norm, $frag)) {
                        $skip = true;
                        break;
                    }
                }
                if ($skip) {
                    continue;
                }
                // از قراردادن فایل‌های زیپ یا آپلودهای تکراری داخل سورس کد جلوگیری می‌کنیم
                if ($dirName === 'public' && (str_contains($norm, '/public/uploads/') || str_ends_with(strtolower($norm), '.zip'))) {
                    continue;
                }
                $rel = ltrim(str_replace(['\\', str_replace('\\', '/', $realBase)], ['/', ''], $norm), '/');
                $zip->addFile($filePath, 'source_code/' . $dirName . '/' . $rel);
            }
        }

        foreach (['artisan', 'composer.json', 'composer.lock', 'package.json', 'vite.config.js', 'vite.config.ts', '.env.example', '.htaccess'] as $rootFile) {
            $path = base_path($rootFile);
            if (is_file($path)) {
                $zip->addFile($path, 'source_code/' . $rootFile);
            }
        }
    }

    private function addDirectoryToZip(\ZipArchive $zip, string $sourceDir, string $zipPrefix): void
    {
        if (!is_dir($sourceDir)) {
            return;
        }
        $realBase = realpath($sourceDir);
        if (!$realBase) {
            return;
        }
        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($realBase, \FilesystemIterator::SKIP_DOTS)
        );
        foreach ($it as $file) {
            /** @var \SplFileInfo $file */
            if (!$file->isFile()) {
                continue;
            }
            $filePath = $file->getRealPath();
            if (!$filePath) {
                continue;
            }
            $rel = ltrim(str_replace(['\\', $realBase], ['/', ''], $filePath), '/');
            // از قرارگیری پوشه بکاپ داخل خودش جلوگیری می‌کنیم
            if (str_contains($rel, 'sazeh-backups')) {
                continue;
            }
            $zip->addFile($filePath, rtrim($zipPrefix, '/') . '/' . $rel);
        }
    }

    private function copyDirectory(string $src, string $dst): void
    {
        if (!is_dir($src)) {
            return;
        }
        if (!is_dir($dst)) {
            @mkdir($dst, 0755, true);
        }
        foreach (@scandir($src) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $s = $src . DIRECTORY_SEPARATOR . $entry;
            $d = $dst . DIRECTORY_SEPARATOR . $entry;
            if (is_dir($s)) {
                $this->copyDirectory($s, $d);
            } else {
                @copy($s, $d);
            }
        }
    }

    private function extractZipSafely(string $filePath, string $destDir): void
    {
        $zip = new \ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new \RuntimeException('فایل ZIP قابل باز کردن نیست یا آسیب دیده است.');
        }

        try {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entryName = (string) $zip->getNameIndex($i);
                $norm = str_replace('\\', '/', $entryName);
                if (
                    $norm === ''
                    || str_contains($norm, "\0")
                    || str_starts_with($norm, '/')
                    || preg_match('/^[A-Za-z]:/', $norm)
                    || preg_match('#(^|/)\.\.(/|$)#', $norm)
                ) {
                    throw new \RuntimeException('فایل ZIP دارای مسیر ناامن است و برای حفظ امنیت رد شد.');
                }
            }

            if (!$zip->extractTo($destDir)) {
                throw new \RuntimeException('استخراج فایل ZIP با خطا مواجه شد.');
            }
        } finally {
            $zip->close();
        }
    }

    private function makeTempDir(): string
    {
        $dir = storage_path('app/sazeh-backups/.tmp-' . bin2hex(random_bytes(6)));
        @mkdir($dir, 0755, true);
        return $dir;
    }

    public function removeDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        foreach (@scandir($dir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $p = $dir . DIRECTORY_SEPARATOR . $entry;
            if (is_dir($p)) {
                $this->removeDir($p);
            } else {
                @unlink($p);
            }
        }
        @rmdir($dir);
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024, 1) . ' KB';
        }
        return $bytes . ' B';
    }

    private function fullRestoreReadme(array $env, bool $includeCode = false): string
    {
        $codeLine = $includeCode
            ? "- source_code/ : سورس کد کامل پروژه (app, packages, config, database, resources, routes, public بدون vendor و .env)\n"
            : '';
        return "پشتیبان کامل سامانه سازه ({$env['env_label']})\n"
            . "حالت بهره‌برداری: {$env['operating_mode_label']} ({$env['operating_mode']})\n"
            . "درایور دیتابیس: {$env['db_driver']}\n"
            . "تاریخ: " . now()->format('Y-m-d H:i:s') . "\n\n"
            . "محتویات آرشیو:\n"
            . "- database.sql : دامپ کامل ساختار و داده‌های دیتابیس\n"
            . "- data.json    : خروجی ساخت‌یافته JSON از تمام جداول\n"
            . "- files/       : فایل‌های آپلودشده و صفحات فایلی\n"
            . $codeLine . "\n"
            . "نحوه بازیابی:\n"
            . "۱) از منوی مدیریت ← «پشتیبان‌گیری کامل سایت» این فایل ZIP یا database.sql/data.json را آپلود و بازیابی کنید.\n"
            . "۲) یا در محیط لوکال/هاست فایل database.sql را مستقیماً در phpMyAdmin / MySQL ایمپورت کنید.\n"
            . ($includeCode ? "۳) برای راه‌اندازی سورس کد روی سرور جدید، محتویات source_code/ را کپی، .env را تنظیم و composer install اجرا کنید.\n" : '');
    }
}
