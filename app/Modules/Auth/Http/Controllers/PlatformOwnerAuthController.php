<?php

namespace App\Modules\Auth\Http\Controllers;

use App\Modules\Auth\Support\PlatformOwnerAuthService;
use App\Modules\Auth\Support\SazehAuthBridge;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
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

        $localDevCode = '';
        if (is_array($pending)
            && PlatformOwnerAuthService::shouldExposeOwnerLocalStep2Code((string) ($pending['channel'] ?? 'mobile'))) {
            $localDevCode = (string) ($pending['dev_code'] ?? '');
        }

        return response()
            ->view('sazeh-auth::platform-login', [
                'pending' => $pending,
                'remainingSeconds' => $remainingSeconds,
                'resendAvailableIn' => $resendAvailableIn,
                'loginPrefix' => PlatformOwnerAuthService::loginPrefix(),
                'localDevCode' => $localDevCode,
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
            'dev_code' => $issued['dev_code'] ?? '',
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
                $verified = $this->verifyEmailOtp($userId, $code, 'login');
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
            'dev_code' => $issued['dev_code'] ?? '',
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

    public function showForgotPassword(Request $request): Response
    {
        $pending = $this->readValidRecoveryChallenge($request);
        if (! $pending && $request->session()->has(PlatformOwnerAuthService::SESSION_RECOVERY_KEY)) {
            $request->session()->forget(PlatformOwnerAuthService::SESSION_RECOVERY_KEY);
        }

        $remainingSeconds = 0;
        $resendAvailableIn = 0;
        if (is_array($pending)) {
            $remainingSeconds = max(0, ((int) ($pending['expires_at'] ?? 0)) - time());
            $resendAvailableIn = max(0, self::RESEND_COOLDOWN_SECONDS - (time() - (int) ($pending['last_sent_at'] ?? 0)));
        }

        $localDevCode = '';
        if (is_array($pending)
            && PlatformOwnerAuthService::shouldExposeOwnerLocalStep2Code((string) ($pending['channel'] ?? 'mobile'))) {
            $localDevCode = (string) ($pending['dev_code'] ?? '');
        }

        return response()
            ->view('sazeh-auth::platform-forgot-password', [
                'pending' => $pending,
                'remainingSeconds' => $remainingSeconds,
                'resendAvailableIn' => $resendAvailableIn,
                'loginPrefix' => PlatformOwnerAuthService::loginPrefix(),
                'passwordMin' => $this->minPasswordLength(),
                'localDevCode' => $localDevCode,
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function sendRecoveryCode(Request $request, OtpService $otp): RedirectResponse
    {
        $request->validate([
            'identifier' => ['required', 'string', 'max:120'],
        ], [
            'identifier.required' => 'وارد کردن شناسه مدیریتی (ایمیل، موبایل یا نام کاربری) الزامی است.',
        ]);

        $id = Identifier::parse((string) $request->input('identifier'));
        $rateKey = 'sazeh-owner-recovery:' . ($id->value !== '' ? $id->value : 'invalid') . '|' . $request->ip();
        $maxAttempts = max(3, (int) config('sazeh.login.max_attempts', 5));
        $lockMinutes = max(5, (int) config('sazeh.login.lock_minutes', 15));

        if (RateLimiter::tooManyAttempts($rateKey, $maxAttempts)) {
            $min = (int) ceil(RateLimiter::availableIn($rateKey) / 60);
            $this->audit->log('platform_login.recovery_locked', null, ['identifier' => $id->value, 'ip' => $request->ip()]);

            return back()
                ->withInput($request->only('identifier'))
                ->withErrors(['identifier' => "تعداد درخواست‌های بازیابی بیش از حد مجاز است؛ لطفاً {$min} دقیقه دیگر تلاش کنید."]);
        }

        $userModel = config('sazeh.user_model', 'App\Models\User');
        $user = $id->isValid() ? $userModel::where($id->type, $id->value)->first() : null;

        if (! $user
            || (method_exists($user, 'isActiveIdentity') && ! $user->isActiveIdentity())
            || ! PlatformOwnerAuthService::hasPlatformPanelAccess($user)) {
            RateLimiter::hit($rateKey, $lockMinutes * 60);
            $this->audit->log('platform_login.recovery_denied', $user ?: null, [
                'identifier' => $id->value,
                'ip' => $request->ip(),
            ], $user ? (int) $user->getAuthIdentifier() : null);

            return back()
                ->withInput($request->only('identifier'))
                ->withErrors(['identifier' => 'حساب مدیریتی فعالی با این مشخصات یافت نشد.']);
        }

        RateLimiter::clear($rateKey);

        $issued = $this->issueVerificationCode($user, $otp, 'recovery');
        if (! $issued['ok']) {
            return back()
                ->withInput($request->only('identifier'))
                ->withErrors(['identifier' => $issued['message']]);
        }

        $now = time();
        $expiresAt = $now + self::OTP_TTL_SECONDS;
        $userId = (int) $user->getAuthIdentifier();

        $request->session()->put(PlatformOwnerAuthService::SESSION_RECOVERY_KEY, [
            'user_id' => $userId,
            'channel' => $issued['channel'],
            'target' => $issued['target'],
            'masked_target' => PlatformOwnerAuthService::maskTarget($issued['channel'], $issued['target']),
            'issued_at' => $now,
            'last_sent_at' => $now,
            'expires_at' => $expiresAt,
            'attempts' => 0,
            'dev_code' => $issued['dev_code'] ?? '',
            'sig' => PlatformOwnerAuthService::signPayload([
                $userId,
                $issued['channel'],
                $issued['target'],
                $now,
                $expiresAt,
                'recovery',
            ]),
        ]);

        $this->audit->log('platform_login.recovery_otp_issued', $user, [
            'channel' => $issued['channel'],
            'ip' => $request->ip(),
        ], $userId);

        return redirect()
            ->route('sazeh.platform.password.request')
            ->with('status', $issued['notice']);
    }

    public function resendRecoveryCode(Request $request, OtpService $otp): RedirectResponse
    {
        $pending = $this->readValidRecoveryChallenge($request);
        if (! is_array($pending)) {
            $request->session()->forget(PlatformOwnerAuthService::SESSION_RECOVERY_KEY);

            return redirect()
                ->route('sazeh.platform.password.request')
                ->withErrors(['identifier' => 'نشست بازیابی منقضی شده است؛ لطفاً دوباره شناسه مدیریتی را وارد کنید.']);
        }

        $lastSent = (int) ($pending['last_sent_at'] ?? 0);
        if ((time() - $lastSent) < self::RESEND_COOLDOWN_SECONDS) {
            $wait = self::RESEND_COOLDOWN_SECONDS - (time() - $lastSent);

            return redirect()
                ->route('sazeh.platform.password.request')
                ->withErrors(['code' => "لطفاً {$wait} ثانیه تا ارسال مجدد کد صبر کنید."]);
        }

        $userModel = config('sazeh.user_model', 'App\Models\User');
        $user = $userModel::find((int) ($pending['user_id'] ?? 0));
        if (! $user || ! PlatformOwnerAuthService::hasPlatformPanelAccess($user)) {
            $request->session()->forget(PlatformOwnerAuthService::SESSION_RECOVERY_KEY);

            return redirect()
                ->route('sazeh.platform.password.request')
                ->withErrors(['identifier' => 'حساب مدیریتی معتبر یافت نشد.']);
        }

        $issued = $this->issueVerificationCode($user, $otp, 'recovery');
        if (! $issued['ok']) {
            return redirect()
                ->route('sazeh.platform.password.request')
                ->withErrors(['code' => $issued['message']]);
        }

        $now = time();
        $expiresAt = $now + self::OTP_TTL_SECONDS;
        $userId = (int) $user->getAuthIdentifier();

        $request->session()->put(PlatformOwnerAuthService::SESSION_RECOVERY_KEY, [
            'user_id' => $userId,
            'channel' => $issued['channel'],
            'target' => $issued['target'],
            'masked_target' => PlatformOwnerAuthService::maskTarget($issued['channel'], $issued['target']),
            'issued_at' => $now,
            'last_sent_at' => $now,
            'expires_at' => $expiresAt,
            'attempts' => 0,
            'dev_code' => $issued['dev_code'] ?? '',
            'sig' => PlatformOwnerAuthService::signPayload([
                $userId,
                $issued['channel'],
                $issued['target'],
                $now,
                $expiresAt,
                'recovery',
            ]),
        ]);

        return redirect()
            ->route('sazeh.platform.password.request')
            ->with('status', 'کد بازیابی جدید ارسال شد.');
    }

    public function resetPasswordWithCode(Request $request, OtpService $otp): RedirectResponse
    {
        $minLen = $this->minPasswordLength();
        $request->validate([
            'code' => ['required', 'string', 'max:12'],
            'password' => ['required', 'string', 'min:' . $minLen, 'confirmed'],
        ], [
            'code.required' => 'کد تایید الزامی است.',
            'password.min' => "رمز عبور جدید باید حداقل {$minLen} کاراکتر باشد.",
            'password.confirmed' => 'رمز عبور جدید و تکرار آن یکسان نیستند.',
        ]);

        $pending = $this->readValidRecoveryChallenge($request);
        if (! is_array($pending)) {
            $request->session()->forget(PlatformOwnerAuthService::SESSION_RECOVERY_KEY);

            return redirect()
                ->route('sazeh.platform.password.request')
                ->withErrors(['identifier' => 'نشست بازیابی منقضی شده است؛ لطفاً دوباره درخواست کد بدهید.']);
        }

        $userId = (int) ($pending['user_id'] ?? 0);
        $otpRateKey = 'sazeh-owner-recovery-otp:' . $userId . '|' . $request->ip();
        $maxOtpAttempts = max(3, (int) config('sazeh.login.max_attempts', 5));

        if (RateLimiter::tooManyAttempts($otpRateKey, $maxOtpAttempts)) {
            $request->session()->forget(PlatformOwnerAuthService::SESSION_RECOVERY_KEY);
            $this->audit->log('platform_login.recovery_otp_locked', null, ['user_id' => $userId, 'ip' => $request->ip()], $userId);

            return redirect()
                ->route('sazeh.platform.password.request')
                ->withErrors(['identifier' => 'به‌دلیل ورود مکرر کد اشتباه، بازیابی قفل شد؛ لطفاً چند دقیقه دیگر تلاش کنید.']);
        }

        $userModel = config('sazeh.user_model', 'App\Models\User');
        $user = $userModel::find($userId);

        if (! $user
            || (method_exists($user, 'isActiveIdentity') && ! $user->isActiveIdentity())
            || ! PlatformOwnerAuthService::hasPlatformPanelAccess($user)) {
            $request->session()->forget(PlatformOwnerAuthService::SESSION_RECOVERY_KEY);

            return redirect()
                ->route('sazeh.platform.password.request')
                ->withErrors(['identifier' => 'حساب مدیریتی معتبر یافت نشد.']);
        }

        $code = preg_replace('/\D/', '', Identifier::toLatinDigits((string) $request->input('code')));
        $channel = (string) ($pending['channel'] ?? 'mobile');
        $target = (string) ($pending['target'] ?? '');

        $verified = false;
        if ($code !== '') {
            if ($channel === 'mobile') {
                $verified = $otp->verify($target, $code, 'owner_recovery');
            } elseif ($channel === 'email') {
                $verified = $this->verifyEmailOtp($userId, $code, 'recovery');
            }
        }

        if (! $verified) {
            RateLimiter::hit($otpRateKey, 900);
            $attempts = ((int) ($pending['attempts'] ?? 0)) + 1;
            $this->audit->log('platform_login.recovery_otp_failed', $user, ['channel' => $channel, 'ip' => $request->ip()], $userId);

            if ($attempts >= $maxOtpAttempts) {
                $request->session()->forget(PlatformOwnerAuthService::SESSION_RECOVERY_KEY);

                return redirect()
                    ->route('sazeh.platform.password.request')
                    ->withErrors(['identifier' => 'حداکثر تعداد خطای کد بازیابی تکمیل شد؛ لطفاً مجدداً کد درخواست دهید.']);
            }

            $pending['attempts'] = $attempts;
            $request->session()->put(PlatformOwnerAuthService::SESSION_RECOVERY_KEY, $pending);

            return redirect()
                ->route('sazeh.platform.password.request')
                ->withErrors(['code' => 'کد تایید نامعتبر یا منقضی است.']);
        }

        $updates = [
            'password' => Hash::make((string) $request->input('password')),
            'updated_at' => now(),
        ];
        if (Schema::hasTable('users')) {
            if (Schema::hasColumn('users', 'remember_token')) {
                $updates['remember_token'] = null;
            }
            if (Schema::hasColumn('users', 'password_changed_at')) {
                $updates['password_changed_at'] = now();
            }
        }
        DB::table('users')->where('id', $userId)->update($updates);

        RateLimiter::clear($otpRateKey);
        $request->session()->forget([
            PlatformOwnerAuthService::SESSION_RECOVERY_KEY,
            PlatformOwnerAuthService::SESSION_PENDING_KEY,
        ]);

        $this->audit->log('platform_login.password_reset', $user, [
            'channel' => $channel,
            'ip' => $request->ip(),
        ], $userId);

        return redirect()
            ->route('sazeh.platform.login')
            ->with('status', 'رمز عبور حساب مدیریتی با موفقیت تغییر یافت. اکنون با رمز جدید و کد دوعاملی وارد شوید.');
    }

    public function cancelRecovery(Request $request): RedirectResponse
    {
        $request->session()->forget(PlatformOwnerAuthService::SESSION_RECOVERY_KEY);

        return redirect()->route('sazeh.platform.password.request');
    }

    private function minPasswordLength(): int
    {
        if (class_exists(SazehAuthBridge::class)) {
            $contract = SazehAuthBridge::resolveContract();
            return max(4, min(64, (int) ($contract['passwordMin'] ?? 8)));
        }

        return max(4, min(64, (int) config('sazeh.security.password_min', config('sazeh.password_min', 8))));
    }

    private function readValidRecoveryChallenge(Request $request): ?array
    {
        if (! $request->hasSession()) {
            return null;
        }

        $pending = $request->session()->get(PlatformOwnerAuthService::SESSION_RECOVERY_KEY);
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
            'recovery',
        ]);

        return hash_equals($expected, $sig) ? $pending : null;
    }

    /**
     * @return array{ok:bool, channel:string, target:string, dev_code?:string, notice:string, message:string}
     */
    private function issueVerificationCode(Authenticatable $user, OtpService $otp, string $purpose = 'login'): array
    {
        $rawMobile = (string) ($user->mobile ?? '');
        $mobile = $rawMobile !== '' ? Identifier::normalizeMobile(Identifier::toLatinDigits($rawMobile)) : null;
        $otpPurpose = $purpose === 'recovery' ? 'owner_recovery' : 'login';

        if ($mobile) {
            if ($err = $otp->request($mobile, true, $otpPurpose)) {
                return [
                    'ok' => false,
                    'channel' => 'mobile',
                    'target' => $mobile,
                    'notice' => '',
                    'message' => $err,
                ];
            }

            $devCode = '';
            if (PlatformOwnerAuthService::shouldExposeOwnerLocalStep2Code('mobile') && method_exists($otp, 'lastIssuedCode')) {
                $devCode = (string) ($otp->lastIssuedCode() ?? '');
            }

            return [
                'ok' => true,
                'channel' => 'mobile',
                'target' => $mobile,
                'dev_code' => $devCode,
                'notice' => $purpose === 'recovery'
                    ? 'کد تایید ۶ رقمی بازیابی رمز به موبایل ثبت‌شده ارسال شد.'
                    : 'مرحله ۱ تایید شد. کد تایید ۶ رقمی به موبایل ثبت‌شده ارسال شد.',
                'message' => '',
            ];
        }

        $email = trim((string) ($user->email ?? ''));
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $code = (string) random_int(100000, 999999);
            $userId = (int) $user->getAuthIdentifier();
            $cacheKey = 'sazeh:owner_email_' . $purpose . ':' . $userId;
            Cache::put($cacheKey, PlatformOwnerAuthService::signPayload([$userId, $code, 'email_' . $purpose]), self::OTP_TTL_SECONDS);

            $subject = $purpose === 'recovery' ? 'کد بازیابی رمز عبور مدیریت سایت' : 'کد تایید ورود مدیریت سایت';
            $body = $purpose === 'recovery'
                ? "کد بازیابی رمز عبور پنل مدیریت مالک سایت: {$code}\nاعتبار کد: ۳ دقیقه"
                : "کد تایید ورود به پنل مدیریت مالک سایت: {$code}\nاعتبار کد: ۳ دقیقه";

            try {
                Mail::raw($body, function ($msg) use ($email, $subject) {
                    $msg->to($email)->subject($subject);
                });
            } catch (\Throwable $e) {
                Log::warning('ارسال ایمیل کد تایید مالک با خطا مواجه شد: ' . $e->getMessage());
            }

            if (app()->isLocal() || config('mail.default') === 'log') {
                Log::info('Sazeh Platform Owner Email OTP issued', ['user_id' => $userId, 'purpose' => $purpose, 'code' => $code]);
            }

            $devCode = PlatformOwnerAuthService::shouldExposeOwnerLocalStep2Code('email') ? $code : '';

            return [
                'ok' => true,
                'channel' => 'email',
                'target' => $email,
                'dev_code' => $devCode,
                'notice' => $purpose === 'recovery'
                    ? 'کد تایید ۶ رقمی بازیابی رمز به ایمیل مالک ارسال شد.'
                    : 'مرحله ۱ تایید شد. کد تایید ۶ رقمی به ایمیل مالک ارسال شد.',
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

    private function verifyEmailOtp(int $userId, string $code, string $purpose = 'login'): bool
    {
        $cacheKey = 'sazeh:owner_email_' . $purpose . ':' . $userId;
        $storedHash = Cache::get($cacheKey);
        if (! is_string($storedHash) || $storedHash === '') {
            return false;
        }

        $expected = PlatformOwnerAuthService::signPayload([$userId, $code, 'email_' . $purpose]);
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
