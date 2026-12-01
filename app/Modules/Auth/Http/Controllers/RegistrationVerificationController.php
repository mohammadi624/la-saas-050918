<?php

namespace App\Modules\Auth\Http\Controllers;

use App\Modules\Auth\Support\SazehAuthBridge;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class RegistrationVerificationController extends Controller
{
    public static function normalizeMobile(string $input): string
    {
        $clean = preg_replace('/[^0-9+]/', '', SazehAuthBridge::normalizeDigits(trim($input))) ?? '';

        if (str_starts_with($clean, '+98')) {
            $clean = '0' . substr($clean, 3);
        } elseif (str_starts_with($clean, '98') && strlen($clean) === 12) {
            $clean = '0' . substr($clean, 2);
        } elseif (str_starts_with($clean, '9') && strlen($clean) === 10) {
            $clean = '0' . $clean;
        }

        return $clean;
    }

    private static function cacheKey(string $mobile): string
    {
        return 'sazeh_reg_otp:' . hash('sha256', $mobile);
    }

    private static function cooldownKey(string $mobile): string
    {
        return 'sazeh_reg_otp_cd:' . hash('sha256', $mobile);
    }

    private function mobileAlreadyRegistered(string $mobile): bool
    {
        if (!Schema::hasTable('users')) {
            return false;
        }

        $variants = array_values(array_unique([
            $mobile,
            ltrim($mobile, '0'),
            '+98' . ltrim($mobile, '0'),
            '98' . ltrim($mobile, '0'),
        ]));

        foreach (['mobile', 'phone', 'cellphone', 'phone_number'] as $col) {
            if (Schema::hasColumn('users', $col)) {
                $exists = DB::table('users')->whereIn($col, $variants)->exists();
                if ($exists) {
                    return true;
                }
            }
        }

        return false;
    }

    public function sendCode(Request $request): JsonResponse
    {
        if (!SazehAuthBridge::isPublicRegistrationEnabled()) {
            return response()->json([
                'ok' => false,
                'message' => 'ثبت‌نام عمومی در حال حاضر بسته است.',
            ], 403);
        }

        $rawMobile = (string) (
            $request->input('mobile')
            ?? $request->input('phone')
            ?? $request->input('cellphone')
            ?? $request->input('phone_number')
            ?? ''
        );
        $mobile = self::normalizeMobile($rawMobile);

        if (!preg_match('/^09\d{9}$/', $mobile)) {
            return response()->json([
                'ok' => false,
                'message' => 'شماره موبایل معتبر وارد کنید (مثال: 09123456789).',
            ], 422);
        }

        if ($this->mobileAlreadyRegistered($mobile)) {
            return response()->json([
                'ok' => false,
                'message' => 'این شماره موبایل قبلاً ثبت‌نام شده است. لطفاً از صفحه ورود اقدام کنید.',
            ], 422);
        }

        $ipKey = 'sazeh_reg_otp_ip:' . hash('sha256', (string) $request->ip());
        $ipCount = (int) Cache::get($ipKey, 0);
        if ($ipCount >= 10) {
            return response()->json([
                'ok' => false,
                'message' => 'تعداد درخواست‌های کد تایید بیش از حد مجاز است. دقایقی دیگر تلاش کنید.',
            ], 429);
        }

        $cdKey = self::cooldownKey($mobile);
        $cooldownUntil = (int) Cache::get($cdKey, 0);
        if ($cooldownUntil > time()) {
            $wait = $cooldownUntil - time();
            return response()->json([
                'ok' => false,
                'retry_after' => $wait,
                'message' => "کد تایید اخیراً ارسال شده است. لطفاً {$wait} ثانیه دیگر صبر کنید.",
            ], 429);
        }

        $code = (string) random_int(100000, 999999);
        $payload = [
            'mobile' => $mobile,
            'code_hash' => Hash::make($code),
            'attempts' => 0,
            'expires_at' => time() + 300,
        ];

        Cache::put(self::cacheKey($mobile), $payload, now()->addMinutes(5));
        Cache::put($cdKey, time() + 60, now()->addSeconds(60));
        Cache::put($ipKey, $ipCount + 1, now()->addMinutes(10));

        if ($request->hasSession()) {
            $request->session()->put('sazeh_register_otp', $payload);
        }

        // ارسال با درگاه پیامکی هسته در صورت پیکربندی
        $dispatched = false;
        try {
            if (function_exists('app') && app()->bound('sms')) {
                app('sms')->send($mobile, "کد تایید ثبت‌نام: {$code}");
                $dispatched = true;
            }
        } catch (\Throwable) {
        }

        Log::info('Sazeh Registration SMS Verification Code', [
            'mobile' => $mobile,
            'code' => $code,
            'sms_gateway' => $dispatched ? 'bound' : 'log_fallback',
        ]);

        $response = [
            'ok' => true,
            'mobile' => $mobile,
            'cooldown' => 60,
            'message' => "کد تایید ۶ رقمی به شماره {$mobile} ارسال شد (اعتبار ۵ دقیقه).",
        ];

        if (config('app.debug')) {
            $response['dev_code'] = $code;
        }

        return response()
            ->json($response)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    public static function verifyCode(string $rawMobile, string $rawCode, bool $consume = false): array
    {
        $mobile = self::normalizeMobile($rawMobile);
        $code = preg_replace('/\s+/', '', SazehAuthBridge::normalizeDigits(trim($rawCode))) ?? '';

        if (!preg_match('/^09\d{9}$/', $mobile)) {
            return ['ok' => false, 'error' => 'شماره موبایل واردشده معتبر نیست.'];
        }

        if (!preg_match('/^\d{6}$/', $code)) {
            return ['ok' => false, 'error' => 'لطفاً کد تایید ۶ رقمی پیامک‌شده به موبایل را وارد کنید.'];
        }

        $record = Cache::get(self::cacheKey($mobile));
        if (!is_array($record) && session()->has('sazeh_register_otp')) {
            $sess = session('sazeh_register_otp');
            if (is_array($sess) && ($sess['mobile'] ?? '') === $mobile) {
                $record = $sess;
            }
        }

        if (!is_array($record) || empty($record['code_hash'])) {
            return ['ok' => false, 'error' => 'کد تاییدی برای این شماره موبایل ارسال نشده است. روی «ارسال کد تایید» کلیک کنید.'];
        }

        if ((int) ($record['expires_at'] ?? 0) < time()) {
            self::forgetCode($mobile);
            return ['ok' => false, 'error' => 'اعتبار کد تایید به پایان رسیده است. لطفاً کد جدید دریافت کنید.'];
        }

        if ((int) ($record['attempts'] ?? 0) >= 5) {
            self::forgetCode($mobile);
            return ['ok' => false, 'error' => 'تعداد تلاش‌های ناموفق بیش از حد مجاز است. کد تایید جدید دریافت کنید.'];
        }

        if (!Hash::check($code, (string) $record['code_hash'])) {
            $record['attempts'] = ((int) ($record['attempts'] ?? 0)) + 1;
            $ttlSeconds = max(30, ((int) $record['expires_at']) - time());
            Cache::put(self::cacheKey($mobile), $record, now()->addSeconds($ttlSeconds));
            session()->put('sazeh_register_otp', $record);
            return ['ok' => false, 'error' => 'کد تایید پیامکی صحیح نیست.'];
        }

        if ($consume) {
            self::forgetCode($mobile);
        }

        return ['ok' => true, 'mobile' => $mobile];
    }

    public static function forgetCode(string $rawMobile): void
    {
        $mobile = self::normalizeMobile($rawMobile);
        if ($mobile !== '') {
            Cache::forget(self::cacheKey($mobile));
        }
        try {
            session()->forget('sazeh_register_otp');
        } catch (\Throwable) {
        }
    }
}
