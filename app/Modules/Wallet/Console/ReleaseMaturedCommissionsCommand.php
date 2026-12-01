<?php

namespace App\Modules\Wallet\Console;

use Illuminate\Console\Command;
use Sazeh\Core\Contracts\WalletReferralContract;
use Sazeh\Core\Services\WalletReferralService;

class ReleaseMaturedCommissionsCommand extends Command
{
    protected $signature = 'sazeh:commissions:release';

    protected $description = 'آزادسازی خودکار پورسانت‌های معلق معرف که دوره انتظار آن‌ها سررسید شده است';

    public function handle(): int
    {
        $service = app()->bound(WalletReferralContract::class)
            ? app(WalletReferralContract::class)
            : app(WalletReferralService::class);

        if (! method_exists($service, 'releaseMaturedPendingCommissions')) {
            $this->warn('متد releaseMaturedPendingCommissions در سرویس کیف پول یافت نشد.');
            return self::SUCCESS;
        }

        $released = (int) $service->releaseMaturedPendingCommissions();
        $this->info('مجموع پورسانت آزادشده: ' . number_format($released));

        return self::SUCCESS;
    }
}
