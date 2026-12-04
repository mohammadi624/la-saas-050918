<?php

namespace App\Modules\Auth\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * سرویس متمرکز احراز هویت اختصاصی مالک و کاربران پلتفرمی (دوعاملی اجباری).
 */
class PlatformOwnerAuthService
{
    public const SESSION_2FA_KEY = 'sazeh.platform_2fa';
    public const SESSION_PENDING_KEY = 'sazeh.platform_2fa_pending';
    public const SESSION_RECOVERY_KEY = 'sazeh.platform_owner_recovery_pending';

    public static function loginPrefix(): string
    {
        $raw = config('sazeh.platform_login.prefix');
        if (! is_string($raw) || trim($raw) === '') {
            $raw = (string) env('SAZEH_OWNER_LOGIN_PREFIX', 'owner-portal');
        }

        $clean = trim((string) preg_replace('/[^A-Za-z0-9_-]+/', '-', trim($raw, '/')), '-_');
        $reserved = [
            trim((string) config('sazeh.panels.platform.prefix', 'admin'), '/'),
            trim((string) config('sazeh.panels.workspace.prefix', 'panel'), '/'),
            'customer',
            'login',
            'register',
            'api',
            'auth',
        ];

        if ($clean === '' || in_array(strtolower($clean), array_map('strtolower', $reserved), true)) {
            return 'owner-portal';
        }

        return $clean;
    }

    public static function signingKey(): string
    {
        $key = (string) config('app.key', '');
        if (str_starts_with($key, 'base64:')) {
            $decoded = base64_decode(substr($key, 7), true);
            if ($decoded !== false && $decoded !== '') {
                return $decoded;
            }
        }

        if ($key !== '') {
            return $key;
        }

        return hash('sha256', base_path() . '|' . php_uname('n'), true);
    }

    public static function hasPlatformPanelAccess(?Authenticatable $user): bool
    {
        if (! $user) {
            return false;
        }

        $userId = (int) $user->getAuthIdentifier();
        if ($userId <= 0) {
            return false;
        }

        try {
            if (Schema::hasTable('core_memberships') && Schema::hasTable('core_roles')) {
                $q = DB::table('core_memberships as m')
                    ->join('core_roles as r', 'r.id', '=', 'm.role_id')
                    ->where('m.user_id', $userId)
                    ->where('r.panel', 'platform');

                if (Schema::hasColumn('core_memberships', 'status')) {
                    $q->where('m.status', 'active');
                }
                if (Schema::hasColumn('core_memberships', 'deleted_at')) {
                    $q->whereNull('m.deleted_at');
                }
                if (Schema::hasColumn('core_roles', 'deleted_at')) {
                    $q->whereNull('r.deleted_at');
                }

                if ($q->exists()) {
                    return true;
                }
            }

            if (Schema::hasTable('users') && Schema::hasColumn('users', 'platform_role_id')) {
                $platformRoleId = $user->platform_role_id ?? DB::table('users')->where('id', $userId)->value('platform_role_id');
                if ($platformRoleId) {
                    if (! Schema::hasTable('core_roles')) {
                        return true;
                    }
                    $roleQuery = DB::table('core_roles')
                        ->where('id', (int) $platformRoleId)
                        ->where('panel', 'platform');
                    if (Schema::hasColumn('core_roles', 'deleted_at')) {
                        $roleQuery->whereNull('deleted_at');
                    }
                    if ($roleQuery->exists()) {
                        return true;
                    }
                }
            }
        } catch (\Throwable) {
            return false;
        }

        return false;
    }

    public static function signPayload(array $parts): string
    {
        $payload = implode('|', array_map(static fn ($v) => (string) $v, $parts));

        return hash_hmac('sha256', $payload, self::signingKey());
    }

    public static function markTwoFactorVerified(Request $request, Authenticatable $user): void
    {
        if (! $request->hasSession()) {
            return;
        }

        $userId = (int) $user->getAuthIdentifier();
        $verifiedAt = time();

        $request->session()->put(self::SESSION_2FA_KEY, [
            'user_id' => $userId,
            'verified_at' => $verifiedAt,
            'sig' => self::signPayload([$userId, $verifiedAt, 'platform_2fa']),
        ]);
    }

