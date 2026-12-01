<?php

namespace App\Modules\Auth\Http\Controllers;

use App\Modules\Auth\Support\SazehAuthBridge;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PasswordRecoveryController extends Controller
{
    private function normalizeMobile(string $input): string
    {
        $persian = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹','٠','١','٢','٣','٤','٥','٦','٧','٨','٩'];
        $latin   = ['0','1','2','3','4','5','6','7','8','9','0','1','2','3','4','5','6','7','8','9'];
        $clean = preg_replace('/[^0-9+]/', '', str_replace($persian, $latin, trim($input))) ?? '';

        if (str_starts_with($clean, '+98')) {
            $clean = '0' . substr($clean, 3);
        } elseif (str_starts_with($clean, '98') && strlen($clean) === 12) {
            $clean = '0' . substr($clean, 2);
        } elseif (str_starts_with($clean, '9') && strlen($clean) === 10) {
            $clean = '0' . $clean;
        }
        return $clean;
    }

    private function findUserByMobile(string $normalizedMobile): ?object
    {
        if (!Schema::hasTable('users')) {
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
        if (!Schema::hasTable('users') || !Schema::hasColumn('users', 'email')) {
            return null;
        }
        return DB::table('users')->whereRaw('LOWER(email) = ?', [strtolower(trim($email))])->first();
    }

    private function minPasswordLength(): int
    {
        $contract = SazehAuthBridge::resolveContract();
        return max(4, min(64, (int) ($contract['passwordMin'] ?? 10)));
    }

    public function showForgotForm(Request $request)
    {
        $channel = $request->query('channel') === 'email' ? 'email' : 'mobile';
        $contract = SazehAuthBridge::resolveContract();

        return view('sazeh-auth::auth.forgot-password', [
            'channel' => $channel,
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
        $raw = (string) $request->input('mobile', '');
        $mobile = $this->normalizeMobile($raw);

        if (!preg_match('/^09\d{9}$/', $mobile)) {
            return back()
                ->withInput()
                ->withErrors(['mobile' => 'شماره موبایل معتبر وارد کنید (مثال: 09123456789).'])
                ->with('recovery_channel', 'mobile');
        }

        $user = $this->findUserByMobile($mobile);
        if (!$user) {
            return back()
                ->withInput()
                ->withErrors(['mobile' => 'حساب کاربری با این شماره موبایل یافت نشد.'])
                ->with('recovery_channel', 'mobile');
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

        Log::info('Sazeh Password Recovery SMS OTP', ['mobile' => $mobile, 'code' => $code]);

        $flash = 'کد تایید ۶ رقمی به شماره ' . $mobile . ' ارسال شد (اعتبار ۵ دقیقه).';
        $payload = [
            'status' => $flash,
            'recovery_step' => 'verify',
            'recovery_channel' => 'mobile',
            'recovery_target' => $mobile,
        ];
        if (config('app.debug')) {
            $payload['dev_recovery_code'] = $code;
        }

        return redirect()->route('auth.password.request', ['channel' => 'mobile'])->with($payload);
    }

    public function resetByMobile(Request $request)
    {
        $minLen = $this->minPasswordLength();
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

        if (!$user || !Schema::hasTable('core_password_reset_otps')) {
            return back()->withErrors(['code' => 'اطلاعات بازیابی نامعتبر است. لطفاً مجدداً کد بگیرید.'])
                ->with(['recovery_step' => 'verify', 'recovery_channel' => 'mobile', 'recovery_target' => $mobile]);
        }

        $otpRow = DB::table('core_password_reset_otps')
            ->where('channel', 'mobile')
            ->where('identifier', $mobile)
            ->orderByDesc('id')
            ->first();

        if (!$otpRow || Carbon::parse($otpRow->expires_at)->isPast()) {
            return back()->withErrors(['code' => 'کد تایید منقضی شده است. لطفاً کد جدید دریافت کنید.'])
                ->with(['recovery_step' => 'verify', 'recovery_channel' => 'mobile', 'recovery_target' => $mobile]);
        }

        if ((int) $otpRow->attempts >= 5) {
            return back()->withErrors(['code' => 'تعداد تلاش بیش از حد مجاز بوده است. کد جدید درخواست دهید.'])
                ->with(['recovery_step' => 'request', 'recovery_channel' => 'mobile']);
        }

        if (!Hash::check(trim($data['code']), $otpRow->code_hash)) {
            DB::table('core_password_reset_otps')->where('id', $otpRow->id)->increment('attempts');
            return back()->withErrors(['code' => 'کد تایید واردشده صحیح نیست.'])
                ->with(['recovery_step' => 'verify', 'recovery_channel' => 'mobile', 'recovery_target' => $mobile]);
        }

        DB::table('users')->where('id', $user->id)->update([
            'password' => Hash::make($data['password']),
            'updated_at' => now(),
        ]);

        DB::table('core_password_reset_otps')->where('id', $otpRow->id)->delete();

        return redirect('/login')->with('status', 'رمز عبور شما با موفقیت از طریق موبایل تغییر یافت. اکنون با رمز جدید وارد شوید.');
    }

    public function sendEmailLink(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'آدرس ایمیل الزامی است.',
            'email.email' => 'فرمت آدرس ایمیل معتبر نیست.',
        ]);

        $email = strtolower(trim($data['email']));
        $user = $this->findUserByEmail($email);

        if (!$user) {
            return back()
                ->withInput()
                ->withErrors(['email' => 'حساب کاربری با این ایمیل ثبت نشده است.'])
                ->with('recovery_channel', 'email');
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
        ];
        if (config('app.debug')) {
            $payload['dev_recovery_code'] = $code;
            $payload['dev_recovery_link'] = $resetUrl;
        }

        return redirect()->route('auth.password.request', ['channel' => 'email'])->with($payload);
    }

    public function resetByEmailCode(Request $request)
    {
        $minLen = $this->minPasswordLength();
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

        if (!$user || !Schema::hasTable('core_password_reset_otps')) {
            return back()->withErrors(['code' => 'درخواست بازیابی نامعتبر است.'])
                ->with(['recovery_step' => 'verify', 'recovery_channel' => 'email', 'recovery_target' => $email]);
        }

        $otpRow = DB::table('core_password_reset_otps')
            ->where('channel', 'email')
            ->where('identifier', $email)
            ->orderByDesc('id')
            ->first();

        if (!$otpRow || Carbon::parse($otpRow->expires_at)->isPast()) {
            return back()->withErrors(['code' => 'کد بازیابی ایمیل منقضی شده است. لطفاً درخواست جدید ثبت کنید.'])
                ->with(['recovery_step' => 'verify', 'recovery_channel' => 'email', 'recovery_target' => $email]);
        }

        if (!Hash::check(trim($data['code']), $otpRow->code_hash)) {
            DB::table('core_password_reset_otps')->where('id', $otpRow->id)->increment('attempts');
            return back()->withErrors(['code' => 'کد تایید ایمیلی صحیح نیست.'])
                ->with(['recovery_step' => 'verify', 'recovery_channel' => 'email', 'recovery_target' => $email]);
        }

        DB::table('users')->where('id', $user->id)->update([
            'password' => Hash::make($data['password']),
            'updated_at' => now(),
        ]);

        DB::table('core_password_reset_otps')->where('id', $otpRow->id)->delete();
        if (Schema::hasTable('password_reset_tokens')) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();
        }

        return redirect('/login')->with('status', 'رمز عبور شما با موفقیت از طریق ایمیل بازنشانی شد. اکنون وارد شوید.');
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

        if (!$user || !$tokenRow || !Hash::check($data['token'], $tokenRow->token)) {
            return back()->withErrors(['email' => 'لینک بازیابی رمز عبور نامعتبر یا منقضی شده است.']);
        }

        if ($tokenRow->created_at && Carbon::parse($tokenRow->created_at)->addMinutes(60)->isPast()) {
            return back()->withErrors(['email' => 'اعتبار لینک بازیابی به پایان رسیده است.']);
        }

        DB::table('users')->where('id', $user->id)->update([
            'password' => Hash::make($data['password']),
            'updated_at' => now(),
        ]);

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
