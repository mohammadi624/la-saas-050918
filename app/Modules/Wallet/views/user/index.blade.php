@extends('sazeh::layouts.dashboard')

@section('title', 'کیف پول و کد معرف')
@section('heading', 'کیف پول، کد معرف و تسویه حساب')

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

    $maskMobile = static function (?string $m): string {
        $m = trim((string) $m);
        if ($m === '') {
            return '—';
        }
        $len = strlen($m);
        if ($len >= 10) {
            return substr($m, 0, 4) . '***' . substr($m, -4);
        }
        return $m;
    };

    $scopeLabel = match ($cfg['scope'] ?? 'all_orders') {
        'first_order' => 'فقط اولین خرید کاربر معرفی‌شده',
        'panel_purchase_only' => 'فقط خرید و تمدید پنل',
        default => 'تمامی سفارش‌ها و خدمات',
    };

    $releaseLabel = match ($cfg['release_mode'] ?? 'after_order_completion') {
        'instant_on_paid' => 'آزادسازی آنی پس از پرداخت موفق',
        default => 'آزادسازی پس از تکمیل/تایید سفارش',
    };

    $commissionText = ($cfg['commission_type'] ?? 'percent') === 'fixed'
        ? (number_format((int) ($cfg['commission_value'] ?? 0)) . ' تومان به‌ازای هر سفارش')
        : (rtrim(rtrim(number_format((float) ($cfg['commission_value'] ?? 5), 2, '.', ''), '0'), '.') . '٪ از مبلغ خرید');

    $minPurchase = (int) ($cfg['min_purchase_amount'] ?? 0);
    $minPayout = (int) ($cfg['min_payout_amount'] ?? 200000);
    $holdDays = max(0, (int) ($cfg['hold_days'] ?? 0));
    $canRequestPayout = ($cfg['wallet_enabled'] ?? true) && $availableBalance >= max(1, $minPayout);
@endphp

