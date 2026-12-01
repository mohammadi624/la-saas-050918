@extends('public-customer::layouts.portal')
@section('title', 'امنیت حساب')
@section('heading', 'امنیت حساب و تغییر رمز عبور')

@section('content')
<div class="grid g2">
    <div class="card">
        <h2>تغییر یا تنظیم رمز عبور</h2>
        <p class="small" style="margin-top:0;">اگر با کد پیامکی ثبت‌نام کرده‌اید، از این بخش می‌توانید برای ورود با رمز عبور یک رمز ثابت تنظیم کنید (حداقل {{ $passwordMin }} کاراکتر).</p>
        <form action="{{ route('customer.security.password') }}" method="POST">
            @csrf
            <div class="fg">
                <label for="cs_pass">رمز عبور جدید *</label>
                <input id="cs_pass" type="password" name="password" dir="ltr" minlength="{{ $passwordMin }}" required class="inp">
            </div>
            <div class="fg">
                <label for="cs_pass_conf">تکرار رمز عبور جدید *</label>
                <input id="cs_pass_conf" type="password" name="password_confirmation" dir="ltr" minlength="{{ $passwordMin }}" required class="inp">
            </div>
            <label style="display:flex;align-items:center;gap:8px;font-size:13px;margin-bottom:14px;cursor:pointer;">
                <input type="checkbox" name="logout_others" value="1">
                <span>بستن نشست‌های فعال سایر دستگاه‌ها پس از تغییر رمز</span>
            </label>
            <button type="submit" class="btn btn-pri">ذخیره رمز عبور جدید</button>
        </form>
    </div>

    <div class="card">
        <h2>وضعیت امنیتی نشست</h2>
        <table>
            <tr><th>شماره موبایل</th><td dir="ltr" style="text-align:right;">{{ $user->mobile ?? '—' }}</td></tr>
            <tr><th>آخرین ورود</th><td dir="ltr" style="text-align:right;">{{ $user->last_login_at ?? '—' }}</td></tr>
            <tr><th>آی‌پی آخرین ورود</th><td dir="ltr" style="text-align:right;">{{ $user->last_login_ip ?? '—' }}</td></tr>
            <tr><th>وضعیت هویت</th><td><span class="pill pill-ok">فعال</span></td></tr>
        </table>
    </div>
</div>
@endsection
