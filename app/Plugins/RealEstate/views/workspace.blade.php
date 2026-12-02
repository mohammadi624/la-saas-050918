@extends('sazeh::layouts.dashboard')

@section('title', $title)
@section('heading', $title . ' — پنل فضای کاری')

@section('content')
<div style="display:grid;gap:14px;" dir="rtl">
    <div style="background:#fff;border:1px solid var(--line,#e2e8f0);border-radius:14px;padding:18px;">
        <h3 style="margin:0 0 8px;">وضعیت اشتراک و سهمیه افزونه RealEstate</h3>
        <p>وضعیت اشتراک فعلی: <strong>{{ $subStatus['status'] ?? 'active' }}</strong></p>
        <p>سقف سهمیه مجاز در پلن فعلی: <strong>{{ $quota === null ? 'نامحدود' : number_format((int) $quota) }}</strong></p>
        <form method="POST" action="{{ route('real_estate.checkout') }}" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-top:12px;">
            @csrf
            <input type="text" name="coupon_code" placeholder="کد تخفیف (اختیاری)" style="padding:8px 10px;border:1px solid #cbd5e1;border-radius:8px;">
            <label style="display:flex;align-items:center;gap:4px;">
                <input type="checkbox" name="use_wallet" value="1"> استفاده از کیف پول
            </label>
            <button type="submit" style="padding:8px 16px;background:var(--pri,#3157c8);color:#fff;border:none;border-radius:8px;font-weight:700;cursor:pointer;">
                تست پرداخت یکپارچه (PayableContract)
            </button>
        </form>
    </div>
</div>
@endsection