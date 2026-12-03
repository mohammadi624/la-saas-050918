<?php

namespace App\Modules\Licensing;

use Sazeh\Core\Modules\Module;

/**
 * ماژول مدیریت مستقل لایسنس محصولات (SaaS + نصب لوکال).
 */
class LicensingModule extends Module
{
    public function key(): string
    {
        return 'licensing';
    }

    public function title(): string
    {
        return 'مدیریت لایسنس محصولات';
    }

    public function permissions(): array
    {
        return [];
    }

    public function pages(): array
    {
        return [
            ['route' => 'admin.license.index', 'panel' => 'platform', 'title' => 'مدیریت لایسنس', 'permission' => 'platform-config.view'],
        ];
    }

    public function menu(): array
    {
        return [
            ['key' => 'p.license', 'panel' => 'platform', 'title' => 'مدیریت لایسنس', 'icon' => 'key', 'route' => 'admin.license.index', 'sort' => 44],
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
