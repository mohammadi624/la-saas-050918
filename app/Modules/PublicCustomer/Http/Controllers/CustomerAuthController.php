<?php

namespace App\Modules\PublicCustomer\Http\Controllers;

use App\Modules\Auth\Http\Controllers\RegistrationVerificationController;
use App\Modules\Auth\Support\SazehAuthBridge;
use App\Modules\PublicCustomer\Services\PublicCustomerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Sazeh\Core\Audit\AuditLogger;
use Sazeh\Core\Auth\OtpService;
use Sazeh\Core\Exceptions\SazehException;
use Sazeh\Core\Support\Identifier;

class CustomerAuthController extends Controller
{
    public function __construct(
        private readonly PublicCustomerService $customers,
        private readonly AuditLogger $audit,
    ) {
    }

    public function showLogin(Request $request): View|RedirectResponse
    {
        if (!$this->customers->isPublicCustomerEnabled()) {
            abort(404);
        }

        if (Auth::check()) {
            $user = Auth::user();
            if ($user && ($this->customers->canLoginAsPublicCustomer($user) || $this->customers->hasSaaSPanelContext($user))) {
                return redirect()->route('customer.dashboard');
            }
        }

        if ($request->boolean('reset_otp')) {
            $request->session()->forget(['sazeh.otp_mobile', 'otp_mobile', 'otp_sent', 'sazeh_otp_verified_captcha']);
        }

        return view('public-customer::auth.login');
    }

    public function loginPassword(Request $request): RedirectResponse
    {
        abort_unless($this->customers->isPublicCustomerEnabled(), 404);
        abort_unless(config('sazeh.login.password', true), 404);

        $request->validate([
            'identifier' => ['required', 'string', 'max:120'],
            'password' => ['required', 'string', 'max:200'],
        ]);

        $id = Identifier::parse((string) $request->input('identifier'));
        $key = 'sazeh-customer-login:' . $id->value . '|' . $request->ip();
        $max = max(3, (int) config('sazeh.login.max_attempts', 5));

        if (RateLimiter::tooManyAttempts($key, $max)) {
            $min = (int) ceil(RateLimiter::availableIn($key) / 60);
            return back()
                ->withInput($request->only('identifier'))
                ->withErrors(['identifier' => "تعداد تلاش ناموفق زیاد است؛ لطفاً {$min} دقیقه دیگر تلاش کنید."]);
        }

        $userModel = config('sazeh.user_model', 'App\\Models\\User');
        $user = $id->isValid() ? $userModel::where($id->type, $id->value)->first() : null;

        if (!$user || !Hash::check((string) $request->input('password'), (string) $user->password)) {
            RateLimiter::hit($key, (int) config('sazeh.login.lock_minutes', 15) * 60);
            $this->audit->log('customer.login.failed', null, ['identifier' => $id->value]);
            $left = max(0, $max - RateLimiter::attempts($key));

            return back()
                ->withInput($request->only('identifier'))
                ->withErrors(['identifier' => 'شناسه یا رمز عبور نادرست است.' . ($left > 0 ? " ({$left} تلاش باقی‌مانده)" : '')]);
        }

        RateLimiter::clear($key);

        return $this->completeCustomerLogin($request, $user, 'password');
    }

    public function otpRequest(Request $request, OtpService $otp): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        abort_unless($this->customers->isPublicCustomerEnabled(), 404);

        $otpAllowed = (bool) config('sazeh.login.otp', false);
        if (!$otpAllowed && class_exists(SazehAuthBridge::class)) {
            $otpAllowed = (bool) (SazehAuthBridge::resolveContract()['allowOtp'] ?? false);
        }
        abort_unless($otpAllowed, 404);

        $request->validate(['mobile' => ['required', 'string', 'max:30']]);
        $rawMobile = Identifier::toLatinDigits((string) $request->input('mobile'));
        $rawMobile = preg_replace('/[\s\-\(\)]+/', '', $rawMobile) ?? $rawMobile;
        $mobile = Identifier::normalizeMobile($rawMobile);

