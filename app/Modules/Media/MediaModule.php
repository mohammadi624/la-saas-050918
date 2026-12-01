<?php

namespace App\Modules\Media;

use Sazeh\Core\Modules\Module;

/**
 * ماژول سرویس مرکزی مدیریت فایل/تصویر، سهمیه هر فضای کاری و صف پردازش (Queue).
 */
class MediaModule extends Module
{
    public function key(): string
    {
        return 'media';
    }

    public function title(): string
    {
        return 'مدیریت فایل و رسانه';
    }

    public function permissions(): array
    {
        return [
            ['key' => 'media.view',   'panel' => 'workspace', 'label' => 'مشاهده فایل‌ها و سهمیه فضای کاری',    'is_write' => false],
            ['key' => 'media.upload', 'panel' => 'workspace', 'label' => 'آپلود فایل و تصویر جدید',              'is_write' => true],
            ['key' => 'media.delete', 'panel' => 'workspace', 'label' => 'حذف فایل‌های فضای کاری',              'is_write' => true],
            ['key' => 'media.admin',  'panel' => 'platform',  'label' => 'مدیریت متمرکز فایل‌ها، سهمیه و صف',  'is_write' => true],
        ];
    }

    public function pages(): array
    {
        return [
            ['route' => 'sazeh.media.index', 'panel' => 'platform',  'title' => 'مدیریت فایل و رسانه',        'permission' => null],
            ['route' => 'sazeh.media.index', 'panel' => 'workspace', 'title' => 'مدیریت فایل و رسانه',        'permission' => null],
            ['route' => 'admin.media.index', 'panel' => 'platform',  'title' => 'مدیریت فایل‌ها، سهمیه و صف', 'permission' => 'platform-config.view'],
        ];
    }

    public function menu(): array
    {
        return [
            ['key' => 'p.media',       'panel' => 'platform',  'title' => 'مدیریت فایل و رسانه',        'icon' => 'folder', 'route' => 'sazeh.media.index', 'sort' => 75],
            ['key' => 'p.admin-media', 'panel' => 'platform',  'title' => 'مدیریت فایل‌ها، سهمیه و صف', 'icon' => 'box',    'route' => 'admin.media.index', 'sort' => 76],
            ['key' => 'w.media',       'panel' => 'workspace', 'title' => 'مدیریت فایل و رسانه',        'icon' => 'folder', 'route' => 'sazeh.media.index', 'sort' => 77],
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
