<?php

namespace Sazeh\Core\Http\Controllers\Auth;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Saas\PlatformConfig\Services\RegistrationPolicyService;
use Sazeh\Core\Actions\RegisterUser;
use Sazeh\Core\Contracts\WalletReferralContract;
use Sazeh\Core\Exceptions\SazehException;
use Sazeh\Core\Http\Controllers\Controller;
use Sazeh\Core\Services\WalletReferralService;

class RegisterController extends Controller
{
    private function publicCustomers(): ?\App\Modules\PublicCustomer\Services\PublicCustomerService
    {
        if (class_exists(\App\Modules\PublicCustomer\Services\PublicCustomerService::class)
            && app()->bound(\App\Modules\PublicCustomer\Services\PublicCustomerService::class)) {
            return app(\App\Modules\PublicCustomer\Services\PublicCustomerService::class);
        }

        return null;
    }

    public function show(Request $request, RegistrationPolicyService $policyService): View
    {
        abort_unless(config('sazeh.registration.mode') === 'public', 404);

        $refQuery = strtoupper(trim((string) $request->query('ref', '')));
        if ($refQuery !== '' && $request->hasSession()) {
            $request->session()->put('sazeh_referral_code', $refQuery);
        }

        $cust = $this->publicCustomers();
        $requestedType = $request->query('type');
        $resolvedType = $cust ? $cust->resolveRegistrationAccountType(is_string($requestedType) ? $requestedType : null) : 'workspace_owner';

        return view('sazeh::auth.register', [
            'fieldPolicies' => $policyService->getFieldPolicies(),
            'showAccountTypeChoice' => $cust ? $cust->shouldShowRegistrationTypeChoice() : false,
            'defaultAccountType' => $resolvedType,
            'allowPublicCustomer' => $cust ? $cust->isPublicCustomerEnabled() : false,
            'allowWorkspaceOwner' => $cust ? ($cust->isPanelsEnabled() && $cust->isMultiTenant()) : true,
        ]);
    }

