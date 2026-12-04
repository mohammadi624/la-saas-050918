<?php

namespace App\Modules\Auth\Http\Controllers;

use App\Modules\Auth\Support\PlatformOwnerAuthService;
use App\Modules\Auth\Support\SazehAuthBridge;
use App\Modules\Notifications\Services\SmsManager;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Sazeh\Core\Sms\SmsGateway;

class PasswordRecoveryController extends Controller
{
    private function normalizeDigits(string $input): string
    {
        $persian = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹','٠','١','٢','٣','٤','٥','٦','٧','٨','٩'];
        $latin   = ['0','1','2','3','4','5','6','7','8','9','0','1','2','3','4','5','6','7','8','9'];

        return str_replace($persian, $latin, $input);
    }

    private function normalizeMobile(string $input): string
    {
        $clean = preg_replace('/[^0-9+]/', '', $this->normalizeDigits(trim($input))) ?? '';

        if (str_starts_with($clean, '+98')) {
            $clean = '0' . substr($clean, 3);
        } elseif (str_starts_with($clean, '98') && strlen($clean) === 12) {
            $clean = '0' . substr($clean, 2);
        } elseif (str_starts_with($clean, '9') && strlen($clean) === 10) {
            $clean = '0' . $clean;
        }

        return $clean;
    }

