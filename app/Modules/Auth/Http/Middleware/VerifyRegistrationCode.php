<?php

namespace App\Modules\Auth\Http\Middleware;

use App\Modules\Auth\Http\Controllers\RegistrationVerificationController;
use App\Modules\Auth\Support\SazehAuthBridge;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class VerifyRegistrationCode
{
    public function handle(Request $request, Closure $next)
    {
        if (!$request->isMethod('POST') || trim($request->path(), '/') !== 'register') {
            return $next($request);
        }

        if (!SazehAuthBridge::isPublicRegistrationEnabled()) {
            return $next($request);
        }

        $contract = SazehAuthBridge::resolveContract();
        $regContract = SazehAuthBridge::resolveRegisterContract();
        $passwordMin = max(4, min(64, (int) ($contract['passwordMin'] ?? 10)));

        $mobileField = $regContract['mobileField'] ?? 'mobile';
        $nameField = $regContract['nameField'] ?? 'name';
        $businessField = $regContract['businessField'] ?? 'business_name';
        $policies = $regContract['policies'] ?? [];
        $policyMap = $regContract['policyMap'] ?? [];

        $requestedAccountType = strtolower(trim((string) $request->input('account_type', '')));
        $isPublicCustomerReg = false;
        if (class_exists(\App\Modules\PublicCustomer\Services\PublicCustomerService::class)
            && app()->bound(\App\Modules\PublicCustomer\Services\PublicCustomerService::class)) {
            $isPublicCustomerReg = app(\App\Modules\PublicCustomer\Services\PublicCustomerService::class)
                ->resolveRegistrationAccountType($requestedAccountType) === 'public_customer';
        } elseif (in_array($requestedAccountType, ['customer', 'public', 'public_customer'], true)) {
            $isPublicCustomerReg = true;
        }

        $rawMobile = '';
        foreach (array_values(array_unique([$mobileField, 'mobile', 'phone_number', 'cellphone', 'phone'])) as $candidateField) {
            if (!is_string($candidateField) || $candidateField === '') {
                continue;
            }
            $candidateVal = trim((string) $request->input($candidateField, ''));
            if ($candidateVal === '') {
                continue;
            }
            if ($candidateField === 'phone' && $mobileField !== 'phone') {
                $digitsCheck = preg_replace('/[^0-9]/', '', SazehAuthBridge::normalizeDigits($candidateVal)) ?? '';
                if (!preg_match('/^(?:98|0)?9\d{9}$/', $digitsCheck)) {
                    continue;
                }
            }
            $rawMobile = $candidateVal;
            break;
        }

        $normalizedMobile = RegistrationVerificationController::normalizeMobile($rawMobile);
        if ($normalizedMobile !== '') {
            $request->merge([
                $mobileField => $normalizedMobile,
                'mobile' => $normalizedMobile,
            ]);
        }

        $rawRefCode = strtoupper(trim((string) ($request->input('referral_code') ?? $request->query('ref') ?? '')));
        if ($rawRefCode !== '') {
            $request->merge(['referral_code' => $rawRefCode]);
        }

        // ۱) اعتبارسنجی پویا مطابق سیاست‌های ثبت‌نام ذخیره شده
        $rules = [];
        $messages = [];
        $attributes = [];

        foreach ($policies as $pol) {
            $key = $pol['key'] ?? '';
            $state = $pol['state'] ?? 'optional';
            $label = $pol['label'] ?? $key;
            if ($key === '' || $state === 'hidden') {
                continue;
            }
            if ($isPublicCustomerReg && in_array($key, ['company_name', 'business_name'], true)) {
                continue;
            }

            $reqRule = $state === 'required' ? 'required' : 'nullable';
            $attributes[$key] = $label;

            if ($key === 'mobile') {
                $attributes[$mobileField] = $label;
                $rules[$mobileField] = [$reqRule, 'regex:/^09\d{9}$/'];
                $messages["{$mobileField}.required"] = 'وارد کردن شماره موبایل الزامی است.';
                $messages["{$mobileField}.regex"] = 'شماره موبایل باید ۱۱ رقم و با شروع 09 باشد.';
            } elseif ($key === 'email') {
                $emailRules = [$reqRule, 'email', 'max:190'];
                if (Schema::hasTable('users') && Schema::hasColumn('users', 'email')) {
                    $emailRules[] = 'unique:users,email';
                }
                $rules['email'] = $emailRules;
                $messages['email.required'] = 'وارد کردن ایمیل الزامی است.';
                $messages['email.email'] = 'فرمت ایمیل واردشده معتبر نیست.';
                $messages['email.unique'] = 'این ایمیل قبلاً در سیستم ثبت شده است.';
            } elseif ($key === 'password') {
                $passRules = [$reqRule, 'string', 'min:' . $passwordMin];
                if (($policyMap['password_confirmation'] ?? 'hidden') !== 'hidden') {
                    $passRules[] = 'confirmed';
                }
                $rules['password'] = $passRules;
                $messages['password.required'] = 'وارد کردن رمز عبور الزامی است.';
                $messages['password.min'] = "رمز عبور باید حداقل {$passwordMin} نویسه باشد.";
                $messages['password.confirmed'] = 'رمز عبور و تکرار آن مطابقت ندارند.';
            } elseif ($key === 'password_confirmation') {
                if (($policyMap['password'] ?? 'hidden') !== 'hidden') {
                    $rules['password_confirmation'] = [$reqRule, 'string', 'same:password'];
                    $messages['password_confirmation.required'] = 'تکرار رمز عبور الزامی است.';
                    $messages['password_confirmation.same'] = 'رمز عبور و تکرار آن مطابقت ندارند.';
                }
            } elseif ($key === 'username') {
                $userRules = [$reqRule, 'string', 'min:3', 'max:60', 'regex:/^[A-Za-z0-9._-]+$/'];
                if (Schema::hasTable('users') && Schema::hasColumn('users', 'username')) {
                    $userRules[] = 'unique:users,username';
                }
                $rules['username'] = $userRules;
                $messages['username.regex'] = 'نام کاربری فقط می‌تواند شامل حروف انگلیسی، عدد، نقطه و خط تیره باشد.';
                $messages['username.unique'] = 'این نام کاربری قبلاً انتخاب شده است.';
            } elseif ($key === 'national_code') {
                $rules['national_code'] = [$reqRule, 'regex:/^\d{10,11}$/'];
                $messages['national_code.regex'] = 'کد ملی / شناسه ملی باید ۱۰ یا ۱۱ رقم عددی باشد.';
            } elseif ($key === 'referral_code') {
                $rules['referral_code'] = [
                    $reqRule,
                    'string',
                    'max:32',
                    static function (string $attribute, mixed $value, \Closure $fail): void {
                        $code = strtoupper(trim((string) $value));
                        if ($code === '') {
                            return;
                        }
                        $existsInUsers = Schema::hasTable('users')
                            && Schema::hasColumn('users', 'referral_code')
                            && DB::table('users')->whereRaw('UPPER(TRIM(referral_code)) = ?', [$code])->exists();
                        $existsInAccounts = Schema::hasTable('core_public_accounts')
                            && DB::table('core_public_accounts')->whereRaw('UPPER(TRIM(referral_code)) = ?', [$code])->exists();
                        if (!$existsInUsers && !$existsInAccounts) {
                            $fail('کد معرف واردشده معتبر نیست یا در سیستم وجود ندارد.');
                        }
                    },
                ];
                $messages['referral_code.required'] = 'وارد کردن کد معرف الزامی است.';
            } elseif ($key === 'name' || $key === 'full_name') {
                $attributes[$nameField] = $label;
                $rules[$nameField] = [$reqRule, 'string', 'max:150'];
            } else {
                $rules[$key] = [$reqRule, 'string', 'max:255'];
            }
        }

        if (!empty($rules)) {
            $validator = Validator::make($request->all(), $rules, $messages, $attributes);
            if ($validator->fails()) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'ok' => false,
                        'message' => $validator->errors()->first(),
                        'errors' => $validator->errors(),
                    ], 422);
                }

                return back()
                    ->withInput($request->except(['password', 'password_confirmation', 'captcha_code']))
                    ->withErrors($validator);
            }
        }

        // ۲) بررسی کد تایید پیامکی موبایل (فقط وقتی فیلد موبایل مخفی نباشد و الزامی یا واردشده باشد)
        $mobileState = $policyMap['mobile'] ?? 'required';
        $shouldVerifyMobileOtp = ($mobileState === 'required')
            || ($mobileState === 'optional' && $normalizedMobile !== '');

        if ($shouldVerifyMobileOtp) {
            $code = (string) $request->input('verification_code', '');
            $check = RegistrationVerificationController::verifyCode($normalizedMobile, $code, false);

            if (!($check['ok'] ?? false)) {
                $msg = (string) ($check['error'] ?? 'کد تایید موبایل نامعتبر است.');

                if ($request->expectsJson()) {
                    return response()->json([
                        'ok' => false,
                        'message' => $msg,
                        'errors' => ['verification_code' => [$msg]],
                    ], 422);
                }

                return back()
                    ->withInput($request->except(['password', 'password_confirmation', 'captcha_code']))
                    ->withErrors(['verification_code' => $msg]);
            }
        }

        // ۳) تکمیل ایمن فیلدهای هسته sazeh-core برای فیلدهایی که در سیاست ثبت‌نام مخفی (hidden) هستند
        $merges = [];

        $firstName = trim((string) $request->input('first_name', ''));
        $lastName = trim((string) $request->input('last_name', ''));
        $combinedFullName = trim($firstName . ' ' . $lastName);

        if (trim((string) $request->input($nameField, '')) === '') {
            if ($combinedFullName !== '') {
                $merges[$nameField] = $combinedFullName;
            } elseif ($normalizedMobile !== '') {
                $merges[$nameField] = 'کاربر ' . substr($normalizedMobile, -4);
            } else {
                $merges[$nameField] = 'کاربر جدید';
            }
        }

        $companyName = trim((string) $request->input('company_name', ''));
        if (!$isPublicCustomerReg && trim((string) $request->input($businessField, '')) === '') {
            if ($companyName !== '') {
                $merges[$businessField] = $companyName;
            } elseif ($combinedFullName !== '') {
                $merges[$businessField] = 'فضای کاری ' . $combinedFullName;
            } elseif ($normalizedMobile !== '') {
                $merges[$businessField] = 'فضای کاری ' . substr($normalizedMobile, -4);
            } else {
                $merges[$businessField] = 'فضای کاری شخصی';
            }
        }

        $passwordState = $policyMap['password'] ?? 'hidden';
        $passConfState = $policyMap['password_confirmation'] ?? 'hidden';
        $submittedPass = (string) $request->input('password', '');

        if ($passwordState === 'hidden' || ($passwordState === 'optional' && $submittedPass === '')) {
            $generatedPass = Str::random(20) . 'Aa1!';
            $merges['password'] = $generatedPass;
            $merges['password_confirmation'] = $generatedPass;
        } elseif ($passConfState === 'hidden' && $submittedPass !== '') {
            $merges['password_confirmation'] = $submittedPass;
        }

        $submittedEmail = trim((string) $request->input('email', ''));
        if ($submittedEmail === '') {
            $emailMustBeFilled = !empty($regContract['coreEmailRequired']) || $this->usersColumnIsNotNull('email');
            if ($emailMustBeFilled) {
                $seed = $normalizedMobile !== '' ? $normalizedMobile : ('u_' . Str::lower(Str::random(10)));
                $merges['email'] = $seed . '@noemail.sazeh.local';
            }
        }

        if (!empty($merges)) {
            $request->merge($merges);
        }

        if ($isPublicCustomerReg
            && class_exists(\App\Modules\PublicCustomer\Services\PublicCustomerService::class)
            && app()->bound(\App\Modules\PublicCustomer\Services\PublicCustomerService::class)
        ) {
            /** @var \App\Modules\PublicCustomer\Services\PublicCustomerService $customerSvc */
            $customerSvc = app(\App\Modules\PublicCustomer\Services\PublicCustomerService::class);
            if ($customerSvc->isPublicCustomerEnabled()) {
                $fullName = trim((string) $request->input($nameField, ''));
                $firstNameVal = trim((string) $request->input('first_name', ''));
                $lastNameVal = trim((string) $request->input('last_name', ''));
                if ($firstNameVal === '' && $fullName !== '') {
                    $nameParts = preg_split('/\s+/', $fullName, 2) ?: [];
                    $firstNameVal = $nameParts[0] ?? $fullName;
                    if ($lastNameVal === '') {
                        $lastNameVal = $nameParts[1] ?? '';
                    }
                }

                $submittedEmailVal = trim((string) $request->input('email', ''));
                $customerPayload = [
                    'name' => $fullName !== '' ? $fullName : 'کاربر جدید',
                    'first_name' => $firstNameVal,
                    'last_name' => $lastNameVal,
                    'username' => trim((string) $request->input('username', '')),
                    'national_code' => trim((string) $request->input('national_code', '')),
                    'phone' => trim((string) $request->input('phone', '')),
                    'address' => trim((string) $request->input('address', '')),
                    'mobile' => $normalizedMobile !== '' ? $normalizedMobile : null,
                    'email' => $submittedEmailVal !== '' ? $submittedEmailVal : null,
                    'password' => (string) $request->input('password', ''),
                ];

                $refCodeForCustomer = $rawRefCode !== ''
                    ? $rawRefCode
                    : ($request->hasSession() ? strtoupper(trim((string) $request->session()->get('sazeh_referral_code', ''))) : '');

                try {
                    $user = $customerSvc->registerCustomer(
                        $customerPayload,
                        $refCodeForCustomer !== '' ? $refCodeForCustomer : null,
                        $shouldVerifyMobileOtp
                    );
                } catch (\Sazeh\Core\Exceptions\SazehException $e) {
                    if ($request->expectsJson()) {
                        return response()->json([
                            'ok' => false,
                            'message' => $e->getMessage(),
                            'errors' => ['form' => [$e->getMessage()]],
                        ], 422);
                    }

                    return back()
                        ->withInput($request->except(['password', 'password_confirmation', 'captcha_code']))
                        ->withErrors(['form' => $e->getMessage()]);
                }

                if ($normalizedMobile !== '') {
                    RegistrationVerificationController::forgetCode($normalizedMobile);
                }
                if ($request->hasSession()) {
                    $request->session()->forget('sazeh_referral_code');
                }

                Auth::login($user);
                if ($request->hasSession()) {
                    $request->session()->regenerate();
                }

                $redirectTo = \Illuminate\Support\Facades\Route::has('customer.dashboard')
                    ? route('customer.dashboard')
                    : url('/customer');

                if ($request->expectsJson()) {
                    return response()->json([
                        'ok' => true,
                        'redirect_url' => $redirectTo,
                    ]);
                }

                return redirect()->to($redirectTo);
            }
        }

        $response = $next($request);

        try {
            $hasErrors = $request->hasSession() && $request->session()->has('errors');
            if (Auth::check() || ($response->isRedirection() && !$hasErrors)) {
                if ($normalizedMobile !== '') {
                    RegistrationVerificationController::forgetCode($normalizedMobile);
                }

                if (Auth::check() && Schema::hasTable('users')) {
                    $extraCols = [];
                    $syncCols = $isPublicCustomerReg
                        ? ['first_name', 'last_name', 'username', 'national_code', 'address', 'phone']
                        : ['first_name', 'last_name', 'username', 'company_name', 'national_code', 'address', 'phone'];
                    foreach ($syncCols as $col) {
                        $val = trim((string) $request->input($col, ''));
                        if ($val !== '' && ($policyMap[$col] ?? 'hidden') !== 'hidden' && Schema::hasColumn('users', $col)) {
                            $extraCols[$col] = $val;
                        }
                    }
                    if ($normalizedMobile !== '' && Schema::hasColumn('users', 'mobile')) {
                        $extraCols['mobile'] = $normalizedMobile;
                    }
                    if (!empty($extraCols)) {
                        $extraCols['updated_at'] = now();
                        DB::table('users')->where('id', Auth::id())->update($extraCols);
                    }
                    $refToBind = $rawRefCode !== ''
                        ? $rawRefCode
                        : ($request->hasSession() ? strtoupper(trim((string) $request->session()->get('sazeh_referral_code', ''))) : '');
                    if ($refToBind !== ''
                        && class_exists(\Sazeh\Core\Services\WalletReferralService::class)
                        && app()->bound(\Sazeh\Core\Contracts\WalletReferralContract::class)
                    ) {
                        try {
                            app(\Sazeh\Core\Contracts\WalletReferralContract::class)
                                ->bindReferrerForNewUser((int) Auth::id(), $refToBind);
                            if ($request->hasSession()) {
                                $request->session()->forget('sazeh_referral_code');
                            }
                        } catch (\Throwable) {
                        }
                    }
                }
            }
        } catch (\Throwable) {
        }

        return $response;
    }

    private function usersColumnIsNotNull(string $column): bool
    {
        try {
            $dbName = DB::getDatabaseName();
            if (!is_string($dbName) || $dbName === '') {
                return false;
            }
            $row = DB::selectOne(
                'SELECT IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1',
                [$dbName, 'users', $column]
            );
            return $row && strtoupper((string) ($row->IS_NULLABLE ?? 'YES')) === 'NO';
        } catch (\Throwable) {
            return false;
        }
    }
}
