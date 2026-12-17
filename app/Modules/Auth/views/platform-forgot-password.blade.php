@php
    $bridgeOk = class_exists(\App\Modules\Auth\Support\SazehAuthBridge::class);
    $contract = $bridgeOk ? \App\Modules\Auth\Support\SazehAuthBridge::resolveContract() : ['captchaEnabled' => true, 'captchaSvg' => '', 'captchaRefreshUrl' => url('/auth/captcha'), 'loginSettings' => [], 'passwordMin' => 8];
    $fontInfo = $bridgeOk ? \App\Modules\Auth\Support\SazehAuthBridge::resolveUiFont() : ['stack' => "'Vazirmatn', Tahoma, system-ui, sans-serif"];
    $captchaEnabled = (bool) ($contract['captchaEnabled'] ?? true);
    $captchaSvg = (string) ($contract['captchaSvg'] ?? '');
    if ($captchaEnabled && ! is_array($pending ?? null) && $captchaSvg === '' && $bridgeOk && method_exists(\App\Modules\Auth\Support\SazehAuthBridge::class, 'issueCaptcha')) {
        $captchaSvg = (string) (\App\Modules\Auth\Support\SazehAuthBridge::issueCaptcha()['svg'] ?? '');
    }
    $captchaRefreshUrl = (string) ($contract['captchaRefreshUrl'] ?? url('/auth/captcha'));
    $siteTitle = (string) ($contract['loginSettings']['site_title'] ?? config('app.name', 'پلتفرم سازه'));
    $passwordMin = (int) ($passwordMin ?? ($contract['passwordMin'] ?? 8));
    $isStepTwo = is_array($pending ?? null);