    public function store(
        Request $request,
        RegisterUser $register,
        LoginController $login,
        RegistrationPolicyService $policyService
    ): RedirectResponse {
        abort_unless(config('sazeh.registration.mode') === 'public', 404);

        $policies = $policyService->getFieldPolicies();
        $policyState = fn (string $key, string $default = 'optional'): string =>
            (string) ($policies->firstWhere('field_key', $key)?->state?->value ?? $default);

        $rules = $policyService->buildValidationRules();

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
        $passwordState = $policyState('password', 'hidden');
        $passConfState = $policyState('password_confirmation', 'hidden');

        if ($passwordState !== 'hidden') {
            $basePassRules = $rules['password'] ?? [
                $passwordState === 'required' ? 'required' : 'nullable',
                'string',
            ];
            $basePassRules = array_values(array_filter(
                $basePassRules,
                static fn ($rule) => !is_string($rule) || !str_starts_with($rule, 'min:')
            ));
            $basePassRules[] = 'min:' . $passwordMin;
            if ($passConfState !== 'hidden' && !in_array('confirmed', $basePassRules, true)) {
                $basePassRules[] = 'confirmed';
            }
            $rules['password'] = $basePassRules;
        } else {
            unset($rules['password'], $rules['password_confirmation']);
        }

        $cust = $this->publicCustomers();
        $accountType = $cust
            ? $cust->resolveRegistrationAccountType($request->input('account_type'))
            : 'workspace_owner';

        if ($accountType === 'public_customer') {
            unset($rules['company_name'], $rules['business_name']);
        }

        $rules['name'] = $rules['name'] ?? ['nullable', 'string', 'max:150'];
        $rules['workspace_name'] = ['nullable', 'string', 'max:100'];

        $validated = $request->validate($rules);

        $mobileState = $policyState('mobile', 'optional');
        $mobile = $validated['mobile'] ?? ($mobileState !== 'hidden' ? $request->input('mobile') : null);
        $mobile = is_string($mobile) ? trim($mobile) : '';
        $usedFallbackMobile = false;

        if ($mobile === '' && $mobileState !== 'required') {
            $mobile = $this->generatePlaceholderMobile();
            $usedFallbackMobile = true;
        }

        $emailState = $policyState('email', 'optional');
        $email = $emailState === 'hidden'
            ? ($request->filled('email') ? (string) $request->input('email') : null)
            : ($validated['email'] ?? null);

        $name = trim(
            trim((string) ($validated['first_name'] ?? ''))
            . ' ' .
            trim((string) ($validated['last_name'] ?? ''))
        );

        if ($name === '') {
            $name = trim((string) ($validated['name'] ?? $request->input('name', '')));
        }
        if ($name === '' && is_string($email) && $email !== '') {
            $emailPrefix = trim((string) strstr($email, '@', true));
            if ($emailPrefix !== '') {
                $name = $emailPrefix;
            }
        }
        if ($name === '') {
            $name = (!$usedFallbackMobile && $mobile !== '')
                ? ('کاربر ' . substr($mobile, -4))
                : 'کاربر جدید';
        }

        $password = (string) ($validated['password'] ?? $request->input('password', ''));
        if ($password === '') {
            $password = Str::random(20) . 'Aa1!';
        }

        $workspaceName = trim((string) (
            ($validated['workspace_name'] ?? null)
            ?: ($validated['company_name'] ?? null)
            ?: $request->input('workspace_name', '')
            ?: $request->input('business_name', '')
        ));

        $submittedReferral = strtoupper(trim((string) (
            ($validated['referral_code'] ?? null)
            ?: $request->input('referral_code', '')
            ?: ($request->hasSession() ? $request->session()->get('sazeh_referral_code', '') : '')
        )));

        if ($accountType === 'public_customer' && $cust) {
            try {
                $user = $cust->registerCustomer([
                    'name' => $name,
                    'first_name' => (string) ($validated['first_name'] ?? $request->input('first_name', '')),
                    'last_name' => (string) ($validated['last_name'] ?? $request->input('last_name', '')),
                    'username' => (string) ($validated['username'] ?? $request->input('username', '')),
                    'national_code' => (string) ($validated['national_code'] ?? $request->input('national_code', '')),
                    'phone' => (string) ($validated['phone'] ?? $request->input('phone', '')),
                    'province' => (string) ($validated['province'] ?? $request->input('province', '')),
                    'city' => (string) ($validated['city'] ?? $request->input('city', '')),
                    'postal_code' => (string) ($validated['postal_code'] ?? $request->input('postal_code', '')),
                    'address' => (string) ($validated['address'] ?? $request->input('address', '')),
                    'mobile' => $mobile,
                    'clear_mobile' => $usedFallbackMobile,
                    'email' => $email,
                    'password' => $password,
                ], $submittedReferral, !$usedFallbackMobile && $mobileState !== 'hidden');
            } catch (SazehException $e) {
                return back()
                    ->withInput($request->except(['password', 'password_confirmation']))
                    ->withErrors(['form' => $e->getMessage()]);
            }

            if ($request->hasSession()) {
                $request->session()->forget('sazeh_referral_code');
            }

            return $login->complete($request, $user, 'register');
        }

        try {
            $user = $register->handle([
                'name' => $name,
                'mobile' => $mobile,
                'email' => $email,
                'password' => $password,
                'workspace_name' => $workspaceName !== '' ? $workspaceName : null,
            ]);
        } catch (SazehException $e) {
            return back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->withErrors(['form' => $e->getMessage()]);
        }

        if ($usedFallbackMobile && Schema::hasTable('users') && Schema::hasColumn('users', 'mobile')) {
            try {
                DB::table('users')
                    ->where('id', $user->getAuthIdentifier())
                    ->update(['mobile' => null, 'updated_at' => now()]);
                if (method_exists($user, 'refresh')) {
                    $user->refresh();
                }
            } catch (\Throwable) {
                // در صورت NOT NULL بودن ستون mobile، مقدار جایگزین یکتا حفظ می‌شود
            }
        }

        try {
            $walletService = app()->bound(WalletReferralContract::class)
                ? app(WalletReferralContract::class)
                : (class_exists(WalletReferralService::class) ? app(WalletReferralService::class) : null);

            if ($walletService && method_exists($walletService, 'bindReferrerForNewUser')) {
                $walletService->bindReferrerForNewUser((int) $user->getAuthIdentifier(), $submittedReferral);
            }
            if ($request->hasSession()) {
                $request->session()->forget('sazeh_referral_code');
            }
        } catch (\Throwable) {
        }

        return $login->complete($request, $user, 'register');
    }

    private function generatePlaceholderMobile(): string
    {
        $hasUsersTable = Schema::hasTable('users') && Schema::hasColumn('users', 'mobile');

        for ($i = 0; $i < 25; $i++) {
            $candidate = '0900' . str_pad((string) random_int(0, 9999999), 7, '0', STR_PAD_LEFT);
            if (!$hasUsersTable || !DB::table('users')->where('mobile', $candidate)->exists()) {
                return $candidate;
            }
        }

        return '0900' . substr((string) ((int) (microtime(true) * 1000)), -7);
    }
}
