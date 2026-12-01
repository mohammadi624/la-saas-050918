<?php

namespace App\Modules\Wallet;

use Sazeh\Core\Modules\Module;

/**
 * ماژول کیف پول، کد معرف و تسویه حساب — قابل مدیریت در «مدیریت منوها» برای پلتفرم و فضای کاری.
 */
class WalletModule extends Module
{
    public function key(): string
    {
        return 'wallet';
    }

    public function title(): string
    {
        return 'کیف پول، معرف و تسویه حساب';
    }

    public function permissions(): array
    {
        return [];
    }

    public function pages(): array
    {
        return [
            ['route' => 'sazeh.wallet.index', 'panel' => 'platform', 'title' => 'کیف پول و معرف', 'permission' => null],
            ['route' => 'sazeh.wallet.index', 'panel' => 'workspace', 'title' => 'کیف پول و معرف', 'permission' => null],
            ['route' => 'admin.wallet-reports.index', 'panel' => 'platform', 'title' => 'گزارش معرف و تسویه', 'permission' => 'platform-config.view'],
        ];
    }

    public function menu(): array
    {
        return [
            ['key' => 'p.wallet', 'panel' => 'platform', 'title' => 'کیف پول و معرف', 'icon' => 'card', 'route' => 'sazeh.wallet.index', 'sort' => 70],
            ['key' => 'p.wallet-reports', 'panel' => 'platform', 'title' => 'گزارش معرف و تسویه', 'icon' => 'chart', 'route' => 'admin.wallet-reports.index', 'sort' => 71],
            ['key' => 'w.wallet', 'panel' => 'workspace', 'title' => 'کیف پول و معرف', 'icon' => 'card', 'route' => 'sazeh.wallet.index', 'sort' => 75],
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
