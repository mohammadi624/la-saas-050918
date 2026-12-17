<?php

namespace App\Modules\Backup\Console;

use App\Modules\Backup\Services\BackupService;
use Illuminate\Console\Command;

class SazehBackupCommand extends Command
{
    protected $signature = 'sazeh:backup
        {--format=zip : فرمت خروجی (zip, sql, json)}
        {--no-files : عدم قرارگیری فایل‌های آپلودشده در آرشیو ZIP}
        {--no-plugin-dbs : عدم قرارگیری دیتابیس‌های اختصاصی پلاگین‌ها در بکاپ}
        {--with-code : قرارگیری سورس کد پروژه (بدون vendor و .env) در آرشیو ZIP}
        {--cleanup : حذف خودکار بکاپ‌های منقضی‌شده بر اساس تنظیمات نگهداری}';

    protected $description = 'تهیه نسخه پشتیبان کامل از دیتابیس، فایل‌ها و سورس کد پروژه (سازگار با لوکال و هاست)';

    public function handle(BackupService $backup): int
    {
        $format = strtolower((string) $this->option('format'));
        if (!in_array($format, ['zip', 'sql', 'json'], true)) {
            $this->error('فرمت نامعتبر است. گزینه‌های مجاز: zip, sql, json');
            return self::FAILURE;
        }

        $includeFiles = !$this->option('no-files');
        $includePluginDbs = !$this->option('no-plugin-dbs');
        $includeCode = (bool) $this->option('with-code');
        $res = $backup->createFullBackup($format, $includeFiles, true, null, $includeCode, $includePluginDbs);
        $pdbCount = (int) ($res['plugin_databases_count'] ?? 0);
        $pdbNote = $pdbCount > 0
            ? " + {$pdbCount} دیتابیس اختصاصی پلاگین ({$res['plugin_tables_count']} جدول، {$res['plugin_rows_count']} ردیف)"
            : '';
        $this->info("بکاپ کامل با موفقیت ذخیره شد: {$res['filename']} ({$res['tables_count']} جدول هسته، {$res['total_rows']} ردیف{$pdbNote})");

        if ($this->option('cleanup')) {
            $deleted = $backup->cleanupExpiredBackups();
            if ($deleted > 0) {
                $this->info("تعداد {$deleted} فایل بکاپ منقضی‌شده پاکسازی شد.");
            }
        }

        return self::SUCCESS;
    }
}
