@extends('sazeh::layouts.dashboard')

@section('title', 'فاکتور ' . $order->invoice_number)

@section('content')
@php
    $currencyLabel = match ($currency ?? 'IRT') {
        'IRR' => 'ریال',
        'USD' => 'دلار',
        default => 'تومان',
    };
    $buyerFirst = trim((string) ($buyer->first_name ?? ''));
    $buyerLast = trim((string) ($buyer->last_name ?? ''));
    $buyerName = trim($buyerFirst . ' ' . $buyerLast);
    if ($buyerName === '') {
        $buyerName = trim((string) ($buyer->name ?? $buyer->email ?? 'خریدار اشتراک'));
    }
    $orderMonths = $order->effectiveMonthsCount();
    $orderMonthDisc = $order->effectiveMonthDiscountPct();
    $orderAddons = is_array($order->selected_addons) ? $order->selected_addons : ($order->meta['selected_addons'] ?? []);
    $cap = $order->capacitySummary();
    $tx = $order->transactions->last();
    $planBaseTotal = max(0, (int) $order->base_amount - (int) $order->addons_amount);
@endphp
<div class="inv-wrap" dir="rtl">
    <style>
        .inv-wrap { max-width: 860px; margin: 0 auto; padding: 12px 10px 36px; font-family: inherit; color: #0f172a; }
        .inv-wrap * { box-sizing: border-box; }
        .inv-bar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 14px; }
        .inv-btn { display: inline-flex; align-items: center; gap: 6px; padding: 9px 16px; border-radius: 9px; font-size: 14px; font-weight: 700; font-family: inherit; cursor: pointer; text-decoration: none; border: 1px solid #cbd5e1; background: #ffffff; color: #0f172a; }
        .inv-btn-primary { background: #0f766e; border-color: #0f766e; color: #ffffff; }
        .inv-paper { background: #ffffff; border: 1px solid #cbd5e1; border-radius: 16px; padding: 28px; box-shadow: 0 12px 34px rgba(15, 23, 42, 0.06); }
        .inv-head { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-start; gap: 16px; border-bottom: 2px solid #e2e8f0; padding-bottom: 18px; margin-bottom: 18px; }
        .inv-brand { font-size: 20px; font-weight: 900; color: #0f172a; margin: 0; }
        .inv-sub { font-size: 13.5px; color: #64748b; margin-top: 4px; }
        .inv-meta { text-align: left; font-size: 13.5px; line-height: 1.8; color: #334155; }
        .inv-badge { display: inline-block; padding: 3px 10px; border-radius: 7px; font-size: 12.5px; font-weight: 800; }
        .inv-badge.paid { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
        .inv-badge.pending { background: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
        .inv-badge.failed { background: #fff1f2; color: #be123c; border: 1px solid #fecdd3; }
        .inv-parties { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; margin-bottom: 20px; }
        @media (max-width: 600px) { .inv-parties { grid-template-columns: 1fr; } }
        .inv-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 11px; padding: 12px 14px; font-size: 13.5px; line-height: 1.75; }
        .inv-box-title { font-weight: 800; color: #0f172a; margin-bottom: 4px; font-size: 14px; }
        .inv-table { width: 100%; border-collapse: collapse; font-size: 14px; margin-bottom: 18px; }
        .inv-table th { background: #f1f5f9; color: #334155; padding: 10px 12px; text-align: right; border: 1px solid #e2e8f0; font-weight: 800; }
        .inv-table td { padding: 10px 12px; border: 1px solid #e2e8f0; color: #0f172a; font-variant-numeric: tabular-nums; }
        .inv-totals { max-width: 360px; margin-right: auto; display: flex; flex-direction: column; gap: 7px; font-size: 14px; }
        .inv-tot-row { display: flex; justify-content: space-between; align-items: center; color: #475569; }
        .inv-tot-grand { border-top: 2px solid #0f172a; padding-top: 8px; margin-top: 4px; font-size: 17px; font-weight: 900; color: #0f172a; }
        @media print {
            body * { visibility: hidden; }
            .inv-paper, .inv-paper * { visibility: visible; }
            .inv-paper { position: absolute; inset: 0; border: none; box-shadow: none; padding: 12px; }
            .no-print { display: none !important; }
        }
    </style>

    <div class="inv-bar no-print">
        <a href="{{ route('panels.subscribe.index') }}" class="inv-btn">← بازگشت به پنل اشتراک</a>
        <button type="button" onclick="window.print()" class="inv-btn inv-btn-primary">چاپ / دریافت PDF فاکتور</button>
    </div>

    <div class="inv-paper">
        <div class="inv-head">
            <div>
                <h1 class="inv-brand">{{ $brandName }}</h1>
                <div class="inv-sub">صورت‌حساب الکترونیکی اشتراک پنل و امکانات فضای کاری</div>
            </div>
            <div class="inv-meta">
                <div>شماره فاکتور: <strong style="font-family:monospace;">{{ $order->invoice_number }}</strong></div>
                <div>تاریخ صدور (شمسی): <strong>{{ $order->jalaliCreatedAt(true) }}</strong></div>
                @if($order->ends_at)
                    <div>اعتبار اشتراک تا: <strong style="color:#047857;">{{ $order->jalaliEndsAt() }}</strong></div>
                @endif
                <div style="margin-top:4px;">
                    @if($order->status === 'paid')
                        <span class="inv-badge paid">پرداخت‌شده</span>
                    @elseif($order->status === 'pending')
                        <span class="inv-badge pending">در انتظار پرداخت</span>
                    @else
                        <span class="inv-badge failed">ناموفق</span>
                    @endif
                </div>
            </div>
        </div>

        <div class="inv-parties">
            <div class="inv-box">
                <div class="inv-box-title">مشخصات خریدار</div>
                <div>نام و نام خانوادگی: <strong>{{ $buyerName }}</strong></div>
                <div>فضای کاری: <strong>{{ $workspace?->name ?? '-' }}</strong></div>
                @if(! empty($buyer->mobile))
                    <div>شماره موبایل: <span dir="ltr">{{ $buyer->mobile }}</span></div>
                @endif
                @if(! empty($buyer->email))
                    <div>ایمیل: <span dir="ltr">{{ $buyer->email }}</span></div>
                @endif
            </div>
            <div class="inv-box">
                <div class="inv-box-title">اطلاعات پرداخت و سرویس</div>
                <div>پنل اشتراک: <strong>{{ $order->panel?->title ?? '-' }}</strong></div>
                <div>مدت اشتراک: <strong>{{ $orderMonths }} ماهه</strong></div>
                <div>ظرفیت کاربران مجاز: <strong>{{ $cap['label'] }}</strong> ({{ $cap['detail'] }})</div>
                <div>درگاه / پیگیری: <strong>{{ $order->gateway }}</strong> · <span style="font-family:monospace;">{{ $tx?->ref_id ?? '—' }}</span></div>
            </div>
        </div>

        <table class="inv-table">
            <thead>
                <tr>
                    <th style="width:52px;">ردیف</th>
                    <th>شرح خدمات / قابلیت</th>
                    <th>تعداد / مدت</th>
                    <th>مبلغ ({{ $currencyLabel }})</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>۱</td>
                    <td>اشتراک پایه پنل «{{ $order->panel?->title ?? 'پنل' }}»</td>
                    <td>{{ $orderMonths }} ماه</td>
                    <td>{{ number_format($planBaseTotal) }}</td>
                </tr>
                @foreach((is_array($orderAddons) ? $orderAddons : []) as $idx => $oa)
                    <tr>
                        <td>{{ $idx + 2 }}</td>
                        <td>{{ $oa['title'] ?? 'امکانات اضافه' }}</td>
                        <td>{{ (int) ($oa['qty'] ?? 1) }} × {{ $orderMonths }} ماه</td>
                        <td>{{ number_format((int) ($oa['line_total'] ?? 0) * $orderMonths) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="inv-totals">
            <div class="inv-tot-row">
                <span>جمع کل قبل از تخفیف:</span>
                <strong>{{ number_format((int) $order->base_amount) }} {{ $currencyLabel }}</strong>
            </div>
            @if((int) $order->discount_amount > 0)
                <div class="inv-tot-row" style="color:#047857;">
                    <span>تخفیف ({{ $orderMonthDisc > 0 ? $orderMonthDisc . '٪ چندماهه / کد تخفیف' : 'تخفیف' }}):</span>
                    <strong>−{{ number_format((int) $order->discount_amount) }} {{ $currencyLabel }}</strong>
                </div>
            @endif
            <div class="inv-tot-row">
                <span>مالیات بر ارزش افزوده:</span>
                <strong>{{ number_format((int) $order->vat_amount) }} {{ $currencyLabel }}</strong>
            </div>
            <div class="inv-tot-row inv-tot-grand">
                <span>مبلغ قابل پرداخت:</span>
                <span>{{ number_format((int) $order->total_amount) }} {{ $currencyLabel }}</span>
            </div>
        </div>
    </div>
</div>
@endsection
