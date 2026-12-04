@php
    $contract = class_exists(\App\Modules\Auth\Support\SazehAuthBridge::class)
        ? \App\Modules\Auth\Support\SazehAuthBridge::resolveContract()
        : ['captchaEnabled' => true, 'captchaSvg' => '', 'loginSettings' => []];
    $fontInfo = class_exists(\App\Modules\Auth\Support\SazehAuthBridge::class)
        ? \App\Modules\Auth\Support\SazehAuthBridge::resolveUiFont()
        : ['stack' => "'Vazirmatn', Tahoma, system-ui, sans-serif"];
    $captchaEnabled = (bool) ($contract['captchaEnabled'] ?? true);
    $captchaSvg = (string) ($contract['captchaSvg'] ?? '');
    $siteTitle = (string) ($contract['loginSettings']['site_title'] ?? config('app.name', 'فروشگاه و پلتفرم'));
    $priColor = (string) (config('sazeh.panels.user.color') ?: '#6d28d9');
    $passwordMin = max(4, min(64, (int) config('sazeh.security.password_min', config('sazeh.password_min', 8))));
    $refPrefill = (string) ($referralCodePrefill ?? old('referral_code', ''));
@endphp
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>ثبت‌نام سریع مشتری — {{ $siteTitle }}</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css">
    <style>
        :root { --pri: {{ $priColor }}; --font-ui: {!! $fontInfo['stack'] !!}; }
        * { box-sizing: border-box; }
        body {
            margin: 0; min-height: 100vh; font-family: var(--font-ui);
            background: linear-gradient(135deg, #f5f3ff 0%, #eff6ff 55%, #f8fafc 100%);
            display: flex; align-items: center; justify-content: center; padding: 20px; color: #0f172a;
        }
        .box {
            width: 100%; max-width: 470px; background: #fff; border: 1px solid #e2e8f0;
            border-radius: 20px; padding: 26px 24px; box-shadow: 0 18px 40px -24px rgba(15,23,42,.28);
        }
        .badge { display: inline-block; padding: 4px 10px; border-radius: 999px; background: #f3e8ff; color: #6b21a8; font-size: 11.5px; font-weight: 800; margin-bottom: 10px; }
        h1 { margin: 0 0 6px; font-size: 20px; font-weight: 800; }
        .sub { margin: 0 0 18px; font-size: 13px; color: #64748b; }
        .field { margin-bottom: 12px; }
        .lbl { display: block; font-size: 12.5px; font-weight: 700; color: #334155; margin-bottom: 5px; }
        .inp { width: 100%; border: 1px solid #cbd5e1; border-radius: 11px; padding: 9.5px 12px; font-family: inherit; font-size: 14px; }
        .inp:focus { outline: 2px solid color-mix(in srgb, var(--pri) 20%, transparent); border-color: var(--pri); }
        .hidden { display: none !important; }
        .input-wrap { position: relative; display: flex; align-items: center; }
        .inp.has-eye { padding-left: 42px; }
        .eye-btn { position: absolute; left: 6px; top: 50%; transform: translateY(-50%); width: 32px; height: 32px; border: 0; border-radius: 8px; background: transparent; color: #64748b; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; }
        .eye-btn:hover { background: #f1f5f9; color: #0f172a; }
        .row2 { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .otp-row { display: flex; gap: 8px; }
        .btn-send { white-space: nowrap; border: 1px solid var(--pri); background: #fff; color: var(--pri); border-radius: 11px; padding: 0 13px; font-family: inherit; font-size: 12.5px; font-weight: 800; cursor: pointer; }
        .captcha-row { display: flex; gap: 8px; align-items: center; }
        .btn-sub { width: 100%; border: 0; background: var(--pri); color: #fff; border-radius: 12px; padding: 11px; font-family: inherit; font-size: 14.5px; font-weight: 800; cursor: pointer; margin-top: 6px; }
        .alert-err { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 10px 12px; border-radius: 11px; font-size: 13px; margin-bottom: 12px; }
        .note { font-size: 12px; margin-top: 4px; color: #475569; }
        .foot { margin-top: 16px; padding-top: 14px; border-top: 1px solid #e2e8f0; display: grid; gap: 8px; font-size: 12.5px; text-align: center; color: #64748b; }
        .foot a { color: var(--pri); font-weight: 700; text-decoration: none; }
        @media (max-width: 540px) { .row2 { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<div class="box">
    <span class="badge">{{ $siteTitle }} · ثبت‌نام مشتریان</span>
    <h1>ساخت حساب خریدار / کاربر عمومی</h1>
    <p class="sub">فقط با نام و موبایل عضو شوید — بدون ساخت پنل پیچیده کسب‌وکار.</p>

    @if($errors->any())
        <div class="alert-err">
            @foreach($errors->all() as $err)<div>{{ $err }}</div>@endforeach
        </div>
    @endif

    <form action="{{ route('customer.register.store') }}" method="POST">
        @csrf
        <div class="field">
            <label class="lbl" for="cr_name">نام و نام خانوادگی *</label>
            <input id="cr_name" type="text" name="full_name" value="{{ old('full_name') }}" required placeholder="مثلاً سارا محمدی" class="inp">
        </div>

        <div class="field">
            <label class="lbl" for="cr_mobile">شماره موبایل *</label>
            <div class="otp-row">
                <input id="cr_mobile" type="tel" name="mobile" value="{{ old('mobile') }}" dir="ltr" required placeholder="09123456789" class="inp">
                <button type="button" id="crSendOtpBtn" class="btn-send">ارسال کد تایید</button>
            </div>
            <div id="crOtpFeedback" class="note"></div>
        </div>

        <div class="field">
            <label class="lbl" for="cr_code">کد تایید پیامکی (۶ رقمی) *</label>
            <input id="cr_code" type="text" name="verification_code" value="{{ old('verification_code') }}" dir="ltr" maxlength="6" inputmode="numeric" required placeholder="------" class="inp" style="text-align:center;font-weight:800;letter-spacing:.28em;">
        </div>

        <div class="row2">
            <div class="field">
                <label class="lbl" for="cr_pass">رمز عبور (اختیاری، حداقل {{ $passwordMin }} کاراکتر)</label>
                <div class="input-wrap">
                    <input id="cr_pass" type="password" name="password" dir="ltr" minlength="{{ $passwordMin }}" placeholder="••••••••" class="inp has-eye">
                    <button type="button" class="eye-btn js-eye-toggle" data-target="cr_pass" aria-label="نمایش رمز عبور" title="نمایش رمز عبور">
                        <svg class="eye-open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="eye-closed hidden" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" y1="2" x2="22" y2="22"/></svg>
                    </button>
                </div>
            </div>
            <div class="field">
                <label class="lbl" for="cr_pass_conf">تکرار رمز عبور</label>
                <div class="input-wrap">
                    <input id="cr_pass_conf" type="password" name="password_confirmation" dir="ltr" minlength="{{ $passwordMin }}" placeholder="••••••••" class="inp has-eye">
                    <button type="button" class="eye-btn js-eye-toggle" data-target="cr_pass_conf" aria-label="نمایش تکرار رمز عبور" title="نمایش رمز عبور">
                        <svg class="eye-open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="eye-closed hidden" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" y1="2" x2="22" y2="22"/></svg>
                    </button>
                </div>
            </div>
        </div>

        <div class="row2">
            <div class="field">
                <label class="lbl" for="cr_email">ایمیل (اختیاری)</label>
                <input id="cr_email" type="email" name="email" value="{{ old('email') }}" dir="ltr" placeholder="name@example.com" class="inp">
            </div>
            <div class="field">
                <label class="lbl" for="cr_ref">کد معرف (اختیاری)</label>
                <input id="cr_ref" type="text" name="referral_code" value="{{ $refPrefill }}" dir="ltr" placeholder="SZ8K2M4P" class="inp" style="text-transform:uppercase;font-weight:700;">
            </div>
        </div>

        @if($captchaEnabled)
        <div class="field">
            <label class="lbl" for="cr_captcha">کد امنیتی *</label>
            <div class="captcha-row">
                <input id="cr_captcha" type="text" name="captcha_code" dir="ltr" maxlength="5" required placeholder="XXXXX" class="inp">
                <div id="crCaptchaSlot">{!! $captchaSvg !!}</div>
                <button type="button" id="crCaptchaRefresh" class="btn-send" style="padding:10px;">جدید</button>
            </div>
        </div>
        @endif

        <button type="submit" class="btn-sub">تایید کد و ایجاد حساب مشتری</button>
    </form>

    <div class="foot">
        <div>قبلاً ثبت‌نام کرده‌اید؟ <a href="{{ route('customer.login') }}">ورود مشتری</a></div>
        <div>قصد خرید اشتراک و راه‌اندازی پنل کسب‌وکار را دارید؟ <a href="{{ route('sazeh.register', ['type' => 'workspace']) }}">ثبت‌نام صاحب پنل (SaaS)</a></div>
    </div>
</div>
<script>
(function () {
    document.querySelectorAll('.js-eye-toggle').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var target = document.getElementById(btn.getAttribute('data-target'));
            if (!target) return;
            var showing = target.type === 'text';
            target.type = showing ? 'password' : 'text';
            var o = btn.querySelector('.eye-open');
            var c = btn.querySelector('.eye-closed');
            if (o && c) { o.classList.toggle('hidden', !showing); c.classList.toggle('hidden', showing); }
        });
    });
    function normDigits(s) {
        return String(s || '').replace(/[۰-۹]/g, d => String('۰۱۲۳۴۵۶۷۸۹'.indexOf(d))).replace(/[٠-٩]/g, d => String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)));
    }
    var refBtn = document.getElementById('crCaptchaRefresh');
    if (refBtn) {
        refBtn.addEventListener('click', function () {
            fetch(@json(route('auth.captcha.refresh')), { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
                .then(r => r.json()).then(d => {
                    if (d && d.svg) document.getElementById('crCaptchaSlot').innerHTML = d.svg;
                }).catch(() => {});
        });
    }
    var sendBtn = document.getElementById('crSendOtpBtn');
    if (sendBtn) {
        sendBtn.addEventListener('click', function () {
            var mob = normDigits((document.getElementById('cr_mobile') || {}).value || '').trim();
            var fb = document.getElementById('crOtpFeedback');
            var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
            fb.textContent = 'در حال ارسال کد تایید...';
            fetch(@json(route('auth.register.code.send')), {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ mobile: mob })
            }).then(r => r.json().then(d => ({ ok: r.ok, d: d }))).then(res => {
                fb.textContent = (res.d && res.d.message) ? res.d.message : 'انجام شد.';
                fb.style.color = res.ok ? '#047857' : '#b91c1c';
                if (res.d && res.d.dev_code) {
                    var c = document.getElementById('cr_code');
                    if (c) c.value = res.d.dev_code;
                    fb.textContent += ' (کد آزمایشی: ' + res.d.dev_code + ')';
                }
            }).catch(() => { fb.textContent = 'خطا در ارتباط با سرور.'; fb.style.color = '#b91c1c'; });
        });
    }
})();
</script>
</body>
</html>
