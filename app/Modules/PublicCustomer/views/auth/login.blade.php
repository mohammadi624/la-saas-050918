@php
    $contract = class_exists(\App\Modules\Auth\Support\SazehAuthBridge::class)
        ? \App\Modules\Auth\Support\SazehAuthBridge::resolveContract()
        : ['allowOtp' => true, 'allowPassword' => true, 'allowRegister' => true, 'captchaEnabled' => true, 'captchaSvg' => '', 'loginSettings' => []];
    $fontInfo = class_exists(\App\Modules\Auth\Support\SazehAuthBridge::class)
        ? \App\Modules\Auth\Support\SazehAuthBridge::resolveUiFont()
        : ['stack' => "'Vazirmatn', Tahoma, system-ui, sans-serif"];
    $captchaEnabled = (bool) ($contract['captchaEnabled'] ?? true);
    $captchaSvg = (string) ($contract['captchaSvg'] ?? '');
    $allowOtp = (bool) ($contract['allowOtp'] ?? true);
    $allowPassword = (bool) ($contract['allowPassword'] ?? true);
    $allowRegister = (bool) ($contract['allowRegister'] ?? true);
    $initialTab = request()->query('tab') === 'otp' ? 'otp' : ($allowOtp ? 'otp' : 'password');
    if (old('_auth_tab') === 'password') { $initialTab = 'password'; }
    if (old('_auth_tab') === 'otp') { $initialTab = 'otp'; }
    $siteTitle = (string) ($contract['loginSettings']['site_title'] ?? config('app.name', 'فروشگاه و پلتفرم'));
    $priColor = (string) (config('sazeh.panels.user.color') ?: '#6d28d9');