        if (!$mobile) {
            $errMsg = 'لطفاً شماره موبایل معتبر ۱۱ رقمی با شروع 09 وارد کنید.';
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $errMsg, 'errors' => ['mobile' => [$errMsg]]], 422);
            }

            return redirect()->route('customer.login', ['tab' => 'otp'])
                ->withInput($request->only('mobile'))
                ->withErrors(['mobile' => $errMsg]);
        }

        $userModel = config('sazeh.user_model', 'App\\Models\\User');
        $exists = $userModel::where('mobile', $mobile)->exists();

        if ($err = $otp->request($mobile, $exists)) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $err, 'errors' => ['mobile' => [$err]]], 429);
            }

            return redirect()->route('customer.login', ['tab' => 'otp'])
                ->withInput($request->only('mobile'))
                ->withErrors(['mobile' => $err]);
        }

        $request->session()->put([
            'sazeh.otp_mobile' => $mobile,
            'otp_mobile' => $mobile,
            'otp_sent' => true,
        ]);

        $msg = 'اگر حسابی با این شماره ثبت شده باشد، کد ' . config('sazeh.otp.length', 6) . ' رقمی برایتان ارسال شد.';

        $targetCustomerUser = $exists ? $userModel::where('mobile', $mobile)->first() : null;
        $devCode = null;
        $canExposeDevCode = class_exists(\App\Modules\Auth\Support\PlatformOwnerAuthService::class)
            && method_exists(\App\Modules\Auth\Support\PlatformOwnerAuthService::class, 'shouldExposeLocalDevOtp')
            ? \App\Modules\Auth\Support\PlatformOwnerAuthService::shouldExposeLocalDevOtp($request, $targetCustomerUser)
            : (config('app.debug') || (app()->isLocal() && config('sazeh.sms.driver', 'log') === 'log'));

        if ($canExposeDevCode && method_exists($otp, 'lastIssuedCode')) {
            $issued = $otp->lastIssuedCode();
            if (is_string($issued) && $issued !== '') {
                $devCode = $issued;
                $msg .= " (کد آزمایشی: {$devCode})";
            }
        }

        if ($request->expectsJson()) {
            $payload = ['ok' => true, 'mobile' => $mobile, 'cooldown' => 60, 'message' => $msg];
            if ($devCode !== null) {
                $payload['dev_code'] = $devCode;
            }

            return response()->json($payload)->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        }

        $redirect = redirect()->route('customer.login', ['tab' => 'otp'])->with('status', $msg);
        if ($devCode !== null) {
            $redirect->with('otp_dev_code', $devCode);
        }

        return $redirect;
    }

    public function otpVerify(Request $request, OtpService $otp): RedirectResponse
    {
        abort_unless($this->customers->isPublicCustomerEnabled(), 404);
        $request->validate(['code' => ['required', 'string', 'max:12']]);

        $sessionMobile = $request->session()->get('sazeh.otp_mobile') ?: $request->session()->get('otp_mobile');
        $rawInputMobile = Identifier::toLatinDigits((string) $request->input('mobile', ''));
        $rawInputMobile = preg_replace('/[\s\-\(\)]+/', '', $rawInputMobile) ?? $rawInputMobile;
        $inputMobile = $rawInputMobile !== '' ? Identifier::normalizeMobile($rawInputMobile) : null;
        $mobile = $inputMobile ?: $sessionMobile;

        if (!$mobile) {
            return redirect()->route('customer.login', ['tab' => 'otp'])
                ->withErrors(['mobile' => 'لطفاً ابتدا شماره موبایل خود را وارد کرده و کد پیامکی دریافت کنید.']);
        }

        $code = preg_replace('/\D/', '', Identifier::toLatinDigits((string) $request->input('code')));
        $userModel = config('sazeh.user_model', 'App\\Models\\User');
        $user = $userModel::where('mobile', $mobile)->first();

        if (!$user || !$otp->verify($mobile, $code)) {
            $this->audit->log('customer.otp.failed', null, ['mobile' => $mobile]);

            return redirect()->route('customer.login', ['tab' => 'otp'])
                ->withInput($request->only('mobile'))
                ->withErrors(['code' => 'کد تایید نامعتبر یا منقضی است.']);
        }

        $request->session()->forget(['sazeh.otp_mobile', 'otp_mobile', 'otp_sent']);

        if (class_exists(\App\Modules\Auth\Support\PlatformOwnerAuthService::class)
            && (! method_exists(\App\Modules\Auth\Support\PlatformOwnerAuthService::class, 'shouldEnforceSeparateLogin')
                || \App\Modules\Auth\Support\PlatformOwnerAuthService::shouldEnforceSeparateLogin())
            && \App\Modules\Auth\Support\PlatformOwnerAuthService::hasPlatformPanelAccess($user)) {
            $this->audit->log('customer.login.blocked_platform_otp', $user, [], $user->getKey());

            return redirect()->route('customer.login', ['tab' => 'otp'])
                ->withInput($request->only('mobile'))
                ->withErrors(['code' => 'کد تایید نامعتبر یا منقضی است.']);
        }

        return $this->completeCustomerLogin($request, $user, 'otp');
    }

    public function showRegister(Request $request): View|RedirectResponse
    {
        if (!$this->customers->isPublicCustomerEnabled() || config('sazeh.registration.mode') !== 'public') {
            abort(404, 'ثبت‌نام مشتری عمومی در حال حاضر فعال نیست.');
        }

        if (Auth::check()) {
            return redirect()->route('customer.dashboard');
        }

        $refQuery = strtoupper(trim((string) $request->query('ref', '')));
        if ($refQuery !== '' && $request->hasSession()) {
            $request->session()->put('sazeh_referral_code', $refQuery);
        }

        return view('public-customer::auth.register', [
            'referralCodePrefill' => $refQuery !== '' ? $refQuery : (string) $request->session()->get('sazeh_referral_code', ''),
        ]);
    }

    public function storeRegister(Request $request): RedirectResponse
    {
        if (!$this->customers->isPublicCustomerEnabled() || config('sazeh.registration.mode') !== 'public') {
            abort(404, 'ثبت‌نام مشتری عمومی در حال حاضر فعال نیست.');
        }

        $passwordMin = max(
            4,
            min(64, (int) config('sazeh.security.password_min', config('sazeh.password_min', 8)))
        );

        $rawMobile = Identifier::toLatinDigits((string) $request->input('mobile', ''));
        $mobile = RegistrationVerificationController::normalizeMobile($rawMobile);

        $rules = [
            'full_name' => ['required', 'string', 'min:2', 'max:140'],
            'mobile' => ['required', 'string', 'max:25'],
            'verification_code' => ['required', 'string', 'max:10'],
            'email' => ['nullable', 'email', 'max:190'],
            'password' => ['nullable', 'string', 'min:' . $passwordMin, 'confirmed'],
            'referral_code' => ['nullable', 'string', 'max:32'],
        ];

        $messages = [
            'full_name.required' => 'لطفاً نام و نام خانوادگی خود را وارد کنید.',
            'mobile.required' => 'وارد کردن شماره موبایل الزامی است.',
            'verification_code.required' => 'کد تایید پیامکی ۶ رقمی را وارد کنید.',
            'password.min' => "رمز عبور باید حداقل {$passwordMin} کاراکتر باشد.",
            'password.confirmed' => 'تکرار رمز عبور با رمز عبور یکسان نیست.',
        ];

        $validated = $request->validate($rules, $messages);

        if ($mobile === '') {
            return back()
                ->withInput($request->except(['password', 'password_confirmation', 'captcha_code']))
                ->withErrors(['mobile' => 'شماره موبایل معتبر ۱۱ رقمی با شروع 09 وارد کنید.']);
        }

        $otpCheck = RegistrationVerificationController::verifyCode($mobile, (string) $validated['verification_code'], false);
        if (!($otpCheck['ok'] ?? false)) {
            return back()
                ->withInput($request->except(['password', 'password_confirmation', 'captcha_code']))
                ->withErrors(['verification_code' => (string) ($otpCheck['error'] ?? 'کد تایید پیامکی نامعتبر است.')]);
        }

        $referralCode = strtoupper(trim((string) (
            ($validated['referral_code'] ?? '')
            ?: ($request->hasSession() ? $request->session()->get('sazeh_referral_code', '') : '')
        )));

        if ($referralCode !== '') {
            $walletSvc = $this->customers->walletService();
            if ($walletSvc && $walletSvc->findReferrerByCode($referralCode) === null) {
                return back()
                    ->withInput($request->except(['password', 'password_confirmation', 'captcha_code']))
                    ->withErrors(['referral_code' => 'کد معرف واردشده معتبر نیست یا در سیستم وجود ندارد.']);
            }
        }

        $password = (string) ($validated['password'] ?? '');
        if ($password === '') {
            $password = Str::random(20) . 'Aa1!';
        }

        $fullName = trim((string) $validated['full_name']);
        $parts = preg_split('/\s+/', $fullName, 2) ?: [];
        $email = trim((string) ($validated['email'] ?? ''));

        try {
            $user = $this->customers->registerCustomer([
                'name' => $fullName,
                'first_name' => $parts[0] ?? $fullName,
                'last_name' => $parts[1] ?? '',
                'mobile' => $mobile,
                'email' => $email !== '' ? $email : null,
                'password' => $password,
            ], $referralCode, true);
        } catch (SazehException $e) {
            return back()
                ->withInput($request->except(['password', 'password_confirmation', 'captcha_code']))
                ->withErrors(['form' => $e->getMessage()]);
        }

        RegistrationVerificationController::forgetCode($mobile);
        if ($request->hasSession()) {
            $request->session()->forget('sazeh_referral_code');
        }

        return $this->completeCustomerLogin($request, $user, 'register');
    }

    public function logout(Request $request): RedirectResponse
    {
        $this->audit->log('customer.logout', Auth::user());
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('customer.login')->with('status', 'با موفقیت از حساب کاربری خارج شدید.');
    }

    private function completeCustomerLogin(Request $request, $user, string $method): RedirectResponse
    {
        if (method_exists($user, 'isActiveIdentity') && !$user->isActiveIdentity()) {
            $this->audit->log('customer.login.blocked', $user, [], $user->getKey());

            return redirect()->route('customer.login')
                ->withErrors(['identifier' => 'این حساب کاربری غیرفعال شده است.']);
        }

        if (!$this->customers->canLoginAsPublicCustomer($user) && !$this->customers->hasSaaSPanelContext($user)) {
            return redirect()->route('customer.login')
                ->withErrors(['identifier' => 'دسترسی مشتری عمومی برای این حساب فعال نیست.']);
        }
        if (class_exists(\App\Modules\Auth\Support\PlatformOwnerAuthService::class)
            && (! method_exists(\App\Modules\Auth\Support\PlatformOwnerAuthService::class, 'shouldEnforceSeparateLogin')
                || \App\Modules\Auth\Support\PlatformOwnerAuthService::shouldEnforceSeparateLogin())
            && \App\Modules\Auth\Support\PlatformOwnerAuthService::hasPlatformPanelAccess($user)) {
            $this->audit->log('customer.login.blocked_platform', $user, [], $user->getKey());

            return redirect()->route('customer.login')
                ->withErrors(['identifier' => 'شناسه یا رمز عبور نادرست است.']);
        }

        $intended = $request->session()->pull('url.intended');
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->save();

        $this->customers->ensureCustomerAccount((int) $user->getAuthIdentifier(), $method === 'otp' || $method === 'register');
        $this->audit->log('customer.login.success', $user, ['method' => $method], $user->getKey());

        if (is_string($intended) && $intended !== '') {
            $path = (string) parse_url($intended, PHP_URL_PATH);
            $adminPrefix = '/' . trim((string) config('sazeh.panels.platform.prefix', 'admin'), '/');
            $wsPrefix = '/' . trim((string) config('sazeh.panels.workspace.prefix', 'panel'), '/');
            if (!str_starts_with($path, $adminPrefix) && !str_starts_with($path, $wsPrefix)) {
                return redirect()->to($intended);
            }
        }

        return redirect()->route('customer.dashboard');
    }
}
