<?php

namespace App\Modules\Notifications\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Sazeh\Core\Contracts\PlatformSettingsContract;
use Sazeh\Core\Sms\SmsGateway;

/**
 * مدیریت یکپارچه ارسال پیامک (کاوه‌نگار، ملی‌پیامک، فرازاس‌ام‌اس/IPPanel، HTTP اختصاصی و حالت Log توسعه).
 */
final class SmsManager implements SmsGateway
{
    public function __construct(
        private readonly PlatformSettingsContract $settings,
    ) {
    }

    public function isLogFallbackActive(): bool
    {
        $enabled = filter_var($this->settings->get('notifications', 'sms_enabled', true), FILTER_VALIDATE_BOOLEAN);
        $provider = strtolower(trim((string) $this->settings->get('notifications', 'sms_provider', config('sazeh.sms.driver', 'log'))));
        if ($provider === 'mellipayamak') {
            $provider = 'melipayamak';
        }
        $apiKey = trim((string) $this->settings->get('notifications', 'sms_api_key', ''));
        $endpoint = trim((string) $this->settings->get('notifications', 'sms_custom_endpoint', ''));

        return ! $enabled
            || $provider === ''
            || $provider === 'log'
            || ($provider === 'custom_http' ? $endpoint === '' : $apiKey === '');
    }

    public function send(string $mobile, string $message): void
    {
        $this->sendWithResult($mobile, $message);
    }

    /**
     * ارسال پیامک معمولی با بازگرداندن جزئیات نتیجه و ثبت در لاگ
     *
     * @return array{ok:bool, driver:string, status:string, message:string}
     */
    public function sendWithResult(string $mobile, string $message, array $context = []): array
    {
        $cleanMobile = $this->normalizeMobile($mobile);
        if ($cleanMobile === '') {
            return [
                'ok' => false,
                'driver' => 'none',
                'status' => 'failed',
                'message' => 'شماره موبایل مقصد نامعتبر است.',
            ];
        }

        $enabled = filter_var($this->settings->get('notifications', 'sms_enabled', true), FILTER_VALIDATE_BOOLEAN);
        $provider = strtolower(trim((string) $this->settings->get('notifications', 'sms_provider', config('sazeh.sms.driver', 'log'))));
        if ($provider === 'mellipayamak') {
            $provider = 'melipayamak';
        }
        $sender = trim((string) $this->settings->get('notifications', 'sms_sender', ''));
        $apiKey = trim((string) $this->settings->get('notifications', 'sms_api_key', ''));
        $endpoint = trim((string) $this->settings->get('notifications', 'sms_custom_endpoint', ''));

        if (! $enabled || $provider === 'log' || $provider === '' || ($provider !== 'custom_http' && $apiKey === '')) {
            Log::info("[sazeh-sms:log] {$cleanMobile}: {$message}");
            $reason = ! $enabled
                ? 'ارسال پیامک در تنظیمات غیرفعال است (ثبت در لاگ)'
                : ($apiKey === '' && $provider !== 'log'
                    ? 'کلید API پیامک تنظیم نشده است؛ پیام فقط در لاگ ثبت شد.'
                    : 'حالت شبیه‌ساز لاگ (توسعه)');

            $this->recordLog($cleanMobile, 'sms', $message, 'logged', $provider ?: 'log', $reason, $context);

            return [
                'ok' => true,
                'driver' => 'log',
                'status' => 'logged',
                'message' => $reason,
            ];
        }

        $res = match ($provider) {
            'kavenegar' => $this->sendViaKavenegar($apiKey, $sender, $cleanMobile, $message),
            'melipayamak' => $this->sendViaMelipayamak($apiKey, $sender, $cleanMobile, $message),
            'ippanel', 'farazsms' => $this->sendViaIppanel($apiKey, $sender, $cleanMobile, $message),
            'custom_http' => $this->sendViaCustomHttp($endpoint, $apiKey, $sender, $cleanMobile, $message),
            default => ['ok' => false, 'message' => "ارائه‌دهنده پیامک «{$provider}» پشتیبانی نمی‌شود."],
        };

        $status = ($res['ok'] ?? false) ? 'sent' : 'failed';
        $this->recordLog($cleanMobile, 'sms', $message, $status, $provider, (string) ($res['message'] ?? ''), $context);

        if (! ($res['ok'] ?? false)) {
            Log::warning("[sazeh-sms:{$provider}] failed for {$cleanMobile}: " . ($res['message'] ?? 'unknown'));
        }

        return [
            'ok' => (bool) ($res['ok'] ?? false),
            'driver' => $provider,
            'status' => $status,
            'message' => (string) ($res['message'] ?? ($status === 'sent' ? 'پیامک با موفقیت ارسال شد.' : 'خطا در ارسال پیامک.')),
        ];
    }

