@php
    $bridgeOk = class_exists(\App\Modules\Auth\Support\SazehAuthBridge::class);
    $contract = $bridgeOk ? \App\Modules\Auth\Support\SazehAuthBridge::resolveContract() : ['captchaEnabled' => true, 'captchaSvg' => '', 'captchaRefreshUrl' => url('/auth/captcha'), 'loginSettings' => []];
    $fontInfo = $bridgeOk ? \App\Modules\Auth\Support\SazehAuthBridge::resolveUiFont() : ['stack' => "'Vazirmatn', Tahoma, system-ui, sans-serif"];
    $captchaEnabled = (bool) ($contract['captchaEnabled'] ?? true);
    $captchaSvg = (string) ($contract['captchaSvg'] ?? '');
    $captchaRefreshUrl = (string) ($contract['captchaRefreshUrl'] ?? url('/auth/captcha'));
    $siteTitle = (string) ($contract['loginSettings']['site_title'] ?? config('app.name', 'پلتفرم سازه'));
    $isStepTwo = is_array($pending ?? null);
@endphp
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>درگاه ورود اختصاصی مدیریت — {{ $siteTitle }}</title>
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
            width: 100%; max-width: 440px; background: var(--card); border: 1px solid var(--line);
            border-radius: 18px; padding: 28px 24px; box-shadow: 0 24px 50px rgba(0, 0, 0, 0.45);
        }
        .badge {
            display: inline-flex; align-items: center; gap: 6px; padding: 5px 11px; border-radius: 999px;
            background: rgba(37, 99, 235, 0.14); border: 1px solid rgba(59, 130, 246, 0.35);
            color: #93c5fd; font-size: 12px; font-weight: 600; margin-bottom: 12px;
        }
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
        input[type="text"], input[type="password"] {
            width: 100%; padding: 11px 13px; border-radius: 10px; border: 1px solid #334155;
            background: #0f172a; color: #fff; font-family: inherit; font-size: 14px; outline: none;
            transition: border-color .15s;
        }
        input:focus { border-color: #60a5fa; }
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
        <span class="badge">ورود امن مالک و تیم مدیریت پلتفرم</span>
        <h1>درگاه اختصاصی مدیریت {{ $siteTitle }}</h1>
        <p class="sub">
            برای حفظ امنیت، ورود به پنل مالک سایت تنها با تایید هم‌زمان <strong>رمز عبور</strong> و <strong>کد یک‌بارمصرف</strong> مجاز است.
        </p>

        <div class="steps">
            <div class="step {{ $isStepTwo ? 'done' : 'active' }}">۱. شناسه و رمز عبور</div>
            <div class="step {{ $isStepTwo ? 'active' : '' }}">۲. کد تایید دوعاملی</div>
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
            <form method="POST" action="{{ route('sazeh.platform.login.verify') }}">
                @csrf
                <div class="field">
                    <label for="identifier">شناسه مدیریتی (ایمیل، موبایل یا نام کاربری)</label>
                    <input id="identifier" name="identifier" type="text" dir="ltr" value="{{ old('identifier') }}" required autofocus autocomplete="username" placeholder="admin@example.com / 0912...">
                </div>

                <div class="field">
                    <label for="password">رمز عبور</label>
                    <input id="password" name="password" type="password" dir="ltr" required autocomplete="current-password">
                </div>

                @if($captchaEnabled)
                    <div class="field">
                        <label for="captcha_code">کد امنیتی</label>
                        <div class="captcha-row">
                            <div class="captcha-box" id="captchaSvgBox">{!! $captchaSvg !!}</div>
                            <button type="button" class="btn-refresh" onclick="refreshOwnerCaptcha()">تغییر کد</button>
                        </div>
                        <input id="captcha_code" name="captcha_code" type="text" dir="ltr" required autocomplete="off" placeholder="کد تصویر را وارد کنید">
                    </div>
                @endif

                <button type="submit" class="btn-primary">تایید مرحله اول و ارسال کد تایید</button>
            </form>
        @else
            <form method="POST" action="{{ route('sazeh.platform.login.code') }}">
                @csrf
                <div class="alert alert-ok" style="margin-bottom:14px;">
                    کد تایید ۶ رقمی به <strong dir="ltr">{{ $pending['masked_target'] ?? '***' }}</strong> ارسال شد.
                    <div style="font-size:12px;margin-top:4px;">زمان باقی‌مانده: <strong id="otpExpireTimer">{{ (int) ($remainingSeconds ?? 180) }}</strong> ثانیه</div>
                </div>

                <div class="field">
                    <label for="code">کد تایید ۶ رقمی</label>
                    <input id="code" name="code" type="text" inputmode="numeric" dir="ltr" maxlength="8" required autofocus autocomplete="one-time-code" class="otp-input" placeholder="••••••">
                </div>

                <button type="submit" class="btn-primary">تایید نهایی و ورود به پنل مالک</button>
            </form>

            <div class="actions-row">
                <form method="POST" action="{{ route('sazeh.platform.login.resend') }}">
                    @csrf
                    <button type="submit" id="resendBtn" class="btn-link" @if(($resendAvailableIn ?? 0) > 0) disabled @endif>
                        ارسال مجدد کد <span id="resendCountdown">{{ ($resendAvailableIn ?? 0) > 0 ? '(' . $resendAvailableIn . 'ث)' : '' }}</span>
                    </button>
                </form>

                <form method="POST" action="{{ route('sazeh.platform.login.cancel') }}">
                    @csrf
                    <button type="submit" class="btn-link">بازگشت / تغییر حساب</button>
                </form>
            </div>
        @endif

        <div class="foot">
            نشست مدیریت بدون ذخیره طولانی‌مدت (Remember Me) و با ثبت در لاگ امنیتی فعال می‌شود.
        </div>
    </main>

    <script>
        function refreshOwnerCaptcha() {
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
