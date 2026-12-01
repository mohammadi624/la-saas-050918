<?php

namespace App\Modules\PublicCustomer;

use Sazeh\Core\Modules\Module;

/**
 * ماژول مدیریت مشتریان عمومی در پنل مالک سایت.
 */
class PublicCustomerModule extends Module
{
    public function key(): string
    {
        return 'public-customer';
    }

    public function title(): string
    {
        return 'مشتریان عمومی';
    }

    public function permissions(): array
    {
        return [];
    }

    public function pages(): array
    {
        return [
            ['route' => 'admin.public-customers.index', 'panel' => 'platform', 'title' => 'مشتریان عمومی', 'permission' => 'platform-config.view'],
        ];
    }

    public function menu(): array
    {
        return [
            ['key' => 'p.public-customers', 'panel' => 'platform', 'title' => 'مشتریان عمومی', 'icon' => 'users', 'route' => 'admin.public-customers.index', 'sort' => 74],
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
