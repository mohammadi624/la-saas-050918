<?php

namespace App\Modules\PublicCustomer\Http\Controllers;

use App\Modules\PublicCustomer\Services\PublicCustomerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Sazeh\Core\Exceptions\SazehException;
use Sazeh\Core\Tenancy\CurrentContext;

class CustomerPortalController extends Controller
{
    public function __construct(
        private readonly PublicCustomerService $customers,
    ) {
    }

    public function dashboard(Request $request): View
    {
        $user = $request->user();
        $userId = (int) $user->getAuthIdentifier();
        $account = $this->customers->ensureCustomerAccount($userId);
        $walletSvc = $this->customers->walletService();

        $availableBalance = 0;
        $pendingBalance = 0;
        $totalEarned = 0;
        $referredCount = 0;
        $recentTransactions = collect();

        if ($walletSvc && $account) {
            $walletSvc->releaseMaturedPendingCommissions((int) $account->id);
            $wallet = Schema::hasTable('core_wallets')
                ? DB::table('core_wallets')->where('public_account_id', (int) $account->id)->first()
                : null;
            if ($wallet) {
                $availableBalance = (int) $wallet->available_minor;
                $pendingBalance = (int) $wallet->pending_minor;
            }
            if (Schema::hasTable('core_wallet_transactions')) {
                $totalEarned = (int) DB::table('core_wallet_transactions')
                    ->where('public_account_id', (int) $account->id)
                    ->where('direction', 'credit')
                    ->where('status', 'released')
                    ->sum('amount_minor');

                $recentTransactions = DB::table('core_wallet_transactions')
                    ->where('public_account_id', (int) $account->id)
                    ->orderByDesc('id')
                    ->limit(5)
                    ->get();
            }
            if (Schema::hasTable('users') && Schema::hasColumn('users', 'referred_by_user_id')) {
                $referredCount = (int) DB::table('users')->where('referred_by_user_id', $userId)->count();
            }
        }

        $referralCode = (string) ($account->referral_code ?? ($user->referral_code ?? ''));
        $inviteUrl = $referralCode !== ''
            ? url('/customer/register?ref=' . urlencode($referralCode))
            : url('/customer/register');

        $userRow = Schema::hasTable('users')
            ? (DB::table('users')->where('id', $userId)->first() ?: $user)
            : $user;

        $profileFields = ['first_name', 'last_name', 'mobile', 'province', 'city', 'address'];
        $filledProfile = 0;
        foreach ($profileFields as $pf) {
            if (trim((string) ($userRow->{$pf} ?? '')) !== '') {
                $filledProfile++;
            }
        }
        $profilePercent = (int) round(($filledProfile / count($profileFields)) * 100);

        return view('public-customer::customer.dashboard', [
            'user' => $userRow,
            'account' => $account,
            'availableBalance' => $availableBalance,
            'pendingBalance' => $pendingBalance,
            'totalEarned' => $totalEarned,
            'referredCount' => $referredCount,
            'recentTransactions' => $recentTransactions,
            'referralCode' => $referralCode,
            'inviteUrl' => $inviteUrl,
            'profilePercent' => $profilePercent,
            'pluginWidgets' => $this->customers->getCustomerWidgets(),
            'operatingMode' => $this->customers->operatingMode(),
        ]);
    }

    public function profile(Request $request): View
    {
        $userId = (int) $request->user()->getAuthIdentifier();
        $userRow = Schema::hasTable('users')
            ? (DB::table('users')->where('id', $userId)->first() ?: $request->user())
            : $request->user();

        return view('public-customer::customer.profile', [
            'user' => $userRow,
            'account' => $this->customers->ensureCustomerAccount($userId),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $userId = (int) $request->user()->getAuthIdentifier();

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:190'],
            'national_code' => ['nullable', 'regex:/^\d{10}$/'],
            'phone' => ['nullable', 'string', 'max:15'],
            'province' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'regex:/^\d{10}$/'],
            'address' => ['nullable', 'string', 'max:500'],
        ], [
            'first_name.required' => 'وارد کردن نام الزامی است.',
            'last_name.required' => 'وارد کردن نام خانوادگی الزامی است.',
            'national_code.regex' => 'کد ملی باید ۱۰ رقم عددی بدون خط تیره باشد.',
            'postal_code.regex' => 'کد پستی باید ۱۰ رقم عددی باشد.',
        ]);

