<?php

namespace App\Modules\Notifications;

use Sazeh\Core\Modules\Module;

/**
 * ماژول اعلان‌ها و درگاه پیامک — ثبت رسمی صفحه‌ها در رجیستری منوها و دسترسی‌ها.
 */
class NotificationsModule extends Module
{
    public function key(): string
    {
        return 'notifications';
    }

    public function title(): string
    {
        return 'اعلان‌ها و پیامک';
    }

    public function permissions(): array
    {
        return [];
    }

    public function pages(): array
    {
        return [
            ['route' => 'admin.notifications.index', 'panel' => 'platform', 'title' => 'اعلان‌ها و پیامک', 'permission' => 'platform-config.view'],
            ['route' => 'sazeh.notifications.index', 'panel' => 'any',      'title' => 'صندوق اعلان‌ها',    'permission' => null],
        ];
    }

    public function menu(): array
    {
        return [
            ['key' => 'p.notifications', 'panel' => 'platform',  'title' => 'اعلان‌ها و پیامک', 'icon' => 'bell', 'route' => 'admin.notifications.index', 'sort' => 78],
            ['key' => 'w.notifications', 'panel' => 'workspace', 'title' => 'صندوق اعلان‌ها',    'icon' => 'bell', 'route' => 'sazeh.notifications.index', 'sort' => 79],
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