    /**
     * ارسال پیامک خدماتی بر پایه الگو / Pattern (ویژه OTP و اطلاعیه‌های فوری در شبکه مخابرات ایران)
     *
     * @param array<string, scalar> $tokens
     * @return array{ok:bool, driver:string, status:string, message:string}
     */
    public function sendPattern(string $mobile, string $patternCode, array $tokens = [], string $fallbackMessage = '', array $context = []): array
    {
        $cleanMobile = $this->normalizeMobile($mobile);
        if ($cleanMobile === '') {
            return ['ok' => false, 'driver' => 'none', 'status' => 'failed', 'message' => 'شماره موبایل مقصد نامعتبر است.'];
        }

        $enabled = filter_var($this->settings->get('notifications', 'sms_enabled', true), FILTER_VALIDATE_BOOLEAN);
        $provider = strtolower(trim((string) $this->settings->get('notifications', 'sms_provider', config('sazeh.sms.driver', 'log'))));
        if ($provider === 'mellipayamak') {
            $provider = 'melipayamak';
        }
        $apiKey = trim((string) $this->settings->get('notifications', 'sms_api_key', ''));
        $sender = trim((string) $this->settings->get('notifications', 'sms_sender', ''));
        $effectivePattern = trim($patternCode) !== ''
            ? trim($patternCode)
            : trim((string) $this->settings->get('notifications', 'sms_pattern_code', ''));

        if ($effectivePattern === '' || ! $enabled || $provider === 'log' || $apiKey === '') {
            $msg = $fallbackMessage !== '' ? $fallbackMessage : ('کد/اطلاعیه: ' . implode(' | ', array_map('strval', $tokens)));
            return $this->sendWithResult($cleanMobile, $msg, array_merge($context, ['pattern' => $effectivePattern]));
        }

        $res = match ($provider) {
            'kavenegar' => $this->lookupKavenegar($apiKey, $cleanMobile, $effectivePattern, $tokens),
            'ippanel', 'farazsms' => $this->patternIppanel($apiKey, $sender, $cleanMobile, $effectivePattern, $tokens),
            'melipayamak' => $this->patternMelipayamak($apiKey, $cleanMobile, $effectivePattern, $tokens),
            default => null,
        };

        if ($res === null) {
            $msg = $fallbackMessage !== '' ? $fallbackMessage : ('اطلاعیه: ' . implode(' | ', array_map('strval', $tokens)));
            return $this->sendWithResult($cleanMobile, $msg, $context);
        }

        $status = ($res['ok'] ?? false) ? 'sent' : 'failed';
        $logBody = $fallbackMessage !== '' ? $fallbackMessage : ("Pattern {$effectivePattern}: " . json_encode($tokens, JSON_UNESCAPED_UNICODE));
        $this->recordLog($cleanMobile, 'sms', $logBody, $status, $provider . ':pattern', (string) ($res['message'] ?? ''), $context);

        return [
            'ok' => (bool) ($res['ok'] ?? false),
            'driver' => $provider,
            'status' => $status,
            'message' => (string) ($res['message'] ?? ''),
        ];
    }

    private function sendViaKavenegar(string $apiKey, string $sender, string $receptor, string $message): array
    {
        try {
            $resp = Http::timeout(10)->asForm()->post(
                "https://api.kavenegar.com/v1/{$apiKey}/sms/send.json",
                array_filter([
                    'receptor' => $receptor,
                    'sender' => $sender !== '' ? $sender : null,
                    'message' => $message,
                ], fn ($v) => $v !== null)
            );
            $json = $resp->json();
            $ok = $resp->successful() && (int) ($json['return']['status'] ?? 0) === 200;

            return [
                'ok' => $ok,
                'message' => $ok ? 'پیامک از طریق کاوه‌نگار ارسال شد.' : ((string) ($json['return']['message'] ?? ('HTTP ' . $resp->status()))),
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'خطا در اتصال به کاوه‌نگار: ' . $e->getMessage()];
        }
    }