        $fullName = trim($data['first_name'] . ' ' . $data['last_name']);
        $email = trim((string) ($data['email'] ?? ''));

        if ($email !== '' && Schema::hasTable('users')) {
            $exists = DB::table('users')
                ->where('email', $email)
                ->where('id', '!=', $userId)
                ->exists();
            if ($exists) {
                return back()->withInput()->withErrors(['email' => 'این ایمیل قبلاً توسط حساب دیگری ثبت شده است.']);
            }
        }

        if (Schema::hasTable('users')) {
            $updates = ['updated_at' => now()];
            $map = [
                'name' => $fullName,
                'first_name' => trim($data['first_name']),
                'last_name' => trim($data['last_name']),
                'email' => $email !== '' ? $email : null,
                'national_code' => trim((string) ($data['national_code'] ?? '')) ?: null,
                'phone' => trim((string) ($data['phone'] ?? '')) ?: null,
                'province' => trim((string) ($data['province'] ?? '')) ?: null,
                'city' => trim((string) ($data['city'] ?? '')) ?: null,
                'postal_code' => trim((string) ($data['postal_code'] ?? '')) ?: null,
                'address' => trim((string) ($data['address'] ?? '')) ?: null,
            ];
            foreach ($map as $col => $val) {
                if (Schema::hasColumn('users', $col)) {
                    $updates[$col] = $val;
                }
            }
            DB::table('users')->where('id', $userId)->update($updates);
        }

        if (Schema::hasTable('core_public_accounts')) {
            DB::table('core_public_accounts')
                ->where('user_id', $userId)
                ->update([
                    'full_name' => mb_substr($fullName, 0, 140),
                    'updated_at' => now(),
                ]);
        }

