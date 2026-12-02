<?php

namespace App\Modules\Plugins;

use Sazeh\Core\Modules\Module;

/**
 * ماژول مدیریت افزونه‌های دامنه و صفحه اصلی — ثبت رسمی صفحه در رجیستری منوها و دسترسی‌ها.
 */
class PluginsModule extends Module
{
    public function key(): string
    {
        return 'plugins';
    }

    public function title(): string
    {
        return 'افزونه‌های دامنه';
    }

    public function permissions(): array
    {
        return [];
    }

    public function pages(): array
    {
        return [
            ['route' => 'admin.plugins.index', 'panel' => 'platform', 'title' => 'افزونه‌های دامنه', 'permission' => 'platform-config.view'],
        ];
    }

    public function menu(): array
    {
        return [
            ['key' => 'p.plugins', 'panel' => 'platform', 'title' => 'افزونه‌های دامنه', 'icon' => 'box', 'route' => 'admin.plugins.index', 'sort' => 43],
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
