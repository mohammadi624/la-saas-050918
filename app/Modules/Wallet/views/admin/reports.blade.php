@extends('sazeh::layouts.dashboard')

@section('title', 'گزارش معرف‌ها و تسویه حساب')
@section('heading', 'مدیریت تسویه حساب و گزارش‌های معرف')

@php
    $fmtDate = static function ($dt): string {
        if (empty($dt)) {
            return '—';
        }
        try {
            if (class_exists(\App\Modules\Panels\Models\PanelRules::class)) {
                return \App\Modules\Panels\Models\PanelRules::toJalali($dt, true);
            }
            return \Illuminate\Support\Carbon::parse($dt)->format('Y-m-d H:i');
        } catch (\Throwable) {
            return (string) $dt;
        }
    };

    $activeTab = in_array($tab ?? 'payouts', ['payouts', 'pending', 'referrers', 'ledger'], true)
        ? $tab
        : 'payouts';
@endphp

@section('content')
<style>
.wr-wrap{display:grid;gap:16px}
.wr-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
.wr-kpi{
    background:#fff;border:1px solid var(--line);border-radius:14px;padding:14px 16px;
    box-shadow:var(--shadow-sm);display:grid;gap:5px;
}
.wr-kpi-lbl{font-size:var(--fs-sm);color:var(--muted);font-weight:700}
.wr-kpi-val{font-size:19px;font-weight:900;color:var(--ink);font-variant-numeric:tabular-nums}
.wr-kpi-sub{font-size:var(--fs-sm);color:var(--muted)}
.wr-kpi.is-warn{border-color:#fde68a;background:linear-gradient(180deg,#fffbeb,#fff 60%)}
.wr-kpi.is-pri{border-color:var(--pri-soft-border);background:linear-gradient(180deg,var(--pri2),#fff 60%)}
.wr-toolbar{
    background:#fff;border:1px solid var(--line);border-radius:14px;padding:14px 16px;
    display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between;
}
.wr-filter-form{display:flex;flex-wrap:wrap;gap:8px;align-items:center;flex:1}
.wr-actions{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.wr-btn{
    border:1px solid var(--line);border-radius:9px;padding:7px 12px;background:#fff;color:var(--ink);
    font-family:var(--font-ui);font-size:var(--fs-sm);font-weight:700;text-decoration:none;
    display:inline-flex;align-items:center;gap:6px;cursor:pointer;
}
.wr-btn:hover{border-color:var(--pri);color:var(--pri);background:var(--pri2)}
.wr-btn-pri{background:var(--pri);border-color:var(--pri);color:var(--pri-on)}
.wr-btn-pri:hover{background:var(--pri-hover);color:var(--pri-on)}
.wr-btn-ok{background:var(--ok);border-color:var(--ok);color:#fff}
.wr-btn-ok:hover{opacity:.92;color:#fff}
.wr-btn-no{background:#fef2f2;border-color:#fecaca;color:var(--no)}
.wr-btn-no:hover{background:var(--no);border-color:var(--no);color:#fff}
.wr-card{
    background:#fff;border:1px solid var(--line);border-radius:14px;padding:16px;
    box-shadow:var(--shadow-sm);
}
.wr-tabs{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:14px}
.wr-tab{
    border:1px solid var(--line);background:#f8fafc;color:var(--muted);border-radius:10px;
    padding:7px 14px;font-family:var(--font-ui);font-size:var(--fs-btn);font-weight:700;cursor:pointer;
}
.wr-tab.is-active{background:var(--pri);border-color:var(--pri);color:var(--pri-on)}
.wr-pane{display:none}
.wr-pane.is-active{display:block}
.wr-tbl-wrap{overflow-x:auto}
.wr-tbl{width:100%;border-collapse:collapse;font-size:var(--fs-body)}
.wr-tbl th,.wr-tbl td{padding:9px 10px;border-bottom:1px solid #f1f5f9;text-align:right;vertical-align:middle}
.wr-tbl th{background:#f8fafc;color:var(--muted);font-size:var(--fs-sm);font-weight:800;white-space:nowrap}
.wr-ltr{direction:ltr;text-align:left;font-family:Consolas,ui-monospace,monospace;white-space:nowrap}
.wr-inline-act{display:flex;flex-direction:column;gap:6px;min-width:250px}
.wr-inline-row{display:flex;gap:6px;align-items:center}
.wr-inline-row input{padding:5px 8px;font-size:var(--fs-sm);flex:1}
.wr-empty{text-align:center;padding:24px 12px;color:var(--muted);font-size:var(--fs-sm)}
@media (max-width:980px){.wr-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media (max-width:560px){.wr-kpis{grid-template-columns:1fr}}
</style>

<div class="wr-wrap">
    @if ($errors->any())
        <div class="alert no" role="alert">
            @foreach ($errors->all() as $err)
                <div>{{ $err }}</div>
            @endforeach
        </div>
    @endif

    <section class="wr-kpis">
        <div class="wr-kpi is-warn">
            <span class="wr-kpi-lbl">تسویه‌های در انتظار پرداخت</span>
            <span class="wr-kpi-val">{{ number_format((int) ($kpis['pending_payouts_sum'] ?? 0)) }} تومان</span>
            <span class="wr-kpi-sub">{{ number_format((int) ($kpis['pending_payouts_count'] ?? 0)) }} درخواست در صف</span>
        </div>
        <div class="wr-kpi">
            <span class="wr-kpi-lbl">مجموع تسویه‌های پرداخت‌شده</span>
            <span class="wr-kpi-val">{{ number_format((int) ($kpis['paid_payouts_sum'] ?? 0)) }} تومان</span>
            <span class="wr-kpi-sub">{{ number_format((int) ($kpis['paid_payouts_count'] ?? 0)) }} واریز موفق</span>
        </div>
        <div class="wr-kpi is-pri">
            <span class="wr-kpi-lbl">پورسانت آزادشده / معلق</span>
            <span class="wr-kpi-val">{{ number_format((int) ($kpis['released_commissions'] ?? 0)) }} تومان</span>
            <span class="wr-kpi-sub">معلق: {{ number_format((int) ($kpis['pending_commissions'] ?? 0)) }} تومان ({{ (int) ($kpis['pending_commissions_count'] ?? 0) }} مورد)</span>
        </div>
        <div class="wr-kpi">
            <span class="wr-kpi-lbl">کاربران معرفی‌شده</span>
            <span class="wr-kpi-val">{{ number_format((int) ($kpis['total_referrals'] ?? 0)) }} نفر</span>
            <span class="wr-kpi-sub">خریدار فعال: {{ number_format((int) ($kpis['converted_buyers'] ?? 0)) }} · حداقل خرید: {{ (int) ($kpis['min_purchase_amount'] ?? 0) > 0 ? number_format((int) $kpis['min_purchase_amount']) . ' ت' : 'نامحدود' }} · دوره انتظار: {{ (int) ($kpis['hold_days'] ?? 0) > 0 ? ((int) $kpis['hold_days'] . ' روز') : 'آنی/تایید دستی' }}</span>
        </div>
    </section>

    <section class="wr-toolbar">
        <form method="get" action="{{ route('admin.wallet-reports.index') }}" class="wr-filter-form">
            <input type="hidden" name="tab" id="wrTabInput" value="{{ $activeTab }}">
            <input type="search" name="q" value="{{ $q }}" placeholder="جستجو با نام، موبایل، کد معرف، شبا یا کد پیگیری..." style="min-width:240px;flex:1">
            <select name="status">
                <option value="all" @selected($status === 'all')>همه وضعیت‌ها</option>
                <option value="pending" @selected($status === 'pending')>در انتظار بررسی</option>
                <option value="paid" @selected($status === 'paid')>پرداخت‌شده</option>
                <option value="rejected" @selected($status === 'rejected')>رد شده</option>
            </select>
            <button type="submit" class="wr-btn wr-btn-pri">اعمال فیلتر</button>
            @if ($q !== '' || $status !== 'all')
                <a href="{{ route('admin.wallet-reports.index', ['tab' => $activeTab]) }}" class="wr-btn">پاک‌سازی فیلتر</a>
            @endif
        </form>

        <div class="wr-actions">
            <a href="{{ route('admin.wallet-reports.export', ['dataset' => 'payouts']) }}" class="wr-btn" download>خروجی CSV تسویه‌ها</a>
            <a href="{{ route('admin.wallet-reports.export', ['dataset' => 'ledger']) }}" class="wr-btn" download>خروجی CSV گردش کیف پول</a>
            @if (\Illuminate\Support\Facades\Route::has('admin.platform-config.index'))
                <a href="{{ route('admin.platform-config.index') }}#group-wallet_referral" class="wr-btn">تنظیمات کیف پول و معرف</a>
            @endif
        </div>
    </section>

    <section class="wr-card">
        <div class="wr-tabs" role="tablist">
            <button type="button" class="wr-tab {{ $activeTab === 'payouts' ? 'is-active' : '' }}" data-tab="payouts">
                صف تسویه حساب ({{ $payouts->count() }})
            </button>
            <button type="button" class="wr-tab {{ $activeTab === 'pending' ? 'is-active' : '' }}" data-tab="pending">
                پورسانت‌های معلق ({{ $pendingTransactions->count() }})
            </button>
            <button type="button" class="wr-tab {{ $activeTab === 'referrers' ? 'is-active' : '' }}" data-tab="referrers">
                عملکرد معرف‌ها ({{ $referrerLeaderboard->count() }})
            </button>
            <button type="button" class="wr-tab {{ $activeTab === 'ledger' ? 'is-active' : '' }}" data-tab="ledger">
                دفتر کل تراکنش‌ها ({{ $ledger->count() }})
            </button>
        </div>

        <div class="wr-pane {{ $activeTab === 'payouts' ? 'is-active' : '' }}" id="wr-pane-payouts">
            <div class="wr-tbl-wrap">
                <table class="wr-tbl">
                    <thead>
                        <tr>
                            <th>کد</th>
                            <th>کاربر / معرف</th>
                            <th>مبلغ (تومان)</th>
                            <th>شماره شبا و بانک</th>
                            <th>وضعیت</th>
                            <th>تاریخ</th>
                            <th>اقدام / پیگیری</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($payouts as $po)
                            @php
                                $uName = trim((string) ($po->user_name ?: $po->account_name ?: 'کاربر'));
                                $uMob = trim((string) ($po->user_mobile ?: $po->account_mobile ?: '—'));
                            @endphp
                            <tr>
                                <td class="wr-ltr"><strong>PAY-{{ $po->id }}</strong></td>
                                <td>
                                    <strong>{{ $uName }}</strong>
                                    <div class="small muted">{{ $uMob }} @if(!empty($po->referral_code)) · <code>{{ $po->referral_code }}</code> @endif</div>
                                </td>
                                <td><strong>{{ number_format((int) $po->amount_minor) }}</strong></td>
                                <td>
                                    <div class="wr-ltr">{{ $po->iban }}</div>
                                    @if (!empty($po->bank_name) || !empty($po->account_holder))
                                        <div class="small muted">{{ $po->bank_name ?? '' }} {{ $po->account_holder ? '· ' . $po->account_holder : '' }}</div>
                                    @endif
                                </td>
                                <td>
                                    @if ($po->status === 'paid')
                                        <span class="b b-ok">پرداخت‌شده</span>
                                    @elseif ($po->status === 'rejected')
                                        <span class="b b-no">رد شده</span>
                                    @else
                                        <span class="b b-warn">در انتظار بررسی</span>
                                    @endif
                                </td>
                                <td style="white-space:nowrap">{{ $fmtDate($po->created_at ?? null) }}</td>
                                <td>
                                    @if ($po->status === 'pending')
                                        <div class="wr-inline-act">
                                            <form method="post" action="{{ route('admin.wallet-reports.payouts.approve', $po->id) }}" class="wr-inline-row">
                                                @csrf
                                                <input type="text" name="tracking_code" class="wr-ltr" placeholder="کد پیگیری بانکی" required>
                                                <input type="text" name="admin_note" placeholder="یادداشت (اختیاری)">
                                                <button type="submit" class="wr-btn wr-btn-ok">تایید پرداخت</button>
                                            </form>
                                            <form method="post" action="{{ route('admin.wallet-reports.payouts.reject', $po->id) }}" class="wr-inline-row">
                                                @csrf
                                                <input type="text" name="admin_note" placeholder="دلیل رد و برگشت به کیف پول">
                                                <button type="submit" class="wr-btn wr-btn-no">رد و برگشت وجه</button>
                                            </form>
                                        </div>
                                    @else
                                        <div>
                                            @if (!empty($po->tracking_code))
                                                <div>پیگیری: <code class="wr-ltr">{{ $po->tracking_code }}</code></div>
                                            @endif
                                            @if (!empty($po->admin_note))
                                                <div class="small muted">{{ $po->admin_note }}</div>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="wr-empty">درخواست تسویه‌ای با این فیلتر یافت نشد.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="wr-pane {{ $activeTab === 'pending' ? 'is-active' : '' }}" id="wr-pane-pending">
            @if ($pendingTransactions->count() > 0)
                <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:12px;flex-wrap:wrap">
                    <span class="small muted">پورسانت‌های معلق پس از آزادسازی به موجودی قابل برداشت معرف اضافه می‌شوند.</span>
                    <form method="post" action="{{ route('admin.wallet-reports.transactions.release-all') }}" style="margin:0">
                        @csrf
                        <button type="submit" class="wr-btn wr-btn-ok">آزادسازی همه پورسانت‌های معلق ({{ $pendingTransactions->count() }})</button>
                    </form>
                </div>
            @endif

            <div class="wr-tbl-wrap">
                <table class="wr-tbl">
                    <thead>
                        <tr>
                            <th>شناسه</th>
                            <th>معرف</th>
                            <th>شماره مرجع</th>
                            <th>مبلغ (تومان)</th>
                            <th>توضیحات</th>
                            <th>تاریخ ثبت</th>
                            <th>موعد آزادسازی</th>
                            <th>عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pendingTransactions as $pt)
                            <tr>
                                <td>#{{ $pt->id }}</td>
                                <td>
                                    <strong>{{ $pt->user_name ?: ($pt->account_name ?: 'کاربر') }}</strong>
                                    <div class="small muted">{{ $pt->user_mobile ?: ($pt->account_mobile ?: '—') }} @if(!empty($pt->referral_code)) · <code>{{ $pt->referral_code }}</code> @endif</div>
                                </td>
                                <td class="wr-ltr">{{ $pt->reference_code ?: '—' }}</td>
                                <td><strong>{{ number_format((int) $pt->amount_minor) }}</strong></td>
                                <td style="min-width:220px">{{ $pt->description ?: '—' }}</td>
                                <td style="white-space:nowrap">{{ $fmtDate($pt->created_at ?? null) }}</td>
                                <td style="white-space:nowrap">
                                    @if ((int) ($kpis['hold_days'] ?? 0) > 0 && !empty($pt->created_at))
                                        {{ $fmtDate(\Illuminate\Support\Carbon::parse($pt->created_at)->addDays((int) $kpis['hold_days'])) }}
                                    @else
                                        <span class="b b-mut">تایید دستی مدیر</span>
                                    @endif
                                </td>
                                <td>
                                    <form method="post" action="{{ route('admin.wallet-reports.transactions.release', $pt->id) }}" style="margin:0">
                                        @csrf
                                        <button type="submit" class="wr-btn wr-btn-ok">آزادسازی</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="wr-empty">هیچ پورسانت معلقی در انتظار آزادسازی نیست.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="wr-pane {{ $activeTab === 'referrers' ? 'is-active' : '' }}" id="wr-pane-referrers">
            <div class="wr-tbl-wrap">
                <table class="wr-tbl">
                    <thead>
                        <tr>
                            <th>رتبه</th>
                            <th>معرف</th>
                            <th>کد معرف</th>
                            <th>دعوت‌شده</th>
                            <th>خریدار فعال</th>
                            <th>فروش ایجادشده (تومان)</th>
                            <th>کل پورسانت (تومان)</th>
                            <th>قابل برداشت</th>
                            <th>معلق</th>
                            <th>تسویه‌شده</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($referrerLeaderboard as $idx => $ref)
                            <tr>
                                <td>{{ $idx + 1 }}</td>
                                <td>
                                    <strong>{{ $ref->display_name }}</strong>
                                    <div class="small muted">{{ $ref->display_mobile }}</div>
                                </td>
                                <td class="wr-ltr"><code>{{ $ref->referral_code ?: '—' }}</code></td>
                                <td>{{ number_format((int) $ref->invited_count) }}</td>
                                <td>{{ number_format((int) $ref->converted_buyers) }}</td>
                                <td>{{ number_format((int) $ref->referred_orders_sum) }}</td>
                                <td><strong>{{ number_format((int) $ref->total_earned) }}</strong></td>
                                <td style="color:var(--ok);font-weight:700">{{ number_format((int) $ref->available_minor) }}</td>
                                <td style="color:var(--warn)">{{ number_format((int) $ref->pending_minor) }}</td>
                                <td>{{ number_format((int) $ref->total_paid_out) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="wr-empty">هنوز فعالیتی برای گزارش معرف‌ها ثبت نشده است.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="wr-pane {{ $activeTab === 'ledger' ? 'is-active' : '' }}" id="wr-pane-ledger">
            <div class="wr-tbl-wrap">
                <table class="wr-tbl">
                    <thead>
                        <tr>
                            <th>شناسه</th>
                            <th>کاربر</th>
                            <th>نوع</th>
                            <th>کد مرجع</th>
                            <th>مبلغ (تومان)</th>
                            <th>وضعیت</th>
                            <th>توضیحات</th>
                            <th>تاریخ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($ledger as $tx)
                            @php
                                $kindFa = match ($tx->kind ?? '') {
                                    'referral_commission' => 'پورسانت معرف',
                                    'payout_request' => 'برداشت تسویه',
                                    'payout_refund' => 'برگشت تسویه',
                                    default => (string) ($tx->kind ?? 'تراکنش'),
                                };
                                $isCredit = ($tx->direction ?? 'credit') === 'credit';
                            @endphp
                            <tr>
                                <td>#{{ $tx->id }}</td>
                                <td>
                                    <strong>{{ $tx->user_name ?: ($tx->account_name ?: 'کاربر') }}</strong>
                                    @if (!empty($tx->referral_code))
                                        <div class="small muted"><code>{{ $tx->referral_code }}</code></div>
                                    @endif
                                </td>
                                <td><span class="b {{ $isCredit ? 'b-pri' : 'b-warn' }}">{{ $kindFa }}</span></td>
                                <td class="wr-ltr">{{ $tx->reference_code ?: '—' }}</td>
                                <td style="font-weight:800;color:{{ $isCredit ? 'var(--ok)' : 'var(--no)' }}">
                                    {{ $isCredit ? '+' : '-' }}{{ number_format((int) $tx->amount_minor) }}
                                </td>
                                <td>
                                    @if (($tx->status ?? 'released') === 'pending')
                                        <span class="b b-warn">معلق</span>
                                    @else
                                        <span class="b b-ok">آزادشده</span>
                                    @endif
                                </td>
                                <td style="min-width:220px">{{ $tx->description ?: '—' }}</td>
                                <td style="white-space:nowrap">{{ $fmtDate($tx->created_at ?? null) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="wr-empty">تراکنشی یافت نشد.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>

<script>
(function () {
    var tabs = document.querySelectorAll('.wr-tab[data-tab]');
    var tabInput = document.getElementById('wrTabInput');
    tabs.forEach(function (tabBtn) {
        tabBtn.addEventListener('click', function () {
            var target = tabBtn.getAttribute('data-tab');
            tabs.forEach(function (b) { b.classList.toggle('is-active', b === tabBtn); });
            document.querySelectorAll('.wr-pane').forEach(function (p) {
                p.classList.toggle('is-active', p.id === 'wr-pane-' + target);
            });
            if (tabInput) tabInput.value = target;
            try {
                var u = new URL(window.location.href);
                u.searchParams.set('tab', target);
                window.history.replaceState({}, '', u.toString());
            } catch (e) {}
        });
    });
})();
</script>
@endsection
