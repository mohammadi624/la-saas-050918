<?php

namespace App\Modules\Panels;

use Sazeh\Core\Modules\Module;

/**
 * ماژول مدیریت کدهای تخفیف — ثبت رسمی صفحه در رجیستری منوها و دسترسی‌ها.
 */
class CouponsModule extends Module
{
    public function key(): string
    {
        return 'coupons';
    }

    public function title(): string
    {
        return 'کدهای تخفیف';
    }

    public function permissions(): array
    {
        return [];
    }

    public function pages(): array
    {
        return [
            ['route' => 'admin.coupons.index', 'panel' => 'platform', 'title' => 'کدهای تخفیف', 'permission' => 'panels.manage'],
        ];
    }

    public function menu(): array
    {
        return [
            ['key' => 'p.coupons', 'panel' => 'platform', 'title' => 'کدهای تخفیف', 'icon' => 'card', 'route' => 'admin.coupons.index', 'sort' => 42],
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
