@extends('sazeh::layouts.dashboard')

@section('title', 'درگاه آزمایشی پرداخت یکپارچه')

@section('content')
<div style="max-width:520px;margin:1.75rem auto;padding:0 0.75rem;" dir="rtl">
    <div style="background:#fff;border:1px solid var(--line, #e2e8f0);border-radius:16px;overflow:hidden;box-shadow:0 12px 30px rgba(15,23,42,.08);">
        <div style="background:linear-gradient(135deg, var(--side, #0f172a), #1e293b);color:#fff;padding:1.4rem;text-align:center;">
            <span style="display:inline-block;background:rgba(245,158,11,.2);color:#fcd34d;border:1px solid rgba(252,211,77,.35);padding:3px 12px;border-radius:999px;font-size:12.5px;font-weight:700;margin-bottom:8px;">
                شبیه‌ساز پرداخت یکپارچه (PayableContract)
            </span>
            <h3 style="margin:0 0 6px;font-size:18px;font-weight:800;">{{ $gatewayTitle }}</h3>
            <div style="font-size:13px;color:#cbd5e1;">شناسه پذیرنده: <code dir="ltr">{{ $merchantId }}</code></div>
        </div>

        <div style="padding:1.4rem;">
            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:14px 16px;margin-bottom:16px;display:grid;gap:10px;font-size:14px;">
                <div style="display:flex;justify-content:space-between;gap:8px;border-bottom:1px dashed #cbd5e1;padding-bottom:8px;">
                    <span style="color:#64748b;">شرح پرداخت</span>
                    <strong>{{ $tx->description }}</strong>
                </div>
                <div style="display:flex;justify-content:space-between;gap:8px;border-bottom:1px dashed #cbd5e1;padding-bottom:8px;">
                    <span style="color:#64748b;">مبلغ ناخالص</span>
                    <strong>{{ number_format((int) $tx->gross_amount_minor) }} {{ $currency === 'IRR' ? 'ریال' : 'تومان' }}</strong>
                </div>
                @if((int) $tx->discount_amount_minor > 0)
                    <div style="display:flex;justify-content:space-between;gap:8px;border-bottom:1px dashed #cbd5e1;padding-bottom:8px;color:#059669;">
                        <span>تخفیف ({{ $tx->coupon_code }})</span>
                        <strong>−{{ number_format((int) $tx->discount_amount_minor) }}</strong>
                    </div>
                @endif
                @if((int) $tx->wallet_used_minor > 0)
                    <div style="display:flex;justify-content:space-between;gap:8px;border-bottom:1px dashed #cbd5e1;padding-bottom:8px;color:#2563eb;">
                        <span>کسر از کیف پول</span>
                        <strong>−{{ number_format((int) $tx->wallet_used_minor) }}</strong>
                    </div>
                @endif
                <div style="display:flex;justify-content:space-between;gap:8px;padding-top:4px;font-size:16px;font-weight:800;">
                    <span>مبلغ قابل پرداخت در درگاه</span>
                    <strong style="color:var(--pri, #0f766e);">{{ number_format((int) $tx->gateway_amount_minor) }} {{ $currency === 'IRR' ? 'ریال' : 'تومان' }}</strong>
                </div>
            </div>

            <form method="POST" action="{{ route('panels.unified.sandbox.complete', ['uuid' => $tx->uuid]) }}" style="display:grid;gap:10px;">
                @csrf
                <input type="hidden" name="sig" value="{{ $sig }}">
                <button type="submit" name="action" value="pay" style="width:100%;padding:12px;border-radius:10px;border:none;background:var(--pri, #0f766e);color:#fff;font-weight:800;cursor:pointer;">
                    تایید پرداخت موفق
                </button>
                <button type="submit" name="action" value="cancel" style="width:100%;padding:12px;border-radius:10px;border:1px solid #fecdd3;background:#fff;color:#be123c;font-weight:800;cursor:pointer;">
                    انصراف و بازگشت ناموفق
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