    private function lookupKavenegar(string $apiKey, string $receptor, string $template, array $tokens): array
    {
        try {
            $values = array_values($tokens);
            $payload = [
                'receptor' => $receptor,
                'template' => $template,
                'token' => (string) ($tokens['token'] ?? $values[0] ?? ''),
            ];
            if (isset($tokens['token2']) || isset($values[1])) {
                $payload['token2'] = (string) ($tokens['token2'] ?? $values[1]);
            }
            if (isset($tokens['token3']) || isset($values[2])) {
                $payload['token3'] = (string) ($tokens['token3'] ?? $values[2]);
            }

            $resp = Http::timeout(10)->asForm()->post("https://api.kavenegar.com/v1/{$apiKey}/verify/lookup.json", $payload);
            $json = $resp->json();
            $ok = $resp->successful() && (int) ($json['return']['status'] ?? 0) === 200;

            return [
                'ok' => $ok,
                'message' => $ok ? 'پیامک خدماتی کاوه‌نگار ارسال شد.' : ((string) ($json['return']['message'] ?? ('HTTP ' . $resp->status()))),
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'خطای وب‌سرویس lookup کاوه‌نگار: ' . $e->getMessage()];
        }
    }

    private function sendViaMelipayamak(string $apiKeyOrCreds, string $sender, string $to, string $text): array
    {
        try {
            // پشتیبانی از فرمت "username:password" یا توکن REST اختصاصی
            if (str_contains($apiKeyOrCreds, ':')) {
                [$user, $pass] = explode(':', $apiKeyOrCreds, 2);
                $resp = Http::timeout(10)->post('https://rest.payamak-panel.com/api/SendSMS/SendSMS', [
                    'username' => trim($user),
                    'password' => trim($pass),
                    'to' => $to,
                    'from' => $sender,
                    'text' => $text,
                    'isFlash' => false,
                ]);
                $json = $resp->json();
                $ok = $resp->successful() && (int) ($json['RetStatus'] ?? 0) === 1;

                return [
                    'ok' => $ok,
                    'message' => $ok ? 'پیامک از طریق ملی‌پیامک ارسال شد.' : ((string) ($json['StrRetStatus'] ?? ('HTTP ' . $resp->status()))),
                ];
            }

            $resp = Http::timeout(10)->post("https://console.melipayamak.com/api/send/simple/{$apiKeyOrCreds}", [
                'from' => $sender,
                'to' => $to,
                'text' => $text,
            ]);
            $ok = $resp->successful();

            return [
                'ok' => $ok,
                'message' => $ok ? 'پیامک از طریق کنسول ملی‌پیامک ارسال شد.' : ('خطای HTTP ' . $resp->status()),
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'خطا در اتصال به ملی‌پیامک: ' . $e->getMessage()];
        }
    }

