<?php

namespace Sazeh\Core\Http\Controllers\Auth;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
use Sazeh\Core\Audit\AuditLogger;
use Sazeh\Core\Auth\OtpService;
use Sazeh\Core\Auth\StartPage;
use Sazeh\Core\Http\Controllers\Controller;
use Sazeh\Core\Support\Identifier;
use Sazeh\Core\Tenancy\CurrentContext;

class LoginController extends Controller
{
    private const GENERIC = 'شناسه یا رمز عبور نادرست است.';

    public function __construct(
        private readonly CurrentContext $ctx,
        private readonly AuditLogger $audit,
    ) {
    }

    private function isPlatformAccount(?Authenticatable $user): bool
    {
        if (! $user) {
            return false;
        }
        if (class_exists(\App\Modules\Auth\Support\PlatformOwnerAuthService::class)) {
            return \App\Modules\Auth\Support\PlatformOwnerAuthService::hasPlatformPanelAccess($user);
        }

        return false;
    }

    private function shouldEnforceSeparatePlatformLogin(): bool
    {
        if (class_exists(\App\Modules\Auth\Support\PlatformOwnerAuthService::class)
            && method_exists(\App\Modules\Auth\Support\PlatformOwnerAuthService::class, 'shouldEnforceSeparateLogin')) {
            return \App\Modules\Auth\Support\PlatformOwnerAuthService::shouldEnforceSeparateLogin();
        }

        return true;
    }

    private function publicCustomers(): ?\App\Modules\PublicCustomer\Services\PublicCustomerService
    {
        if (class_exists(\App\Modules\PublicCustomer\Services\PublicCustomerService::class)
            && app()->bound(\App\Modules\PublicCustomer\Services\PublicCustomerService::class)) {
            return app(\App\Modules\PublicCustomer\Services\PublicCustomerService::class);
        }

        return null;
    }

    public function show(Request $request): View|RedirectResponse
    {
        if (Auth::check()) {
            $user = Auth::user();
            $cust = $this->publicCustomers();
            if ($user && $cust && $this->ctx->available($user)->where('ok', true)->isEmpty() && $cust->canLoginAsPublicCustomer($user)) {
                return redirect()->route('customer.dashboard');
            }

            return redirect()->route('sazeh.home');
        }

        if ($request->boolean('reset_otp')) {
            $request->session()->forget(['sazeh.otp_mobile', 'otp_mobile', 'otp_sent', 'sazeh_otp_verified_captcha']);
        }

        return view('sazeh::auth.login');
    }

    public function password(Request $request): RedirectResponse
    {
        abort_unless(config('sazeh.login.password', true), 404);
        $request->validate(['identifier' => 'required|string|max:120', 'password' => 'required|string|max:200']);
        $id = Identifier::parse($request->input('identifier'));
        $key = 'sazeh-login:'.$id->value.'|'.$request->ip();
        $max = (int) config('sazeh.login.max_attempts', 5);

        if (RateLimiter::tooManyAttempts($key, $max)) {
            $min = (int) ceil(RateLimiter::availableIn($key) / 60);
            $this->audit->log('login.locked', null, ['identifier' => $id->value], null, null);

            return back()->withInput($request->only('identifier'))
                ->withErrors(['identifier' => "به‌دلیل تلاش‌های ناموفق، ورود با این شناسه تا {$min} دقیقهٔ دیگر مسدود است."]);
        }

        $user = $id->isValid() ? config('sazeh.user_model')::where($id->type, $id->value)->first() : null;
        if (! $user || ! Hash::check($request->input('password'), $user->password)) {
            RateLimiter::hit($key, (int) config('sazeh.login.lock_minutes', 15) * 60);
            $this->audit->log('login.failed', null, ['identifier' => $id->value]);
            $left = max(0, $max - RateLimiter::attempts($key));

            return back()->withInput($request->only('identifier'))
                ->withErrors(['identifier' => self::GENERIC.($left > 0 ? " ({$left} تلاش باقی‌مانده)" : '')]);
        }
        RateLimiter::clear($key);
        if ($this->shouldEnforceSeparatePlatformLogin() && $this->isPlatformAccount($user)) {
            $this->audit->log('login.blocked_platform_public_route', $user, ['channel' => 'password'], $user->getKey());

            return back()
                ->withInput($request->only('identifier'))
                ->withErrors(['identifier' => self::GENERIC]);
        }

        return $this->complete($request, $user, 'password');
    }