        return redirect()->route('customer.profile')->with('status', 'اطلاعات پروفایل و نشانی شما با موفقیت ذخیره شد.');
    }

    public function wallet(Request $request): View
    {
        $user = $request->user();
        $userId = (int) $user->getAuthIdentifier();
        $svc = $this->customers->walletService();
        $account = $this->customers->ensureCustomerAccount($userId);

        if ($svc && $account) {
            $svc->releaseMaturedPendingCommissions((int) $account->id);
        }

        $wallet = ($account && Schema::hasTable('core_wallets'))
            ? DB::table('core_wallets')->where('public_account_id', (int) $account->id)->first()
            : null;

        $availableBalance = (int) ($wallet->available_minor ?? 0);
        $pendingBalance = (int) ($wallet->pending_minor ?? 0);

        $transactions = ($account && Schema::hasTable('core_wallet_transactions'))
            ? DB::table('core_wallet_transactions')
                ->where('public_account_id', (int) $account->id)
                ->orderByDesc('id')
                ->limit(50)
                ->get()
            : collect();

        $payoutRequests = ($account && Schema::hasTable('core_payout_requests'))
            ? DB::table('core_payout_requests')
                ->where('public_account_id', (int) $account->id)
                ->orderByDesc('id')
                ->limit(30)
                ->get()
            : collect();

        $totalEarned = ($account && Schema::hasTable('core_wallet_transactions'))
            ? (int) DB::table('core_wallet_transactions')
                ->where('public_account_id', (int) $account->id)
                ->where('direction', 'credit')
                ->where('status', 'released')
                ->sum('amount_minor')
            : 0;

        $totalPaidOut = ($account && Schema::hasTable('core_payout_requests'))
            ? (int) DB::table('core_payout_requests')
                ->where('public_account_id', (int) $account->id)
                ->where('status', 'paid')
                ->sum('amount_minor')
            : 0;

        $referredUsers = (Schema::hasTable('users') && Schema::hasColumn('users', 'referred_by_user_id'))
            ? DB::table('users')
                ->where('referred_by_user_id', $userId)
                ->select(['id', 'name', 'mobile', 'created_at'])
                ->orderByDesc('id')
                ->limit(30)
                ->get()
            : collect();

        $settings = app(\Sazeh\Core\Contracts\PlatformSettingsContract::class);
        $cfg = [
            'wallet_enabled' => filter_var($settings->get('wallet_referral', 'wallet_enabled', true), FILTER_VALIDATE_BOOLEAN),
            'referral_enabled' => filter_var($settings->get('wallet_referral', 'referral_enabled', true), FILTER_VALIDATE_BOOLEAN),
            'commission_type' => (string) $settings->get('wallet_referral', 'referral_commission_type', 'percent'),
            'commission_value' => (float) $settings->get('wallet_referral', 'referral_commission_value', 10),
            'min_purchase_amount' => max(0, (int) $settings->get('wallet_referral', 'referral_min_purchase_amount', 0)),
            'hold_days' => max(0, min(365, (int) $settings->get('wallet_referral', 'referral_hold_days', 0))),
            'min_payout_amount' => max(0, (int) $settings->get('wallet_referral', 'min_payout_amount', 200000)),
            'require_iban' => filter_var($settings->get('wallet_referral', 'require_iban_for_payout', true), FILTER_VALIDATE_BOOLEAN),
        ];

        $userRow = Schema::hasTable('users')
            ? (DB::table('users')->where('id', $userId)->first() ?: $user)
            : $user;

        $referralCode = (string) ($account->referral_code ?? ($userRow->referral_code ?? ''));
        $inviteUrl = $referralCode !== ''
            ? url('/customer/register?ref=' . urlencode($referralCode))
            : url('/customer/register');

        return view('public-customer::customer.wallet', [
            'user' => $userRow,
            'account' => $account,
            'referralCode' => $referralCode,
            'inviteUrl' => $inviteUrl,
            'availableBalance' => $availableBalance,
            'pendingBalance' => $pendingBalance,
            'totalEarned' => $totalEarned,
            'totalPaidOut' => $totalPaidOut,
            'referredUsers' => $referredUsers,
            'transactions' => $transactions,
            'payoutRequests' => $payoutRequests,
            'cfg' => $cfg,
        ]);
    }

    public function saveBankInfo(Request $request): RedirectResponse
    {
        $userId = (int) $request->user()->getAuthIdentifier();
        $data = $request->validate([
            'sheba_number' => ['required', 'string', 'max:40'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'account_holder' => ['nullable', 'string', 'max:100'],
            'card_number' => ['nullable', 'string', 'max:24'],
        ], [
            'sheba_number.required' => 'وارد کردن شماره شبا الزامی است.',
        ]);

        $iban = strtoupper(preg_replace('/\s+/', '', trim($data['sheba_number'])) ?? '');
        $settings = app(\Sazeh\Core\Contracts\PlatformSettingsContract::class);
        $requireIban = filter_var($settings->get('wallet_referral', 'require_iban_for_payout', true), FILTER_VALIDATE_BOOLEAN);
        if ($requireIban && !preg_match('/^IR\d{24}$/', $iban)) {
            return back()->withInput()->withErrors(['sheba_number' => 'شماره شبا باید با IR شروع شود و ۲۴ رقم عددی داشته باشد.']);
        }

        if (Schema::hasTable('users')) {
            $updates = ['updated_at' => now()];
            if (Schema::hasColumn('users', 'sheba_number')) {
                $updates['sheba_number'] = $iban;
            }
            if (Schema::hasColumn('users', 'bank_name')) {
                $updates['bank_name'] = trim((string) ($data['bank_name'] ?? '')) ?: null;
            }
            if (Schema::hasColumn('users', 'account_holder')) {
                $updates['account_holder'] = trim((string) ($data['account_holder'] ?? '')) ?: null;
            }
            if (Schema::hasColumn('users', 'card_number')) {
                $updates['card_number'] = preg_replace('/\D/', '', (string) ($data['card_number'] ?? '')) ?: null;
            }
            DB::table('users')->where('id', $userId)->update($updates);
        }

        return redirect()->route('customer.wallet')->with('status', 'اطلاعات حساب بانکی با موفقیت ذخیره شد.');
    }

    public function requestPayout(Request $request): RedirectResponse
    {
        $userId = (int) $request->user()->getAuthIdentifier();
        $svc = $this->customers->walletService();
        $account = $this->customers->ensureCustomerAccount($userId);

        if (!$svc || !$account) {
            return back()->withErrors(['payout' => 'حساب کیف پول برای شما یافت نشد.']);
        }

        $svc->releaseMaturedPendingCommissions((int) $account->id);

        $data = $request->validate([
            'amount_minor' => ['required', 'integer', 'min:1'],
            'iban' => ['required', 'string', 'max:40'],
        ], [
            'amount_minor.required' => 'مبلغ تسویه را وارد کنید.',
            'iban.required' => 'شماره شبا (IR...) الزامی است.',
        ]);

        $iban = strtoupper(preg_replace('/\s+/', '', trim($data['iban'])) ?? '');

        try {
            $payoutId = $svc->requestPayout((int) $account->id, (int) $data['amount_minor'], $iban);
        } catch (\Throwable $e) {
            return back()->withInput()->withErrors(['payout' => $e->getMessage()]);
        }

        return redirect()->route('customer.wallet')
            ->with('status', "درخواست تسویه حساب به مبلغ " . number_format((int) $data['amount_minor']) . " تومان (کد: PAY-{$payoutId}) ثبت شد.");
    }

    public function security(Request $request): View
    {
        $user = $request->user();
        $passwordMin = max(4, min(64, (int) config('sazeh.security.password_min', config('sazeh.password_min', 8))));

        return view('public-customer::customer.security', [
            'user' => $user,
            'passwordMin' => $passwordMin,
        ]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();
        $passwordMin = max(4, min(64, (int) config('sazeh.security.password_min', config('sazeh.password_min', 8))));

        $data = $request->validate([
            'password' => ['required', 'string', 'min:' . $passwordMin, 'confirmed'],
        ], [
            'password.required' => 'رمز عبور جدید را وارد کنید.',
            'password.min' => "رمز عبور باید حداقل {$passwordMin} کاراکتر باشد.",
            'password.confirmed' => 'تکرار رمز عبور یکسان نیست.',
        ]);

        $updates = ['password' => Hash::make($data['password'])];
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'password_changed_at')) {
            $updates['password_changed_at'] = now();
        }
        $user->forceFill($updates)->save();

        if ($request->boolean('logout_others')) {
            Auth::logoutOtherDevices($data['password']);
        }

        return redirect()->route('customer.security')->with('status', 'رمز عبور حساب شما با موفقیت به‌روزرسانی شد.');
    }

    public function showUpgrade(Request $request): View|RedirectResponse
    {
        if (!$this->customers->isPanelsEnabled() || !$this->customers->isMultiTenant()) {
            abort(404);
        }

        if ($this->customers->hasSaaSPanelContext($request->user())) {
            return redirect()->route('sazeh.home');
        }

        return view('public-customer::customer.upgrade', [
            'user' => $request->user(),
        ]);
    }

    public function upgradeToWorkspace(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($this->customers->hasSaaSPanelContext($user)) {
            return redirect()->route('sazeh.home');
        }

        $data = $request->validate([
            'workspace_name' => ['required', 'string', 'min:2', 'max:100'],
        ], [
            'workspace_name.required' => 'نام کسب‌وکار یا پنل جدید را وارد کنید.',
        ]);

        try {
            $ws = $this->customers->upgradeToWorkspace($user, $data['workspace_name']);
            if (class_exists(CurrentContext::class) && app()->bound(CurrentContext::class)) {
                app(CurrentContext::class)->enter($user, 'workspace:' . $ws->id);
            }
        } catch (SazehException $e) {
            return back()->withInput()->withErrors(['workspace_name' => $e->getMessage()]);
        }

        if (\Illuminate\Support\Facades\Route::has('panels.subscribe.index')) {
            return redirect()->route('panels.subscribe.index')
                ->with('status', 'فضای کاری شما ایجاد شد؛ اکنون می‌توانید پلن موردنظر را انتخاب کنید.');
        }

        return redirect()->route('sazeh.home')->with('status', 'پنل کسب‌وکار شما با موفقیت ایجاد شد.');
    }
}
