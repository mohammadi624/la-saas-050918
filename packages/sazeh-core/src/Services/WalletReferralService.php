<?php

namespace Sazeh\Core\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Sazeh\Core\Contracts\PlatformSettingsContract;
use Sazeh\Core\Contracts\WalletReferralContract;

final class WalletReferralService implements WalletReferralContract
{
    public function __construct(
        private readonly PlatformSettingsContract $settings,
    ) {
    }

    public function generateUniqueReferralCode(): string
    {
        for ($i = 0; $i < 25; $i++) {
            $candidate = 'SZ' . strtoupper(Str::random(6));
            $existsInUsers = Schema::hasTable('users')
                && Schema::hasColumn('users', 'referral_code')
                && DB::table('users')->where('referral_code', $candidate)->exists();
            $existsInAccounts = Schema::hasTable('core_public_accounts')
                && DB::table('core_public_accounts')->where('referral_code', $candidate)->exists();

            if (!$existsInUsers && !$existsInAccounts) {
                return $candidate;
            }
        }

        return 'SZ' . strtoupper(substr(md5((string) microtime(true) . random_int(100, 999)), 0, 8));
    }

    public function findReferrerByCode(string $rawCode): ?array
    {
        $code = strtoupper(trim($rawCode));
        if ($code === '') {
            return null;
        }

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'referral_code')) {
            $user = DB::table('users')
                ->whereRaw('UPPER(TRIM(referral_code)) = ?', [$code])
                ->first();
            if ($user) {
                $acc = $this->ensureAccountForUser((int) $user->id);
                return [
                    'user_id' => (int) $user->id,
                    'account_id' => $acc ? (int) $acc->id : null,
                    'referral_code' => (string) ($acc->referral_code ?? $user->referral_code ?? $code),
                ];
            }
        }

        if (Schema::hasTable('core_public_accounts')) {
            $acc = DB::table('core_public_accounts')
                ->whereRaw('UPPER(TRIM(referral_code)) = ?', [$code])
                ->first();
            if ($acc) {
                return [
                    'user_id' => $acc->user_id ? (int) $acc->user_id : null,
                    'account_id' => (int) $acc->id,
                    'referral_code' => (string) $acc->referral_code,
                ];
            }
        }

        return null;
    }

    public function ensureAccountForUser(int $userId): ?object
    {
        if ($userId <= 0 || !Schema::hasTable('users') || !Schema::hasTable('core_public_accounts')) {
            return null;
        }

        $user = DB::table('users')->where('id', $userId)->first();
        if (!$user) {
            return null;
        }

        $account = DB::table('core_public_accounts')->where('user_id', $userId)->first();
        $userMobile = trim((string) ($user->mobile ?? ''));

        if (!$account && $userMobile !== '') {
            $byMobile = DB::table('core_public_accounts')->where('mobile', $userMobile)->first();
            if ($byMobile && (empty($byMobile->user_id) || (int) $byMobile->user_id === $userId)) {
                DB::table('core_public_accounts')->where('id', $byMobile->id)->update([
                    'user_id' => $userId,
                    'updated_at' => now(),
                ]);
                $account = DB::table('core_public_accounts')->where('id', $byMobile->id)->first();
            }
        }

        $refCode = trim((string) ($user->referral_code ?? ($account->referral_code ?? '')));
        if ($refCode === '') {
            $refCode = $this->generateUniqueReferralCode();
        } else {
            $refCode = strtoupper($refCode);
        }

        if (Schema::hasColumn('users', 'referral_code') && trim((string) ($user->referral_code ?? '')) !== $refCode) {
            try {
                DB::table('users')->where('id', $userId)->update([
                    'referral_code' => $refCode,
                    'updated_at' => now(),
                ]);
            } catch (\Throwable) {
            }
        }

        $referredByCode = null;
        if (!empty($user->referred_by_user_id) && Schema::hasColumn('users', 'referral_code')) {
            $referredByCode = DB::table('users')->where('id', (int) $user->referred_by_user_id)->value('referral_code');
        }

        $now = now();
        if (!$account) {
            $accMobile = $userMobile !== '' ? $userMobile : ('u' . $userId);
            if (DB::table('core_public_accounts')->where('mobile', $accMobile)->exists()) {
                $accMobile = 'u' . $userId . '_' . substr((string) time(), -4);
            }

            $accountId = DB::table('core_public_accounts')->insertGetId([
                'user_id' => $userId,
                'full_name' => trim((string) ($user->name ?? 'کاربر')) ?: 'کاربر',
                'mobile' => mb_substr($accMobile, 0, 20),
                'actor_type' => 'user',
                'referral_code' => $refCode,
                'referred_by_code' => $referredByCode ? strtoupper((string) $referredByCode) : null,
                'otp_verified' => !empty($user->mobile_verified_at) ? 1 : 0,
                'otp_verified_at' => $user->mobile_verified_at ?? null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $account = DB::table('core_public_accounts')->where('id', $accountId)->first();
        } else {
            $updates = [];
            if (trim((string) ($account->referral_code ?? '')) === '') {
                $updates['referral_code'] = $refCode;
            }
            if (empty($account->referred_by_code) && $referredByCode) {
                $updates['referred_by_code'] = strtoupper((string) $referredByCode);
            }
            if (!empty($updates)) {
                $updates['updated_at'] = $now;
                DB::table('core_public_accounts')->where('id', $account->id)->update($updates);
                $account = DB::table('core_public_accounts')->where('id', $account->id)->first();
            }
        }

        if ($account && Schema::hasTable('core_wallets')) {
            $hasWallet = DB::table('core_wallets')->where('public_account_id', $account->id)->exists();
            if (!$hasWallet) {
                DB::table('core_wallets')->insert([
                    'public_account_id' => $account->id,
                    'available_minor' => 0,
                    'pending_minor' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        return $account;
    }

    public function bindReferrerForNewUser(int $userId, ?string $submittedReferralCode): ?int
    {
        $account = $this->ensureAccountForUser($userId);
        $rawCode = strtoupper(trim((string) ($submittedReferralCode ?? '')));
        if ($rawCode === '') {
            return null;
        }

        $referrer = $this->findReferrerByCode($rawCode);
        if (!$referrer) {
            return null;
        }

        $referrerUserId = $referrer['user_id'] ?? null;
        if ($referrerUserId !== null && (int) $referrerUserId === $userId) {
            return null;
        }

        $refCode = strtoupper((string) ($referrer['referral_code'] ?? $rawCode));

        if ($referrerUserId !== null && Schema::hasTable('users') && Schema::hasColumn('users', 'referred_by_user_id')) {
            DB::table('users')->where('id', $userId)->update([
                'referred_by_user_id' => $referrerUserId,
                'updated_at' => now(),
            ]);
        }

        if ($account && Schema::hasTable('core_public_accounts')) {
            DB::table('core_public_accounts')->where('id', $account->id)->update([
                'referred_by_code' => $refCode,
                'updated_at' => now(),
            ]);
        }

        return $referrerUserId ? (int) $referrerUserId : null;
    }

    public function syncUserBalanceMirror(int $accountId): void
    {
        if (!Schema::hasTable('core_public_accounts') || !Schema::hasTable('core_wallets') || !Schema::hasTable('users')) {
            return;
        }

        $acc = DB::table('core_public_accounts')->where('id', $accountId)->first();
        if (!$acc || empty($acc->user_id)) {
            return;
        }

        $wallet = DB::table('core_wallets')->where('public_account_id', $accountId)->first();
        $available = (int) ($wallet->available_minor ?? 0);

        $earnedTotal = 0;
        if (Schema::hasTable('core_wallet_transactions')) {
            $earnedTotal = (int) DB::table('core_wallet_transactions')
                ->where('public_account_id', $accountId)
                ->where('direction', 'credit')
                ->where('kind', 'referral_commission')
                ->sum('amount_minor');
        }

        $updates = ['updated_at' => now()];
        if (Schema::hasColumn('users', 'referral_balance')) {
            $updates['referral_balance'] = $available;
        }
        if (Schema::hasColumn('users', 'referral_earned_total')) {
            $updates['referral_earned_total'] = $earnedTotal;
        }

        if (count($updates) > 1) {
            DB::table('users')->where('id', (int) $acc->user_id)->update($updates);
        }
    }

    public function credit(
        int $accountId,
        int $amountMinor,
        string $kind,
        string $referenceCode,
        string $description = '',
        bool $pending = false
    ): void {
        if ($amountMinor <= 0 || !Schema::hasTable('core_wallets')) {
            return;
        }

        DB::transaction(function () use ($accountId, $amountMinor, $kind, $referenceCode, $description, $pending) {
            if ($kind === 'referral_commission' && $referenceCode !== '' && Schema::hasTable('core_wallet_transactions')) {
                $alreadyAttributed = DB::table('core_wallet_transactions')
                    ->where('reference_code', $referenceCode)
                    ->where('kind', 'referral_commission')
                    ->lockForUpdate()
                    ->exists();
                if ($alreadyAttributed) {
                    return;
                }
            }

            $wallet = DB::table('core_wallets')->where('public_account_id', $accountId)->lockForUpdate()->first();
            $now = now();

            if (!$wallet) {
                $walletId = DB::table('core_wallets')->insertGetId([
                    'public_account_id' => $accountId,
                    'available_minor' => $pending ? 0 : $amountMinor,
                    'pending_minor' => $pending ? $amountMinor : 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                $walletId = $wallet->id;
                DB::table('core_wallets')->where('id', $walletId)->update([
                    'available_minor' => $wallet->available_minor + ($pending ? 0 : $amountMinor),
                    'pending_minor' => $wallet->pending_minor + ($pending ? $amountMinor : 0),
                    'updated_at' => $now,
                ]);
            }

            DB::table('core_wallet_transactions')->insert([
                'wallet_id' => $walletId,
                'public_account_id' => $accountId,
                'kind' => $kind,
                'direction' => 'credit',
                'amount_minor' => $amountMinor,
                'status' => $pending ? 'pending' : 'released',
                'reference_code' => $referenceCode,
                'description' => mb_substr($description, 0, 250),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        });

        $this->syncUserBalanceMirror($accountId);
    }

    public function attributeCommissionForUserOrder(
        int $buyerUserId,
        int $orderAmountMinor,
        string $referenceCode,
        string $payableType = 'panel_purchase',
        bool $isFirstPaidOrder = true
    ): ?int {
        if ($buyerUserId <= 0 || $orderAmountMinor <= 0) {
            return null;
        }

        $scope = (string) $this->settings->get('wallet_referral', 'referral_scope', 'all_orders');
        if ($scope === 'first_order' && !$isFirstPaidOrder) {
            return null;
        }

        $referralCode = null;
        $referrerUserId = null;

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'referred_by_user_id')) {
            $buyer = DB::table('users')->where('id', $buyerUserId)->first();
            if ($buyer && !empty($buyer->referred_by_user_id)) {
                $referrerUserId = (int) $buyer->referred_by_user_id;
                if ($referrerUserId === $buyerUserId) {
                    return null;
                }
                $refAcc = $this->ensureAccountForUser($referrerUserId);
                $referralCode = $refAcc?->referral_code ?? DB::table('users')->where('id', $referrerUserId)->value('referral_code');
            }
        }

        if (!$referralCode && Schema::hasTable('core_public_accounts')) {
            $buyerAcc = DB::table('core_public_accounts')->where('user_id', $buyerUserId)->first();
            if ($buyerAcc && !empty($buyerAcc->referred_by_code)) {
                $referralCode = (string) $buyerAcc->referred_by_code;
            }
        }

        if (!is_string($referralCode) || trim($referralCode) === '') {
            return null;
        }

        $resolvedRef = $this->findReferrerByCode($referralCode);
        if (!$resolvedRef || ($resolvedRef['user_id'] !== null && (int) $resolvedRef['user_id'] === $buyerUserId)) {
            return null;
        }

        return $this->attributeReferralCommission($referralCode, $orderAmountMinor, $referenceCode, $payableType);
    }

    public function attributeReferralCommission(
        string $referralCode,
        int $orderAmountMinor,
        string $referenceCode,
        string $payableType = 'domain_order'
    ): ?int {
        $walletEnabled = filter_var($this->settings->get('wallet_referral', 'wallet_enabled', true), FILTER_VALIDATE_BOOLEAN);
        $enabled = filter_var($this->settings->get('wallet_referral', 'referral_enabled', true), FILTER_VALIDATE_BOOLEAN);
        if (!$walletEnabled || !$enabled || $orderAmountMinor <= 0) {
            return null;
        }

        $minPurchase = max(0, (int) $this->settings->get('wallet_referral', 'referral_min_purchase_amount', 0));
        if ($minPurchase > 0 && $orderAmountMinor < $minPurchase) {
            return 0;
        }

        $scope = (string) $this->settings->get('wallet_referral', 'referral_scope', 'all_orders');
        if ($scope === 'panel_purchase_only' && !str_starts_with($payableType, 'panel_')) {
            return null;
        }

        if (Schema::hasTable('core_wallet_transactions')) {
            $alreadyAttributed = DB::table('core_wallet_transactions')
                ->where('reference_code', $referenceCode)
                ->where('kind', 'referral_commission')
                ->exists();
            if ($alreadyAttributed) {
                return null;
            }
        }

        $resolved = $this->findReferrerByCode($referralCode);
        if (!$resolved || empty($resolved['account_id'])) {
            return null;
        }
        $referrerAccountId = (int) $resolved['account_id'];

        $type = (string) $this->settings->get('wallet_referral', 'referral_commission_type', 'percent');
        $val = (float) $this->settings->get('wallet_referral', 'referral_commission_value', 5);
        $commission = $type === 'fixed'
            ? (int) round(max(0, $val))
            : (int) round(($orderAmountMinor * max(0, min(100, $val))) / 100);

        if ($commission <= 0) {
            return 0;
        }

        $releaseMode = (string) $this->settings->get('wallet_referral', 'referral_release_mode', 'after_order_completion');
        $holdDays = max(0, min(365, (int) $this->settings->get('wallet_referral', 'referral_hold_days', 0)));
        $isPending = $holdDays > 0 || $releaseMode !== 'instant_on_paid';
        $desc = "پورسانت معرفی تراکنش {$referenceCode}";
        if ($holdDays > 0) {
            $desc .= " (آزادسازی خودکار {$holdDays} روز پس از خرید)";
        }

        $this->credit(
            $referrerAccountId,
            $commission,
            'referral_commission',
            $referenceCode,
            $desc,
            $isPending
        );

        return $commission;
    }

    public function releasePendingByReference(string $referenceCode): int
    {
        if (!Schema::hasTable('core_wallet_transactions')) {
            return 0;
        }

        $touchedAccounts = [];
        $releasedTotal = DB::transaction(function () use ($referenceCode, &$touchedAccounts) {
            $txs = DB::table('core_wallet_transactions')
                ->where('reference_code', $referenceCode)
                ->where('status', 'pending')
                ->lockForUpdate()
                ->get();

            $total = 0;
            foreach ($txs as $tx) {
                $walletRow = DB::table('core_wallets')->where('id', $tx->wallet_id)->lockForUpdate()->first();
                if ($walletRow) {
                    DB::table('core_wallets')
                        ->where('id', $tx->wallet_id)
                        ->update([
                            'available_minor' => (int) $walletRow->available_minor + (int) $tx->amount_minor,
                            'pending_minor' => max(0, (int) $walletRow->pending_minor - (int) $tx->amount_minor),
                            'updated_at' => now(),
                        ]);
                }

                DB::table('core_wallet_transactions')
                    ->where('id', $tx->id)
                    ->update(['status' => 'released', 'updated_at' => now()]);

                $touchedAccounts[(int) $tx->public_account_id] = true;
                $total += (int) $tx->amount_minor;
            }

            return $total;
        });

        foreach (array_keys($touchedAccounts) as $accId) {
            $this->syncUserBalanceMirror($accId);
        }

        return $releasedTotal;
    }

    public function releaseMaturedPendingCommissions(?int $publicAccountId = null): int
    {
        if (!Schema::hasTable('core_wallet_transactions')) {
            return 0;
        }
        $holdDays = max(0, min(365, (int) $this->settings->get('wallet_referral', 'referral_hold_days', 0)));
        if ($holdDays <= 0) {
            return 0;
        }
        $cutoff = now()->subDays($holdDays);
        $query = DB::table('core_wallet_transactions')
            ->where('kind', 'referral_commission')
            ->where('direction', 'credit')
            ->where('status', 'pending')
            ->where('created_at', '<=', $cutoff);
        if ($publicAccountId !== null && $publicAccountId > 0) {
            $query->where('public_account_id', $publicAccountId);
        }
        $ids = $query->pluck('id')->all();
        $total = 0;
        foreach ($ids as $id) {
            $total += $this->releasePendingTransaction((int) $id);
        }
        return $total;
    }

    public function releasePendingTransaction(int $txId): int
    {
        if (!Schema::hasTable('core_wallet_transactions')) {
            return 0;
        }

        $accountId = 0;
        $amount = DB::transaction(function () use ($txId, &$accountId) {
            $tx = DB::table('core_wallet_transactions')
                ->where('id', $txId)
                ->where('status', 'pending')
                ->lockForUpdate()
                ->first();

            if (!$tx) {
                return 0;
            }

            $walletRow = DB::table('core_wallets')->where('id', $tx->wallet_id)->lockForUpdate()->first();
            if ($walletRow) {
                DB::table('core_wallets')
                    ->where('id', $tx->wallet_id)
                    ->update([
                        'available_minor' => (int) $walletRow->available_minor + (int) $tx->amount_minor,
                        'pending_minor' => max(0, (int) $walletRow->pending_minor - (int) $tx->amount_minor),
                        'updated_at' => now(),
                    ]);
            }

            DB::table('core_wallet_transactions')
                ->where('id', $tx->id)
                ->update(['status' => 'released', 'updated_at' => now()]);

            $accountId = (int) $tx->public_account_id;

            return (int) $tx->amount_minor;
        });

        if ($accountId > 0) {
            $this->syncUserBalanceMirror($accountId);
        }

        return $amount;
    }

    public function requestPayout(int $accountId, int $amountMinor, string $iban): int
    {
        $walletEnabled = filter_var($this->settings->get('wallet_referral', 'wallet_enabled', true), FILTER_VALIDATE_BOOLEAN);
        if (!$walletEnabled) {
            throw new \RuntimeException('سیستم کیف پول و تسویه حساب در تنظیمات پلتفرم غیرفعال شده است.');
        }

        $minAmount = max(0, (int) $this->settings->get('wallet_referral', 'min_payout_amount', 200000));
        if ($amountMinor < $minAmount) {
            throw new \InvalidArgumentException('حداقل مبلغ تسویه ' . number_format($minAmount) . ' تومان است.');
        }

        $cleanIban = strtoupper(preg_replace('/\s+/', '', trim($iban)) ?? '');
        $requireIban = filter_var($this->settings->get('wallet_referral', 'require_iban_for_payout', true), FILTER_VALIDATE_BOOLEAN);
        if ($requireIban && !preg_match('/^IR\d{24}$/', $cleanIban)) {
            throw new \InvalidArgumentException('شماره شبا باید با IR شروع شده و دقیقاً ۲۴ رقم عددی داشته باشد.');
        }
        if ($cleanIban === '') {
            throw new \InvalidArgumentException('لطفاً شماره شبا یا حساب مقصد را وارد کنید.');
        }

        $payoutId = DB::transaction(function () use ($accountId, $amountMinor, $cleanIban) {
            $wallet = DB::table('core_wallets')->where('public_account_id', $accountId)->lockForUpdate()->first();
            if (!$wallet || (int) $wallet->available_minor < $amountMinor) {
                throw new \RuntimeException('موجودی قابل برداشت کیف پول کافی نیست.');
            }

            $now = now();
            DB::table('core_wallets')->where('id', $wallet->id)->update([
                'available_minor' => (int) $wallet->available_minor - $amountMinor,
                'updated_at' => $now,
            ]);

            $id = DB::table('core_payout_requests')->insertGetId([
                'public_account_id' => $accountId,
                'amount_minor' => $amountMinor,
                'iban' => $cleanIban,
                'status' => 'pending',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('core_wallet_transactions')->insert([
                'wallet_id' => $wallet->id,
                'public_account_id' => $accountId,
                'kind' => 'payout_debit',
                'direction' => 'debit',
                'amount_minor' => $amountMinor,
                'status' => 'released',
                'reference_code' => 'PAY-' . $id,
                'description' => 'درخواست تسویه به شبا ' . $cleanIban,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            return $id;
        });

        $this->syncUserBalanceMirror($accountId);

        return $payoutId;
    }

    public function approvePayout(int $payoutId, ?string $trackingCode = null, ?string $adminNote = null): bool
    {
        if (!Schema::hasTable('core_payout_requests')) {
            return false;
        }

        return DB::transaction(function () use ($payoutId, $trackingCode, $adminNote) {
            $row = DB::table('core_payout_requests')->where('id', $payoutId)->lockForUpdate()->first();
            if (!$row || $row->status !== 'pending') {
                return false;
            }

            DB::table('core_payout_requests')->where('id', $payoutId)->update([
                'status' => 'paid',
                'tracking_code' => trim((string) $trackingCode) !== '' ? trim((string) $trackingCode) : null,
                'admin_note' => trim((string) $adminNote) !== '' ? trim((string) $adminNote) : null,
                'updated_at' => now(),
            ]);

            return true;
        });
    }

    public function rejectPayout(int $payoutId, ?string $adminNote = null): bool
    {
        if (!Schema::hasTable('core_payout_requests') || !Schema::hasTable('core_wallets')) {
            return false;
        }

        $accountId = 0;
        $ok = DB::transaction(function () use ($payoutId, $adminNote, &$accountId) {
            $row = DB::table('core_payout_requests')->where('id', $payoutId)->lockForUpdate()->first();
            if (!$row || $row->status !== 'pending') {
                return false;
            }

            $now = now();
            DB::table('core_payout_requests')->where('id', $payoutId)->update([
                'status' => 'rejected',
                'admin_note' => trim((string) $adminNote) !== '' ? trim((string) $adminNote) : 'رد درخواست و برگشت وجه به کیف پول',
                'updated_at' => $now,
            ]);

            $accountId = (int) $row->public_account_id;
            $wallet = DB::table('core_wallets')->where('public_account_id', $accountId)->lockForUpdate()->first();
            $amountMinor = (int) $row->amount_minor;

            if (!$wallet) {
                $walletId = DB::table('core_wallets')->insertGetId([
                    'public_account_id' => $accountId,
                    'available_minor' => $amountMinor,
                    'pending_minor' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                $walletId = $wallet->id;
                DB::table('core_wallets')->where('id', $walletId)->update([
                    'available_minor' => (int) $wallet->available_minor + $amountMinor,
                    'updated_at' => $now,
                ]);
            }

            DB::table('core_wallet_transactions')->insert([
                'wallet_id' => $walletId,
                'public_account_id' => $accountId,
                'kind' => 'payout_refund',
                'direction' => 'credit',
                'amount_minor' => $amountMinor,
                'status' => 'released',
                'reference_code' => 'REFUND-PAY-' . $payoutId,
                'description' => 'بازگشت وجه درخواست تسویه ردشده #' . $payoutId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            return true;
        });

        if ($ok && $accountId > 0) {
            $this->syncUserBalanceMirror($accountId);
        }

        return $ok;
    }

    public function getAvailableBalanceForUser(int $userId): int
    {
        if ($userId <= 0 || ! Schema::hasTable('core_public_accounts') || ! Schema::hasTable('core_wallets')) {
            return 0;
        }

        $acc = DB::table('core_public_accounts')->where('user_id', $userId)->first(['id']);
        if (! $acc) {
            return 0;
        }

        return max(0, (int) DB::table('core_wallets')->where('public_account_id', (int) $acc->id)->value('available_minor'));
    }

    public function getPendingBalanceForUser(int $userId): int
    {
        if ($userId <= 0 || ! Schema::hasTable('core_public_accounts') || ! Schema::hasTable('core_wallets')) {
            return 0;
        }

        $acc = DB::table('core_public_accounts')->where('user_id', $userId)->first(['id']);
        if (! $acc) {
            return 0;
        }

        return max(0, (int) DB::table('core_wallets')->where('public_account_id', (int) $acc->id)->value('pending_minor'));
    }

    public function creditForUser(
        int $userId,
        int $amountMinor,
        string $kind,
        string $referenceCode,
        string $description = '',
        bool $pending = false
    ): bool {
        if ($userId <= 0 || $amountMinor <= 0) {
            return false;
        }

        $account = $this->ensureAccountForUser($userId);
        if (! $account) {
            return false;
        }

        $this->credit((int) $account->id, $amountMinor, $kind, $referenceCode, $description, $pending);

        return true;
    }

    public function debitForUser(
        int $userId,
        int $amountMinor,
        string $kind,
        string $referenceCode,
        string $description = ''
    ): bool {
        if ($amountMinor <= 0) {
            return true;
        }
        if ($userId <= 0 || ! Schema::hasTable('core_wallets')) {
            return false;
        }

        $account = $this->ensureAccountForUser($userId);
        if (! $account) {
            throw new \RuntimeException('حساب کیف پول کاربر یافت نشد.');
        }

        $accountId = (int) $account->id;

        DB::transaction(function () use ($accountId, $amountMinor, $kind, $referenceCode, $description): void {
            if ($referenceCode !== '' && Schema::hasTable('core_wallet_transactions')) {
                $already = DB::table('core_wallet_transactions')
                    ->where('public_account_id', $accountId)
                    ->where('kind', $kind)
                    ->where('direction', 'debit')
                    ->where('reference_code', $referenceCode)
                    ->exists();
                if ($already) {
                    return;
                }
            }

            $wallet = DB::table('core_wallets')->where('public_account_id', $accountId)->lockForUpdate()->first();
            if (! $wallet || (int) $wallet->available_minor < $amountMinor) {
                throw new \RuntimeException('موجودی قابل برداشت کیف پول کافی نیست.');
            }

            $now = now();
            DB::table('core_wallets')->where('id', $wallet->id)->update([
                'available_minor' => (int) $wallet->available_minor - $amountMinor,
                'updated_at' => $now,
            ]);

            if (Schema::hasTable('core_wallet_transactions')) {
                DB::table('core_wallet_transactions')->insert([
                    'wallet_id' => $wallet->id,
                    'public_account_id' => $accountId,
                    'kind' => $kind,
                    'direction' => 'debit',
                    'amount_minor' => $amountMinor,
                    'status' => 'released',
                    'reference_code' => $referenceCode,
                    'description' => mb_substr($description, 0, 250),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        });

        $this->syncUserBalanceMirror($accountId);

        return true;
    }

    public function refundToUserWallet(
        int $userId,
        int $amountMinor,
        string $referenceCode,
        string $description = ''
    ): bool {
        if ($userId <= 0 || $amountMinor <= 0) {
            return false;
        }

        $account = $this->ensureAccountForUser($userId);
        if (! $account) {
            return false;
        }

        $refundRef = str_starts_with($referenceCode, 'REFUND-')
            ? $referenceCode
            : ('REFUND-' . $referenceCode);

        if (Schema::hasTable('core_wallet_transactions')) {
            $already = DB::table('core_wallet_transactions')
                ->where('public_account_id', (int) $account->id)
                ->where('kind', 'order_refund')
                ->where('reference_code', $refundRef)
                ->exists();
            if ($already) {
                return false;
            }
        }

        $desc = trim($description) !== '' ? $description : ('بازگشت وجه سفارش ' . $referenceCode);
        $this->credit((int) $account->id, $amountMinor, 'order_refund', $refundRef, $desc, false);

        return true;
    }
}
