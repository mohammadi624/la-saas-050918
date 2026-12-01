@extends('sazeh::layouts.dashboard')

@section('title', 'درگاه آزمایشی پرداخت')

@section('content')
<div class="pp-sbx-wrap" dir="rtl">
    <style>
        .pp-sbx-wrap {
            max-width: 520px;
            margin: 1.75rem auto;
            padding: 0 0.75rem;
            color: #0f172a;
            font-family: var(--font-ui, inherit);
            font-size: var(--fs-body, 14px);
        }
        .pp-sbx-wrap * { box-sizing: border-box; }
        .pp-sbx-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 1.2rem;
            overflow: hidden;
            box-shadow: 0 14px 34px rgba(15, 23, 42, 0.09);
        }
        .pp-sbx-header {
            background: linear-gradient(135deg, {{ $__buyerSide }}, #0f172a);
            color: #ffffff;
            padding: 1.5rem 1.5rem 1.35rem;
            text-align: center;
        }
        .pp-sbx-badge {
            display: inline-block;
            background: rgba(245, 158, 11, 0.2);
            color: #fcd34d;
            border: 1px solid rgba(252, 211, 77, 0.35);
            padding: 0.22rem 0.75rem;
            border-radius: 999px;
            font-size: var(--fs-sm, 12.5px);
            font-weight: 700;
            margin-bottom: 0.6rem;
        }
        .pp-sbx-body { padding: 1.5rem; }
        .pp-sbx-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 16px 18px;
            margin-bottom: 18px;
            font-size: 14.5px;
        }
        .pp-sbx-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            padding: 9px 0;
            border-bottom: 1px dashed #cbd5e1;
        }
        .pp-sbx-row:last-child { border-bottom: none; padding-top: 12px; font-size: 16px; font-weight: 800; }
        .pp-sbx-btn {
            width: 100%;
            padding: 12px 16px;
            border-radius: 10px;
            font-size: var(--fs-btn, 13.5px);
            font-weight: 800;
            cursor: pointer;
            border: 1px solid transparent;
            font-family: var(--font-ui, inherit);
            transition: all 150ms ease;
        }
        .pp-sbx-ok { background: {{ $__buyerPri }}; color: #ffffff; margin-bottom: 10px; box-shadow: 0 4px 12px rgba(15, 23, 42, 0.18); }
        .pp-sbx-ok:hover { filter: brightness(0.92); }
        .pp-sbx-cancel { background: #ffffff; color: #be123c; border-color: #fecdd3; }
        .pp-sbx-cancel:hover { background: #fff1f2; }
    </style>

    <div class="pp-sbx-card">
        <div class="pp-sbx-header">
            <span class="pp-sbx-badge" style="font-size:13px;">حالت آزمایشی محلی (Sandbox)</span>
            <h3 style="margin:0 0 6px;font-weight:800;font-size:19px;">{{ $gatewayTitle }}</h3>
            <div style="font-size:13.5px;color:#cbd5e1;">کد پذیرنده: <code dir="ltr" style="background:rgba(255,255,255,0.12);padding:2px 8px;border-radius:5px;">{{ $merchantId }}</code></div>
        </div>

        <div class="pp-sbx-body">
            @php
                $sbxAddons = $order->selected_addons ?: ($order->meta['selected_addons'] ?? []);
                $sbxMonths = $order->effectiveMonthsCount();
                $sbxMonthDiscPct = $order->effectiveMonthDiscountPct();
                $sbxMonthDiscAmt = (int) ($order->month_discount_amount ?? ($order->meta['month_discount_amount'] ?? 0));
            @endphp
            <div class="pp-sbx-box">
                <div class="pp-sbx-row">
                    <span style="color:#64748b;">شماره فاکتور</span>
                    <strong style="font-family:monospace;direction:ltr;">{{ $order->invoice_number }}</strong>
                </div>
                <div class="pp-sbx-row">
                    <span style="color:#64748b;">تاریخ فاکتور (شمسی)</span>
                    <strong style="direction:ltr;">{{ $order->jalaliCreatedAt(true) }}</strong>
                </div>
                <div class="pp-sbx-row">
                    <span style="color:#64748b;">پنل و مدت انتخابی</span>
                    <strong>{{ $order->panel?->title }} ({{ $sbxMonths }} ماهه)</strong>
                </div>
                @if($sbxMonthDiscPct > 0)
                    <div class="pp-sbx-row">
                        <span style="color:#059669;">تخفیف چندماهه ({{ $sbxMonthDiscPct }}٪)</span>
                        <strong style="color:#059669;">−{{ number_format($sbxMonthDiscAmt) }}</strong>
                    </div>
                @endif
                @if(is_array($sbxAddons) && count($sbxAddons) > 0)
                    <div class="pp-sbx-row" style="flex-direction:column;align-items:stretch;">
                        <span style="color:#64748b;margin-bottom:4px;">امکانات اضافی انتخاب‌شده ({{ $sbxMonths }} ماهه)</span>
                        @foreach($sbxAddons as $sa)
                            <div style="display:flex;justify-content:space-between;font-size:13.5px;color:#334155;">
                                <span>{{ $sa['title'] ?? '' }} (×{{ $sa['qty'] ?? 1 }})</span>
                                <strong>{{ number_format((int) ($sa['subtotal'] ?? 0)) }}</strong>
                            </div>
                        @endforeach
                    </div>
                @endif
                <div class="pp-sbx-row">
                    <span style="color:#64748b;">شناسه تراکنش</span>
                    <code dir="ltr" style="font-size:13.5px;">{{ $transaction->authority }}</code>
                </div>
                <div class="pp-sbx-row">
                    <span>مبلغ قابل پرداخت</span>
                    <strong style="color:{{ $__buyerPri }};font-size:19px;">{{ number_format($transaction->amount) }} {{ $currency === 'IRR' ? 'ریال' : ($currency === 'USD' ? 'دلار' : 'تومان') }}</strong>
                </div>
            </div>

            <form method="POST" action="{{ route('panels.payment.sandbox.complete', $transaction) }}">
                @csrf
                <button type="submit" name="action" value="pay" class="pp-sbx-btn pp-sbx-ok">
                    تایید پرداخت موفق و فعال‌سازی پنل
                </button>
                <button type="submit" name="action" value="cancel" class="pp-sbx-btn pp-sbx-cancel">
                    انصراف و بازگشت ناموفق
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
