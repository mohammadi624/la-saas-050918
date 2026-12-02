<?php

namespace App\Modules\Notifications\Console;

use App\Modules\Notifications\Services\NotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CheckExpiringSubscriptionsCommand extends Command
{
    protected $signature = 'sazeh:subscriptions:notify-expiring {--days=3 : تعداد روز مانده به انقضا}';

    protected $description = 'ارسال هشدار انقضای نزدیک اشتراک‌ها از طریق پیامک و اعلان داشبورد';

    public function handle(NotificationService $notifications): int
    {
        $notifications->ensureSchema();
        $days = max(1, min(30, (int) $this->option('days')));

        if (! Schema::hasTable('panel_orders') || ! Schema::hasColumn('panel_orders', 'ends_at')) {
            $this->line('جدول panel_orders یافت نشد.');
            return self::SUCCESS;
        }

        $now = now();
        $until = $now->copy()->addDays($days);

        $latestPaidPerWs = DB::table('panel_orders')
            ->where('status', 'paid')
            ->whereNotNull('ends_at')
            ->whereBetween('ends_at', [$now, $until])
            ->orderByDesc('ends_at')
            ->get();

        $notified = 0;
        $seenWs = [];

        foreach ($latestPaidPerWs as $ord) {
            $wsId = (int) $ord->workspace_id;
            $userId = (int) ($ord->user_id ?? 0);
            if ($wsId <= 0 || $userId <= 0 || isset($seenWs[$wsId])) {
                continue;
            }
            $seenWs[$wsId] = true;

            $alreadyRecently = Schema::hasTable('core_notification_logs') && DB::table('core_notification_logs')
                ->where('workspace_id', $wsId)
                ->where('event_key', 'subscription.expiry_alert')
                ->where('created_at', '>=', $now->copy()->subHours(48))
                ->exists();

            if ($alreadyRecently) {
                continue;
            }

            $daysLeft = max(1, (int) $now->diffInDays(Carbon::parse($ord->ends_at), false));
            $notifications->notifyUser(
                $userId,
                'subscription.expiry_alert',
                'هشدار نزدیک‌شدن پایان اعتبار اشتراک',
                "اعتبار اشتراک فضای کاری شما تا {$daysLeft} روز دیگر به پایان می‌رسد. برای جلوگیری از محدودیت، لطفاً نسبت به تمدید اقدام کنید.",
                [
                    'workspace_id' => $wsId,
                    'channels' => ['in_app', 'sms'],
                ]
            );
            $notified++;
        }

        $this->info("تعداد هشدار انقضای ارسال‌شده: {$notified}");

        return self::SUCCESS;
    }
}
