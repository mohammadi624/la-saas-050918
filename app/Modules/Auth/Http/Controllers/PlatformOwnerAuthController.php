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
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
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
use Sazeh\Core\Plugins\DomainPluginRegistry;
use Sazeh\Core\Plugins\PluginManifestService;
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
                $this->ensurePlatformContextForUser($user);

                return redirect()->route('sazeh.platform.portal');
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

        if (is_string($intended) && $intended !== '') {
            $adminPrefix = '/' . trim((string) config('sazeh.panels.platform.prefix', 'admin'), '/');
            $intendedPath = '/' . ltrim((string) parse_url($intended, PHP_URL_PATH), '/');
            if (str_starts_with($intendedPath, $adminPrefix . '/')) {
                $request->session()->flash('portal_intended_url', $intended);
            }
        }

        return redirect()->route('sazeh.platform.portal');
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

    public function showPortal(Request $request): Response|RedirectResponse
    {
        $guard = $this->guardPortalAccess($request);
        if ($guard instanceof RedirectResponse) {
            return $guard;
        }
        $user = $guard;

        $plugins = $this->collectPluginsForPortal();
        $adminUrl = $this->resolveAdminLandingUrl();
        $platformConfigUrl = Route::has('admin.platform-config.index')
            ? route('admin.platform-config.index')
            : null;
        $pluginsIndexUrl = Route::has('admin.plugins.index')
            ? route('admin.plugins.index')
            : null;
        $databasesUrl = Route::has('admin.databases.index')
            ? route('admin.databases.index')
            : null;

        $operatingMode = 'single_owner';
        try {
            if (class_exists(\Saas\PlatformConfig\Services\SettingsService::class)
                && app()->bound(\Saas\PlatformConfig\Services\SettingsService::class)) {
                $operatingMode = (string) app(\Saas\PlatformConfig\Services\SettingsService::class)
                    ->get('operating_mode', 'tenancy_mode', 'single_owner');
            }
        } catch (\Throwable) {
        }

        $coreVersion = class_exists(PluginManifestService::class)
            ? PluginManifestService::CORE_VERSION
            : '1.0.0';

        $siteTitle = (string) config('app.name', 'پلتفرم سازه');
        try {
            if (class_exists(\App\Modules\Auth\Support\SazehAuthBridge::class)) {
                $contract = \App\Modules\Auth\Support\SazehAuthBridge::resolveContract();
                $resolvedTitle = trim((string) ($contract['loginSettings']['site_title'] ?? ''));
                if ($resolvedTitle !== '') {
                    $siteTitle = $resolvedTitle;
                }
            }
        } catch (\Throwable) {
        }

        $modeTitle = match ($operatingMode) {
            'saas_multi_tenant' => 'SaaS چندمستاجری',
            'single_team' => 'تیم واحد',
            'marketplace' => 'مارکت‌پلیس',
            default => 'تک‌مالک',
        };

        return response()
            ->view('sazeh-auth::platform-portal', [
                'user' => $user,
                'plugins' => $plugins,
                'adminUrl' => $adminUrl,
                'platformConfigUrl' => $platformConfigUrl,
                'pluginsIndexUrl' => $pluginsIndexUrl,
                'databasesUrl' => $databasesUrl,
                'intendedUrl' => $request->session()->get('portal_intended_url'),
                'operatingMode' => $operatingMode,
                'modeTitle' => $modeTitle,
                'siteTitle' => $siteTitle,
                'coreVersion' => $coreVersion,
                'loginPrefix' => PlatformOwnerAuthService::loginPrefix(),
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function showPluginDashboard(Request $request, string $key): Response|RedirectResponse
    {
        $guard = $this->guardPortalAccess($request);
        if ($guard instanceof RedirectResponse) {
            return $guard;
        }
        $user = $guard;

        $plugin = $this->findPluginForPortal($key);
        if ($plugin === null) {
            return redirect()
                ->route('sazeh.platform.portal')
                ->withErrors(['plugin' => "پلاگین «{$key}» در سامانه یافت نشد."]);
        }

        return response()
            ->view('sazeh-auth::platform-plugin-dashboard', [
                'user' => $user,
                'plugin' => $plugin,
                'adminUrl' => $this->resolveAdminLandingUrl(),
                'canManageSettings' => $this->canManagePortalPlugins($user),
                'loginPrefix' => PlatformOwnerAuthService::loginPrefix(),
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function savePluginSettings(Request $request, string $key): RedirectResponse
    {
        $guard = $this->guardPortalAccess($request);
        if ($guard instanceof RedirectResponse) {
            return $guard;
        }
        $user = $guard;

        if (! $this->canManagePortalPlugins($user)) {
            return redirect()
                ->route('sazeh.platform.portal.plugin', ['key' => $key])
                ->withErrors(['settings' => 'شما مجوز ویرایش تنظیمات اختصاصی پلاگین را ندارید.']);
        }

        $plugin = $this->findPluginForPortal($key);
        if ($plugin === null) {
            return redirect()
                ->route('sazeh.platform.portal')
                ->withErrors(['plugin' => "پلاگین «{$key}» یافت نشد."]);
        }

        $fields = is_array($plugin['settings_fields'] ?? null) ? $plugin['settings_fields'] : [];
        $settingsGroup = (string) ($plugin['settings_group'] ?? '');
        if ($fields === [] || $settingsGroup === '') {
            return redirect()
                ->route('sazeh.platform.portal.plugin', ['key' => $key])
                ->with('status', 'این پلاگین فیلد تنظیماتی تعریف نکرده است.');
        }

        $rules = [];
        foreach ($fields as $fieldKey => $meta) {
            if (! is_array($meta)) {
                continue;
            }
            $rules["settings.{$fieldKey}"] = $meta['validation'] ?? 'nullable';
        }
        $validated = $request->validate($rules);
        $input = is_array($validated['settings'] ?? null) ? $validated['settings'] : [];

        $settingsSvc = class_exists(\Saas\PlatformConfig\Services\SettingsService::class)
            && app()->bound(\Saas\PlatformConfig\Services\SettingsService::class)
            ? app(\Saas\PlatformConfig\Services\SettingsService::class)
            : null;

        if (! $settingsSvc) {
            return redirect()
                ->route('sazeh.platform.portal.plugin', ['key' => $key])
                ->withErrors(['settings' => 'سرویس تنظیمات پلتفرم در دسترس نیست.']);
        }

        $reason = trim((string) $request->input('reason', 'به‌روزرسانی از داشبورد اختصاصی مالک پلاگین'));
        $actorId = (int) $user->getAuthIdentifier();
        $ip = $request->ip();

        DB::transaction(function () use ($fields, $input, $settingsSvc, $settingsGroup, $actorId, $ip, $reason): void {
            foreach ($fields as $fieldKey => $meta) {
                if (! is_array($meta)) {
                    continue;
                }
                $fType = (string) ($meta['type'] ?? 'string');
                $hasKey = array_key_exists($fieldKey, $input);

                if (in_array($fType, ['toggle', 'boolean', 'bool'], true)) {
                    $val = $hasKey && filter_var($input[$fieldKey], FILTER_VALIDATE_BOOLEAN);
                } elseif (! $hasKey) {
                    continue;
                } else {
                    $val = $input[$fieldKey];
                }

                if ($fType === 'password' && ($val === null || $val === '')) {
                    continue;
                }

                if (in_array($fType, ['number', 'integer', 'int', 'float', 'decimal'], true) && $val !== null && $val !== '') {
                    $normalized = Identifier::toLatinDigits(trim((string) $val));
                    $val = in_array($fType, ['float', 'decimal'], true) ? (float) $normalized : (int) $normalized;
                } elseif ($fType === 'color') {
                    $rawHex = trim((string) $val);
                    if (preg_match('/^#?([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $rawHex, $hm)) {
                        $hex = $hm[1];
                        if (strlen($hex) === 3) {
                            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
                        }
                        $val = '#' . strtolower($hex);
                    } else {
                        $val = (string) ($meta['default'] ?? '#2563eb');
                    }
                }

                $settingType = $this->resolvePluginSettingType($fType);
                $isEncrypted = in_array($fType, ['password', 'secret'], true) || ! empty($meta['encrypted']);

                $settingsSvc->set(
                    group: $settingsGroup,
                    key: (string) $fieldKey,
                    value: $val,
                    type: $settingType,
                    isEncrypted: $isEncrypted,
                    actorId: $actorId > 0 ? $actorId : null,
                    actorRole: 'platform_owner',
                    ipAddress: $ip,
                    reason: $reason !== '' ? $reason : null,
                );
            }
        });

        if (class_exists(\Saas\PlatformConfig\PlatformConfigServiceProvider::class)) {
            \Saas\PlatformConfig\PlatformConfigServiceProvider::syncPluginsToPlatformConfig();
        }

        $this->audit->log('platform_portal.plugin_settings_saved', $user, [
            'plugin' => $key,
            'group' => $settingsGroup,
            'ip' => $ip,
        ], $actorId);

        return redirect()
            ->route('sazeh.platform.portal.plugin', ['key' => $key])
            ->with('status', 'تنظیمات اختصاصی مالک برای این پلاگین با موفقیت ذخیره شد.');
    }

    public function togglePluginFromPortal(Request $request, string $key): RedirectResponse
    {
        $guard = $this->guardPortalAccess($request);
        if ($guard instanceof RedirectResponse) {
            return $guard;
        }
        $user = $guard;

        if (! $this->canManagePortalPlugins($user)) {
            return back()->withErrors(['plugin' => 'شما مجوز تغییر وضعیت فعال‌بودن پلاگین را ندارید.']);
        }

        if (! app()->bound(DomainPluginRegistry::class) || ! app()->bound(PluginManifestService::class)) {
            return back()->withErrors(['plugin' => 'سرویس مدیریت افزونه‌ها در دسترس نیست.']);
        }

        $registry = app(DomainPluginRegistry::class);
        $manifests = app(PluginManifestService::class);
        if (! $registry->has($key)) {
            return back()->withErrors(['plugin' => 'فقط افزونه‌های دامنه قابل فعال/غیرفعال‌سازی هستند.']);
        }

        $currentlyActive = $manifests->isActive($key);
        $target = $request->has('active') ? $request->boolean('active') : ! $currentlyActive;

        if ($target) {
            $dep = $manifests->checkDependencies($key, $registry);
            if (! ($dep['ok'] ?? true)) {
                $parts = [];
                if (! empty($dep['core_incompatible'])) {
                    $parts[] = 'حداقل نسخه هسته موردنیاز: ' . $dep['core_incompatible'];
                }
                if (! empty($dep['missing'])) {
                    $parts[] = 'افزونه‌های نصب‌نشده: ' . implode('، ', $dep['missing']);
                }
                if (! empty($dep['inactive'])) {
                    $parts[] = 'افزونه‌های غیرفعال پیش‌نیاز: ' . implode('، ', $dep['inactive']);
                }

                return back()->withErrors(['plugin' => 'امکان فعال‌سازی وجود ندارد — ' . implode(' | ', $parts)]);
            }
        } elseif (! $request->boolean('force')) {
            $dependents = $manifests->dependentsOf($key);
            if ($dependents !== []) {
                return back()->withErrors(['plugin' => 'افزونه‌های فعال زیر به این پلاگین وابسته هستند: ' . implode('، ', $dependents)]);
            }
        }

        $manifests->setActive($key, $target);
        if (class_exists(\Saas\PlatformConfig\PlatformConfigServiceProvider::class)) {
            \Saas\PlatformConfig\PlatformConfigServiceProvider::syncPluginsToPlatformConfig();
        }

        $this->audit->log('platform_portal.plugin_toggled', $user, [
            'plugin' => $key,
            'active' => $target,
            'ip' => $request->ip(),
        ], (int) $user->getAuthIdentifier());

        return back()->with('status', $target
            ? "پلاگین «{$key}» فعال شد و تنظیمات آن آماده پیکربندی است."
            : "پلاگین «{$key}» غیرفعال شد.");
    }

    private function guardPortalAccess(Request $request): Authenticatable|RedirectResponse
    {
        if (! Auth::check()) {
            return redirect()
                ->route('sazeh.platform.login')
                ->withErrors(['identifier' => 'برای دسترسی به درگاه مالک پلتفرم، ابتدا وارد شوید.']);
        }

        $user = Auth::user();
        if (! $user
            || ! PlatformOwnerAuthService::hasPlatformPanelAccess($user)
            || ! PlatformOwnerAuthService::hasValidTwoFactorSession($request, $user)) {
            return redirect()
                ->route('sazeh.platform.login')
                ->withErrors(['identifier' => 'احراز هویت دوعاملی درگاه مالک پلتفرم الزامی است.']);
        }

        $this->ensurePlatformContextForUser($user);

        return $user;
    }

    private function ensurePlatformContextForUser(Authenticatable $user): void
    {
        try {
            $available = $this->ctx->available($user)->where('ok', true)->values();
            $platformCtx = $available->first(static function ($item): bool {
                $panel = (string) ($item['panel'] ?? '');
                $key = (string) ($item['key'] ?? '');

                return $panel === 'platform' || str_starts_with($key, 'platform');
            });
            if ($platformCtx && isset($platformCtx['key'])) {
                $this->ctx->enter($user, (string) $platformCtx['key']);
            }
        } catch (\Throwable) {
        }
    }

    private function canManagePortalPlugins(Authenticatable $user): bool
    {
        try {
            if (Gate::forUser($user)->allows('platform-config.manage')) {
                return true;
            }
        } catch (\Throwable) {
        }

        return PlatformOwnerAuthService::hasPlatformPanelAccess($user);
    }

    private function findPluginForPortal(string $key): ?array
    {
        foreach ($this->collectPluginsForPortal() as $item) {
            if ($item['key'] === $key) {
                return $item;
            }
        }

        return null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function collectPluginsForPortal(): array
    {
        $registry = app()->bound(DomainPluginRegistry::class)
            ? app(DomainPluginRegistry::class)
            : null;
        $manifests = app()->bound(PluginManifestService::class)
            ? app(PluginManifestService::class)
            : null;
        $settingsSvc = class_exists(\Saas\PlatformConfig\Services\SettingsService::class)
            && app()->bound(\Saas\PlatformConfig\Services\SettingsService::class)
            ? app(\Saas\PlatformConfig\Services\SettingsService::class)
            : null;

        $manifestRows = $manifests ? $manifests->allManifests() : collect();
        $installed = $registry ? $registry->all() : [];
        $items = [];
        $seenKeys = [];

        // ۱) پلاگین‌های دامنه ثبت‌شده در DomainPluginRegistry
        foreach ($installed as $key => $plugin) {
            $seenKeys[(string) $key] = true;
            $resolved = $manifests ? $manifests->resolveManifest($plugin) : [];
            $manifestRow = $manifestRows->get($key);
            $schema = $plugin->settingsSchema();
            $fields = is_array($schema['fields'] ?? null) ? $schema['fields'] : [];
            $settingsGroup = 'plugin_' . preg_replace('/[^a-zA-Z0-9_]/', '_', (string) $key);
            $values = $this->loadGroupFieldValues($fields, $settingsGroup, $settingsSvc);

            $platformPages = [];
            $seenRoutes = [];
            foreach (array_merge(
                is_array($resolved['pages'] ?? null) ? $resolved['pages'] : [],
                is_array($resolved['menus'] ?? null) ? $resolved['menus'] : []
            ) as $entry) {
                if (! is_array($entry)) {
                    continue;
                }
                $rName = trim((string) ($entry['route'] ?? ''));
                if ($rName === '' || isset($seenRoutes[$rName]) || ! Route::has($rName)) {
                    continue;
                }
                $panel = trim((string) ($entry['panel'] ?? ''));
                if ($panel === 'platform' || str_starts_with($rName, 'admin.') || str_starts_with((string) ($entry['key'] ?? ''), 'p.')) {
                    $seenRoutes[$rName] = true;
                    $platformPages[] = [
                        'route' => $rName,
                        'url' => route($rName),
                        'title' => trim((string) ($entry['title'] ?? $rName)),
                    ];
                }
            }

            $homeRoute = $plugin->homeRoute();
            $homeUrl = ($homeRoute && Route::has($homeRoute)) ? route($homeRoute) : null;
            $isActive = $manifestRow
                ? (bool) ($manifestRow->is_active ?? ($manifests ? $manifests->isActive($key) : true))
                : ($manifests ? $manifests->isActive($key) : true);

            $items[] = [
                'key' => (string) $key,
                'kind_label' => 'پلاگین دامنه',
                'is_builtin' => false,
                'name' => trim((string) ($resolved['name'] ?? $schema['label'] ?? $key)),
                'description' => trim((string) ($resolved['description'] ?? $schema['description'] ?? 'تنظیمات اختصاصی مالک برای این پلاگین')),
                'version' => (string) ($manifestRow->version ?? $resolved['version'] ?? '1.0.0'),
                'is_active' => $isActive,
                'has_settings' => $fields !== [],
                'settings_group' => $settingsGroup,
                'settings_fields' => $fields,
                'settings_values' => $values,
                'platform_pages' => $platformPages,
                'home_url' => $homeUrl,
                'billable_features' => $plugin->billableFeatures(),
                'payable_types' => $plugin->payableTypes(),
                'domain_events' => $plugin->domainEvents(),
                'portal_url' => route('sazeh.platform.portal.plugin', ['key' => $key]),
                'platform_config_url' => Route::has('admin.platform-config.index')
                    ? route('admin.platform-config.index') . '#group-' . $settingsGroup
                    : null,
                'plugins_admin_url' => Route::has('admin.plugins.index')
                    ? route('admin.plugins.index') . '?db=' . urlencode((string) $key)
                    : null,
            ];
        }

        // ۲) پنل‌های ایجادشده در ماژول Panels (در صورت ایجاد حداقل یک پنل)
        $panelsCount = 0;
        try {
            if (Schema::hasTable('panel_definitions')) {
                $panelsCount = (int) DB::table('panel_definitions')
                    ->whereNull('deleted_at')
                    ->count();
            }
        } catch (\Throwable) {
            $panelsCount = 0;
        }

        if ($panelsCount > 0 && ! isset($seenKeys['panels'])) {
            $groups = config('platform-config.groups', []);
            if (! is_array($groups)) {
                $groups = [];
            }
            $groupKey = 'finance';
            $groupMeta = is_array($groups[$groupKey] ?? null) ? $groups[$groupKey] : [];
            $fields = is_array($groupMeta['fields'] ?? null) ? $groupMeta['fields'] : [];
            $values = $this->loadGroupFieldValues($fields, $groupKey, $settingsSvc);

            $platformPages = [];
            foreach ([
                ['route' => 'panels.index', 'title' => 'مدیریت پنل‌ها و تعرفه‌ها'],
                ['route' => 'admin.coupons.index', 'title' => 'کدهای تخفیف'],
            ] as $rMeta) {
                if (Route::has($rMeta['route'])) {
                    $platformPages[] = [
                        'route' => $rMeta['route'],
                        'url' => route($rMeta['route']),
                        'title' => $rMeta['title'],
                    ];
                }
            }

            $coreVer = class_exists(PluginManifestService::class) ? PluginManifestService::CORE_VERSION : '1.0.0';
            $items[] = [
                'key' => 'panels',
                'kind_label' => 'پنل‌های اشتراک',
                'is_builtin' => true,
                'created_panels_count' => $panelsCount,
                'name' => 'داشبورد پنل‌ها و اشتراک',
                'description' => "تنظیمات مالی، درگاه پرداخت، مالیات و پیکربندی اختصاصی مالک سایت برای {$panelsCount} پنل ایجادشده.",
                'version' => $coreVer,
                'is_active' => true,
                'has_settings' => $fields !== [],
                'settings_group' => $groupKey,
                'settings_fields' => $fields,
                'settings_values' => $values,
                'platform_pages' => $platformPages,
                'home_url' => null,
                'billable_features' => [],
                'payable_types' => [],
                'domain_events' => [],
                'portal_url' => route('sazeh.platform.portal.plugin', ['key' => 'panels']),
                'platform_config_url' => Route::has('admin.platform-config.index')
                    ? route('admin.platform-config.index') . '#group-' . $groupKey
                    : null,
                'plugins_admin_url' => null,
            ];
        }

        return $items;
    }
    /**
     * @param array<string, mixed> $fields
     * @return array<string, mixed>
     */
    private function loadGroupFieldValues(array $fields, string $groupKey, mixed $settingsSvc): array
    {
        $values = [];
        foreach ($fields as $fKey => $meta) {
            if (! is_array($meta)) {
                continue;
            }
            if (($meta['type'] ?? 'string') === 'password') {
                $values[$fKey] = '';
                continue;
            }
            $default = $meta['default'] ?? '';
            try {
                $values[$fKey] = $settingsSvc
                    ? $settingsSvc->get($groupKey, (string) $fKey, $default)
                    : $default;
            } catch (\Throwable) {
                $values[$fKey] = $default;
            }
        }

        return $values;
    }

    private function resolvePluginSettingType(string $type): \Saas\PlatformConfig\Enums\SettingType
    {
        $candidates = match ($type) {
            'toggle', 'boolean', 'bool' => ['boolean', 'bool'],
            'integer', 'int' => ['integer', 'int', 'number', 'decimal'],
            'number', 'float', 'decimal' => ['decimal', 'float', 'number', 'integer'],
            'json', 'array' => ['json', 'array', 'string'],
            'password', 'secret' => ['secret', 'encrypted', 'password', 'string'],
            default => ['string', 'text'],
        };

        foreach ($candidates as $caseValue) {
            $enum = \Saas\PlatformConfig\Enums\SettingType::tryFrom($caseValue);
            if ($enum !== null) {
                return $enum;
            }
        }

        return \Saas\PlatformConfig\Enums\SettingType::STRING;
    }

}
