<?php

namespace Saas\PlatformConfig\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Saas\PlatformConfig\Enums\RegistrationFieldState;
use Saas\PlatformConfig\Models\RegistrationFieldPolicy;
use Saas\PlatformConfig\Rules\IranianNationalCode;

class RegistrationPolicyService
{
    public function ensureDefaultPolicies(): void
    {
        try {
            if (!Schema::hasTable('registration_field_policies')) {
                return;
            }
            if (!DB::table('registration_field_policies')->where('field_key', 'referral_code')->exists()) {
                $maxSort = (int) (DB::table('registration_field_policies')->max('sort_order') ?? 11);
                DB::table('registration_field_policies')->insert([
                    'field_key' => 'referral_code',
                    'field_label' => 'کد معرف',
                    'state' => RegistrationFieldState::OPTIONAL->value,
                    'sort_order' => $maxSort + 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        } catch (\Throwable) {
        }
    }

    public function getFieldPolicies(): Collection
    {
        $this->ensureDefaultPolicies();

        return RegistrationFieldPolicy::query()->orderBy('sort_order')->get();
    }

    /**
     * @throws ValidationException
     */
    public function assertLoginMethodCompatibility(string $loginMethod, array $fieldStates): void
    {
        $mobileState = $fieldStates['mobile'] ?? RegistrationFieldState::HIDDEN->value;
        $emailState = $fieldStates['email'] ?? RegistrationFieldState::HIDDEN->value;
        $passwordState = $fieldStates['password'] ?? RegistrationFieldState::HIDDEN->value;

        $errors = [];

        if ($loginMethod === 'email_password' && $emailState === RegistrationFieldState::HIDDEN->value) {
            $errors['login_method'][] = 'برای ورود با ایمیل و رمز عبور، فیلد ایمیل نباید مخفی باشد.';
        }

        if ($loginMethod !== 'email_password' && $mobileState === RegistrationFieldState::HIDDEN->value) {
            $errors['login_method'][] = 'روش ورود انتخابی نیازمند فعال بودن فیلد موبایل است.';
        }

        if (in_array($loginMethod, ['mobile_password', 'email_password'], true) && $passwordState !== RegistrationFieldState::REQUIRED->value) {
            $errors['password'][] = 'ورود با رمز عبور نیازمند اجباری بودن فیلد رمز عبور است.';
        }

        if (!empty($errors)) {
            throw ValidationException::withMessages($errors);
        }
    }

    public function buildValidationRules(): array
    {
        $rules = [];
        $policies = $this->getFieldPolicies();
        $passwordMin = max(
            4,
            min(
                64,
                (int) config(
                    'sazeh.security.password_min',
                    config('sazeh.password_min', config('platform-config.defaults.security.password_min_length.value', 8))
                )
            )
        );

        foreach ($policies as $policy) {
            $key = $policy->field_key;
            $state = $policy->state;

            if ($state === RegistrationFieldState::HIDDEN) {
                continue;
            }

            $fieldRules = [
                $state === RegistrationFieldState::REQUIRED ? 'required' : 'nullable',
            ];

            if ($key === 'email') {
                $fieldRules[] = 'email';
            } elseif ($key === 'password') {
                $fieldRules[] = 'string';
                $fieldRules[] = 'min:' . $passwordMin;
            } elseif ($key === 'password_confirmation') {
                $fieldRules[] = 'same:password';
            } elseif ($key === 'national_code') {
                $fieldRules[] = new IranianNationalCode();
            } elseif ($key === 'referral_code') {
                $fieldRules[] = 'string';
                $fieldRules[] = 'max:32';
                $fieldRules[] = static function (string $attribute, mixed $value, \Closure $fail): void {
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
                };
            } else {
                $fieldRules[] = 'string';
                $fieldRules[] = 'max:255';
            }

            $rules[$key] = $fieldRules;
        }

        return $rules;
    }
}