@endphp
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>ورود مشتریان — {{ $siteTitle }}</title>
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
            width: 100%; max-width: 440px; background: #fff; border: 1px solid #e2e8f0;
            border-radius: 20px; padding: 26px 24px; box-shadow: 0 18px 40px -24px rgba(15,23,42,.28);
        }
        .badge { display: inline-block; padding: 4px 10px; border-radius: 999px; background: #f3e8ff; color: #6b21a8; font-size: 11.5px; font-weight: 800; margin-bottom: 10px; }
        h1 { margin: 0 0 6px; font-size: 20px; font-weight: 800; }
        .sub { margin: 0 0 18px; font-size: 13px; color: #64748b; }
        .tabs { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; background: #f1f5f9; padding: 5px; border-radius: 12px; margin-bottom: 16px; }
        .tab-btn { border: 0; background: transparent; padding: 8px; border-radius: 9px; font-family: inherit; font-size: 13px; font-weight: 700; color: #475569; cursor: pointer; }
        .tab-btn.active { background: #fff; color: var(--pri); box-shadow: 0 2px 6px rgba(15,23,42,.08); }
        .hidden { display: none !important; }
        .field { margin-bottom: 13px; }
        .lbl { display: block; font-size: 12.5px; font-weight: 700; color: #334155; margin-bottom: 6px; }
        .inp { width: 100%; border: 1px solid #cbd5e1; border-radius: 11px; padding: 10px 12px; font-family: inherit; font-size: 14px; }
        .inp:focus { outline: 2px solid color-mix(in srgb, var(--pri) 20%, transparent); border-color: var(--pri); }
        .field-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 6px; }
        .field-head .lbl { margin-bottom: 0; }
        .forgot-link { color: var(--pri); font-size: 12px; font-weight: 700; text-decoration: none; }
        .forgot-link:hover { text-decoration: underline; }
        .input-wrap { position: relative; display: flex; align-items: center; }
        .inp.has-eye { padding-left: 42px; }
        .eye-btn { position: absolute; left: 6px; top: 50%; transform: translateY(-50%); width: 32px; height: 32px; border: 0; border-radius: 8px; background: transparent; color: #64748b; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; }
        .eye-btn:hover { background: #f1f5f9; color: #0f172a; }
        .otp-row { display: flex; gap: 8px; }
        .btn-send { white-space: nowrap; border: 1px solid var(--pri); background: #fff; color: var(--pri); border-radius: 11px; padding: 0 13px; font-family: inherit; font-size: 12.5px; font-weight: 800; cursor: pointer; }
        .captcha-row { display: flex; gap: 8px; align-items: center; }
        .btn-sub { width: 100%; border: 0; background: var(--pri); color: #fff; border-radius: 12px; padding: 11px; font-family: inherit; font-size: 14.5px; font-weight: 800; cursor: pointer; margin-top: 6px; }
        .alert-ok { background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; padding: 10px 12px; border-radius: 11px; font-size: 13px; margin-bottom: 12px; }
        .alert-err { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 10px 12px; border-radius: 11px; font-size: 13px; margin-bottom: 12px; }
        .foot { margin-top: 16px; padding-top: 14px; border-top: 1px solid #e2e8f0; display: grid; gap: 8px; font-size: 12.5px; text-align: center; color: #64748b; }
        .foot a { color: var(--pri); font-weight: 700; text-decoration: none; }
        .note { font-size: 12px; margin-top: 5px; color: #475569; }
    </style>
</head>
<body>
<div class="box">
    <span class="badge">{{ $siteTitle }} · بخش مشتریان عمومی</span>
    <h1>ورود به حساب کاربری</h1>
    <p class="sub">بدون نیاز به پنل کسب‌وکار، سریع با موبایل یا رمز عبور وارد شوید.</p>

    @if(session('status'))
        <div class="alert-ok">{{ session('status') }}</div>
    @endif
    @if($errors->any())
        <div class="alert-err">
            @foreach($errors->all() as $err)<div>{{ $err }}</div>@endforeach
        </div>
    @endif

    @if($allowOtp && $allowPassword)
        <div class="tabs">
            <button type="button" id="cTabOtp" class="tab-btn {{ $initialTab === 'otp' ? 'active' : '' }}">ورود سریع با کد پیامکی</button>
            <button type="button" id="cTabPass" class="tab-btn {{ $initialTab === 'password' ? 'active' : '' }}">ورود با رمز عبور</button>
        </div>
    @endif

    @if($allowOtp)
    <form id="cOtpForm" action="{{ route('customer.login.otp.verify') }}" method="POST" class="{{ $initialTab === 'otp' ? '' : 'hidden' }}">
        @csrf
        <input type="hidden" name="_auth_tab" value="otp">
        <div class="field">
            <label class="lbl" for="c_otp_mobile">شماره موبایل</label>
            <div class="otp-row">
                <input id="c_otp_mobile" type="tel" name="mobile" value="{{ old('mobile', session('otp_mobile', '')) }}" dir="ltr" placeholder="09123456789" required class="inp">
                <button type="button" id="cSendOtpBtn" class="btn-send">ارسال کد</button>
            </div>
            <div id="cOtpFeedback" class="note"></div>
        </div>
        <div class="field">
            <label class="lbl" for="c_otp_code">کد تایید پیامکی</label>
            <input id="c_otp_code" type="text" name="code" dir="ltr" maxlength="6" inputmode="numeric" placeholder="------" required class="inp" style="text-align:center;font-weight:800;letter-spacing:.28em;">
        </div>
        @if($captchaEnabled)
        <div class="field">
            <label class="lbl" for="c_otp_captcha">کد امنیتی (برای ارسال پیامک)</label>
            <div class="captcha-row">
                <input id="c_otp_captcha" type="text" name="captcha_code" dir="ltr" maxlength="5" placeholder="XXXXX" class="inp js-c-captcha-input">
                <div class="js-c-captcha-slot">{!! $captchaSvg !!}</div>
                <button type="button" class="btn-send js-c-captcha-refresh" style="padding:10px;">جدید</button>
            </div>
        </div>
        @endif
        <button type="submit" class="btn-sub">تایید و ورود به حساب</button>
    </form>
    @endif

    @if($allowPassword)
    <form id="cPassForm" action="{{ route('customer.login.password') }}" method="POST" class="{{ $initialTab === 'password' ? '' : 'hidden' }}">
        @csrf
        <input type="hidden" name="_auth_tab" value="password">
        <div class="field">
            <label class="lbl" for="c_ident">موبایل یا ایمیل</label>
            <input id="c_ident" type="text" name="identifier" value="{{ old('identifier') }}" dir="ltr" required placeholder="09123456789" class="inp">
        </div>
        <div class="field">
            <div class="field-head">
                <label class="lbl" for="c_pass">رمز عبور</label>
                <a href="{{ route('auth.password.request', ['from' => 'customer']) }}" class="forgot-link">فراموشی رمز عبور؟</a>
            </div>
            <div class="input-wrap">
                <input id="c_pass" type="password" name="password" dir="ltr" required placeholder="••••••••" class="inp has-eye">
                <button type="button" class="eye-btn js-eye-toggle" data-target="c_pass" aria-label="نمایش یا مخفی‌کردن رمز عبور" title="نمایش رمز عبور">
                    <svg class="eye-open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                    <svg class="eye-closed hidden" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" y1="2" x2="22" y2="22"/></svg>
                </button>
            </div>
        </div>
        @if($captchaEnabled)
        <div class="field">
            <label class="lbl" for="c_pass_captcha">کد امنیتی *</label>
            <div class="captcha-row">
                <input id="c_pass_captcha" type="text" name="captcha_code" dir="ltr" maxlength="5" required placeholder="XXXXX" class="inp js-c-captcha-input">
                <div class="js-c-captcha-slot">{!! $captchaSvg !!}</div>
                <button type="button" class="btn-send js-c-captcha-refresh" style="padding:10px;">جدید</button>
            </div>
        </div>
        @endif
        <button type="submit" class="btn-sub">ورود با رمز عبور</button>
    </form>
    @endif

    <div class="foot">
        <div><a href="{{ route('auth.password.request', ['from' => 'customer']) }}">رمز عبور خود را فراموش کرده‌اید؟ بازیابی رمز</a></div>
        @if($allowRegister)
            <div>حساب کاربری ندارید؟ <a href="{{ route('customer.register') }}">ثبت‌نام سریع مشتری</a></div>
        @endif
        <div>صاحب پنل کسب‌وکار یا مدیر سایت هستید؟ <a href="{{ route('sazeh.login') }}">ورود به پنل مدیریت / SaaS</a></div>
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
    var tabOtp = document.getElementById('cTabOtp');
    var tabPass = document.getElementById('cTabPass');
    var fOtp = document.getElementById('cOtpForm');
    var fPass = document.getElementById('cPassForm');
    if (tabOtp && tabPass && fOtp && fPass) {
        tabOtp.addEventListener('click', function () {
            tabOtp.classList.add('active'); tabPass.classList.remove('active');
            fOtp.classList.remove('hidden'); fPass.classList.add('hidden');
        });
        tabPass.addEventListener('click', function () {
            tabPass.classList.add('active'); tabOtp.classList.remove('active');
            fPass.classList.remove('hidden'); fOtp.classList.add('hidden');
        });
    }
    document.querySelectorAll('.js-c-captcha-refresh').forEach(function (btn) {
        btn.addEventListener('click', function () {
            fetch(@json(route('auth.captcha.refresh')), { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
                .then(r => r.json()).then(data => {
                    if (data && data.svg) {
                        document.querySelectorAll('.js-c-captcha-slot').forEach(el => { el.innerHTML = data.svg; });
                    }
                }).catch(() => {});
        });
    });
    var sendBtn = document.getElementById('cSendOtpBtn');
    if (sendBtn) {
        sendBtn.addEventListener('click', function () {
            var mob = normDigits((document.getElementById('c_otp_mobile') || {}).value || '').trim();
            var cap = normDigits((document.getElementById('c_otp_captcha') || {}).value || '').trim();
            var fb = document.getElementById('cOtpFeedback');
            var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
            fb.textContent = 'در حال ارسال کد...';
            fetch(@json(route('customer.login.otp')), {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ mobile: mob, captcha_code: cap })
            }).then(r => r.json().then(d => ({ ok: r.ok, d: d }))).then(res => {
                fb.textContent = (res.d && res.d.message) ? res.d.message : 'انجام شد.';
                fb.style.color = res.ok ? '#047857' : '#b91c1c';
                if (res.d && res.d.dev_code) {
                    var codeInp = document.getElementById('c_otp_code');
                    if (codeInp) codeInp.value = res.d.dev_code;
                    fb.textContent += ' (کد آزمایشی: ' + res.d.dev_code + ')';
                }
            }).catch(() => { fb.textContent = 'خطا در ارتباط با سرور.'; fb.style.color = '#b91c1c'; });
        });
    }
})();
</script>
</body>
</html>