    private function patternMelipayamak(string $apiKeyOrCreds, string $to, string $bodyId, array $tokens): array
    {
        try {
            $args = array_map('strval', array_values($tokens));
            if (str_contains($apiKeyOrCreds, ':')) {
                [$user, $pass] = explode(':', $apiKeyOrCreds, 2);
                $resp = Http::timeout(10)->post('https://rest.payamak-panel.com/api/SendSMS/SendByBaseNumber', [
                    'username' => trim($user),
                    'password' => trim($pass),
                    'text' => implode(';', $args),
                    'to' => $to,
                    'bodyId' => (int) $bodyId,
                ]);
                $json = $resp->json();
                $ok = $resp->successful() && (int) ($json['RetStatus'] ?? 0) === 1;

                return ['ok' => $ok, 'message' => $ok ? 'پیامک الگوی ملی‌پیامک ارسال شد.' : ((string) ($json['StrRetStatus'] ?? 'خطا'))];
            }

            $resp = Http::timeout(10)->post("https://console.melipayamak.com/api/send/shared/{$apiKeyOrCreds}", [
                'bodyId' => (int) $bodyId,
                'to' => $to,
                'args' => $args,
            ]);
            $ok = $resp->successful();

            return ['ok' => $ok, 'message' => $ok ? 'پیامک خدماتی ملی‌پیامک ارسال شد.' : ('خطای HTTP ' . $resp->status())];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'خطا در پیامک خدماتی ملی‌پیامک: ' . $e->getMessage()];
        }
    }

    private function sendViaIppanel(string $apiKey, string $sender, string $recipient, string $message): array
    {
        try {
            $resp = Http::timeout(10)
                ->withHeaders(['Authorization' => $apiKey])
                ->post('https://edge.ippanel.com/v1/api/send', [
                    'sending_type' => 'webservice',
                    'from_number' => $sender,
                    'message' => $message,
                    'params' => ['recipients' => [$recipient]],
                ]);
            $ok = $resp->successful();

            return [
                'ok' => $ok,
                'message' => $ok ? 'پیامک از طریق IPPanel/فرازاس‌ام‌اس ارسال شد.' : ('خطای IPPanel HTTP ' . $resp->status()),
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'خطا در اتصال به IPPanel: ' . $e->getMessage()];
        }
    }

    private function patternIppanel(string $apiKey, string $sender, string $recipient, string $patternCode, array $tokens): array
    {
        try {
            $resp = Http::timeout(10)
                ->withHeaders(['Authorization' => $apiKey])
                ->post('https://edge.ippanel.com/v1/api/send', [
                    'sending_type' => 'pattern',
                    'from_number' => $sender,
                    'code' => $patternCode,
                    'recipients' => [$recipient],
                    'params' => $tokens,
                ]);
            $ok = $resp->successful();

            return ['ok' => $ok, 'message' => $ok ? 'پیامک پترن IPPanel ارسال شد.' : ('خطای IPPanel HTTP ' . $resp->status())];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'خطا در پترن IPPanel: ' . $e->getMessage()];
        }
    }

    private function sendViaCustomHttp(string $endpoint, string $apiKey, string $sender, string $mobile, string $message): array
    {
        if ($endpoint === '' || ! str_starts_with($endpoint, 'https://')) {
            return ['ok' => false, 'message' => 'نشانی وب‌سرویس اختصاصی پیامک باید معتبر و با HTTPS شروع شود.'];
        }

        try {
            $headers = $apiKey !== '' ? ['Authorization' => 'Bearer ' . $apiKey] : [];
            $resp = Http::timeout(10)->withHeaders($headers)->post($endpoint, [
                'sender' => $sender,
                'mobile' => $mobile,
                'message' => $message,
            ]);
            $ok = $resp->successful();

            return [
                'ok' => $ok,
                'message' => $ok ? 'پیامک به وب‌سرویس اختصاصی ارسال شد.' : ('خطای HTTP ' . $resp->status()),
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'خطای وب‌سرویس اختصاصی پیامک: ' . $e->getMessage()];
        }
    }

    public function normalizeMobile(string $raw): string
    {
        $digits = preg_replace('/[^0-9]/', '', strtr($raw, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ])) ?? '';

        if (str_starts_with($digits, '98') && strlen($digits) === 12) {
            $digits = '0' . substr($digits, 2);
        } elseif (str_starts_with($digits, '9') && strlen($digits) === 10) {
            $digits = '0' . $digits;
        }

        return strlen($digits) >= 10 ? $digits : '';
    }

    private function recordLog(string $recipient, string $channel, string $body, string $status, string $provider, string $note, array $context): void
    {
        try {
            if (! Schema::hasTable('core_notification_logs')) {
                return;
            }
            DB::table('core_notification_logs')->insert([
                'user_id' => ! empty($context['user_id']) ? (int) $context['user_id'] : null,
                'workspace_id' => ! empty($context['workspace_id']) ? (int) $context['workspace_id'] : null,
                'channel' => $channel,
                'event_key' => (string) ($context['event_key'] ?? 'sms.direct'),
                'recipient' => mb_substr($recipient, 0, 120),
                'title' => mb_substr((string) ($context['title'] ?? ('پیامک (' . $provider . ')')), 0, 180),
                'body' => mb_substr($body, 0, 1000),
                'status' => $status,
                'meta' => json_encode(['provider' => $provider, 'note' => $note], JSON_UNESCAPED_UNICODE),
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
        }
    }
}
