@extends('public-customer::layouts.portal')
@section('title', 'پیشخوان مشتری')
@section('heading', 'پیشخوان حساب کاربری')

@section('content')
<div class="grid g4" style="margin-bottom:16px;">
    <div class="stat">
        <b>{{ number_format($availableBalance) }} <span style="font-size:12px;">تومان</span></b>
        <span>موجودی قابل برداشت کیف پول</span>
    </div>
    <div class="stat">
        <b>{{ number_format($pendingBalance) }} <span style="font-size:12px;">تومان</span></b>
        <span>پورسانت در انتظار آزادسازی</span>
    </div>
    <div class="stat">
        <b>{{ number_format($referredCount) }} نفر</b>
        <span>تعداد دعوت‌شدگان با کد شما</span>
    </div>
    <div class="stat">
        <b>{{ $profilePercent }}٪</b>
        <span>تکمیل اطلاعات پروفایل و نشانی</span>
    </div>
</div>

<div class="grid g2">
    <div class="card">
        <h2>مشخصات حساب و وضعیت تایید</h2>
        <table>
            <tr>
                <th>نام کامل</th>
                <td><b>{{ $user->name ?? '—' }}</b></td>
            </tr>
            <tr>
                <th>شماره موبایل</th>
                <td dir="ltr" style="text-align:right;">
                    {{ $user->mobile ?? '—' }}
                    @if(!empty($account?->otp_verified))
                        <span class="pill pill-ok">تایید پیامکی</span>
                    @else
                        <span class="pill pill-warn">تاییدنشده</span>
                    @endif
                </td>
            </tr>
            <tr>
                <th>نوع حساب</th>
                <td><span class="pill pill-ok">مشتری / خریدار عمومی (بدون پنل SaaS)</span></td>
            </tr>
            <tr>
                <th>نشانی پیش‌فرض</th>
                <td>{{ trim(($user->province ?? '') . ' ' . ($user->city ?? '') . ' ' . ($user->address ?? '')) ?: 'هنوز ثبت نشده است' }}</td>
            </tr>
        </table>
        <div style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap;">
            <a href="{{ route('customer.profile') }}" class="btn btn-pri">تکمیل پروفایل و نشانی</a>
            <a href="{{ route('customer.security') }}" class="btn btn-out">تنظیم / تغییر رمز عبور</a>
        </div>
    </div>

    <div class="card">
        <h2>کد معرف اختصاصی شما</h2>
        <p class="small" style="margin-top:0;">دوستان خود را با لینک زیر دعوت کنید و پورسانت معرفی دریافت کنید.</p>
        <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:11px;padding:12px;margin-bottom:10px;">
            <div class="small">کد معرف: <b dir="ltr" style="color:#0f172a;font-size:15px;">{{ $referralCode ?: '—' }}</b></div>
            <div class="small" style="margin-top:6px;word-break:break-all;" dir="ltr" id="custInviteLink">{{ $inviteUrl }}</div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <button type="button" class="btn btn-pri" onclick="navigator.clipboard && navigator.clipboard.writeText(document.getElementById('custInviteLink').textContent.trim()).then(()=>this.textContent='کپی شد!')">کپی لینک دعوت</button>
            <a href="{{ route('customer.wallet') }}" class="btn btn-out">مدیریت کیف پول و تسویه</a>
        </div>
    </div>
</div>

@if(!empty($pluginWidgets))
    <div class="grid g2" style="margin-top:14px;">
        @foreach($pluginWidgets as $w)
            <div class="card">
                <h2>{{ $w['title'] ?? 'بخش افزونه' }}</h2>
                @if(!empty($w['view']) && view()->exists($w['view']))
                    @include($w['view'], ['widget' => $w])
                @else
                    <p class="small">{{ $w['description'] ?? '' }}</p>
                    @if(!empty($w['route']) && \Illuminate\Support\Facades\Route::has($w['route']))
                        <a href="{{ route($w['route']) }}" class="btn btn-pri">{{ $w['cta'] ?? 'مشاهده' }}</a>
                    @endif
                @endif
            </div>
        @endforeach
    </div>
@else
    <div class="card" style="margin-top:14px;">
        <h2>سفارش‌ها، خریدها و فعالیت‌های من</h2>
        <p class="small" style="margin:0;">
            حساب مشتری عمومی شما آماده است؛ به‌محض نصب هر افزونه دامنه (مانند <b>فروشگاه آنلاین</b> یا <b>املاک و رزرو</b>)، فهرست سفارش‌ها، علاقه‌مندی‌ها و درخواست‌های شما به‌صورت خودکار در این بخش نمایش داده می‌شود.
        </p>
    </div>
@endif

@if($recentTransactions->isNotEmpty())
    <div class="card" style="margin-top:14px;">
        <h2>آخرین تراکنش‌های کیف پول</h2>
        <div class="tbl-wrap">
            <table>
                <thead>
                    <tr>
                        <th>شرح</th>
                        <th>نوع</th>
                        <th>مبلغ</th>
                        <th>وضعیت</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recentTransactions as $tx)
                        <tr>
                            <td>{{ $tx->description ?? $tx->kind }}</td>
                            <td>{{ $tx->direction === 'credit' ? 'واریز' : 'برداشت' }}</td>
                            <td><b>{{ number_format((int) $tx->amount_minor) }}</b> تومان</td>
                            <td>
                                <span class="pill {{ $tx->status === 'released' ? 'pill-ok' : 'pill-warn' }}">
                                    {{ $tx->status === 'released' ? 'آزادشده' : 'معلق' }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

@if(!empty($sazehCustomerCanUpgrade))
    <div class="card" style="margin-top:14px;background:linear-gradient(135deg,#ecfdf5 0%,#ffffff 75%);border-color:#a7f3d0;">
        <h2>راه‌اندازی کسب‌وکار یا پنل اختصاصی خودتان</h2>
        <p class="small" style="margin-top:0;">اگر مایلید علاوه بر حساب خریدار، صاحب یک پنل مدیریت اختصاصی (فروشگاه، دفتر املاک یا فضای کاری SaaS) شوید، با یک کلیک حسابتان را ارتقا دهید.</p>
        <a href="{{ route('customer.upgrade') }}" class="btn btn-pri">ساخت فضای کاری و خرید پنل</a>
    </div>
@endif
@endsection
