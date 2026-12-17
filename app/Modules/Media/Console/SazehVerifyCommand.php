<?php

namespace App\Modules\Media\Console;

use App\Modules\Media\Services\MediaService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class SazehVerifyCommand extends Command
{
    protected $signature = 'sazeh:verify
                            {--plugin= : بررسی متمرکز یک پلاگین مشخص با کلید یا نام پوشه}
                            {--strict-plugins : بازگرداندن کد خطا در صورت وجود هشدار در پلاگین‌ها}';

    protected $description = 'بررسی سلامت ماژول‌ها، مسیرهای مشتری، سرویس رسانه، سهمیه، Queue و منوهای سیستم';

    public function handle(MediaService $mediaService): int
    {
        $mediaService->ensureSchema();

        $checks = [
            ['روتر مشتریان عمومی (/customer/login)', Route::has('customer.login')],
            ['روتر ارتقا به فروشنده (/customer/upgrade)', Route::has('customer.upgrade')],
            ['روتر مدیریت فایل (/media)', Route::has('sazeh.media.index')],
            ['روتر مدیریت متمرکز رسانه و صف (/admin/media)', Route::has('admin.media.index')],
            ['جدول core_media_files', Schema::hasTable('core_media_files')],
            ['جدول صف jobs', Schema::hasTable('jobs')],
            ['جدول خطاهای صف failed_jobs', Schema::hasTable('failed_jobs')],
            ['قابل نوشتن بودن دیسک public', $this->isPublicDiskWritable()],
            ['نبود آیتم منسوخ site-settings.index در منوهای فعال', $this->hasNoOrphanedSiteSettings()],
            ['رجیستری افزونه‌های دامنه (DomainPluginRegistry)', app()->bound(\Sazeh\Core\Plugins\DomainPluginRegistry::class)],
            ['سرویس کدهای تخفیف (CouponService)', app()->bound(\App\Modules\Panels\Services\CouponService::class)],
            ['سرویس پرداخت یکپارچه (UnifiedCheckoutService)', app()->bound(\App\Modules\Panels\Services\UnifiedCheckoutService::class)],
            ['روتر مدیریت کدهای تخفیف (/admin/coupons)', Route::has('admin.coupons.index')],
            ['روتر بازگشت پرداخت یکپارچه (/panels/unified/callback)', Route::has('panels.unified.callback')],
            ['میان‌افزار وضعیت اشتراک (sazeh.subscribed)', $this->hasSubscribedMiddleware()],
            ['اتصال درگاه پیامک هسته به SmsManager', $this->isSmsManagerActive()],
            ['سرویس مرکز اعلان‌ها (NotificationService)', app()->bound(\App\Modules\Notifications\Services\NotificationService::class)],
            ['سرویس صفحه اصلی پلاگین‌ها (HomeResolverService)', app()->bound(\Sazeh\Core\Plugins\HomeResolverService::class)],
            ['روتر مدیریت اعلان‌ها (/admin/notifications)', Route::has('admin.notifications.index')],
            ['روتر صندوق اعلان کاربر (/notifications)', Route::has('sazeh.notifications.index')],
            ['روتر مدیریت افزونه‌های دامنه (/admin/plugins)', Route::has('admin.plugins.index')],
            ['سرویس وضعیت افزونه‌ها (PluginManifestService)', app()->bound(\Sazeh\Core\Plugins\PluginManifestService::class)],
            ['روتر تغییر وضعیت افزونه (/admin/plugins/{key}/toggle)', Route::has('admin.plugins.toggle')],
            ['روتر هوشمند صفحه اصلی ریشه (/)', Route::has('sazeh.root.home')],
            ['سرویس مرکزی سئو (SeoManager + SitemapRegistry)', app()->bound(\Sazeh\Core\Seo\SeoManager::class) && app()->bound(\Sazeh\Core\Seo\SitemapRegistry::class)],
            ['روترهای پویا /robots.txt و /sitemap.xml', Route::has('sazeh.seo.robots') && Route::has('sazeh.seo.sitemap')],
            ['جداسازی اجباری چندمستأجری (BelongsToWorkspace Trait)', trait_exists(\Sazeh\Core\Tenancy\Concerns\BelongsToWorkspace::class)],
            ['گذرگاه رویدادهای غیرمتمرکز و Feature Flags (EventBus / FeatureFlag)', app()->bound(\Sazeh\Core\Events\EventBusService::class) && app()->bound(\Sazeh\Core\Support\FeatureFlagService::class)],
            ['سیستم مستقل مدیریت لایسنس و مسیر /admin/license', app()->bound(\App\Modules\Licensing\Services\LicenseManagerService::class) && Route::has('admin.license.index')],
            ['نسخه‌بندی API و پایش سلامت سرویس (/api/v1/health)', Route::has('api.v1.health') && Route::has('api.v1.license.verify')],
            ['ثبت صفحات منو در رجیستری ماژول‌ها (Coupons / Plugins / Licensing / Notifications)', $this->areMenuPagesRegistered()],
            ['روتر کنسول مستقل مدیریت دیتابیس‌ها (/admin/databases)', Route::has('admin.databases.index')],
            ['روتر بازیابی مستقل دیتابیس پلاگین (/admin/backups/restore-plugin)', Route::has('admin.backups.restore.plugin')],
            ['سرویس صفحه شروع اختصاصی نقش‌ها (RoleStartPageService)', class_exists(\Sazeh\Core\Auth\RoleStartPageService::class)],
        ];

        $hasError = false;
        foreach ($checks as [$label, $ok]) {
            if ($ok) {
                $this->info('[OK] ' . $label);
            } else {
                $this->error('[FAIL] ' . $label);
                $hasError = true;
            }
        }

        $qStats = $mediaService->getQueueStats();
        if (file_exists(public_path('robots.txt'))) {
            $this->warn('[NOTE] فایل استاتیک public/robots.txt وجود دارد و مانع اجرای نسخه داینامیک می‌شود؛ برای فعال‌شدن کنترل از تنظیمات، آن را حذف کنید.');
        }
        $this->line('Queue connection: ' . $qStats['connection'] . ' | Pending jobs: ' . $qStats['pending'] . ' | Failed: ' . $qStats['failed']);

        $pluginAudit = $this->auditLocalPlugins(
            $this->option('plugin') ? trim((string) $this->option('plugin')) : null
        );
        if ($pluginAudit['failures'] > 0) {
            $hasError = true;
        }
        if ($this->option('strict-plugins') && $pluginAudit['warnings'] > 0) {
            $hasError = true;
        }

        return $hasError ? self::FAILURE : self::SUCCESS;
    }

    private function isPublicDiskWritable(): bool
    {
        try {
            $disk = Storage::disk('public');
            $testFile = 'sazeh-media/.healthcheck';
            $disk->put($testFile, 'ok');
            $ok = $disk->exists($testFile);
            $disk->delete($testFile);
            return $ok;
        } catch (\Throwable) {
            return false;
        }
    }

    private function hasNoOrphanedSiteSettings(): bool
    {
        try {
            if (!Schema::hasTable('core_menu_items')) {
                return true;
            }
            return !DB::table('core_menu_items')
                ->where('route', 'site-settings.index')
                ->whereNull('deleted_at')
                ->exists();
        } catch (\Throwable) {
            return true;
        }
    }

    private function hasSubscribedMiddleware(): bool
    {
        try {
            $router = app('router');
            if (method_exists($router, 'getMiddleware')) {
                $aliases = $router->getMiddleware();
                return isset($aliases['sazeh.subscribed']);
            }
        } catch (\Throwable) {
        }
        return false;
    }

    private function isSmsManagerActive(): bool
    {
        try {
            if (! interface_exists(\Sazeh\Core\Sms\SmsGateway::class)) {
                return false;
            }
            return app(\Sazeh\Core\Sms\SmsGateway::class) instanceof \App\Modules\Notifications\Services\SmsManager;
        } catch (\Throwable) {
            return false;
        }
    }

    private function areMenuPagesRegistered(): bool
    {
        try {
            if (! class_exists(\Sazeh\Core\Modules\ModuleRegistry::class)
                || ! app()->bound(\Sazeh\Core\Modules\ModuleRegistry::class)) {
                return false;
            }
            $registry = app(\Sazeh\Core\Modules\ModuleRegistry::class);
            foreach ([
                'admin.coupons.index',
                'admin.plugins.index',
                'admin.license.index',
                'admin.notifications.index',
                'sazeh.notifications.index',
            ] as $routeName) {
                if ($registry->page($routeName) === null) {
                    return false;
                }
            }
            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * بررسی خودکار سلامت و انطباق استاندارد همه پلاگین‌های محلی در app/Plugins/*
     *
     * @return array{checked: int, failures: int, warnings: int}
     */
    private function auditLocalPlugins(?string $onlyFilter = null): array
    {
        $pluginsRoot = base_path('app/Plugins');
        if (! is_dir($pluginsRoot)) {
            $this->line('Plugins: پوشه app/Plugins وجود ندارد (۰ پلاگین).');

            return ['checked' => 0, 'failures' => 0, 'warnings' => 0];
        }

        $entries = @scandir($pluginsRoot) ?: [];
        $dirs = [];
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $full = $pluginsRoot . DIRECTORY_SEPARATOR . $entry;
            if (! is_dir($full)) {
                continue;
            }
            if ($onlyFilter !== null && $onlyFilter !== '') {
                $needle = strtolower($onlyFilter);
                $snake = strtolower((string) preg_replace('/(?<!^)[A-Z]/', '_$0', $entry));
                if (strtolower($entry) !== $needle && $snake !== $needle) {
                    continue;
                }
            }
            $dirs[] = $entry;
        }

        if ($dirs === []) {
            $msg = $onlyFilter
                ? "Plugins: هیچ پلاگینی مطابق «{$onlyFilter}» در app/Plugins یافت نشد."
                : 'Plugins: هیچ پلاگین محلی در app/Plugins نصب نشده است.';
            $this->line($msg);

            return ['checked' => 0, 'failures' => $onlyFilter ? 1 : 0, 'warnings' => 0];
        }

        $this->newLine();
        $this->line('--- بررسی سلامت پلاگین‌های محلی (app/Plugins) ---');

        $requiredMethods = [
            'key',
            'supportedModes',
            'homeRoute',
            'settingsSchema',
            'publicActorRoles',
            'billableFeatures',
            'payableTypes',
            'domainEvents',
            'version',
            'minCoreVersion',
            'dependencies',
            'manifest',
        ];

        $registered = [];
        if (class_exists(\Sazeh\Core\Plugins\DomainPluginRegistry::class)
            && app()->bound(\Sazeh\Core\Plugins\DomainPluginRegistry::class)) {
            try {
                $registered = app(\Sazeh\Core\Plugins\DomainPluginRegistry::class)->all();
            } catch (\Throwable) {
                $registered = [];
            }
        }

        $dbMgr = (class_exists(\Sazeh\Core\Plugins\PluginDatabaseManager::class)
            && app()->bound(\Sazeh\Core\Plugins\PluginDatabaseManager::class))
            ? app(\Sazeh\Core\Plugins\PluginDatabaseManager::class)
            : null;

        $failures = 0;
        $warnings = 0;

        foreach ($dirs as $dirName) {
            $base = $pluginsRoot . DIRECTORY_SEPARATOR . $dirName;
            $pluginFile = $base . DIRECTORY_SEPARATOR . $dirName . 'Plugin.php';
            $providerFile = $base . DIRECTORY_SEPARATOR . $dirName . 'ServiceProvider.php';
            $moduleFile = $base . DIRECTORY_SEPARATOR . $dirName . 'Module.php';
            $snakeKey = strtolower((string) preg_replace('/(?<!^)[A-Z]/', '_$0', $dirName));
            $pluginFailures = [];
            $pluginWarnings = [];

            if (! is_file($pluginFile)) {
                $pluginFailures[] = "فایل {$dirName}Plugin.php یافت نشد";
            } else {
                $src = (string) @file_get_contents($pluginFile);
                if (str_contains($src, 'Sazeh\\Core\\Plugins\\Contracts\\')) {
                    $pluginFailures[] = 'فضای نام نادرست Sazeh\\Core\\Plugins\\Contracts\\ (صحیح: Sazeh\\Core\\Contracts\\)';
                }
                if (preg_match("/function\s+key\s*\([^)]*\)[^{]*\{[^}]*return\s+['\"]([a-z0-9_]+)['\"]/s", $src, $km)) {
                    $snakeKey = $km[1];
                }
                foreach ($requiredMethods as $mName) {
                    if (! preg_match('/function\s+' . preg_quote($mName, '/') . '\s*\(/', $src)) {
                        $pluginFailures[] = "متد {$mName}() در {$dirName}Plugin.php پیاده‌سازی نشده";
                    }
                }
                $pluginFqcn = "App\\Plugins\\{$dirName}\\{$dirName}Plugin";
                if (class_exists($pluginFqcn)
                    && interface_exists(\Sazeh\Core\Contracts\ManifestAwarePluginContract::class)
                    && ! is_subclass_of($pluginFqcn, \Sazeh\Core\Contracts\ManifestAwarePluginContract::class)) {
                    $pluginWarnings[] = 'کلاس Plugin از ManifestAwarePluginContract ارث‌بری نمی‌کند';
                }
            }

            if (! isset($registered[$snakeKey])) {
                $pluginFailures[] = "کلید «{$snakeKey}» در DomainPluginRegistry ثبت نشده (DomainPluginRegistry::register({$dirName}Plugin::class) را در boot() بررسی کنید)";
            }

            if (! is_file($moduleFile)) {
                $pluginWarnings[] = "فایل {$dirName}Module.php وجود ندارد (پیشنهاد می‌شود برای ثبت دقیق صفحات و مجوزها در /admin/menus ساخته شود)";
            } else {
                $modSrc = (string) @file_get_contents($moduleFile);
                $nullPermCount = preg_match_all("/['\"]panel['\"]\s*=>\s*['\"]workspace['\"][^\\]]*['\"]permission['\"]\s*=>\s*null/", $modSrc);
                if ($nullPermCount > 0) {
                    $pluginWarnings[] = "{$nullPermCount} صفحه workspace دارای permission => null است (برای تفکیک نقش‌های کارمندان، کلید مجوز اختصاصی بدهید)";
                }
            }

            $isDedicated = false;
            if ($dbMgr !== null) {
                try {
                    $connName = $dbMgr->activeConnectionName($snakeKey);
                    if ($connName !== null) {
                        $isDedicated = true;
                        DB::connection($connName)->select('select 1');
                    }
                } catch (\Throwable $e) {
                    $pluginFailures[] = "خطا در اتصال دیتابیس اختصاصی plugin_{$snakeKey}: " . $e->getMessage();
                }
            }

            if (is_file($providerFile)) {
                $spSrc = (string) @file_get_contents($providerFile);
                if (str_contains($spSrc, 'loadMigrationsFrom(')
                    && ! preg_match('/isDedicated|hasDedicatedConfig|activeConnectionName/', $spSrc)) {
                    $note = 'loadMigrationsFrom() بدون بررسی دیتابیس اختصاصی فراخوانی شده است';
                    if ($isDedicated) {
                        $pluginWarnings[] = $note . ' (احتمال ساخته شدن جداول در دیتابیس هسته هنگام php artisan migrate)';
                    }
                }
            }

            $migDir = $base . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'migrations';
            if (is_dir($migDir)) {
                foreach (@glob($migDir . DIRECTORY_SEPARATOR . '*.php') ?: [] as $mf) {
                    $msrc = (string) @file_get_contents($mf);
                    if (preg_match("/->(?:on|constrained)\(\s*['\"](users|core_workspaces|core_roles|core_subscriptions)['\"]\s*\)/", $msrc, $fm)) {
                        $pluginWarnings[] = 'کلید خارجی بین‌دیتابیسی به جدول هسته ' . $fm[1] . ' در ' . basename($mf) . ' (برای دیتابیس اختصاصی از unsignedBigInteger()->index() استفاده کنید)';
                    }
                    if (preg_match("/->foreignId\(\s*['\"](user_id|workspace_id|role_id|subscription_id)['\"]\s*\)\s*(?:->nullable\(\)\s*)?->constrained\(\s*\)/", $msrc, $ifm)) {
                        $pluginWarnings[] = 'کلید خارجی ضمنی بین‌دیتابیسی (' . $ifm[1] . '->constrained()) در ' . basename($mf) . ' (از unsignedBigInteger()->index() استفاده کنید)';
                    }
                    if (preg_match('/\bSchema::(?:create|table|drop|dropIfExists|rename)\s*\(/', $msrc)
                        && ! preg_match('/Schema::connection\s*\(|Db::schema\s*\(|\$this->getConnection\s*\(/', $msrc)) {
                        $pluginWarnings[] = 'مایگریشن ' . basename($mf) . ' از Schema:: ساده بدون اتصال صریح استفاده کرده است (برای ایمنی Octane و دیتابیس اختصاصی از <Name>Db::schema() یا Schema::connection() استفاده کنید)';
                    }
                }
            }

            if (is_file($pluginFile) && is_file($moduleFile)) {
                $plgSrc = (string) @file_get_contents($pluginFile);
                if (preg_match("/function\s+manifest\s*\([^)]*\)[^{]*\{.*?['\"]pages['\"]\s*=>/s", $plgSrc)) {
                    $pluginWarnings[] = "ثبت دوگانه صفحات: کلید 'pages' در {$dirName}Plugin::manifest() در کنار {$dirName}Module::pages() تعریف شده است (مرجع واحد صفحات باید Module::pages() باشد)";
                }
            }

            try {
                $rii = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS));
                $directSubHits = [];
                foreach ($rii as $finfo) {
                    if (! $finfo->isFile() || strtolower($finfo->getExtension()) !== 'php') {
                        continue;
                    }
                    $relPath = ltrim(str_replace([$base, '\\'], ['', '/'], $finfo->getPathname()), '/');
                    if (str_starts_with($relPath, 'database/migrations/')) {
                        continue;
                    }
                    $psrc = (string) @file_get_contents($finfo->getPathname());
                    if (preg_match("/->table\(\s*['\"](panel_orders|ps_subscriptions|core_subscriptions)['\"]\s*\)|\bDB::table\(\s*['\"](panel_orders|ps_subscriptions|core_subscriptions)['\"]\s*\)/", $psrc, $sm)) {
                        $tbl = ($sm[1] ?? '') !== '' ? $sm[1] : ($sm[2] ?? '');
                        $directSubHits[] = $relPath . ' (' . $tbl . ')';
                    }
                }
                if ($directSubHits !== []) {
                    $pluginWarnings[] = 'کوئری مستقیم به جداول اشتراک هسته به‌جای SubscriptionAccessService در: ' . implode('، ', array_slice($directSubHits, 0, 4));
                }
            } catch (\Throwable $e) {
                // Skip unreadable subfolder gracefully
            }

            $dbBadge = $isDedicated ? "DB: plugin_{$snakeKey}" : 'DB: default';
            if ($pluginFailures === [] && $pluginWarnings === []) {
                $this->info("[OK] پلاگین {$dirName} (key={$snakeKey} · {$dbBadge})");
            } else {
                foreach ($pluginFailures as $err) {
                    $this->error("[FAIL] پلاگین {$dirName} ({$snakeKey}): {$err}");
                    $failures++;
                }
                foreach ($pluginWarnings as $w) {
                    $this->warn("[WARN] پلاگین {$dirName} ({$snakeKey}): {$w}");
                    $warnings++;
                }
            }
        }

        return ['checked' => count($dirs), 'failures' => $failures, 'warnings' => $warnings];
    }
}
