<?php

namespace App\Modules\Auth\Http\Controllers;

use App\Modules\Auth\Support\PlatformOwnerAuthService;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Sazeh\Core\Audit\AuditLogger;
use Sazeh\Core\Auth\OtpService;
use Sazeh\Core\Auth\StartPage;
use Sazeh\Core\Support\Identifier;
use Sazeh\Core\Tenancy\CurrentContext;

/**
 * کنترلر درگاه اختصاصی ورود مالک و کاربران پلتفرم (احراز هویت دوعاملی اجباری: رمز + کد تایید).
 */
class PlatformOwnerAuthController extends Controller
{
    private const GENERIC_ERROR = 'شناسه یا رمز عبور نادرست است یا مجوز ورود به درگاه مدیریت را ندارید.';
    private const OTP_TTL_SECONDS = 180;
    private const RESEND_COOLDOWN_SECONDS = 60;

    public function __construct(
        private readonly CurrentContext $ctx,
        private readonly AuditLogger $audit,
    ) {
    }

    public function showLogin(Request $request): Response|RedirectResponse
    {
        if (Auth::check()) {
            $user = Auth::user();
            if ($user && PlatformOwnerAuthService::hasPlatformPanelAccess($user)
                && PlatformOwnerAuthService::hasValidTwoFactorSession($request, $user)) {
                return redirect()->to($this->resolveAdminLandingUrl());
            }
        }

        $pending = $this->readValidPendingChallenge($request);
        if (! $pending && $request->session()->has(PlatformOwnerAuthService::SESSION_PENDING_KEY)) {
            $request->session()->forget(PlatformOwnerAuthService::SESSION_PENDING_KEY);
        }

        $remainingSeconds = 0;
        $resendAvailableIn = 0;
        if (is_array($pending)) {
            $remainingSeconds = max(0, ((int) ($pending['expires_at'] ?? 0)) - time());
            $resendAvailableIn = max(0, self::RESEND_COOLDOWN_SECONDS - (time() - (int) ($pending['last_sent_at'] ?? 0)));
        }

        return response()
            ->view('sazeh-auth::platform-login', [
                'pending' => $pending,
                'remainingSeconds' => $remainingSeconds,
                'resendAvailableIn' => $resendAvailableIn,
                'loginPrefix' => PlatformOwnerAuthService::loginPrefix(),
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function verifyCredentials(Request $request, OtpService $otp): RedirectResponse
    {
        $request->validate([
            'identifier' => ['required', 'string', 'max:120'],
            'password' => ['required', 'string', 'max:200'],
        ]);

        $id = Identifier::parse((string) $request->input('identifier'));
        $rateKey = 'sazeh-owner-login:' . ($id->value !== '' ? $id->value : 'invalid') . '|' . $request->ip();
        $maxAttempts = max(3, (int) config('sazeh.login.max_attempts', 5));
        $lockMinutes = max(5, (int) config('sazeh.login.lock_minutes', 15));

        if (RateLimiter::tooManyAttempts($rateKey, $maxAttempts)) {
            $min = (int) ceil(RateLimiter::availableIn($rateKey) / 60);
            $this->audit->log('platform_login.locked', null, ['identifier' => $id->value, 'ip' => $request->ip()]);

            return back()
                ->withInput($request->only('identifier'))
                ->withErrors(['identifier' => "تعداد تلاش‌های ناموفق بیش از حد مجاز است؛ لطفاً {$min} دقیقه دیگر تلاش کنید."]);
        }

        $userModel = config('sazeh.user_model', 'App\Models\User');
        $user = $id->isValid() ? $userModel::where($id->type, $id->value)->first() : null;

        if (! $user || ! Hash::check((string) $request->input('password'), (string) $user->password)) {
            RateLimiter::hit($rateKey, $lockMinutes * 60);
            $this->audit->log('platform_login.failed', null, ['identifier' => $id->value, 'ip' => $request->ip()]);
            $left = max(0, $maxAttempts - RateLimiter::attempts($rateKey));

            return back()
                ->withInput($request->only('identifier'))
                ->withErrors(['identifier' => self::GENERIC_ERROR . ($left > 0 ? " ({$left} تلاش باقی‌مانده)" : '')]);
        }

        if (method_exists($user, 'isActiveIdentity') && ! $user->isActiveIdentity()) {
            $this->audit->log('platform_login.blocked_inactive', $user, ['ip' => $request->ip()], (int) $user->getAuthIdentifier());

            return back()
                ->withInput($request->only('identifier'))
                ->withErrors(['identifier' => 'این حساب کاربری غیرفعال است.']);
        }

        if (! PlatformOwnerAuthService::hasPlatformPanelAccess($user)) {
            RateLimiter::hit($rateKey, $lockMinutes * 60);
            $this->audit->log('platform_login.denied_non_platform', $user, ['ip' => $request->ip()], (int) $user->getAuthIdentifier());

            return back()
                ->withInput($request->only('identifier'))
                ->withErrors(['identifier' => self::GENERIC_ERROR]);
        }

        RateLimiter::clear($rateKey);

        $issued = $this->issueVerificationCode($user, $otp);
        if (! $issued['ok']) {
            return back()
                ->withInput($request->only('identifier'))
                ->withErrors(['identifier' => $issued['message']]);
        }

        $now = time();
        $expiresAt = $now + self::OTP_TTL_SECONDS;
        $userId = (int) $user->getAuthIdentifier();
        $sessionId = (string) $request->session()->getId();

        $request->session()->put(PlatformOwnerAuthService::SESSION_PENDING_KEY, [
            'user_id' => $userId,
            'channel' => $issued['channel'],
            'target' => $issued['target'],
            'masked_target' => PlatformOwnerAuthService::maskTarget($issued['channel'], $issued['target']),
            'issued_at' => $now,
            'last_sent_at' => $now,
            'expires_at' => $expiresAt,
            'attempts' => 0,
            'sig' => PlatformOwnerAuthService::signPayload([
                $userId,
                $issued['channel'],
                $issued['target'],
                $now,
                $expiresAt,
                'pending',
            ]),
        ]);

        $this->audit->log('platform_login.otp_issued', $user, [
            'channel' => $issued['channel'],
            'ip' => $request->ip(),
        ], $userId);

        return redirect()
            ->route('sazeh.platform.login')
            ->with('status', $issued['notice']);
    }

    public function verifyCode(Request $request, OtpService $otp): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'max:12'],
        ]);

