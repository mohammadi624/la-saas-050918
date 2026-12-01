<?php

namespace App\Modules\Panels;

use Sazeh\Core\Modules\Module;

/**
 * ماژول «تعریف پنل و اشتراک/پرداخت» — پنل مالک سایت و پنل خریدار اشتراک.
 */
class PanelsModule extends Module
{
    public function key(): string
    {
        return 'panels';
    }

    public function title(): string
    {
        return 'تعریف پنل و پرداخت اشتراک';
    }

    public function permissions(): array
    {
        return [
            ['key' => 'panels.view', 'panel' => 'platform', 'label' => 'مشاهدهٔ پنل‌ها'],
            ['key' => 'panels.manage', 'panel' => 'platform', 'label' => 'تعریف و ویرایش پنل', 'is_write' => true],
            ['key' => 'panels.subscribe', 'panel' => 'workspace', 'label' => 'مشاهده، خرید و تمدید پنل', 'is_write' => true],
        ];
    }

    public function pages(): array
    {
        return [
            ['route' => 'panels.index', 'panel' => 'platform', 'title' => 'تعریف پنل', 'permission' => 'panels.view'],
            ['route' => 'panels.create', 'panel' => 'platform', 'title' => 'پنل جدید', 'permission' => 'panels.manage'],
            ['route' => 'panels.edit', 'panel' => 'platform', 'title' => 'ویرایش پنل', 'permission' => 'panels.manage'],
            ['route' => 'panels.subscribe.index', 'panel' => 'workspace', 'title' => 'خرید و تمدید پنل', 'permission' => 'panels.subscribe'],
        ];
    }

    public function menu(): array
    {
        return [
            ['key' => 'p.panels', 'panel' => 'platform', 'title' => 'تعریف پنل', 'icon' => 'grid', 'route' => 'panels.index', 'sort' => 40],
            ['key' => 'w.panels.subscribe', 'panel' => 'workspace', 'title' => 'خرید و تمدید پنل', 'icon' => 'box', 'route' => 'panels.subscribe.index', 'sort' => 30],
        ];
    }

    public function migrations(): ?string
    {
        return __DIR__ . '/database/migrations';
    }

    public function views(): ?string
    {
        return __DIR__ . '/views';
    }

    public function routes(): ?string
    {
        return __DIR__ . '/routes.php';
    }
}
