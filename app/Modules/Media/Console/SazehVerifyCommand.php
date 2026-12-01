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
}