@endphp
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>بازیابی رمز عبور مدیریت — {{ $siteTitle }}</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css">
    <style>
        :root { --font-ui: {!! $fontInfo['stack'] !!}; --pri: #2563eb; --pri-dark: #1d4ed8; --bg: #0b1220; --card: #111827; --line: #1f2937; --txt: #f8fafc; --muted: #94a3b8; }
        * { box-sizing: border-box; }
        body {
            margin: 0; min-height: 100vh; font-family: var(--font-ui);
            background: radial-gradient(circle at top right, rgba(37, 99, 235, 0.22), transparent 45%),
                        radial-gradient(circle at bottom left, rgba(16, 185, 129, 0.14), transparent 45%),
                        var(--bg);
            color: var(--txt); display: flex; align-items: center; justify-content: center; padding: 24px 16px;
        }
        .card {
            width: 100%; max-width: 450px; background: var(--card); border: 1px solid var(--line);
            border-radius: 18px; padding: 28px 24px; box-shadow: 0 24px 50px rgba(0, 0, 0, 0.45);
        }
        .top-row { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 12px; }
        .badge {
            display: inline-flex; align-items: center; gap: 6px; padding: 5px 11px; border-radius: 999px;
            background: rgba(37, 99, 235, 0.14); border: 1px solid rgba(59, 130, 246, 0.35);
            color: #93c5fd; font-size: 12px; font-weight: 600;
        }
        .top-back { color: #93c5fd; font-size: 12.5px; font-weight: 600; text-decoration: none; }
        .top-back:hover { color: #dbeafe; text-decoration: underline; }
        h1 { margin: 0 0 6px; font-size: 20px; font-weight: 800; color: #fff; }
        .sub { margin: 0 0 20px; font-size: 13px; color: var(--muted); line-height: 1.75; }
        .steps { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 20px; }
        .step {
            padding: 9px 10px; border-radius: 10px; border: 1px solid var(--line);
            font-size: 12px; font-weight: 600; text-align: center; color: var(--muted); background: rgba(255,255,255,0.02);
        }
        .step.active { border-color: #3b82f6; background: rgba(37, 99, 235, 0.16); color: #dbeafe; }
        .step.done { border-color: #10b981; background: rgba(16, 185, 129, 0.14); color: #a7f3d0; }
        .alert { padding: 11px 13px; border-radius: 10px; font-size: 13px; margin-bottom: 14px; line-height: 1.7; }
        .alert-err { background: rgba(239, 68, 68, 0.14); border: 1px solid rgba(248, 113, 113, 0.35); color: #fecaca; }
        .alert-ok { background: rgba(16, 185, 129, 0.14); border: 1px solid rgba(52, 211, 153, 0.35); color: #a7f3d0; }
        label { display: block; font-size: 13px; font-weight: 600; color: #cbd5e1; margin-bottom: 6px; }
        .input-wrap { position: relative; display: flex; align-items: center; }
        input[type="text"], input[type="password"] {
            width: 100%; padding: 11px 13px; border-radius: 10px; border: 1px solid #334155;
            background: #0f172a; color: #fff; font-family: inherit; font-size: 14px; outline: none;
            transition: border-color .15s;
        }
        input.has-eye { padding-left: 44px; }
        input:focus { border-color: #60a5fa; }
        .eye-btn {
            position: absolute; left: 6px; top: 50%; transform: translateY(-50%);
            width: 34px; height: 34px; border: 0; border-radius: 8px;
            background: transparent; color: #94a3b8; cursor: pointer;
            display: inline-flex; align-items: center; justify-content: center;
            transition: background .15s, color .15s;
        }
        .eye-btn:hover { background: rgba(148, 163, 184, 0.14); color: #f8fafc; }
        .hidden { display: none !important; }
        .field { margin-bottom: 15px; }
        .captcha-row { display: flex; align-items: center; gap: 10px; margin-bottom: 8px; }
        .captcha-box { background: #fff; border-radius: 10px; padding: 4px; display: inline-flex; overflow: hidden; }
        .btn-refresh {
            padding: 9px 12px; border-radius: 9px; border: 1px solid #334155; background: #1e293b;
            color: #e2e8f0; cursor: pointer; font-family: inherit; font-size: 12px; font-weight: 600;
        }
        .btn-primary {
            width: 100%; padding: 12px 16px; border: none; border-radius: 11px;
            background: linear-gradient(135deg, var(--pri), var(--pri-dark)); color: #fff;
            font-family: inherit; font-size: 14.5px; font-weight: 700; cursor: pointer;
        }
        .btn-primary:hover { filter: brightness(1.08); }
        .actions-row { display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-top: 14px; }
        .btn-link {
            background: transparent; border: 1px solid #334155; color: #cbd5e1; padding: 8px 12px;
            border-radius: 9px; font-family: inherit; font-size: 12.5px; cursor: pointer;
        }
        .btn-link:disabled { opacity: 0.5; cursor: not-allowed; }
        .otp-input { text-align: center; letter-spacing: 6px; font-size: 20px !important; font-weight: 800; }
        .foot { margin-top: 18px; padding-top: 14px; border-top: 1px solid var(--line); font-size: 12px; color: var(--muted); text-align: center; }
    </style>
</head>
<body>
    <main class="card">
        <div class="top-row">
            <span class="badge">بازیابی رمز عبور مالک و مدیریت</span>
            <a href="{{ route('sazeh.platform.login') }}" class="top-back">→ بازگشت به ورود</a>
        </div>
        <h1>بازیابی دسترسی درگاه مدیریت {{ $siteTitle }}</h1>
        <p class="sub">
            کد تایید یک‌بارمصرف به موبایل یا ایمیل ثبت‌شده حساب مدیریتی ارسال می‌شود و پس از تایید، رمز عبور جدید ثبت خواهد شد.
        </p>

        <div class="steps">
            <div class="step {{ $isStepTwo ? 'done' : 'active' }}">۱. شناسه مدیریتی</div>
            <div class="step {{ $isStepTwo ? 'active' : '' }}">۲. کد تایید و رمز جدید</div>
        </div>

        @if(session('status'))
            <div class="alert alert-ok">{{ session('status') }}</div>
        @endif

        @if($errors->any())
            <div class="alert alert-err">
                @foreach($errors->all() as $err)
                    <div>{{ $err }}</div>
                @endforeach
            </div>
        @endif

        @if(! $isStepTwo)
            <form method="POST" action="{{ route('sazeh.platform.password.send') }}">
                @csrf
                <div class="field">
                    <label for="rec_identifier">شناسه مدیریتی (ایمیل، موبایل یا نام کاربری)</label>
                    <input id="rec_identifier" name="identifier" type="text" dir="ltr" value="{{ old('identifier') }}" required autofocus autocomplete="username" placeholder="admin@example.com / 0912...">
                </div>

                @if($captchaEnabled)
                    <div class="field">
                        <label for="rec_captcha_code">کد امنیتی</label>
                        <div class="captcha-row">
                            <div class="captcha-box" id="captchaSvgBox">{!! $captchaSvg !!}</div>
                            <button type="button" class="btn-refresh" onclick="refreshOwnerRecCaptcha()">تغییر کد</button>
                        </div>
                        <input id="rec_captcha_code" name="captcha_code" type="text" dir="ltr" required autocomplete="off" placeholder="کد تصویر را وارد کنید">
                    </div>
                @endif

                <button type="submit" class="btn-primary">ارسال کد بازیابی</button>
            </form>
        @else
            <form method="POST" action="{{ route('sazeh.platform.password.reset') }}">
                @csrf
                <div class="alert alert-ok" style="margin-bottom:14px;">
                    کد بازیابی ۶ رقمی به <strong dir="ltr">{{ $pending['masked_target'] ?? '***' }}</strong> ارسال شد.
                    <div style="font-size:12px;margin-top:4px;">زمان باقی‌مانده: <strong id="otpExpireTimer">{{ (int) ($remainingSeconds ?? 180) }}</strong> ثانیه</div>
                    @if(app()->isLocal() && !empty($localDevCode))
                        <div style="margin-top:8px;padding:8px 10px;border-radius:8px;background:rgba(16,185,129,0.18);border:1px dashed rgba(16,185,129,0.55);font-size:13px;">
                            کد بازیابی آزمایشی (فقط حالت لوکال): <strong dir="ltr" style="font-family:monospace;font-size:15px;letter-spacing:2px;">{{ $localDevCode }}</strong>
                        </div>
                    @endif
                </div>

                <div class="field">
                    <label for="rec_code">کد تایید ۶ رقمی</label>
                    <input id="rec_code" name="code" type="text" inputmode="numeric" dir="ltr" maxlength="8" required autofocus autocomplete="one-time-code" class="otp-input" placeholder="••••••">
                </div>

                <div class="field">
                    <label for="rec_pass">رمز عبور جدید (حداقل {{ $passwordMin }} کاراکتر)</label>
                    <div class="input-wrap">
                        <input id="rec_pass" name="password" type="password" dir="ltr" minlength="{{ $passwordMin }}" required autocomplete="new-password" class="has-eye" placeholder="••••••••">
                        <button type="button" class="eye-btn js-eye-toggle" data-target="rec_pass" aria-label="نمایش یا مخفی‌کردن رمز عبور جدید" title="نمایش رمز عبور">
                            <svg class="eye-open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg class="eye-closed hidden" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" y1="2" x2="22" y2="22"/></svg>
                        </button>
                    </div>
                </div>

                <div class="field">
                    <label for="rec_pass_conf">تکرار رمز عبور جدید</label>
                    <div class="input-wrap">
                        <input id="rec_pass_conf" name="password_confirmation" type="password" dir="ltr" minlength="{{ $passwordMin }}" required autocomplete="new-password" class="has-eye" placeholder="••••••••">
                        <button type="button" class="eye-btn js-eye-toggle" data-target="rec_pass_conf" aria-label="نمایش یا مخفی‌کردن تکرار رمز عبور" title="نمایش رمز عبور">
                            <svg class="eye-open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg class="eye-closed hidden" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" y1="2" x2="22" y2="22"/></svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-primary">تایید کد و ثبت رمز جدید</button>
            </form>

            <div class="actions-row">
                <form method="POST" action="{{ route('sazeh.platform.password.resend') }}">
                    @csrf
                    <button type="submit" id="resendBtn" class="btn-link" @if(($resendAvailableIn ?? 0) > 0) disabled @endif>
                        ارسال مجدد کد <span id="resendCountdown">{{ ($resendAvailableIn ?? 0) > 0 ? '(' . $resendAvailableIn . 'ث)' : '' }}</span>
                    </button>
                </form>

                <form method="POST" action="{{ route('sazeh.platform.password.cancel') }}">
                    @csrf
                    <button type="submit" class="btn-link">بازگشت / تغییر حساب</button>
                </form>
            </div>
        @endif

        <div class="foot">
            تغییر رمز عبور در لاگ امنیتی سیستم ثبت و نشست‌های قبلی بی‌اعتبار می‌شوند.
        </div>
    </main>

    <script>
        function refreshOwnerRecCaptcha() {
            fetch(@json($captchaRefreshUrl), { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (data && data.svg) {
                        var box = document.getElementById('captchaSvgBox');
                        if (box) box.innerHTML = data.svg;
                    }
                })
                .catch(function () {});
        }
        (function () {
            document.querySelectorAll('.js-eye-toggle').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var target = document.getElementById(btn.getAttribute('data-target'));
                    if (!target) return;
                    var showing = target.type === 'text';
                    target.type = showing ? 'password' : 'text';
                    var openIcon = btn.querySelector('.eye-open');
                    var closedIcon = btn.querySelector('.eye-closed');
                    if (openIcon && closedIcon) {
                        openIcon.classList.toggle('hidden', !showing);
                        closedIcon.classList.toggle('hidden', showing);
                    }
                    btn.setAttribute('title', showing ? 'نمایش رمز عبور' : 'مخفی‌کردن رمز عبور');
                });
            });

            var expEl = document.getElementById('otpExpireTimer');
            if (expEl) {
                var left = parseInt(expEl.textContent || '0', 10);
                var iv = setInterval(function () {
                    left = Math.max(0, left - 1);
                    expEl.textContent = String(left);
                    if (left <= 0) clearInterval(iv);
                }, 1000);
            }
            var resendBtn = document.getElementById('resendBtn');
            var resendSpan = document.getElementById('resendCountdown');
            var wait = {{ (int) ($resendAvailableIn ?? 0) }};
            if (resendBtn && resendSpan && wait > 0) {
                var iv2 = setInterval(function () {
                    wait = Math.max(0, wait - 1);
                    if (wait <= 0) {
                        resendBtn.disabled = false;
                        resendSpan.textContent = '';
                        clearInterval(iv2);
                    } else {
                        resendSpan.textContent = '(' + wait + 'ث)';
                    }
                }, 1000);
            }
        })();
    </script>
</body>
</html>