    public static function hasValidTwoFactorSession(Request $request, ?Authenticatable $user): bool
    {
        if (! $user || ! $request->hasSession()) {
            return false;
        }

        $data = $request->session()->get(self::SESSION_2FA_KEY);
        if (! is_array($data)) {
            return false;
        }

        $userId = (int) $user->getAuthIdentifier();
        $storedUserId = (int) ($data['user_id'] ?? 0);
        $verifiedAt = (int) ($data['verified_at'] ?? 0);
        $sig = (string) ($data['sig'] ?? '');

        if ($userId <= 0 || $storedUserId !== $userId || $verifiedAt <= 0 || $sig === '') {
            return false;
        }

        $ttl = max(300, (int) config('sazeh.platform_login.session_ttl_seconds', 43200));
        if ((time() - $verifiedAt) > $ttl) {
            return false;
        }

        $expectedSig = self::signPayload([$storedUserId, $verifiedAt, 'platform_2fa']);

        return hash_equals($expectedSig, $sig);
    }

    public static function shouldEnforceSeparateLogin(): bool
    {
        return ! app()->runningUnitTests()
            || (bool) config('sazeh.platform_login.enforce_in_tests', false);
    }

    public static function shouldExposeLocalDevOtp(Request $request, ?Authenticatable $targetUser): bool
    {
        if (self::hasPlatformPanelAccess($targetUser)) {
            return false;
        }

        $host = strtolower((string) $request->getHost());
        $isLocalEnv = app()->environment(['local', 'testing'])
            || in_array($host, ['localhost', '127.0.0.1', '::1'], true);

        if (! $isLocalEnv && ! config('app.debug')) {
            return false;
        }

        if (config('app.debug')) {
            return true;
        }

        if (config('sazeh.sms.driver', 'log') === 'log') {
            return true;
        }

        if (interface_exists(\Sazeh\Core\Sms\SmsGateway::class)
            && app()->bound(\Sazeh\Core\Sms\SmsGateway::class)) {
            $gw = app(\Sazeh\Core\Sms\SmsGateway::class);
            if ($gw instanceof \App\Modules\Notifications\Services\SmsManager && $gw->isLogFallbackActive()) {
                return true;
            }
        }

        return false;
    }

    public static function shouldExposeOwnerLocalStep2Code(string $channel = 'mobile'): bool
    {
        if (! app()->isLocal()) {
            return false;
        }

        if ($channel === 'email') {
            $mailer = strtolower((string) config('mail.default', 'log'));

            return in_array($mailer, ['log', 'array'], true) || (bool) config('app.debug');
        }

        if (config('app.debug') || config('sazeh.sms.driver', 'log') === 'log') {
            return true;
        }

        if (interface_exists(\Sazeh\Core\Sms\SmsGateway::class)
            && app()->bound(\Sazeh\Core\Sms\SmsGateway::class)) {
            $gw = app(\Sazeh\Core\Sms\SmsGateway::class);
            if ($gw instanceof \App\Modules\Notifications\Services\SmsManager && $gw->isLogFallbackActive()) {
                return true;
            }
        }

        return false;
    }

    public static function clearTwoFactorSession(Request $request): void
    {
        if (! $request->hasSession()) {
            return;
        }

        $request->session()->forget([self::SESSION_2FA_KEY, self::SESSION_PENDING_KEY]);
    }

    public static function maskTarget(string $channel, string $target): string
    {
        if ($channel === 'mobile') {
            $len = strlen($target);
            if ($len >= 8) {
                return substr($target, 0, 4) . '***' . substr($target, -4);
            }

            return '***';
        }

        if (str_contains($target, '@')) {
            [$local, $domain] = explode('@', $target, 2);
            $head = mb_substr($local, 0, 2);

            return $head . '***@' . $domain;
        }

        return '***';
    }
}
