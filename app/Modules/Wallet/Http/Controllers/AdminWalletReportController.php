<?php

namespace App\Modules\Wallet\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Saas\PlatformConfig\Models\SettingAuditLog;
use Saas\PlatformConfig\Services\SettingsService;
use Sazeh\Core\Contracts\WalletReferralContract;
use Sazeh\Core\Services\WalletReferralService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminWalletReportController extends Controller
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

    private function writeAudit(string $key, mixed $old, mixed $new, string $reason): void
    {
        try {
            if (!class_exists(SettingAuditLog::class)) {
                return;
            }
            SettingAuditLog::create([
                'actor_id' => auth()->id(),
                'actor_role' => 'admin',
                'ip_address' => request()->ip(),
                'scope' => 'platform',
                'group_name' => 'wallet_referral',
                'setting_key' => $key,
                'old_value_masked' => mb_substr((string) ($old ?? 'null'), 0, 250),
                'new_value_masked' => mb_substr((string) ($new ?? 'null'), 0, 250),
                'reason' => mb_substr($reason, 0, 490),
            ]);
        } catch (\Throwable) {
        }
    }

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'all');
        $tab = (string) $request->query('tab', 'payouts');
        $this->walletService()->releaseMaturedPendingCommissions();

        $kpis = [
            'released_commissions' => 0,
            'pending_commissions' => 0,
            'pending_commissions_count' => 0,
            'pending_payouts_sum' => 0,
            'pending_payouts_count' => 0,
            'paid_payouts_sum' => 0,
            'paid_payouts_count' => 0,
            'total_referrals' => 0,
            'converted_buyers' => 0,
            'min_purchase_amount' => max(0, (int) $this->settings->get('wallet_referral', 'referral_min_purchase_amount', 0)),
            'min_payout_amount' => max(0, (int) $this->settings->get('wallet_referral', 'min_payout_amount', 200000)),
            'hold_days' => max(0, min(365, (int) $this->settings->get('wallet_referral', 'referral_hold_days', 0))),
        ];

        if (Schema::hasTable('core_wallet_transactions')) {
            $kpis['released_commissions'] = (int) DB::table('core_wallet_transactions')
                ->where('kind', 'referral_commission')
                ->where('status', 'released')
                ->sum('amount_minor');
            $kpis['pending_commissions'] = (int) DB::table('core_wallet_transactions')
                ->where('kind', 'referral_commission')
                ->where('status', 'pending')
                ->sum('amount_minor');
            $kpis['pending_commissions_count'] = (int) DB::table('core_wallet_transactions')
                ->where('kind', 'referral_commission')
                ->where('status', 'pending')
                ->count();
        }

        if (Schema::hasTable('core_payout_requests')) {
            $kpis['pending_payouts_sum'] = (int) DB::table('core_payout_requests')->where('status', 'pending')->sum('amount_minor');
            $kpis['pending_payouts_count'] = (int) DB::table('core_payout_requests')->where('status', 'pending')->count();
            $kpis['paid_payouts_sum'] = (int) DB::table('core_payout_requests')->where('status', 'paid')->sum('amount_minor');
            $kpis['paid_payouts_count'] = (int) DB::table('core_payout_requests')->where('status', 'paid')->count();
        }

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'referred_by_user_id')) {
            $kpis['total_referrals'] = (int) DB::table('users')->whereNotNull('referred_by_user_id')->count();
            if (Schema::hasTable('panel_orders')) {
                $kpis['converted_buyers'] = (int) DB::table('panel_orders')
                    ->join('users', 'users.id', '=', 'panel_orders.user_id')
                    ->whereNotNull('users.referred_by_user_id')
                    ->where('panel_orders.status', 'paid')
                    ->distinct()
                    ->count('panel_orders.user_id');
            }
        }

        // ۱) درخواست‌های تسویه حساب
        $payouts = collect();
        if (Schema::hasTable('core_payout_requests')) {
            $pq = DB::table('core_payout_requests as pr')
                ->leftJoin('core_public_accounts as pa', 'pa.id', '=', 'pr.public_account_id')
                ->leftJoin('users as u', 'u.id', '=', 'pa.user_id')
                ->select([
                    'pr.*',
                    'pa.full_name as account_name',
                    'pa.mobile as account_mobile',
                    'pa.referral_code as referral_code',
                    'u.id as user_id',
                    'u.name as user_name',
                    'u.mobile as user_mobile',
                    'u.bank_name as bank_name',
                    'u.account_holder as account_holder',
                ]);

            if (in_array($status, ['pending', 'paid', 'rejected'], true)) {
                $pq->where('pr.status', $status);
            }
            if ($q !== '') {
                $like = '%' . $q . '%';
                $pq->where(function ($w) use ($like) {
                    $w->where('pr.iban', 'like', $like)
                        ->orWhere('pr.tracking_code', 'like', $like)
                        ->orWhere('pa.full_name', 'like', $like)
                        ->orWhere('pa.mobile', 'like', $like)
                        ->orWhere('pa.referral_code', 'like', $like)
                        ->orWhere('u.name', 'like', $like)
                        ->orWhere('u.mobile', 'like', $like);
                });
            }

            $payouts = $pq->orderByRaw("CASE WHEN pr.status = 'pending' THEN 0 ELSE 1 END")
                ->orderByDesc('pr.id')
                ->limit(150)
                ->get();
        }

        // ۲) پورسانت‌های معلق در انتظار آزادسازی
        $pendingTransactions = collect();
        if (Schema::hasTable('core_wallet_transactions')) {
            $ptq = DB::table('core_wallet_transactions as wt')
                ->leftJoin('core_public_accounts as pa', 'pa.id', '=', 'wt.public_account_id')
                ->leftJoin('users as u', 'u.id', '=', 'pa.user_id')
                ->where('wt.status', 'pending')
                ->select([
                    'wt.*',
                    'pa.full_name as account_name',
                    'pa.mobile as account_mobile',
                    'pa.referral_code as referral_code',
                    'u.name as user_name',
                    'u.mobile as user_mobile',
                ]);
            if ($q !== '') {
                $like = '%' . $q . '%';
                $ptq->where(function ($w) use ($like) {
                    $w->where('wt.reference_code', 'like', $like)
                        ->orWhere('pa.full_name', 'like', $like)
                        ->orWhere('pa.referral_code', 'like', $like)
                        ->orWhere('u.name', 'like', $like);
                });
            }
            $pendingTransactions = $ptq->orderByDesc('wt.id')->limit(100)->get();
        }

        // ۳) گزارش عملکرد معرف‌ها
        $referrerLeaderboard = collect();
        if (Schema::hasTable('core_public_accounts')) {
            $accounts = DB::table('core_public_accounts as pa')
                ->leftJoin('users as u', 'u.id', '=', 'pa.user_id')
                ->leftJoin('core_wallets as w', 'w.public_account_id', '=', 'pa.id')
                ->select([
                    'pa.id as account_id',
                    'pa.user_id',
                    'pa.full_name',
                    'pa.mobile as acc_mobile',
                    'pa.referral_code',
                    'u.name as user_name',
                    'u.mobile as user_mobile',
                    DB::raw('COALESCE(w.available_minor, 0) as available_minor'),
                    DB::raw('COALESCE(w.pending_minor, 0) as pending_minor'),
                ])
                ->get();

            $invitedCounts = [];
            $convertedCounts = [];
            $referredOrderSums = [];
            if (Schema::hasTable('users') && Schema::hasColumn('users', 'referred_by_user_id')) {
                $invRows = DB::table('users')
                    ->selectRaw('referred_by_user_id, COUNT(*) as cnt')
                    ->whereNotNull('referred_by_user_id')
                    ->groupBy('referred_by_user_id')
                    ->get();
                foreach ($invRows as $ir) {
                    $invitedCounts[(int) $ir->referred_by_user_id] = (int) $ir->cnt;
                }
                if (Schema::hasTable('panel_orders')) {
                    $ordRows = DB::table('panel_orders as po')
                        ->join('users as bu', 'bu.id', '=', 'po.user_id')
                        ->whereNotNull('bu.referred_by_user_id')
                        ->where('po.status', 'paid')
                        ->selectRaw('bu.referred_by_user_id as ref_uid, COUNT(DISTINCT po.user_id) as buyers_cnt, COALESCE(SUM(po.total_amount), 0) as ord_sum')
                        ->groupBy('bu.referred_by_user_id')
                        ->get();
                    foreach ($ordRows as $or) {
                        $convertedCounts[(int) $or->ref_uid] = (int) $or->buyers_cnt;
                        $referredOrderSums[(int) $or->ref_uid] = (int) $or->ord_sum;
                    }
                }
            }

            $earnedByAcc = [];
            if (Schema::hasTable('core_wallet_transactions')) {
                $txSums = DB::table('core_wallet_transactions')
                    ->where('kind', 'referral_commission')
                    ->where('direction', 'credit')
                    ->selectRaw('public_account_id, COALESCE(SUM(amount_minor), 0) as total_earned')
                    ->groupBy('public_account_id')
                    ->get();
                foreach ($txSums as $ts) {
                    $earnedByAcc[(int) $ts->public_account_id] = (int) $ts->total_earned;
                }
            }

            $paidOutByAcc = [];
            if (Schema::hasTable('core_payout_requests')) {
                $poSums = DB::table('core_payout_requests')
                    ->where('status', 'paid')
                    ->selectRaw('public_account_id, COALESCE(SUM(amount_minor), 0) as total_paid')
                    ->groupBy('public_account_id')
                    ->get();
                foreach ($poSums as $ps) {
                    $paidOutByAcc[(int) $ps->public_account_id] = (int) $ps->total_paid;
                }
            }

            $referrerLeaderboard = $accounts->map(static function ($a) use ($invitedCounts, $convertedCounts, $referredOrderSums, $earnedByAcc, $paidOutByAcc) {
                $uid = (int) ($a->user_id ?? 0);
                $aid = (int) $a->account_id;
                $a->display_name = trim((string) ($a->user_name ?: $a->full_name ?: 'کاربر'));
                $a->display_mobile = trim((string) ($a->user_mobile ?: $a->acc_mobile ?: '—'));
                $a->invited_count = $uid > 0 ? ($invitedCounts[$uid] ?? 0) : 0;
                $a->converted_buyers = $uid > 0 ? ($convertedCounts[$uid] ?? 0) : 0;
                $a->referred_orders_sum = $uid > 0 ? ($referredOrderSums[$uid] ?? 0) : 0;
                $a->total_earned = $earnedByAcc[$aid] ?? 0;
                $a->total_paid_out = $paidOutByAcc[$aid] ?? 0;
                return $a;
            })->filter(function ($a) use ($q) {
                $hasActivity = $a->invited_count > 0 || $a->total_earned > 0 || $a->available_minor > 0 || $a->pending_minor > 0 || $a->total_paid_out > 0;
                if (!$hasActivity) {
                    return false;
                }
                if ($q === '') {
                    return true;
                }
                $nq = mb_strtolower($q);
                return str_contains(mb_strtolower($a->display_name), $nq)
                    || str_contains(mb_strtolower($a->display_mobile), $nq)
                    || str_contains(mb_strtolower((string) $a->referral_code), $nq);
            })->sortByDesc(fn ($a) => [$a->total_earned, $a->invited_count, $a->available_minor])->values();
        }

        // ۴) دفتر کل تراکنش‌های کیف پول
        $ledger = collect();
        if (Schema::hasTable('core_wallet_transactions')) {
            $lq = DB::table('core_wallet_transactions as wt')
                ->leftJoin('core_public_accounts as pa', 'pa.id', '=', 'wt.public_account_id')
                ->leftJoin('users as u', 'u.id', '=', 'pa.user_id')
                ->select([
                    'wt.*',
                    'pa.full_name as account_name',
                    'pa.referral_code as referral_code',
                    'u.name as user_name',
                    'u.mobile as user_mobile',
                ]);
            if ($q !== '') {
                $like = '%' . $q . '%';
                $lq->where(function ($w) use ($like) {
                    $w->where('wt.reference_code', 'like', $like)
                        ->orWhere('wt.description', 'like', $like)
                        ->orWhere('pa.full_name', 'like', $like)
                        ->orWhere('pa.referral_code', 'like', $like)
                        ->orWhere('u.name', 'like', $like);
                });
            }
            $ledger = $lq->orderByDesc('wt.id')->limit(120)->get();
        }

        return view('wallet::admin.reports', [
            'kpis' => $kpis,
            'payouts' => $payouts,
            'pendingTransactions' => $pendingTransactions,
            'referrerLeaderboard' => $referrerLeaderboard,
            'ledger' => $ledger,
            'q' => $q,
            'status' => $status,
            'tab' => $tab,
        ]);
    }

    public function approvePayout(Request $request, int $payout): RedirectResponse
    {
        $data = $request->validate([
            'tracking_code' => ['required', 'string', 'max:64'],
            'admin_note' => ['nullable', 'string', 'max:500'],
        ], [
            'tracking_code.required' => 'وارد کردن شماره پیگیری بانکی برای ثبت تسویه الزامی است.',
        ]);

        $ok = $this->walletService()->approvePayout($payout, $data['tracking_code'], $data['admin_note'] ?? null);
        if (!$ok) {
            return back()->withErrors(['payout' => 'درخواست تسویه یافت نشد یا قبلاً تعیین تکلیف شده است.']);
        }

        $this->writeAudit("payout.{$payout}.status", 'pending', 'paid', 'پرداخت تسویه حساب با کد پیگیری ' . $data['tracking_code']);

        return redirect()
            ->route('admin.wallet-reports.index', ['tab' => 'payouts'])
            ->with('status', "درخواست تسویه #{$payout} با کد پیگیری «{$data['tracking_code']}» پرداخت و بسته شد.");
    }

    public function rejectPayout(Request $request, int $payout): RedirectResponse
    {
        $data = $request->validate([
            'admin_note' => ['nullable', 'string', 'max:500'],
        ]);

        $reason = trim((string) ($data['admin_note'] ?? 'رد درخواست و برگشت وجه به کیف پول'));
        $ok = $this->walletService()->rejectPayout($payout, $reason);
        if (!$ok) {
            return back()->withErrors(['payout' => 'درخواست تسویه یافت نشد یا قبلاً تعیین تکلیف شده است.']);
        }

        $this->writeAudit("payout.{$payout}.status", 'pending', 'rejected', $reason);

        return redirect()
            ->route('admin.wallet-reports.index', ['tab' => 'payouts'])
            ->with('status', "درخواست تسویه #{$payout} رد شد و مبلغ به موجودی قابل برداشت کیف پول کاربر برگشت داده شد.");
    }

    public function releaseTransaction(int $tx): RedirectResponse
    {
        $released = $this->walletService()->releasePendingTransaction($tx);
        if ($released <= 0) {
            return back()->withErrors(['release' => 'تراکنش معلق معتبری برای آزادسازی یافت نشد.']);
        }

        $this->writeAudit("tx.{$tx}.release", 'pending', 'released', 'آزادسازی دستی پورسانت معرف به موجودی قابل برداشت');

        return redirect()
            ->route('admin.wallet-reports.index', ['tab' => 'pending'])
            ->with('status', 'مبلغ ' . number_format($released) . ' تومان به موجودی قابل برداشت کیف پول معرف آزاد شد.');
    }

    public function releaseAllPending(): RedirectResponse
    {
        if (!Schema::hasTable('core_wallet_transactions')) {
            return back();
        }

        $pendingIds = DB::table('core_wallet_transactions')
            ->where('status', 'pending')
            ->pluck('id')
            ->all();

        $totalReleased = 0;
        $svc = $this->walletService();
        foreach ($pendingIds as $id) {
            $totalReleased += $svc->releasePendingTransaction((int) $id);
        }

        if ($totalReleased > 0) {
            $this->writeAudit('tx.release_all', 'pending', 'released', 'آزادسازی گروهی تمام پورسانت‌های معلق (' . count($pendingIds) . ' مورد)');
        }

        return redirect()
            ->route('admin.wallet-reports.index', ['tab' => 'pending'])
            ->with('status', $totalReleased > 0
                ? ('تعداد ' . count($pendingIds) . ' پورسانت معلق به مجموع ' . number_format($totalReleased) . ' تومان آزاد شد.')
                : 'هیچ پورسانت معلقی برای آزادسازی وجود ندارد.');
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $dataset = (string) $request->query('dataset', 'payouts');
        $filename = 'wallet-' . $dataset . '-' . date('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($dataset) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM for clean Persian rendering in Microsoft Excel
            fwrite($out, "\xEF\xBB\xBF");

            if ($dataset === 'ledger' && Schema::hasTable('core_wallet_transactions')) {
                fputcsv($out, ['شناسه', 'کاربر', 'کد معرف', 'شماره مرجع', 'نوع', 'جهت', 'وضعیت', 'مبلغ (تومان)', 'توضیحات', 'تاریخ']);
                $rows = DB::table('core_wallet_transactions as wt')
                    ->leftJoin('core_public_accounts as pa', 'pa.id', '=', 'wt.public_account_id')
                    ->leftJoin('users as u', 'u.id', '=', 'pa.user_id')
                    ->select(['wt.*', 'pa.full_name', 'pa.referral_code', 'u.name as user_name'])
                    ->orderByDesc('wt.id')
                    ->limit(2000)
                    ->get();
                foreach ($rows as $r) {
                    fputcsv($out, [
                        $r->id,
                        $r->user_name ?: $r->full_name,
                        $r->referral_code,
                        $r->reference_code,
                        $r->kind,
                        $r->direction === 'credit' ? 'واریز' : 'برداشت',
                        $r->status === 'released' ? 'آزادشده' : 'معلق',
                        $r->amount_minor,
                        $r->description,
                        $r->created_at,
                    ]);
                }
            } else {
                fputcsv($out, ['شناسه', 'نام کاربر', 'موبایل', 'کد معرف', 'مبلغ (تومان)', 'شماره شبا', 'وضعیت', 'کد پیگیری بانکی', 'یادداشت مدیر', 'تاریخ ثبت']);
                if (Schema::hasTable('core_payout_requests')) {
                    $rows = DB::table('core_payout_requests as pr')
                        ->leftJoin('core_public_accounts as pa', 'pa.id', '=', 'pr.public_account_id')
                        ->leftJoin('users as u', 'u.id', '=', 'pa.user_id')
                        ->select(['pr.*', 'pa.full_name', 'pa.mobile as acc_mobile', 'pa.referral_code', 'u.name as user_name', 'u.mobile as user_mobile'])
                        ->orderByDesc('pr.id')
                        ->limit(2000)
                        ->get();
                    foreach ($rows as $r) {
                        $stLabel = match ($r->status) {
                            'paid' => 'پرداخت‌شده',
                            'rejected' => 'رد شده',
                            default => 'در انتظار بررسی',
                        };
                        fputcsv($out, [
                            $r->id,
                            $r->user_name ?: $r->full_name,
                            $r->user_mobile ?: $r->acc_mobile,
                            $r->referral_code,
                            $r->amount_minor,
                            $r->iban,
                            $stLabel,
                            $r->tracking_code,
                            $r->admin_note,
                            $r->created_at,
                        ]);
                    }
                }
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