    public function otpRequest(Request $request, OtpService $otp): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $otpAllowed = (bool) config('sazeh.login.otp', false);
        if (! $otpAllowed && class_exists(\App\Modules\Auth\Support\SazehAuthBridge::class)) {
            $otpAllowed = (bool) (\App\Modules\Auth\Support\SazehAuthBridge::resolveContract()['allowOtp'] ?? false);
        }
        abort_unless($otpAllowed, 404);
        $request->validate(['mobile' => 'required|string|max:30']);
        $rawMobile = Identifier::toLatinDigits((string) $request->input('mobile'));
        $rawMobile = preg_replace('/[\s\-\(\)]+/', '', $rawMobile) ?? $rawMobile;
        $mobile = Identifier::normalizeMobile($rawMobile);
        if (! $mobile) {
            $errMsg = 'لطفاً شماره موبایل معتبر ۱۱ رقمی با شروع 09 وارد کنید.';
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => $errMsg,
                    'errors' => ['mobile' => [$errMsg]],
                ], 422);
            }

            return redirect()->route('sazeh.login', ['tab' => 'otp'])
                ->withInput($request->except(['password', 'password_confirmation', 'captcha_code']))
                ->withErrors(['mobile' => $errMsg]);
        }
        $exists = config('sazeh.user_model')::where('mobile', $mobile)->exists();
        if ($err = $otp->request($mobile, $exists)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => $err,
                    'errors' => ['mobile' => [$err]],
                ], 422);
            }

            return redirect()->route('sazeh.login', ['tab' => 'otp'])
                ->withInput($request->except(['password', 'password_confirmation', 'captcha_code']))
                ->withErrors(['mobile' => $err]);
        }
        $request->session()->put([
            'sazeh.otp_mobile' => $mobile,
            'otp_mobile' => $mobile,
            'otp_sent' => true,
        ]);
        $this->audit->log('otp.requested', null, ['mobile' => $mobile]);

        $msg = 'اگر حسابی با این شماره وجود داشته باشد، کد '.config('sazeh.otp.length', 6).' رقمی برایش ارسال شد.';

        $targetUser = $exists ? config('sazeh.user_model')::where('mobile', $mobile)->first() : null;
        $devCode = null;
        $canExposeDevCode = class_exists(\App\Modules\Auth\Support\PlatformOwnerAuthService::class)
            && method_exists(\App\Modules\Auth\Support\PlatformOwnerAuthService::class, 'shouldExposeLocalDevOtp')
            ? \App\Modules\Auth\Support\PlatformOwnerAuthService::shouldExposeLocalDevOtp($request, $targetUser)
            : (! $this->isPlatformAccount($targetUser) && (config('app.debug') || (app()->isLocal() && config('sazeh.sms.driver', 'log') === 'log')));

        if ($canExposeDevCode && method_exists($otp, 'lastIssuedCode')) {
            $issued = $otp->lastIssuedCode();
            if (is_string($issued) && $issued !== '') {
                $devCode = $issued;
                $msg .= " (کد آزمایشی: {$devCode})";
            }
        }

        if ($request->expectsJson()) {
            $payload = [
                'ok' => true,
                'mobile' => $mobile,
                'cooldown' => 60,
                'message' => $msg,
            ];

            if ($devCode !== null) {
                $payload['dev_code'] = $devCode;
            }

            return response()
                ->json($payload)
                ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        }

        $redirect = redirect()->route('sazeh.login', ['tab' => 'otp'])
            ->with('status', $msg)
            ->with('info', $msg);
        if ($devCode !== null) {
            $redirect->with('otp_dev_code', $devCode);
        }

        return $redirect;
    }

    public function otpForm(Request $request): View|RedirectResponse
    {
        if ($request->session()->has('sazeh.otp_mobile')) {
            $request->session()->put([
                'otp_mobile' => $request->session()->get('sazeh.otp_mobile'),
                'otp_sent' => true,
            ]);
        }

        return redirect()->route('sazeh.login', ['tab' => 'otp']);
    }

    public function otpVerify(Request $request, OtpService $otp): RedirectResponse
    {
        $otpAllowed = (bool) config('sazeh.login.otp', false);
        if (! $otpAllowed && class_exists(\App\Modules\Auth\Support\SazehAuthBridge::class)) {
            $otpAllowed = (bool) (\App\Modules\Auth\Support\SazehAuthBridge::resolveContract()['allowOtp'] ?? false);
        }
        abort_unless($otpAllowed, 404);
        $request->validate(['code' => 'required|string|max:12']);

        $sessionMobile = $request->session()->get('sazeh.otp_mobile') ?: $request->session()->get('otp_mobile');
        $rawInputMobile = Identifier::toLatinDigits((string) $request->input('mobile', ''));
        $rawInputMobile = preg_replace('/[\s\-\(\)]+/', '', $rawInputMobile) ?? $rawInputMobile;
        $inputMobile = $rawInputMobile !== '' ? Identifier::normalizeMobile($rawInputMobile) : null;
        $mobile = $inputMobile ?: $sessionMobile;

        if (! $mobile) {
            $request->session()->forget(['sazeh.otp_mobile', 'otp_mobile', 'otp_sent']);

            return redirect()->route('sazeh.login', ['tab' => 'otp'])
                ->withErrors(['mobile' => 'لطفاً ابتدا شماره موبایل معتبر خود را وارد و کد پیامکی دریافت کنید.']);
        }
        $code = preg_replace('/\D/', '', Identifier::toLatinDigits($request->input('code')));
        $user = config('sazeh.user_model')::where('mobile', $mobile)->first();
        if (! $user || ! $otp->verify($mobile, $code)) {
            $this->audit->log('otp.failed', null, ['mobile' => $mobile]);

            return redirect()->route('sazeh.login', ['tab' => 'otp'])
                ->withInput($request->only(['mobile', '_auth_tab']))
                ->withErrors(['code' => 'کد نامعتبر یا منقضی است.']);
        }
        $request->session()->forget(['sazeh.otp_mobile', 'otp_mobile', 'otp_sent']);
        if ($this->shouldEnforceSeparatePlatformLogin() && $this->isPlatformAccount($user)) {
            $this->audit->log('login.blocked_platform_public_otp', $user, ['mobile' => $mobile], $user->getKey());

            return redirect()->route('sazeh.login', ['tab' => 'otp'])
                ->withInput($request->only(['mobile', '_auth_tab']))
                ->withErrors(['code' => 'کد نامعتبر یا منقضی است.']);
        }

        return $this->complete($request, $user, 'otp');
    }

    /** پایان ورود: وضعیت هویت ← نشست تازه ← انتخاب بخش ← صفحهٔ شروع نقش */
    public function complete(Request $request, Authenticatable $user, string $method): RedirectResponse
    {
        if (! $user->isActiveIdentity()) {
            $this->audit->log('login.blocked_inactive', $user, [], $user->getKey());

            return redirect()->route('sazeh.login')->withErrors(['identifier' => 'امکان ورود با این حساب وجود ندارد. با پشتیبانی تماس بگیرید.']);
        }
        if ($method !== 'platform_2fa' && $this->shouldEnforceSeparatePlatformLogin() && $this->isPlatformAccount($user)) {
            $this->audit->log('login.blocked_platform_complete', $user, ['method' => $method], $user->getKey());

            return redirect()->route('sazeh.login')->withErrors(['identifier' => self::GENERIC]);
        }
        $intended = session('url.intended');
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        if ($intended) {
            session(['url.intended' => $intended]);
        }
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('users') && \Illuminate\Support\Facades\Schema::hasColumn('users', 'last_login_at')) {
                $fill = ['last_login_at' => now()];
                if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'last_login_ip')) {
                    $fill['last_login_ip'] = $request->ip();
                }
                $user->forceFill($fill)->save();
            }
        } catch (\Throwable) {
        }
        $this->audit->log('login.success', $user, ['method' => $method], $user->getKey());

        $cust = $this->publicCustomers();
        $ok = $this->ctx->available($user)->where('ok', true)->values();
        if ($ok->isEmpty()) {
            if ($cust && $cust->canLoginAsPublicCustomer($user)) {
                $cust->ensureCustomerAccount(
                    (int) $user->getAuthIdentifier(),
                    in_array($method, ['otp', 'register'], true)
                );

                $intendedUrl = session()->pull('url.intended');
                if (is_string($intendedUrl) && $intendedUrl !== '') {
                    $path = (string) parse_url($intendedUrl, PHP_URL_PATH);
                    $adminPrefix = '/' . trim((string) config('sazeh.panels.platform.prefix', 'admin'), '/');
                    $wsPrefix = '/' . trim((string) config('sazeh.panels.workspace.prefix', 'panel'), '/');
                    if (!str_starts_with($path, $adminPrefix) && !str_starts_with($path, $wsPrefix)) {
                        return redirect()->to($intendedUrl);
                    }
                }

                return redirect()->route('customer.dashboard');
            }

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('sazeh.login')->withErrors(['identifier' => 'ورود موفق بود اما هیچ بخش فعالی برای شما وجود ندارد (عضویت یا اشتراک فعال نیست).']);
        }

        $intendedUrl = session('url.intended');
        if (is_string($intendedUrl) && $intendedUrl !== '' && $cust && $cust->canLoginAsPublicCustomer($user)) {
            $intendedPath = '/' . ltrim((string) parse_url($intendedUrl, PHP_URL_PATH), '/');
            if ($intendedPath === '/customer' || str_starts_with($intendedPath, '/customer/')) {
                return redirect()->to((string) session()->pull('url.intended'));
            }
        }

        if ($ok->count() > 1) {
            return redirect()->route('sazeh.context.pick');
        }
        $this->ctx->enter($user, $ok->first()['key']);

        return redirect()->to(app(StartPage::class)->resolve(session()->pull('url.intended'))['url']);
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $wasPlatform = $this->ctx->has() && $this->ctx->panel() === 'platform';
        $cust = $this->publicCustomers();
        $isPureCustomer = $user && $cust
            && $this->ctx->available($user)->where('ok', true)->isEmpty()
            && $cust->canLoginAsPublicCustomer($user);

        $this->audit->log('logout', $user);
        if (class_exists(\App\Modules\Auth\Support\PlatformOwnerAuthService::class)) {
            \App\Modules\Auth\Support\PlatformOwnerAuthService::clearTwoFactorSession($request);
        }
        $this->ctx->forget();
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($wasPlatform && \Illuminate\Support\Facades\Route::has('sazeh.platform.login')) {
            return redirect()->route('sazeh.platform.login')->with('status', 'با موفقیت از پنل مدیریت خارج شدید.');
        }
        if ($isPureCustomer && \Illuminate\Support\Facades\Route::has('customer.login')) {
            return redirect()->route('customer.login')->with('status', 'با موفقیت خارج شدید.');
        }

        return redirect()->route('sazeh.login')->with('success', 'با موفقیت خارج شدید.');
    }
}
