<?php

namespace App\Modules\Backup;

use Sazeh\Core\Modules\Module;

/**
 * ماژول پشتیبان‌گیری و بازیابی (کل سایت برای مالک + داده‌های اختصاصی برای خریدار/مشتری).
 */
class BackupModule extends Module
{
    public function key(): string
    {
        return 'backup';
    }

    public function title(): string
    {
        return 'پشتیبان‌گیری و بازیابی';
    }

    public function permissions(): array
    {
        return [];
    }

    public function pages(): array
    {
        return [
            ['route' => 'sazeh.backup.index', 'panel' => 'platform', 'title' => 'پشتیبان‌گیری اطلاعات من', 'permission' => null],
            ['route' => 'sazeh.backup.index', 'panel' => 'workspace', 'title' => 'پشتیبان‌گیری اطلاعات من', 'permission' => null],
            ['route' => 'admin.backups.index', 'panel' => 'platform', 'title' => 'پشتیبان‌گیری کامل سایت', 'permission' => 'platform-config.view'],
        ];
    }

    public function menu(): array
    {
        return [
            ['key' => 'p.backup', 'panel' => 'platform', 'title' => 'پشتیبان‌گیری اطلاعات من', 'icon' => 'folder', 'route' => 'sazeh.backup.index', 'sort' => 72],
            ['key' => 'p.admin-backups', 'panel' => 'platform', 'title' => 'پشتیبان‌گیری کامل سایت', 'icon' => 'box', 'route' => 'admin.backups.index', 'sort' => 73],
            ['key' => 'w.backup', 'panel' => 'workspace', 'title' => 'پشتیبان‌گیری اطلاعات من', 'icon' => 'folder', 'route' => 'sazeh.backup.index', 'sort' => 76],
        ];
    }

    public function views(): ?string
    {
        return __DIR__ . '/views';
    }

    public function routes(): ?string
    {
        return null;
    }
}
