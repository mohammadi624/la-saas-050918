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
    protected $signature = 'sazeh:verify';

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
}
