<?php

namespace App\Modules\Wallet\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Saas\PlatformConfig\Services\SettingsService;
use Sazeh\Core\Contracts\WalletReferralContract;
use Sazeh\Core\Services\WalletReferralService;

class WalletController extends Controller
{
    public function __construct(
        private readonly SettingsService $settings,
    ) {
    }

    private function walletService(): WalletReferralService
    {
        if (app()->bound(WalletReferralContract::class)) {
            $svc = app(WalletReferralContract::class);
            if ($svc instanceof WalletReferralService) {
                return $svc;
            }
        }

        return app(WalletReferralService::class);
    }

    private function redirectIfPublicCustomerWithoutContext(Request $request): ?RedirectResponse
    {
        if (!\Illuminate\Support\Facades\Route::has('customer.wallet')) {
            return null;
        }
        $user = $request->user();
        $ctx = app()->bound(\Sazeh\Core\Tenancy\CurrentContext::class)
            ? app(\Sazeh\Core\Tenancy\CurrentContext::class)
            : null;
        if ($user && $ctx && $ctx->available($user)->where('ok', true)->isEmpty()) {
            return redirect()->route('customer.wallet');
        }

        return null;
    }

    public function index(Request $request): View|RedirectResponse
    {
        if ($redir = $this->redirectIfPublicCustomerWithoutContext($request)) {
            return $redir;
        }
        $user = $request->user();
        $userId = (int) $user->getKey();
        $svc = $this->walletService();
        $account = $svc->ensureAccountForUser($userId);
        if ($account) {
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
                ->limit(60)
                ->get()
            : collect();

        $payoutRequests = ($account && Schema::hasTable('core_payout_requests'))
            ? DB::table('core_payout_requests')
                ->where('public_account_id', (int) $account->id)
                ->orderByDesc('id')
                ->limit(30)
                ->get()
            : collect();

        $totalEarned = (int) $transactions
            ->where('direction', 'credit')
            ->where('kind', 'referral_commission')
            ->sum('amount_minor');

        $totalPaidOut = (int) $payoutRequests
            ->where('status', 'paid')
            ->sum('amount_minor');

        $pendingPayoutSum = (int) $payoutRequests
            ->where('status', 'pending')
            ->sum('amount_minor');

        $referralCode = (string) ($account->referral_code ?? $user->referral_code ?? '');

        // لیست کاربران معرفی‌شده و خریدهای آن‌ها
        $referredUsers = collect();
        if (Schema::hasTable('users')) {
            $query = DB::table('users')->where('id', '!=', $userId);
            if (Schema::hasColumn('users', 'referred_by_user_id')) {
                $query->where('referred_by_user_id', $userId);
            } else {
                $query->whereRaw('1 = 0');
            }
            $rows = $query->orderByDesc('id')->limit(100)->get(['id', 'name', 'mobile', 'email', 'created_at']);

            $paidStatsByUser = [];
            if ($rows->isNotEmpty() && Schema::hasTable('panel_orders')) {
                $ids = $rows->pluck('id')->all();
                $orderRows = DB::table('panel_orders')
                    ->selectRaw('user_id, COUNT(*) as orders_count, COALESCE(SUM(total_amount), 0) as orders_sum')
                    ->whereIn('user_id', $ids)
                    ->where('status', 'paid')
                    ->groupBy('user_id')
                    ->get();
                foreach ($orderRows as $or) {
                    $paidStatsByUser[(int) $or->user_id] = [
                        'count' => (int) $or->orders_count,
                        'sum' => (int) $or->orders_sum,
                    ];
                }
            }

            $referredUsers = $rows->map(static function ($r) use ($paidStatsByUser) {
                $stat = $paidStatsByUser[(int) $r->id] ?? ['count' => 0, 'sum' => 0];
                $r->paid_orders_count = $stat['count'];
                $r->paid_orders_sum = $stat['sum'];
                return $r;
            });
        }

        $convertedCount = $referredUsers->filter(fn ($u) => (int) ($u->paid_orders_count ?? 0) > 0)->count();

        $cfg = [
            'wallet_enabled' => filter_var($this->settings->get('wallet_referral', 'wallet_enabled', true), FILTER_VALIDATE_BOOLEAN),
            'referral_enabled' => filter_var($this->settings->get('wallet_referral', 'referral_enabled', true), FILTER_VALIDATE_BOOLEAN),
            'commission_type' => (string) $this->settings->get('wallet_referral', 'referral_commission_type', 'percent'),
            'commission_value' => (float) $this->settings->get('wallet_referral', 'referral_commission_value', 5),
            'min_purchase_amount' => max(0, (int) $this->settings->get('wallet_referral', 'referral_min_purchase_amount', 0)),
            'scope' => (string) $this->settings->get('wallet_referral', 'referral_scope', 'all_orders'),
            'release_mode' => (string) $this->settings->get('wallet_referral', 'referral_release_mode', 'after_order_completion'),
            'hold_days' => max(0, min(365, (int) $this->settings->get('wallet_referral', 'referral_hold_days', 0))),
            'min_payout_amount' => max(0, (int) $this->settings->get('wallet_referral', 'min_payout_amount', 200000)),
            'require_iban' => filter_var($this->settings->get('wallet_referral', 'require_iban_for_payout', true), FILTER_VALIDATE_BOOLEAN),
        ];

        $userRow = Schema::hasTable('users')
            ? DB::table('users')->where('id', $userId)->first()
            : $user;

        return view('wallet::user.index', [
            'user' => $userRow,
            'account' => $account,
            'referralCode' => $referralCode,
            'inviteUrl' => $referralCode !== '' ? url('/register?ref=' . urlencode($referralCode)) : url('/register'),
            'availableBalance' => $availableBalance,
            'pendingBalance' => $pendingBalance,
            'totalEarned' => $totalEarned,
            'totalPaidOut' => $totalPaidOut,
            'pendingPayoutSum' => $pendingPayoutSum,
            'referredUsers' => $referredUsers,
            'convertedCount' => $convertedCount,
            'transactions' => $transactions,
            'payoutRequests' => $payoutRequests,
            'cfg' => $cfg,
        ]);
    }

    public function saveBankInfo(Request $request): RedirectResponse
    {
        if ($redir = $this->redirectIfPublicCustomerWithoutContext($request)) {
            return $redir;
        }

        $request->merge([
            'sheba_number' => \Sazeh\Core\Support\Identifier::toLatinDigits((string) $request->input('sheba_number', '')),
            'card_number' => \Sazeh\Core\Support\Identifier::toLatinDigits((string) $request->input('card_number', '')),
        ]);

        $userId = (int) $request->user()->getKey();
        $data = $request->validate([
            'sheba_number' => ['required', 'string', 'max:40'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'account_holder' => ['nullable', 'string', 'max:100'],
            'card_number' => ['nullable', 'string', 'max:24'],
        ], [
            'sheba_number.required' => 'وارد کردن شماره شبا الزامی است.',
        ]);

        $iban = strtoupper(preg_replace('/\s+/', '', trim($data['sheba_number'])) ?? '');
        $requireIban = filter_var($this->settings->get('wallet_referral', 'require_iban_for_payout', true), FILTER_VALIDATE_BOOLEAN);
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

        return back()->with('status', 'اطلاعات حساب بانکی و شماره شبا با موفقیت ذخیره شد.');
    }

    public function requestPayout(Request $request): RedirectResponse
    {
        if ($redir = $this->redirectIfPublicCustomerWithoutContext($request)) {
            return $redir;
        }
        $userId = (int) $request->user()->getKey();
        $svc = $this->walletService();
        $account = $svc->ensureAccountForUser($userId);

        if (!$account) {
            return back()->withErrors(['payout' => 'حساب کیف پول برای شما ایجاد نشد؛ لطفاً با پشتیبانی تماس بگیرید.']);
        }
        $svc->releaseMaturedPendingCommissions((int) $account->id);

        $request->merge([
            'amount_minor' => \Sazeh\Core\Support\Identifier::toLatinDigits((string) $request->input('amount_minor', '')),
            'iban' => \Sazeh\Core\Support\Identifier::toLatinDigits((string) $request->input('iban', '')),
        ]);

        $data = $request->validate([
            'amount_minor' => ['required', 'integer', 'min:1'],
            'iban' => ['required', 'string', 'max:40'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'account_holder' => ['nullable', 'string', 'max:100'],
        ], [
            'amount_minor.required' => 'مبلغ تسویه را وارد کنید.',
            'amount_minor.integer' => 'مبلغ تسویه باید عدد صحیح به تومان باشد.',
            'amount_minor.min' => 'مبلغ تسویه باید بزرگ‌تر از صفر باشد.',
            'iban.required' => 'شماره شبا (IR...) برای تسویه الزامی است.',
        ]);

        $iban = strtoupper(preg_replace('/\s+/', '', trim($data['iban'])) ?? '');

        try {
            $payoutId = $svc->requestPayout((int) $account->id, (int) $data['amount_minor'], $iban);
        } catch (\Throwable $e) {
            return back()->withInput()->withErrors(['payout' => $e->getMessage()]);
        }

        if (Schema::hasTable('users')) {
            $updates = ['updated_at' => now()];
            if (Schema::hasColumn('users', 'sheba_number')) {
                $updates['sheba_number'] = $iban;
            }
            if (Schema::hasColumn('users', 'bank_name') && trim((string) ($data['bank_name'] ?? '')) !== '') {
                $updates['bank_name'] = trim((string) $data['bank_name']);
            }
            if (Schema::hasColumn('users', 'account_holder') && trim((string) ($data['account_holder'] ?? '')) !== '') {
                $updates['account_holder'] = trim((string) $data['account_holder']);
            }
            DB::table('users')->where('id', $userId)->update($updates);
        }

        return redirect()
            ->route('sazeh.wallet.index')
            ->with('status', "درخواست تسویه حساب به مبلغ " . number_format((int) $data['amount_minor']) . " تومان (کد پیگیری سیستم: PAY-{$payoutId}) با موفقیت ثبت شد.");
    }
}
