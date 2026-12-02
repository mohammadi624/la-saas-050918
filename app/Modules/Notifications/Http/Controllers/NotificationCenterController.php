<?php

namespace App\Modules\Notifications\Http\Controllers;

use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Notifications\Services\SmsManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Sazeh\Core\Contracts\PlatformSettingsContract;

class NotificationCenterController extends Controller
{
    public function __construct(
        private readonly NotificationService $notifications,
        private readonly SmsManager $sms,
        private readonly PlatformSettingsContract $settings,
    ) {
    }

    public function adminIndex(Request $request): View
    {
        $this->notifications->ensureSchema();

        $channel = (string) $request->query('channel', 'all');
        $status = (string) $request->query('status', 'all');

        $logs = Schema::hasTable('core_notification_logs')
            ? DB::table('core_notification_logs')
                ->when($channel !== 'all', fn ($q) => $q->where('channel', $channel))
                ->when($status !== 'all', fn ($q) => $q->where('status', $status))
                ->orderByDesc('id')
                ->limit(100)
                ->get()
            : collect();

        $stats = [
            'total' => Schema::hasTable('core_notification_logs') ? DB::table('core_notification_logs')->count() : 0,
            'sent' => Schema::hasTable('core_notification_logs') ? DB::table('core_notification_logs')->where('status', 'sent')->count() : 0,
            'logged' => Schema::hasTable('core_notification_logs') ? DB::table('core_notification_logs')->where('status', 'logged')->count() : 0,
            'failed' => Schema::hasTable('core_notification_logs') ? DB::table('core_notification_logs')->where('status', 'failed')->count() : 0,
        ];

        return view('notifications::admin.index', [
            'logs' => $logs,
            'stats' => $stats,
            'channel' => $channel,
            'status' => $status,
            'smsProvider' => (string) $this->settings->get('notifications', 'sms_provider', 'log'),
            'smsEnabled' => filter_var($this->settings->get('notifications', 'sms_enabled', true), FILTER_VALIDATE_BOOLEAN),
        ]);
    }

    public function sendTestSms(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'mobile' => ['required', 'string', 'min:10', 'max:20'],
            'message' => ['required', 'string', 'min:2', 'max:400'],
            'pattern' => ['nullable', 'string', 'max:100'],
        ], [
            'mobile.required' => 'شماره موبایل گیرنده الزامی است.',
            'message.required' => 'متن پیام آزمایشی الزامی است.',
        ]);

        $this->notifications->ensureSchema();
        $pattern = trim((string) ($data['pattern'] ?? ''));

        $res = $pattern !== ''
            ? $this->sms->sendPattern((string) $data['mobile'], $pattern, ['token' => '123456'], (string) $data['message'], [
                'user_id' => $request->user()?->getKey(),
                'event_key' => 'admin.test_sms',
                'title' => 'تست وب‌سرویس پیامک',
            ])
            : $this->sms->sendWithResult((string) $data['mobile'], (string) $data['message'], [
                'user_id' => $request->user()?->getKey(),
                'event_key' => 'admin.test_sms',
                'title' => 'تست وب‌سرویس پیامک',
            ]);

        return back()->with($res['ok'] ? 'success' : 'error', "[{$res['driver']}] {$res['message']}");
    }

    public function userInbox(Request $request): View
    {
        $this->notifications->ensureSchema();
        $userId = (int) ($request->user()?->getKey() ?? 0);

        return view('notifications::user.index', [
            'items' => $this->notifications->forUser($userId, 50),
            'unreadCount' => $this->notifications->unreadCountForUser($userId),
        ]);
    }

    public function markRead(Request $request, int $id): RedirectResponse
    {
        $this->notifications->markAsRead($id, (int) ($request->user()?->getKey() ?? 0));

        return back()->with('success', 'اعلان خوانده شد.');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $this->notifications->markAllAsRead((int) ($request->user()?->getKey() ?? 0));

        return back()->with('success', 'همه اعلان‌ها به‌عنوان خوانده‌شده علامت‌گذاری شدند.');
    }
}