        $pending = $this->readValidPendingChallenge($request);
        if (! is_array($pending)) {
            $request->session()->forget(PlatformOwnerAuthService::SESSION_PENDING_KEY);

            return redirect()
                ->route('sazeh.platform.login')
                ->withErrors(['identifier' => 'نشست تایید کد منقضی شده است؛ لطفاً دوباره با رمز عبور وارد شوید.']);
        }

        $userId = (int) ($pending['user_id'] ?? 0);
        $otpRateKey = 'sazeh-owner-otp:' . $userId . '|' . $request->ip();
        $maxOtpAttempts = max(3, (int) config('sazeh.login.max_attempts', 5));

        if (RateLimiter::tooManyAttempts($otpRateKey, $maxOtpAttempts)) {
            $request->session()->forget(PlatformOwnerAuthService::SESSION_PENDING_KEY);
            $this->audit->log('platform_login.otp_locked', null, ['user_id' => $userId, 'ip' => $request->ip()], $userId);

            return redirect()
                ->route('sazeh.platform.login')
                ->withErrors(['identifier' => 'به‌دلیل ورود مکرر کد اشتباه، این مرحله قفل شد؛ لطفاً چند دقیقه دیگر دوباره تلاش کنید.']);
        }

        $userModel = config('sazeh.user_model', 'App\Models\User');
        $user = $userModel::find($userId);

        if (! $user
            || (method_exists($user, 'isActiveIdentity') && ! $user->isActiveIdentity())
            || ! PlatformOwnerAuthService::hasPlatformPanelAccess($user)) {
            $request->session()->forget(PlatformOwnerAuthService::SESSION_PENDING_KEY);

            return redirect()
                ->route('sazeh.platform.login')
                ->withErrors(['identifier' => self::GENERIC_ERROR]);
        }

        $code = preg_replace('/\D/', '', Identifier::toLatinDigits((string) $request->input('code')));
        $channel = (string) ($pending['channel'] ?? 'mobile');
        $target = (string) ($pending['target'] ?? '');

        $verified = false;
        if ($code !== '') {
            if ($channel === 'mobile') {
                $verified = $otp->verify($target, $code);
            } elseif ($channel === 'email') {
                $verified = $this->verifyEmailOtp($userId, $code);
            }
        }

        if (! $verified) {
            RateLimiter::hit($otpRateKey, 900);
            $attempts = ((int) ($pending['attempts'] ?? 0)) + 1;
            $this->audit->log('platform_login.otp_failed', $user, ['channel' => $channel, 'ip' => $request->ip()], $userId);

            if ($attempts >= $maxOtpAttempts) {
                $request->session()->forget(PlatformOwnerAuthService::SESSION_PENDING_KEY);

                return redirect()
                    ->route('sazeh.platform.login')
                    ->withErrors(['identifier' => 'حداکثر تعداد خطای کد تایید تکمیل شد؛ لطفاً مرحله اول را دوباره انجام دهید.']);
            }

            $pending['attempts'] = $attempts;
            $request->session()->put(PlatformOwnerAuthService::SESSION_PENDING_KEY, $pending);

            return redirect()
                ->route('sazeh.platform.login')
                ->withErrors(['code' => 'کد تایید نامعتبر یا منقضی است.']);
        }

