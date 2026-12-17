<?php

namespace App\Modules\Plugins;

use Sazeh\Core\Modules\Module;

/**
 * ماژول مستقل مدیریت دیتابیس‌های اختصاصی افزونه‌ها — ثبت در ModuleRegistry و مدیریت منوها.
 */
class DatabasesModule extends Module
{
    public function key(): string
    {
        return 'databases';
    }

    public function title(): string
    {
        return 'مدیریت دیتابیس‌ها';
    }

    public function permissions(): array
    {
        return [];
    }

    public function pages(): array
    {
        return [
            [
                'route' => 'admin.databases.index',
                'panel' => 'platform',
                'title' => 'مدیریت دیتابیس‌ها',
                'permission' => 'platform-config.view',
            ],
        ];
    }

    public function menu(): array
    {
        return [
            [
                'key' => 'p.databases',
                'panel' => 'platform',
                'title' => 'مدیریت دیتابیس‌ها',
                'icon' => 'box',
                'route' => 'admin.databases.index',
                'sort' => 44,
            ],
        ];
    }

    public function views(): ?string
    {
        return null;
    }

    public function routes(): ?string
    {
        return null;
    }
}