@section('content')
<style>
.wl-wrap{display:grid;gap:16px}
.wl-hero{
    background:linear-gradient(135deg,var(--side),var(--pri-dark) 58%,var(--pri));
    color:#fff;
    border-radius:16px;
    padding:20px 22px;
    display:grid;
    grid-template-columns:1.2fr 1fr;
    gap:18px;
    align-items:center;
    box-shadow:0 12px 28px rgba(15,23,42,.12);
}
.wl-hero-title{margin:0 0 6px;font-size:var(--fs-h1);font-weight:800;color:#fff}
.wl-hero-sub{margin:0;font-size:var(--fs-sm);color:rgba(255,255,255,.86);line-height:1.7}
.wl-ref-box{
    background:rgba(255,255,255,.12);
    border:1px solid rgba(255,255,255,.24);
    border-radius:13px;
    padding:12px 14px;
    display:grid;
    gap:10px;
    backdrop-filter:blur(6px);
}
.wl-ref-row{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap}
.wl-ref-code{
    font-family:Consolas,ui-monospace,monospace;
    font-size:18px;
    font-weight:800;
    letter-spacing:2px;
    color:#fff;
    background:rgba(15,23,42,.3);
    padding:5px 12px;
    border-radius:9px;
    direction:ltr;
}
.wl-ref-link{
    flex:1;
    min-width:180px;
    background:rgba(15,23,42,.26);
    border:1px solid rgba(255,255,255,.22);
    color:#fff;
    border-radius:8px;
    padding:6px 10px;
    font-family:Consolas,ui-monospace,monospace;
    font-size:12px;
    direction:ltr;
    text-align:left;
}
.wl-copy-btn{
    border:0;
    border-radius:8px;
    padding:7px 12px;
    background:#fff;
    color:var(--pri-dark);
    font-family:var(--font-ui);
    font-size:var(--fs-sm);
    font-weight:800;
    cursor:pointer;
    white-space:nowrap;
    transition:transform .12s ease,opacity .12s ease;
}
.wl-copy-btn:hover{opacity:.92}
.wl-kpis{
    display:grid;
    grid-template-columns:repeat(4,minmax(0,1fr));
    gap:12px;
}
.wl-kpi{
    background:#fff;
    border:1px solid var(--line);
    border-radius:14px;
    padding:14px 16px;
    box-shadow:var(--shadow-sm);
    display:grid;
    gap:6px;
}
.wl-kpi-lbl{font-size:var(--fs-sm);color:var(--muted);font-weight:700}
.wl-kpi-val{font-size:19px;font-weight:900;color:var(--ink);font-variant-numeric:tabular-nums}
.wl-kpi-sub{font-size:var(--fs-sm);color:var(--muted)}
.wl-kpi.is-pri{border-color:var(--pri-soft-border);background:linear-gradient(180deg,var(--pri2),#fff 56%)}
.wl-kpi.is-pri .wl-kpi-val{color:var(--pri)}
.wl-rules{
    background:#fff;
    border:1px solid var(--line);
    border-radius:14px;
    padding:12px 16px;
    display:flex;
    flex-wrap:wrap;
    gap:10px 18px;
    align-items:center;
    font-size:var(--fs-sm);
}
.wl-rule-item{display:inline-flex;align-items:center;gap:6px;color:var(--ink)}
.wl-rule-item strong{color:var(--pri)}
.wl-grid-2{display:grid;grid-template-columns:1.1fr .9fr;gap:16px;align-items:start}
.wl-card{
    background:#fff;
    border:1px solid var(--line);
    border-radius:14px;
    padding:18px;
    box-shadow:var(--shadow-sm);
}
.wl-card-hd{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:10px;
    margin-bottom:14px;
    padding-bottom:10px;
    border-bottom:1px solid #f1f5f9;
}
.wl-card-hd h2{margin:0;font-size:var(--fs-h2);font-weight:800;color:var(--ink)}
.wl-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px 12px}
.wl-full{grid-column:1 / -1}
.wl-ltr{direction:ltr;text-align:left;font-family:Consolas,ui-monospace,monospace}
.wl-hint{font-size:var(--fs-sm);color:var(--muted);margin-top:4px;line-height:1.6}
.wl-btn-pri{
    border:0;
    border-radius:10px;
    padding:9px 16px;
    background:var(--pri);
    color:var(--pri-on);
    font-family:var(--font-ui);
    font-size:var(--fs-btn);
    font-weight:800;
    cursor:pointer;
    display:inline-flex;
    align-items:center;
    gap:6px;
}
.wl-btn-pri:hover{background:var(--pri-hover)}
.wl-btn-pri:disabled{opacity:.55;cursor:not-allowed}
.wl-btn-sec{
    border:1px solid var(--line);
    border-radius:9px;
    padding:6px 11px;
    background:#f8fafc;
    color:var(--ink);
    font-family:var(--font-ui);
    font-size:var(--fs-sm);
    font-weight:700;
    cursor:pointer;
}
.wl-btn-sec:hover{border-color:var(--pri);color:var(--pri);background:var(--pri2)}
.wl-tabs{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px}
.wl-tab{
    border:1px solid var(--line);
    background:#f8fafc;
    color:var(--muted);
    border-radius:10px;
    padding:7px 14px;
    font-family:var(--font-ui);
    font-size:var(--fs-btn);
    font-weight:700;
    cursor:pointer;
}
.wl-tab.is-active{
    background:var(--pri);
    border-color:var(--pri);
    color:var(--pri-on);
}
.wl-pane{display:none}
.wl-pane.is-active{display:block}
.wl-tbl-wrap{overflow-x:auto}
.wl-tbl{width:100%;border-collapse:collapse;font-size:var(--fs-body)}
.wl-tbl th,.wl-tbl td{padding:9px 10px;border-bottom:1px solid #f1f5f9;text-align:right;white-space:nowrap}
.wl-tbl th{background:#f8fafc;color:var(--muted);font-size:var(--fs-sm);font-weight:800}
.wl-tbl tr:hover td{background:#fcfdff}
.wl-empty{text-align:center;padding:24px 12px;color:var(--muted);font-size:var(--fs-sm)}
@media (max-width:980px){
    .wl-hero,.wl-grid-2{grid-template-columns:1fr}
    .wl-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}
}
@media (max-width:560px){
    .wl-kpis,.wl-form-grid{grid-template-columns:1fr}
}
</style>

<div class="wl-wrap">
    @if ($errors->any())
        <div class="alert no" role="alert">
            @foreach ($errors->all() as $err)
                <div>{{ $err }}</div>
            @endforeach
        </div>
    @endif

    @if (!($cfg['wallet_enabled'] ?? true))
        <div class="alert warn">کیف پول عمومی در حال حاضر توسط مدیریت پلتفرم غیرفعال شده است.</div>
    @endif

    <section class="wl-hero">
        <div>
            <h2 class="wl-hero-title">کسب درآمد با دعوت از کاربران و مدیران</h2>
            <p class="wl-hero-sub">
                لینک یا کد معرف اختصاصی خود را برای همکاران و مشتریان بفرستید. پس از ثبت‌نام و خرید اشتراک،
                پورسانت به‌صورت خودکار در کیف پول شما محاسبه و ثبت می‌شود.
            </p>
        </div>

        <div class="wl-ref-box">
            <div class="wl-ref-row">
                <span style="font-size:var(--fs-sm);font-weight:700">کد معرف اختصاصی شما:</span>
                <div style="display:flex;align-items:center;gap:8px">
                    <span class="wl-ref-code" id="wlRefCode">{{ $referralCode ?: '—' }}</span>
                    @if ($referralCode !== '')
                        <button type="button" class="wl-copy-btn js-wl-copy" data-copy="{{ $referralCode }}">کپی کد</button>
                    @endif
                </div>
            </div>
            <div class="wl-ref-row">
                <input type="text" class="wl-ref-link" readonly value="{{ $inviteUrl }}" aria-label="لینک دعوت اختصاصی">
                <button type="button" class="wl-copy-btn js-wl-copy" data-copy="{{ $inviteUrl }}">کپی لینک دعوت</button>
            </div>
        </div>
    </section>

    <section class="wl-kpis">
        <div class="wl-kpi is-pri">
            <span class="wl-kpi-lbl">موجودی قابل برداشت</span>
            <span class="wl-kpi-val">{{ number_format($availableBalance) }} تومان</span>
            <span class="wl-kpi-sub">حداقل تسویه: {{ number_format($minPayout) }} تومان</span>
        </div>
        <div class="wl-kpi">
            <span class="wl-kpi-lbl">پورسانت در انتظار آزادسازی</span>
            <span class="wl-kpi-val">{{ number_format($pendingBalance) }} تومان</span>
            <span class="wl-kpi-sub">{{ $holdDays > 0 ? ("آزادسازی خودکار {$holdDays} روز پس از خرید") : $releaseLabel }}</span>
        </div>
        <div class="wl-kpi">
            <span class="wl-kpi-lbl">مجموع پورسانت کسب‌شده</span>
            <span class="wl-kpi-val">{{ number_format($totalEarned) }} تومان</span>
            <span class="wl-kpi-sub">تسویه‌شده: {{ number_format($totalPaidOut) }} تومان</span>
        </div>
        <div class="wl-kpi">
            <span class="wl-kpi-lbl">کاربران معرفی‌شده</span>
            <span class="wl-kpi-val">{{ number_format($referredUsers->count()) }} نفر</span>
            <span class="wl-kpi-sub">خریداران فعال: {{ number_format($convertedCount) }} نفر</span>
        </div>
    </section>

    <section class="wl-rules">
        <span class="wl-rule-item">وضعیت سیستم معرف:
            <strong class="{{ ($cfg['referral_enabled'] ?? true) ? '' : 'muted' }}">{{ ($cfg['referral_enabled'] ?? true) ? 'فعال' : 'غیرفعال' }}</strong>
        </span>
        <span class="wl-rule-item">نرخ پورسانت: <strong>{{ $commissionText }}</strong></span>
        <span class="wl-rule-item">حداقل خرید معرف:
            <strong>{{ $minPurchase > 0 ? (number_format($minPurchase) . ' تومان') : 'بدون محدودیت' }}</strong>
        </span>
        <span class="wl-rule-item">محدوده شمول: <strong>{{ $scopeLabel }}</strong></span>
        <span class="wl-rule-item">زمان آزادسازی برای تسویه:
            <strong>{{ $holdDays > 0 ? ($holdDays . ' روز پس از خرید اشتراک') : $releaseLabel }}</strong>
        </span>
        @if ($pendingPayoutSum > 0)
            <span class="wl-rule-item">درخواست تسویه در جریان: <strong>{{ number_format($pendingPayoutSum) }} تومان</strong></span>
        @endif
    </section>

    <section class="wl-grid-2">
        <div class="wl-card">
            <div class="wl-card-hd">
                <h2>درخواست تسویه حساب (واریز شبا)</h2>
                @if ($availableBalance > 0)
                    <button type="button" class="wl-btn-sec" id="wlFillMaxBtn" data-max="{{ $availableBalance }}">
                        برداشت کل موجودی ({{ number_format($availableBalance) }})
                    </button>
                @endif
            </div>

            <form method="post" action="{{ route('sazeh.wallet.payout') }}" class="wl-form-grid">
                @csrf
                <label class="f">
                    <span>مبلغ تسویه (تومان)</span>
                    <input type="number" name="amount_minor" id="wlPayoutAmount" min="{{ max(1, $minPayout) }}" @if($canRequestPayout) max="{{ $availableBalance }}" @endif value="{{ old('amount_minor', $availableBalance >= $minPayout ? $availableBalance : '') }}" placeholder="مثلاً {{ number_format(max(1, $minPayout)) }}" required>
                    <span class="wl-hint">
                        @if ($canRequestPayout)
                            به‌صورت پیش‌فرض کل موجودی قابل برداشت ({{ number_format($availableBalance) }} تومان) پر می‌شود؛ مبلغ دلخواه بین {{ number_format($minPayout) }} تا {{ number_format($availableBalance) }} تومان نیز مجاز است.
                        @else
                            از موجودی قابل برداشت شما تامین می‌شود (موجودی فعلی: {{ number_format($availableBalance) }} تومان · حداقل مجاز: {{ number_format($minPayout) }} تومان).
                        @endif
                    </span>
                </label>

                <label class="f">
                    <span>شماره شبا {{ ($cfg['require_iban'] ?? true) ? '(الزامی با IR و ۲۴ رقم)' : '' }}</span>
                    <input type="text" name="iban" class="wl-ltr" maxlength="34" value="{{ old('iban', $user->sheba_number ?? '') }}" placeholder="IR000000000000000000000000" required>
                </label>

                <label class="f">
                    <span>نام بانک (اختیاری)</span>
                    <input type="text" name="bank_name" value="{{ old('bank_name', $user->bank_name ?? '') }}" placeholder="مثلاً ملت / ملی / سامان">
                </label>

                <label class="f">
                    <span>نام صاحب حساب (اختیاری)</span>
                    <input type="text" name="account_holder" value="{{ old('account_holder', $user->account_holder ?? ($user->name ?? '')) }}" placeholder="نام و نام خانوادگی صاحب شبا">
                </label>

                <div class="wl-full" style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-top:4px">
                    <span class="wl-hint">
                        @if (!($cfg['wallet_enabled'] ?? true))
                            ثبت تسویه در حال حاضر غیرفعال است.
                        @elseif ($availableBalance < $minPayout)
                            موجودی قابل برداشت شما هنوز به حداقل {{ number_format($minPayout) }} تومان نرسیده است.
                        @else
                            مبلغ بلافاصله از موجودی قابل برداشت کسر و در صف تسویه مدیر ثبت می‌شود؛ در صورت رد درخواست، مبلغ به کیف پول برمی‌گردد.
                        @endif
                    </span>
                    <button type="submit" class="wl-btn-pri" @disabled(!$canRequestPayout)>ثبت درخواست تسویه</button>
                </div>
            </form>
        </div>

        <div class="wl-card">
            <div class="wl-card-hd">
                <h2>اطلاعات حساب بانکی پیش‌فرض</h2>
            </div>

            <form method="post" action="{{ route('sazeh.wallet.bank') }}" class="wl-form-grid">
                @csrf
                <label class="f wl-full">
                    <span>شماره شبا (IR...)</span>
                    <input type="text" name="sheba_number" class="wl-ltr" maxlength="34" value="{{ old('sheba_number', $user->sheba_number ?? '') }}" placeholder="IR000000000000000000000000" required>
                </label>

                <label class="f">
                    <span>نام بانک</span>
                    <input type="text" name="bank_name" value="{{ old('bank_name', $user->bank_name ?? '') }}" placeholder="مثلاً پاسارگاد">
                </label>

                <label class="f">
                    <span>شماره کارت (اختیاری)</span>
                    <input type="text" name="card_number" class="wl-ltr" maxlength="20" value="{{ old('card_number', $user->card_number ?? '') }}" placeholder="603799...">
                </label>

                <label class="f wl-full">
                    <span>نام صاحب حساب</span>
                    <input type="text" name="account_holder" value="{{ old('account_holder', $user->account_holder ?? ($user->name ?? '')) }}">
                </label>

                <div class="wl-full" style="display:flex;justify-content:flex-end">
                    <button type="submit" class="wl-btn-pri">ذخیره حساب بانکی</button>
                </div>
            </form>
        </div>
    </section>

    <section class="wl-card">
        <div class="wl-tabs" role="tablist">
            <button type="button" class="wl-tab is-active" data-tab="referrals">زیرمجموعه‌های من ({{ $referredUsers->count() }})</button>
            <button type="button" class="wl-tab" data-tab="transactions">گردش حساب کیف پول ({{ $transactions->count() }})</button>
            <button type="button" class="wl-tab" data-tab="payouts">درخواست‌های تسویه ({{ $payoutRequests->count() }})</button>
        </div>

        <div class="wl-pane is-active" id="wl-pane-referrals">
            <div class="wl-tbl-wrap">
                <table class="wl-tbl">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>نام کاربر</th>
                            <th>موبایل</th>
                            <th>تعداد خرید موفق</th>
                            <th>مجموع خرید (تومان)</th>
                            <th>تاریخ عضویت</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($referredUsers as $idx => $ru)
                            <tr>
                                <td>{{ $idx + 1 }}</td>
                                <td><strong>{{ $ru->name ?: 'کاربر' }}</strong></td>
                                <td class="wl-ltr">{{ $maskMobile($ru->mobile ?? '') }}</td>
                                <td>
                                    @if ((int) ($ru->paid_orders_count ?? 0) > 0)
                                        <span class="b b-ok">{{ number_format((int) $ru->paid_orders_count) }} سفارش</span>
                                    @else
                                        <span class="b b-mut">بدون خرید</span>
                                    @endif
                                </td>
                                <td>{{ number_format((int) ($ru->paid_orders_sum ?? 0)) }}</td>
                                <td>{{ $fmtDate($ru->created_at ?? null) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="wl-empty">هنوز کاربری با کد معرف شما ثبت‌نام نکرده است.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="wl-pane" id="wl-pane-transactions">
            <div class="wl-tbl-wrap">
                <table class="wl-tbl">
                    <thead>
                        <tr>
                            <th>شناسه</th>
                            <th>نوع تراکنش</th>
                            <th>کد مرجع</th>
                            <th>مبلغ (تومان)</th>
                            <th>وضعیت</th>
                            <th>توضیحات</th>
                            <th>تاریخ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($transactions as $tx)
                            @php
                                $kindFa = match ($tx->kind ?? '') {
                                    'referral_commission' => 'پورسانت معرف',
                                    'payout_request' => 'برداشت تسویه',
                                    'payout_refund' => 'برگشت تسویه ردشده',
                                    default => (string) ($tx->kind ?? 'تراکنش'),
                                };
                                $isCredit = ($tx->direction ?? 'credit') === 'credit';
                            @endphp
                            <tr>
                                <td>#{{ $tx->id }}</td>
                                <td><span class="b {{ $isCredit ? 'b-pri' : 'b-warn' }}">{{ $kindFa }}</span></td>
                                <td class="wl-ltr">{{ $tx->reference_code ?: '—' }}</td>
                                <td style="font-weight:800;color:{{ $isCredit ? 'var(--ok)' : 'var(--no)' }}">
                                    {{ $isCredit ? '+' : '-' }}{{ number_format((int) $tx->amount_minor) }}
                                </td>
                                <td>
                                    @if (($tx->status ?? 'released') === 'pending')
                                        <span class="b b-warn">معلق</span>
                                        @if ($holdDays > 0 && !empty($tx->created_at))
                                            @php
                                                $unlockAt = \Illuminate\Support\Carbon::parse($tx->created_at)->addDays($holdDays);
                                            @endphp
                                            <div class="wl-hint" style="margin-top:3px">آزادسازی: {{ $fmtDate($unlockAt) }}</div>
                                        @endif
                                    @else
                                        <span class="b b-ok">قطعی / آزادشده</span>
                                    @endif
                                </td>
                                <td style="white-space:normal;min-width:220px">{{ $tx->description ?: '—' }}</td>
                                <td>{{ $fmtDate($tx->created_at ?? null) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="wl-empty">هنوز تراکنشی در کیف پول شما ثبت نشده است.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="wl-pane" id="wl-pane-payouts">
            <div class="wl-tbl-wrap">
                <table class="wl-tbl">
                    <thead>
                        <tr>
                            <th>کد سیستم</th>
                            <th>مبلغ (تومان)</th>
                            <th>شماره شبا</th>
                            <th>وضعیت</th>
                            <th>کد پیگیری بانکی</th>
                            <th>یادداشت مدیر</th>
                            <th>تاریخ ثبت</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($payoutRequests as $po)
                            <tr>
                                <td class="wl-ltr"><strong>PAY-{{ $po->id }}</strong></td>
                                <td><strong>{{ number_format((int) $po->amount_minor) }}</strong></td>
                                <td class="wl-ltr">{{ $po->iban }}</td>
                                <td>
                                    @if ($po->status === 'paid')
                                        <span class="b b-ok">پرداخت‌شده</span>
                                    @elseif ($po->status === 'rejected')
                                        <span class="b b-no">رد شده (برگشت به کیف پول)</span>
                                    @else
                                        <span class="b b-warn">در انتظار بررسی</span>
                                    @endif
                                </td>
                                <td class="wl-ltr">{{ $po->tracking_code ?: '—' }}</td>
                                <td style="white-space:normal;min-width:180px">{{ $po->admin_note ?: '—' }}</td>
                                <td>{{ $fmtDate($po->created_at ?? null) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="wl-empty">هنوز درخواست تسویه‌ای ثبت نکرده‌اید.</td>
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
    document.querySelectorAll('.js-wl-copy').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var val = btn.getAttribute('data-copy') || '';
            if (!val) return;
            var oldText = btn.textContent;
            function done() {
                btn.textContent = 'کپی شد!';
                setTimeout(function () { btn.textContent = oldText; }, 1600);
            }
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(val).then(done).catch(done);
            } else {
                var ta = document.createElement('textarea');
                ta.value = val;
                document.body.appendChild(ta);
                ta.select();
                try { document.execCommand('copy'); } catch (e) {}
                ta.remove();
                done();
            }
        });
    });

    var fillBtn = document.getElementById('wlFillMaxBtn');
    var amtInput = document.getElementById('wlPayoutAmount');
    if (fillBtn && amtInput) {
        fillBtn.addEventListener('click', function () {
            amtInput.value = fillBtn.getAttribute('data-max') || '';
        });
    }

    var tabs = document.querySelectorAll('.wl-tab[data-tab]');
    tabs.forEach(function (tabBtn) {
        tabBtn.addEventListener('click', function () {
            var target = tabBtn.getAttribute('data-tab');
            tabs.forEach(function (b) { b.classList.toggle('is-active', b === tabBtn); });
            document.querySelectorAll('.wl-pane').forEach(function (p) {
                p.classList.toggle('is-active', p.id === 'wl-pane-' + target);
            });
        });
    });
})();
</script>
@endsection