        RateLimiter::clear($otpRateKey);
        $request->session()->forget(PlatformOwnerAuthService::SESSION_PENDING_KEY);

        $intended = $request->session()->pull('url.intended');

        // ورود امن بدون Remember Me برای حساب‌های مالک و تیم پلتفرم
        Auth::login($user, false);
        $request->session()->regenerate();
        PlatformOwnerAuthService::markTwoFactorVerified($request, $user);

        try {
            if (Schema::hasTable('users') && Schema::hasColumn('users', 'last_login_at')) {
                $fill = ['last_login_at' => now()];
                if (Schema::hasColumn('users', 'last_login_ip')) {
                    $fill['last_login_ip'] = $request->ip();
                }
                $user->forceFill($fill)->save();
            }
        } catch (\Throwable) {
        }

        $this->audit->log('platform_login.success', $user, [
            'method' => 'password+otp_' . $channel,
            'ip' => $request->ip(),
        ], $userId);

        $available = $this->ctx->available($user)->where('ok', true)->values();
        $platformCtx = $available->first(static function ($item): bool {
            $panel = (string) ($item['panel'] ?? '');
            $key = (string) ($item['key'] ?? '');

            return $panel === 'platform' || str_starts_with($key, 'platform');
        });

        if ($platformCtx && isset($platformCtx['key'])) {
            $this->ctx->enter($user, (string) $platformCtx['key']);
        } elseif ($available->isNotEmpty()) {
            $this->ctx->enter($user, (string) $available->first()['key']);
        } else {
            PlatformOwnerAuthService::clearTwoFactorSession($request);
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('sazeh.platform.login')
                ->withErrors(['identifier' => 'دسترسی فعال به پنل مدیریت برای این حساب یافت نشد.']);
        }