    private function ensureRecoveryTable(): void
    {
        try {
            if (! Schema::hasTable('core_password_reset_otps')) {
                Schema::create('core_password_reset_otps', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('user_id')->index();
                    $table->string('channel', 20)->index();
                    $table->string('identifier', 190)->index();
                    $table->string('code_hash');
                    $table->string('token_hash')->nullable();
                    $table->unsignedInteger('attempts')->default(0);
                    $table->timestamp('expires_at');
                    $table->timestamps();
                });
            }
        } catch (\Throwable) {
        }
    }

    private function findUserByMobile(string $normalizedMobile): ?object
    {
        if (! Schema::hasTable('users')) {
            return null;
        }
        $variants = array_unique([
            $normalizedMobile,
            ltrim($normalizedMobile, '0'),
            '+98' . ltrim($normalizedMobile, '0'),
            '98' . ltrim($normalizedMobile, '0'),
        ]);

        return DB::table('users')
            ->where(function ($q) use ($variants) {
                $first = true;
                foreach (['mobile', 'phone', 'username', 'cellphone'] as $col) {
                    if (Schema::hasColumn('users', $col)) {
                        if ($first) {
                            $q->whereIn($col, $variants);
                            $first = false;
                        } else {
                            $q->orWhereIn($col, $variants);
                        }
                    }
                }
            })
            ->first();
    }

    private function findUserByEmail(string $email): ?object
    {
        if (! Schema::hasTable('users') || ! Schema::hasColumn('users', 'email')) {
            return null;
        }

        return DB::table('users')->whereRaw('LOWER(email) = ?', [strtolower(trim($email))])->first();
    }

    private function isBlockedPlatformUser(?object $userRow): bool
    {
        if (! $userRow || ! isset($userRow->id)) {
            return false;
        }

        if (! class_exists(PlatformOwnerAuthService::class)) {
            return false;
        }

        if (method_exists(PlatformOwnerAuthService::class, 'shouldEnforceSeparateLogin')
            && ! PlatformOwnerAuthService::shouldEnforceSeparateLogin()) {
            return false;
        }

        $userModel = config('sazeh.user_model', 'App\Models\User');
        if (! class_exists($userModel)) {
            return false;
        }

        try {
            $eloquent = $userModel::find((int) $userRow->id);

            return $eloquent ? PlatformOwnerAuthService::hasPlatformPanelAccess($eloquent) : false;
        } catch (\Throwable) {
            return false;
        }
    }

    private function shouldExposeLocalDevCode(string $channel = 'mobile'): bool
    {
        if (app()->isProduction() || app()->runningUnitTests()) {
            return false;
        }

        if ($channel === 'email') {
            $mailer = strtolower((string) config('mail.default', 'log'));

            return app()->isLocal() && (in_array($mailer, ['log', 'array'], true) || (bool) config('app.debug'));
        }

        if (! app()->isLocal() && ! config('app.debug')) {
            return false;
        }

        if (config('app.debug') || config('sazeh.sms.driver', 'log') === 'log') {
            return true;
        }

        if (interface_exists(SmsGateway::class) && app()->bound(SmsGateway::class)) {
            $gw = app(SmsGateway::class);
            if ($gw instanceof SmsManager && $gw->isLogFallbackActive()) {
                return true;
            }
        }

        return false;
    }

    private function resolveLoginRedirectUrl(Request $request): string
    {
        $from = (string) ($request->input('from') ?: session('recovery_from', ''));
        if ($from === 'customer' && \Illuminate\Support\Facades\Route::has('customer.login')) {
            return route('customer.login');
        }

        return url('/login');
    }

    private function minPasswordLength(): int
    {
        $contract = SazehAuthBridge::resolveContract();

        return max(4, min(64, (int) ($contract['passwordMin'] ?? 8)));
    }

    public function showForgotForm(Request $request)
    {
        $channel = $request->query('channel') === 'email' ? 'email' : 'mobile';
        $from = (string) ($request->query('from') ?: session('recovery_from', ''));
        if ($from !== '') {
            session(['recovery_from' => $from]);
        }

        $contract = SazehAuthBridge::resolveContract();

        return view('sazeh-auth::auth.forgot-password', [
            'channel' => $channel,
            'from' => $from,
            'backLoginUrl' => $from === 'customer' && \Illuminate\Support\Facades\Route::has('customer.login')
                ? route('customer.login')
                : url('/login'),
            'siteName' => $contract['siteName'],
            'logoUrl' => $contract['logoUrl'],
            'showLeftPanel' => $contract['showLeftPanel'],
            'leftImageUrl' => $contract['leftImageUrl'],
            'colorTheme' => $contract['colorTheme'],
            'passwordMin' => $contract['passwordMin'],
            'captchaEnabled' => $contract['captchaEnabled'],
            'captchaRefreshUrl' => $contract['captchaRefreshUrl'],
            'step' => session('recovery_step', 'request'),
            'target' => session('recovery_target', ''),
            'activeChannel' => session('recovery_channel', $channel),
        ]);
    }

    public function sendMobileCode(Request $request)
    {
        $this->ensureRecoveryTable();

        $raw = (string) $request->input('mobile', '');
        $mobile = $this->normalizeMobile($raw);
        $from = (string) $request->input('from', session('recovery_from', ''));

        if (! preg_match('/^09\d{9}$/', $mobile)) {
            return back()
                ->withInput()
                ->withErrors(['mobile' => 'شماره موبایل معتبر وارد کنید (مثال: 09123456789).'])
                ->with(['recovery_channel' => 'mobile', 'recovery_from' => $from]);
        }

        $rateKey = 'sazeh-public-recovery:mobile:' . $mobile . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            return back()
                ->withInput()
                ->withErrors(['mobile' => 'تعداد درخواست بیش از حد مجاز است؛ چند دقیقه دیگر تلاش کنید.'])
                ->with(['recovery_channel' => 'mobile', 'recovery_from' => $from]);
        }
        RateLimiter::hit($rateKey, 600);

        $user = $this->findUserByMobile($mobile);
        if (! $user || $this->isBlockedPlatformUser($user)) {
            return back()
                ->withInput()
                ->withErrors(['mobile' => 'حساب کاربری معتبری با این شماره موبایل برای بازیابی یافت نشد.'])
                ->with(['recovery_channel' => 'mobile', 'recovery_from' => $from]);
        }

        $code = (string) random_int(100000, 999999);
        $now = now();

        if (Schema::hasTable('core_password_reset_otps')) {
            DB::table('core_password_reset_otps')
                ->where('channel', 'mobile')
                ->where('identifier', $mobile)
                ->delete();

            DB::table('core_password_reset_otps')->insert([
                'user_id' => $user->id,
                'channel' => 'mobile',
                'identifier' => $mobile,
                'code_hash' => Hash::make($code),
                'token_hash' => null,
                'attempts' => 0,
                'expires_at' => $now->copy()->addMinutes(5),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        try {
            if (interface_exists(SmsGateway::class) && app()->bound(SmsGateway::class)) {
                app(SmsGateway::class)->send($mobile, "کد بازیابی رمز عبور شما: {$code}\nاین کد ۵ دقیقه اعتبار دارد.");
            }
        } catch (\Throwable $e) {
            Log::warning('Password recovery SMS send fallback: ' . $e->getMessage());
        }

        Log::info('Sazeh Password Recovery SMS OTP', ['mobile' => $mobile, 'code' => $code]);

        $flash = 'کد تایید ۶ رقمی به شماره ' . $mobile . ' ارسال شد (اعتبار ۵ دقیقه).';
        $payload = [
            'status' => $flash,
            'recovery_step' => 'verify',
            'recovery_channel' => 'mobile',
            'recovery_target' => $mobile,
            'recovery_from' => $from,
        ];
        if ($this->shouldExposeLocalDevCode('mobile')) {
            $payload['dev_recovery_code'] = $code;
        }

        return redirect()->route('auth.password.request', array_filter([
            'channel' => 'mobile',
            'from' => $from ?: null,
        ]))->with($payload);
    }

    public function resetByMobile(Request $request)
    {
        $this->ensureRecoveryTable();
        $minLen = $this->minPasswordLength();
        $from = (string) $request->input('from', session('recovery_from', ''));

        $cleanCode = preg_replace('/\D/', '', $this->normalizeDigits((string) $request->input('code', ''))) ?? '';
        $request->merge(['code' => $cleanCode]);

        $data = $request->validate([
            'mobile' => ['required', 'string'],
            'code' => ['required', 'string', 'size:6'],
            'password' => ['required', 'string', 'min:' . $minLen, 'confirmed'],
        ], [
            'code.size' => 'کد تایید باید دقیقاً ۶ رقم باشد.',
            'password.min' => "رمز عبور جدید باید حداقل {$minLen} کاراکتر باشد.",
            'password.confirmed' => 'رمز عبور جدید و تکرار آن یکسان نیستند.',
        ]);

        $mobile = $this->normalizeMobile($data['mobile']);
        $user = $this->findUserByMobile($mobile);

        if (! $user || $this->isBlockedPlatformUser($user) || ! Schema::hasTable('core_password_reset_otps')) {
            return back()->withErrors(['code' => 'اطلاعات بازیابی نامعتبر است. لطفاً مجدداً کد بگیرید.'])
                ->with(['recovery_step' => 'verify', 'recovery_channel' => 'mobile', 'recovery_target' => $mobile, 'recovery_from' => $from]);
        }

        $otpRow = DB::table('core_password_reset_otps')
            ->where('channel', 'mobile')
            ->where('identifier', $mobile)
            ->orderByDesc('id')
            ->first();

        if (! $otpRow || Carbon::parse($otpRow->expires_at)->isPast()) {
            return back()->withErrors(['code' => 'کد تایید منقضی شده است. لطفاً کد جدید دریافت کنید.'])
                ->with(['recovery_step' => 'verify', 'recovery_channel' => 'mobile', 'recovery_target' => $mobile, 'recovery_from' => $from]);
        }

        if ((int) $otpRow->attempts >= 5) {
            return back()->withErrors(['code' => 'تعداد تلاش بیش از حد مجاز بوده است. کد جدید درخواست دهید.'])
                ->with(['recovery_step' => 'request', 'recovery_channel' => 'mobile', 'recovery_from' => $from]);
        }

        if (! Hash::check(trim($data['code']), $otpRow->code_hash)) {
            DB::table('core_password_reset_otps')->where('id', $otpRow->id)->increment('attempts');

            return back()->withErrors(['code' => 'کد تایید واردشده صحیح نیست.'])
                ->with(['recovery_step' => 'verify', 'recovery_channel' => 'mobile', 'recovery_target' => $mobile, 'recovery_from' => $from]);
        }

        $updates = [
            'password' => Hash::make($data['password']),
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
        DB::table('users')->where('id', $user->id)->update($updates);

        DB::table('core_password_reset_otps')->where('id', $otpRow->id)->delete();

        $redirectTo = $this->resolveLoginRedirectUrl($request);
        $request->session()->forget('recovery_from');

        return redirect($redirectTo)->with('status', 'رمز عبور شما با موفقیت از طریق موبایل تغییر یافت. اکنون با رمز جدید وارد شوید.');
    }

    public function sendEmailLink(Request $request)
    {
        $this->ensureRecoveryTable();
        $from = (string) $request->input('from', session('recovery_from', ''));

        $data = $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'آدرس ایمیل الزامی است.',
            'email.email' => 'فرمت آدرس ایمیل معتبر نیست.',
        ]);

        $email = strtolower(trim($data['email']));

        $rateKey = 'sazeh-public-recovery:email:' . $email . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            return back()
                ->withInput()
                ->withErrors(['email' => 'تعداد درخواست بیش از حد مجاز است؛ چند دقیقه دیگر تلاش کنید.'])
                ->with(['recovery_channel' => 'email', 'recovery_from' => $from]);
        }
        RateLimiter::hit($rateKey, 600);

        $user = $this->findUserByEmail($email);

        if (! $user || $this->isBlockedPlatformUser($user)) {
            return back()
                ->withInput()
                ->withErrors(['email' => 'حساب کاربری معتبری با این ایمیل برای بازیابی یافت نشد.'])
                ->with(['recovery_channel' => 'email', 'recovery_from' => $from]);
        }

        $plainToken = Str::random(64);
        $code = (string) random_int(100000, 999999);
        $now = now();

        if (Schema::hasTable('password_reset_tokens')) {
            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $email],
                ['token' => Hash::make($plainToken), 'created_at' => $now]
            );
        }

        if (Schema::hasTable('core_password_reset_otps')) {
            DB::table('core_password_reset_otps')
                ->where('channel', 'email')
                ->where('identifier', $email)
                ->delete();

            DB::table('core_password_reset_otps')->insert([
                'user_id' => $user->id,
                'channel' => 'email',
                'identifier' => $email,
                'code_hash' => Hash::make($code),
                'token_hash' => Hash::make($plainToken),
                'attempts' => 0,
                'expires_at' => $now->copy()->addMinutes(15),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $resetUrl = route('auth.password.reset', ['token' => $plainToken]) . '?email=' . urlencode($email);
        $siteName = (string) config('app.name', 'پلتفرم سازه');

        try {
            Mail::raw(
                "درخواست بازیابی رمز عبور در {$siteName}\n\nکد تایید ۶ رقمی شما: {$code}\n\nیا از طریق لینک زیر رمز عبور جدید تنظیم کنید:\n{$resetUrl}",
                function ($message) use ($email, $siteName) {
                    $message->to($email)->subject("بازیابی رمز عبور — {$siteName}");
                }
            );
        } catch (\Throwable $e) {
            Log::warning('Password recovery mail fallback logged', ['email' => $email, 'error' => $e->getMessage()]);
        }

        $payload = [
            'status' => 'لینک بازیابی و کد ۶ رقمی به ایمیل ' . $email . ' ارسال شد.',
            'recovery_step' => 'verify',
            'recovery_channel' => 'email',
            'recovery_target' => $email,
            'recovery_from' => $from,
        ];
        if ($this->shouldExposeLocalDevCode('email')) {
            $payload['dev_recovery_code'] = $code;
            $payload['dev_recovery_link'] = $resetUrl;
        }

        return redirect()->route('auth.password.request', array_filter([
            'channel' => 'email',
            'from' => $from ?: null,
        ]))->with($payload);
    }

    public function resetByEmailCode(Request $request)
    {
        $this->ensureRecoveryTable();
        $minLen = $this->minPasswordLength();
        $from = (string) $request->input('from', session('recovery_from', ''));

        $cleanCode = preg_replace('/\D/', '', $this->normalizeDigits((string) $request->input('code', ''))) ?? '';
        $request->merge(['code' => $cleanCode]);

        $data = $request->validate([
            'email' => ['required', 'email'],
            'code' => ['required', 'string', 'size:6'],
            'password' => ['required', 'string', 'min:' . $minLen, 'confirmed'],
        ], [
            'code.size' => 'کد تایید ایمیلی باید ۶ رقم باشد.',
            'password.min' => "رمز عبور جدید باید حداقل {$minLen} کاراکتر باشد.",
            'password.confirmed' => 'رمز عبور جدید و تکرار آن یکسان نیستند.',
        ]);

        $email = strtolower(trim($data['email']));
        $user = $this->findUserByEmail($email);

        if (! $user || $this->isBlockedPlatformUser($user) || ! Schema::hasTable('core_password_reset_otps')) {
            return back()->withErrors(['code' => 'درخواست بازیابی نامعتبر است.'])
                ->with(['recovery_step' => 'verify', 'recovery_channel' => 'email', 'recovery_target' => $email, 'recovery_from' => $from]);
        }

        $otpRow = DB::table('core_password_reset_otps')
            ->where('channel', 'email')
            ->where('identifier', $email)
            ->orderByDesc('id')
            ->first();

        if (! $otpRow || Carbon::parse($otpRow->expires_at)->isPast()) {
            return back()->withErrors(['code' => 'کد بازیابی ایمیل منقضی شده است. لطفاً درخواست جدید ثبت کنید.'])
                ->with(['recovery_step' => 'verify', 'recovery_channel' => 'email', 'recovery_target' => $email, 'recovery_from' => $from]);
        }

        if ((int) $otpRow->attempts >= 5) {
            return back()->withErrors(['code' => 'تعداد تلاش بیش از حد مجاز بوده است. کد جدید درخواست دهید.'])
                ->with(['recovery_step' => 'request', 'recovery_channel' => 'email', 'recovery_from' => $from]);
        }

        if (! Hash::check(trim($data['code']), $otpRow->code_hash)) {
            DB::table('core_password_reset_otps')->where('id', $otpRow->id)->increment('attempts');

            return back()->withErrors(['code' => 'کد تایید ایمیلی صحیح نیست.'])
                ->with(['recovery_step' => 'verify', 'recovery_channel' => 'email', 'recovery_target' => $email, 'recovery_from' => $from]);
        }

        $updates = [
            'password' => Hash::make($data['password']),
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
        DB::table('users')->where('id', $user->id)->update($updates);

        DB::table('core_password_reset_otps')->where('id', $otpRow->id)->delete();
        if (Schema::hasTable('password_reset_tokens')) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();
        }

        $redirectTo = $this->resolveLoginRedirectUrl($request);
        $request->session()->forget('recovery_from');

        return redirect($redirectTo)->with('status', 'رمز عبور شما با موفقیت از طریق ایمیل بازنشانی شد. اکنون وارد شوید.');
    }

    public function showResetForm(Request $request, string $token)
    {
        $contract = SazehAuthBridge::resolveContract();

        return view('sazeh-auth::auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
            'siteName' => $contract['siteName'],
            'logoUrl' => $contract['logoUrl'],
            'colorTheme' => $contract['colorTheme'],
            'passwordMin' => $contract['passwordMin'],
        ]);
    }

    public function submitResetForm(Request $request)
    {
        $minLen = $this->minPasswordLength();
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:' . $minLen, 'confirmed'],
        ], [
            'password.min' => "رمز عبور جدید باید حداقل {$minLen} کاراکتر باشد.",
            'password.confirmed' => 'رمز عبور جدید و تکرار آن یکسان نیستند.',
        ]);

        $email = strtolower(trim($data['email']));
        $user = $this->findUserByEmail($email);
        $tokenRow = Schema::hasTable('password_reset_tokens')
            ? DB::table('password_reset_tokens')->where('email', $email)->first()
            : null;

        if (! $user || $this->isBlockedPlatformUser($user) || ! $tokenRow || ! Hash::check($data['token'], $tokenRow->token)) {
            return back()->withErrors(['email' => 'لینک بازیابی رمز عبور نامعتبر یا منقضی شده است.']);
        }

        if ($tokenRow->created_at && Carbon::parse($tokenRow->created_at)->addMinutes(60)->isPast()) {
            return back()->withErrors(['email' => 'اعتبار لینک بازیابی به پایان رسیده است.']);
        }

        $updates = [
            'password' => Hash::make($data['password']),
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
        DB::table('users')->where('id', $user->id)->update($updates);

        DB::table('password_reset_tokens')->where('email', $email)->delete();
        if (Schema::hasTable('core_password_reset_otps')) {
            DB::table('core_password_reset_otps')->where('identifier', $email)->delete();
        }

        return redirect('/login')->with('status', 'رمز عبور جدید شما با موفقیت ثبت شد. اکنون می‌توانید وارد شوید.');
    }

    public function showTerms()
    {
        $contract = SazehAuthBridge::resolveContract();

        return view('sazeh-auth::auth.terms', [
            'siteName' => $contract['siteName'],
            'logoUrl' => $contract['logoUrl'],
            'termsTitle' => $contract['termsTitle'],
            'termsText' => $contract['termsText'],
            'colorTheme' => $contract['colorTheme'],
        ]);
    }
}
