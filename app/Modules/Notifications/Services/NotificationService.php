<?php

namespace App\Modules\Notifications\Services;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Sazeh\Core\Contracts\PlatformSettingsContract;

/**
 * مرکز متمرکز ارسال و ثبت اعلان‌های هسته (پیامک، ایمیل، اعلان درون‌برنامه‌ای داشبورد).
 */
final class NotificationService
{
    public function __construct(
        private readonly PlatformSettingsContract $settings,
        private readonly SmsManager $sms,
    ) {
    }

    public function ensureSchema(): void
    {
        try {
            if (! Schema::hasTable('core_notification_logs')) {
                Schema::create('core_notification_logs', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('user_id')->nullable()->index();
                    $table->unsignedBigInteger('workspace_id')->nullable()->index();
                    $table->string('channel', 24)->default('in_app')->index(); // sms | mail | in_app
                    $table->string('event_key', 100)->default('general')->index();
                    $table->string('recipient', 160)->nullable();
                    $table->string('title', 190);
                    $table->text('body')->nullable();
                    $table->string('status', 24)->default('sent')->index(); // sent | logged | failed | unread | read
                    $table->longText('meta')->nullable();
                    $table->timestamp('read_at')->nullable();
                    $table->timestamp('created_at')->nullable();
                });
            }
        } catch (\Throwable) {
        }
    }

    /**
     * @param array{user_id?:?int, workspace_id?:?int, mobile?:?string, email?:?string} $recipient
     * @param array{channels?:array<int,string>, pattern?:?string, tokens?:array, force?:bool} $options
     * @return array<string, mixed>
     */
    public function dispatch(string $eventKey, array $recipient, string $title, string $message, array $options = []): array
    {
        $this->ensureSchema();

        $force = (bool) ($options['force'] ?? false);
        if (! $force && ! $this->isEventAllowed($eventKey)) {
            return ['skipped' => true, 'reason' => 'disabled_by_settings'];
        }

        $channels = $options['channels'] ?? ['in_app', 'sms'];
        $userId = ! empty($recipient['user_id']) ? (int) $recipient['user_id'] : null;
        $workspaceId = ! empty($recipient['workspace_id']) ? (int) $recipient['workspace_id'] : null;
        $mobile = trim((string) ($recipient['mobile'] ?? ''));
        $email = trim((string) ($recipient['email'] ?? ''));
        $results = [];

        if (in_array('in_app', $channels, true) && $userId !== null && Schema::hasTable('core_notification_logs')) {
            DB::table('core_notification_logs')->insert([
                'user_id' => $userId,
                'workspace_id' => $workspaceId,
                'channel' => 'in_app',
                'event_key' => $eventKey,
                'recipient' => 'user:' . $userId,
                'title' => mb_substr($title, 0, 180),
                'body' => mb_substr($message, 0, 1000),
                'status' => 'unread',
                'meta' => null,
                'created_at' => now(),
            ]);
            $results['in_app'] = ['ok' => true, 'status' => 'unread'];
        }

        if (in_array('sms', $channels, true) && $mobile !== '') {
            $pattern = trim((string) ($options['pattern'] ?? ''));
            $tokens = is_array($options['tokens'] ?? null) ? $options['tokens'] : [];
            if ($pattern !== '' && $tokens !== []) {
                $results['sms'] = $this->sms->sendPattern($mobile, $pattern, $tokens, $message, [
                    'user_id' => $userId,
                    'workspace_id' => $workspaceId,
                    'event_key' => $eventKey,
                    'title' => $title,
                ]);
            } else {
                $results['sms'] = $this->sms->sendWithResult($mobile, $message, [
                    'user_id' => $userId,
                    'workspace_id' => $workspaceId,
                    'event_key' => $eventKey,
                    'title' => $title,
                ]);
            }
        }

        if (in_array('mail', $channels, true) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $mailer = (string) config('mail.default', 'log');
            $mailStatus = 'logged';
            $mailNote = 'درایور ایمیل در حالت تست/لاگ است.';
            if (! in_array($mailer, ['log', 'array'], true)) {
                try {
                    Mail::raw($message, function ($m) use ($email, $title) {
                        $m->to($email)->subject($title);
                    });
                    $mailStatus = 'sent';
                    $mailNote = 'ایمیل ارسال شد.';
                } catch (\Throwable $e) {
                    $mailStatus = 'failed';
                    $mailNote = $e->getMessage();
                }
            }
            if (Schema::hasTable('core_notification_logs')) {
                DB::table('core_notification_logs')->insert([
                    'user_id' => $userId,
                    'workspace_id' => $workspaceId,
                    'channel' => 'mail',
                    'event_key' => $eventKey,
                    'recipient' => $email,
                    'title' => mb_substr($title, 0, 180),
                    'body' => mb_substr($message, 0, 1000),
                    'status' => $mailStatus,
                    'meta' => json_encode(['note' => $mailNote], JSON_UNESCAPED_UNICODE),
                    'created_at' => now(),
                ]);
            }
            $results['mail'] = ['ok' => $mailStatus !== 'failed', 'status' => $mailStatus, 'message' => $mailNote];
        }

        return $results;
    }

    public function notifyUser(int $userId, string $eventKey, string $title, string $message, array $options = []): array
    {
        if ($userId <= 0 || ! Schema::hasTable('users')) {
            return [];
        }

        $user = DB::table('users')->where('id', $userId)->first();
        if (! $user) {
            return [];
        }

        return $this->dispatch($eventKey, [
            'user_id' => $userId,
            'workspace_id' => $options['workspace_id'] ?? null,
            'mobile' => $user->mobile ?? ($user->phone ?? null),
            'email' => $user->email ?? null,
        ], $title, $message, $options);
    }

    public function markAsRead(int $id, int $userId): bool
    {
        if (! Schema::hasTable('core_notification_logs')) {
            return false;
        }

        return DB::table('core_notification_logs')
            ->where('id', $id)
            ->where('user_id', $userId)
            ->where('channel', 'in_app')
            ->update([
                'status' => 'read',
                'read_at' => now(),
            ]) > 0;
    }

    public function markAllAsRead(int $userId): int
    {
        if (! Schema::hasTable('core_notification_logs')) {
            return 0;
        }

        return DB::table('core_notification_logs')
            ->where('user_id', $userId)
            ->where('channel', 'in_app')
            ->where('status', 'unread')
            ->update([
                'status' => 'read',
                'read_at' => now(),
            ]);
    }

    public function unreadCountForUser(int $userId): int
    {
        if ($userId <= 0 || ! Schema::hasTable('core_notification_logs')) {
            return 0;
        }

        return (int) DB::table('core_notification_logs')
            ->where('user_id', $userId)
            ->where('channel', 'in_app')
            ->where('status', 'unread')
            ->count();
    }

    public function forUser(int $userId, int $limit = 30): Collection
    {
        if ($userId <= 0 || ! Schema::hasTable('core_notification_logs')) {
            return collect();
        }

        return DB::table('core_notification_logs')
            ->where('user_id', $userId)
            ->where('channel', 'in_app')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    private function isEventAllowed(string $eventKey): bool
    {
        if (str_contains($eventKey, 'welcome')) {
            return filter_var($this->settings->get('notifications', 'welcome_enabled', true), FILTER_VALIDATE_BOOLEAN);
        }
        if (str_contains($eventKey, 'payment') || str_contains($eventKey, 'refund')) {
            return filter_var($this->settings->get('notifications', 'payment_enabled', true), FILTER_VALIDATE_BOOLEAN);
        }
        if (str_contains($eventKey, 'expiry')) {
            return filter_var($this->settings->get('notifications', 'expiry_alert', true), FILTER_VALIDATE_BOOLEAN);
        }

        return true;
    }
}