        return redirect()->to($this->resolveAdminLandingUrl(is_string($intended) ? $intended : null));
    }

    public function resendCode(Request $request, OtpService $otp): RedirectResponse
    {
        $pending = $this->readValidPendingChallenge($request);
        if (! is_array($pending)) {
            $request->session()->forget(PlatformOwnerAuthService::SESSION_PENDING_KEY);

            return redirect()
                ->route('sazeh.platform.login')
                ->withErrors(['identifier' => 'نشست تایید کد منقضی شده است؛ لطفاً دوباره با رمز عبور وارد شوید.']);
        }

        $lastSent = (int) ($pending['last_sent_at'] ?? 0);
        if ((time() - $lastSent) < self::RESEND_COOLDOWN_SECONDS) {
            $wait = self::RESEND_COOLDOWN_SECONDS - (time() - $lastSent);

            return redirect()
                ->route('sazeh.platform.login')
                ->withErrors(['code' => "لطفاً {$wait} ثانیه تا ارسال مجدد کد صبر کنید."]);
        }

        $userModel = config('sazeh.user_model', 'App\Models\User');
        $user = $userModel::find((int) ($pending['user_id'] ?? 0));
        if (! $user || ! PlatformOwnerAuthService::hasPlatformPanelAccess($user)) {
            $request->session()->forget(PlatformOwnerAuthService::SESSION_PENDING_KEY);

            return redirect()
                ->route('sazeh.platform.login')
                ->withErrors(['identifier' => self::GENERIC_ERROR]);
        }

        $issued = $this->issueVerificationCode($user, $otp);
        if (! $issued['ok']) {
            return redirect()
                ->route('sazeh.platform.login')
                ->withErrors(['code' => $issued['message']]);
        }

        $now = time();
        $expiresAt = $now + self::OTP_TTL_SECONDS;
        $userId = (int) $user->getAuthIdentifier();
        $sessionId = (string) $request->session()->getId();

        $request->session()->put(PlatformOwnerAuthService::SESSION_PENDING_KEY, [
            'user_id' => $userId,
            'channel' => $issued['channel'],
            'target' => $issued['target'],
            'masked_target' => PlatformOwnerAuthService::maskTarget($issued['channel'], $issued['target']),
            'issued_at' => $now,
            'last_sent_at' => $now,
            'expires_at' => $expiresAt,
            'attempts' => 0,
            'sig' => PlatformOwnerAuthService::signPayload([
                $userId,
                $issued['channel'],
                $issued['target'],
                $now,
                $expiresAt,
                'pending',
            ]),
        ]);

        return redirect()
            ->route('sazeh.platform.login')
            ->with('status', 'کد تایید جدید ارسال شد.');
    }

    public function cancelChallenge(Request $request): RedirectResponse
    {
        $request->session()->forget(PlatformOwnerAuthService::SESSION_PENDING_KEY);

        return redirect()->route('sazeh.platform.login');
    }

    private function readValidPendingChallenge(Request $request): ?array
    {
        if (! $request->hasSession()) {
            return null;
        }

        $pending = $request->session()->get(PlatformOwnerAuthService::SESSION_PENDING_KEY);
        if (! is_array($pending)) {
            return null;
        }

        $userId = (int) ($pending['user_id'] ?? 0);
        $channel = (string) ($pending['channel'] ?? '');
        $target = (string) ($pending['target'] ?? '');
        $issuedAt = (int) ($pending['issued_at'] ?? 0);
        $expiresAt = (int) ($pending['expires_at'] ?? 0);
        $sig = (string) ($pending['sig'] ?? '');

        if ($userId <= 0 || $channel === '' || $target === '' || $expiresAt < time() || $sig === '') {
            return null;
        }

        $expected = PlatformOwnerAuthService::signPayload([
            $userId,
            $channel,
            $target,
            $issuedAt,
            $expiresAt,
            'pending',
        ]);

        return hash_equals($expected, $sig) ? $pending : null;
    }

    /**
     * @return array{ok:bool, channel:string, target:string, notice:string, message:string}
     */
    private function issueVerificationCode(Authenticatable $user, OtpService $otp): array
    {
        $rawMobile = (string) ($user->mobile ?? '');
        $mobile = $rawMobile !== '' ? Identifier::normalizeMobile(Identifier::toLatinDigits($rawMobile)) : null;

        if ($mobile) {
            if ($err = $otp->request($mobile, true)) {
                return [
                    'ok' => false,
                    'channel' => 'mobile',
                    'target' => $mobile,
                    'notice' => '',
                    'message' => $err,
                ];
            }

            return [
                'ok' => true,
                'channel' => 'mobile',
                'target' => $mobile,
                'notice' => 'مرحله ۱ تایید شد. کد تایید ۶ رقمی به موبایل ثبت‌شده ارسال شد.',
                'message' => '',
            ];
        }

        $email = trim((string) ($user->email ?? ''));
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $code = (string) random_int(100000, 999999);
            $userId = (int) $user->getAuthIdentifier();
            $cacheKey = 'sazeh:owner_email_otp:' . $userId;
            Cache::put($cacheKey, PlatformOwnerAuthService::signPayload([$userId, $code, 'email_otp']), self::OTP_TTL_SECONDS);

            try {
                Mail::raw("کد تایید ورود به پنل مدیریت مالک سایت: {$code}\nاعتبار کد: ۳ دقیقه", function ($msg) use ($email) {
                    $msg->to($email)->subject('کد تایید ورود مدیریت سایت');
                });
            } catch (\Throwable $e) {
                Log::warning('ارسال ایمیل کد تایید مالک با خطا مواجه شد: ' . $e->getMessage());
            }

            if (app()->isLocal() || config('mail.default') === 'log') {
                Log::info('Sazeh Platform Owner Email OTP issued', ['user_id' => $userId, 'code' => $code]);
            }

            return [
                'ok' => true,
                'channel' => 'email',
                'target' => $email,
                'notice' => 'مرحله ۱ تایید شد. کد تایید ۶ رقمی به ایمیل مالک ارسال شد.',
                'message' => '',
            ];
        }

        return [
            'ok' => false,
            'channel' => 'none',
            'target' => '',
            'notice' => '',
            'message' => 'برای این حساب مدیریتی شماره موبایل یا ایمیل معتبر جهت ارسال کد تایید ثبت نشده است.',
        ];
    }

    private function verifyEmailOtp(int $userId, string $code): bool
    {
        $cacheKey = 'sazeh:owner_email_otp:' . $userId;
        $storedHash = Cache::get($cacheKey);
        if (! is_string($storedHash) || $storedHash === '') {
            return false;
        }

        $expected = PlatformOwnerAuthService::signPayload([$userId, $code, 'email_otp']);
        if (! hash_equals($storedHash, $expected)) {
            return false;
        }

        Cache::forget($cacheKey);

        return true;
    }

    private function resolveAdminLandingUrl(?string $intended = null): string
    {
        $adminPrefix = '/' . trim((string) config('sazeh.panels.platform.prefix', 'admin'), '/');

        if (is_string($intended) && $intended !== '') {
            $path = '/' . ltrim((string) parse_url($intended, PHP_URL_PATH), '/');
            if ($path === $adminPrefix || str_starts_with($path, $adminPrefix . '/')) {
                return $intended;
            }
        }

        if (class_exists(StartPage::class)) {
            try {
                $resolved = app(StartPage::class)->resolve();
                if (! empty($resolved['url'])) {
                    return (string) $resolved['url'];
                }
            } catch (\Throwable) {
            }
        }

        return url($adminPrefix);
    }
}
