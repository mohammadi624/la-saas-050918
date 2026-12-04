@php
    $contract = \App\Modules\Auth\Support\SazehAuthBridge::resolveContract();
    $siteName = $siteName ?? $contract['siteName'];
    $logoUrl = $logoUrl ?? ($contract['logoUrl'] ?? '');
    $showLeftPanel = isset($showLeftPanel) ? (bool) $showLeftPanel : (bool) ($contract['showLeftPanel'] ?? true);
    $leftImageUrl = $leftImageUrl ?? ($contract['leftImageUrl'] ?? '');
    $colorTheme = $colorTheme ?? ($contract['colorTheme'] ?? 'cobalt');
    $captchaEnabled = isset($captchaEnabled) ? (bool) $captchaEnabled : (bool) ($contract['captchaEnabled'] ?? true);
    $captchaRefreshUrl = $captchaRefreshUrl ?? ($contract['captchaRefreshUrl'] ?? url('/auth/captcha'));
    $captchaSvg = $captchaEnabled ? \App\Modules\Auth\Support\SazehAuthBridge::issueCaptcha()['svg'] : '';

    $themes = [
        'cobalt' => [
            'accent' => '#1d4ed8',
            'accentHover' => '#1e40af',
            'accentRing' => 'rgba(29, 78, 216, 0.16)',
            'accentSoft' => '#eff6ff',
            'btnBg' => '#1e3a8a',
            'btnHover' => '#172554',
            'paneBg' => 'linear-gradient(155deg, #071024 0%, #0f172a 55%, #172554 100%)',
            'idxColor' => '#60a5fa',
        ],
        'emerald' => [
            'accent' => '#047857',
            'accentHover' => '#065f46',
            'accentRing' => 'rgba(4, 120, 87, 0.16)',
            'accentSoft' => '#ecfdf5',
            'btnBg' => '#065f46',
            'btnHover' => '#064e3b',
            'paneBg' => 'linear-gradient(155deg, #041511 0%, #0f172a 55%, #064e3b 100%)',
            'idxColor' => '#34d399',
        ],
        'indigo' => [
            'accent' => '#4338ca',
            'accentHover' => '#3730a3',
            'accentRing' => 'rgba(67, 56, 202, 0.16)',
            'accentSoft' => '#eef2ff',
            'btnBg' => '#312e81',
            'btnHover' => '#1e1b4b',
            'paneBg' => 'linear-gradient(155deg, #09091f 0%, #111827 55%, #312e81 100%)',
            'idxColor' => '#818cf8',
        ],
        'ocean' => [
            'accent' => '#0369a1',
            'accentHover' => '#075985',
            'accentRing' => 'rgba(3, 105, 161, 0.16)',
            'accentSoft' => '#f0f9ff',
            'btnBg' => '#0c4a6e',
            'btnHover' => '#082f49',
            'paneBg' => 'linear-gradient(155deg, #06131f 0%, #0f172a 55%, #0c4a6e 100%)',
            'idxColor' => '#38bdf8',
        ],
    ];
    $t = !empty($contract['themePalette']) ? $contract['themePalette'] : ($themes[$colorTheme] ?? $themes['cobalt']);
@endphp
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>بازیابی رمز عبور — {{ $siteName }}</title>
    @foreach($contract['uiFontCssUrls'] ?? ['https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css'] as $fUrl)
        <link rel="stylesheet" href="{{ $fUrl }}">
    @endforeach
    <style>
        :root {
            --font-ui: {!! $contract['uiFontStack'] ?? "'Vazirmatn', Tahoma, system-ui, sans-serif" !!};
            --fs-h1: {{ $contract['uiFontSizes']['h1'] ?? 19 }}px;
            --fs-h2: {{ $contract['uiFontSizes']['h2'] ?? 16 }}px;
            --fs-h3: {{ $contract['uiFontSizes']['h3'] ?? 14.5 }}px;
            --fs-submenu: {{ $contract['uiFontSizes']['submenu'] ?? 13 }}px;
            --fs-body: {{ $contract['uiFontSizes']['body'] ?? 14 }}px;
            --fs-label: {{ $contract['uiFontSizes']['label'] ?? 13 }}px;
            --fs-input: {{ $contract['uiFontSizes']['input'] ?? 14 }}px;
            --fs-btn: {{ $contract['uiFontSizes']['btn'] ?? 13.5 }}px;
            --fs-sm: {{ $contract['uiFontSizes']['sm'] ?? 12.5 }}px;
            --accent: {{ $t['accent'] }};
            --accent-hover: {{ $t['accentHover'] }};
            --accent-ring: {{ $t['accentRing'] }};
            --accent-soft: {{ $t['accentSoft'] }};
            --btn-bg: {{ $t['btnBg'] }};
            --btn-hover: {{ $t['btnHover'] }};
            --pane-bg: {{ $t['paneBg'] }};
            --idx-color: {{ $t['idxColor'] }};
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: var(--font-ui);
            font-size: var(--fs-body);
            background: #f1f5f9;
            color: #0f172a;
            display: grid;
            grid-template-columns: minmax(0, 1fr);
        }
        @media (min-width: 1024px) {
            body.has-left-panel { grid-template-columns: minmax(500px, 52%) minmax(420px, 48%); }
        }
        .pane-main {
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 36px 24px;
            border-left: 1px solid #e2e8f0;
        }
        body.no-left-panel .pane-main {
            background: radial-gradient(circle at top right, var(--accent-soft), #f1f5f9 55%);
            border-left: 0;
            padding: 36px 20px;
        }
        .box { width: 100%; max-width: 440px; }
        body.no-left-panel .box {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            padding: 30px 28px;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.07);
            max-width: 460px;
        }
        .brand-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 20px;
        }
        .brand-lockup {
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        .brand-mark {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: var(--btn-bg);
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            flex-shrink: 0;
            border: 1px solid rgba(15, 23, 42, 0.08);
        }
        .brand-mark.has-logo { background: #ffffff; padding: 3px; }
        .brand-mark img { width: 100%; height: 100%; object-fit: contain; display: block; }
        .brand-title { font-size: var(--fs-h3); font-weight: 800; color: #0f172a; }
        .top-back {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 12.5px;
            font-weight: 700;
            color: var(--accent);
            text-decoration: none;
        }
        .top-back:hover { text-decoration: underline; }
        h1 { margin: 0 0 8px; font-size: 22px; font-weight: 800; color: #0f172a; }
        .lead { margin: 0 0 22px; font-size: 13.5px; color: #334155; font-weight: 500; line-height: 1.75; }
        .segmented {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4px;
            padding: 4px;
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            border-radius: 12px;
            margin-bottom: 20px;
        }
        .seg-btn {
            border: 0;
            background: transparent;
            color: #334155;
            font-family: inherit;
            font-size: 13px;
            font-weight: 700;
            padding: 9px 12px;
            border-radius: 9px;
            cursor: pointer;
            transition: background .15s, color .15s;
        }
        .seg-btn.is-active {
            background: #ffffff;
            color: var(--accent);
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.1);
        }
        .alert-ok {
            padding: 12px 14px;
            border-radius: 10px;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
            font-size: 13px;
            margin-bottom: 16px;
            line-height: 1.7;
        }
        .alert-dev {
            padding: 11px 14px;
            border-radius: 10px;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1e3a8a;
            font-size: 12.5px;
            margin-bottom: 16px;
            line-height: 1.8;
        }
        .alert-err {
            padding: 12px 14px;
            border-radius: 10px;
            background: #fff1f2;
            border: 1px solid #fecdd3;
            color: #9f1239;
            font-size: 13px;
            margin-bottom: 16px;
            line-height: 1.7;
        }
        .field { margin-bottom: 16px; }
        .lbl { display: block; font-size: 12.5px; font-weight: 700; color: #1e293b; margin-bottom: 8px; }
        .input-wrap { position: relative; }
        .inp {
            width: 100%;
            height: 42px;
            padding: 0 13px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            font-family: var(--font-ui);
            font-size: var(--fs-input);
            color: #0f172a;
            background: #ffffff;
        }
        .inp::placeholder { font-family: var(--font-ui); color: #64748b; font-size: var(--fs-sm); }
        .inp.has-eye { padding-left: 44px; }
        .inp:focus {
            outline: none;
            border-color: #1d4ed8;
            box-shadow: 0 0 0 3px rgba(29, 78, 216, 0.14);
        }
        .eye-btn {
            position: absolute;
            left: 6px;
            top: 50%;
            transform: translateY(-50%);
            width: 34px;
            height: 34px;
            border-radius: 8px;
            border: 0;
            background: transparent;
            color: #64748b;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }
        .eye-btn:hover { background: #f1f5f9; color: #0f172a; }
        .btn-primary {
            width: 100%;
            height: 43px;
            border: 0;
            border-radius: 10px;
            background: #0f172a;
            color: #ffffff;
            font-family: inherit;
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
        }
        .btn-primary:hover { background: #1e293b; }
        .btn-secondary {
            margin-top: 10px;
            width: 100%;
            height: 38px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            background: #ffffff;
            color: #334155;
            font-family: inherit;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
        }
        .captcha-row { display: flex; align-items: stretch; gap: 8px; }
        .captcha-input {
            flex: 1;
            min-width: 0;
            text-align: center;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-weight: 700;
            font-size: 16px;
            letter-spacing: 0.22em;
            text-transform: uppercase;
        }
        .captcha-media { display: inline-flex; align-items: center; gap: 6px; flex-shrink: 0; }
        .captcha-slot {
            width: 152px;
            height: 44px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            background: #f8fafc;
            overflow: hidden;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            user-select: none;
        }
        .captcha-slot svg { display: block; width: 152px; height: 44px; }
        .captcha-refresh-btn {
            width: 44px;
            height: 44px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            background: #ffffff;
            color: #475569;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }
        .captcha-refresh-btn:hover { background: #f8fafc; color: #0f172a; border-color: #94a3b8; }
        .captcha-refresh-btn.is-loading svg { animation: spinCaptcha .6s linear infinite; }
        @keyframes spinCaptcha { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
        .pane-aside {
            display: none;
            position: relative;
            background: var(--pane-bg);
            color: #ffffff;
            padding: 48px;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
        }
        @media (min-width: 1024px) {
            body.has-left-panel .pane-aside { display: flex; }
        }
        .left-bg-image {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            opacity: 0.28;
            pointer-events: none;
        }
        .left-bg-scrim {
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, rgba(7, 13, 25, 0.58) 0%, rgba(15, 23, 42, 0.86) 100%);
            pointer-events: none;
        }
        .arch-grid {
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(to left, rgba(226, 232, 240, 0.06) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(226, 232, 240, 0.06) 1px, transparent 1px);
            background-size: 42px 42px;
            pointer-events: none;
        }
        .aside-inner {
            position: relative;
            z-index: 2;
            margin: auto 0;
            max-width: 470px;
        }
        .aside-kicker {
            font-size: 12.5px;
            font-weight: 700;
            color: var(--idx-color);
            margin-bottom: 12px;
        }
        .pane-aside h2 { margin: 0 0 14px; font-size: 28px; font-weight: 800; line-height: 1.45; color: #ffffff; }
        .pane-aside p { margin: 0 0 26px; font-size: 14px; color: #f1f5f9; line-height: 1.9; }
        .steps { list-style: none; margin: 0; padding: 0; border-top: 1px solid rgba(226, 232, 240, 0.2); }
        .steps li { padding: 14px 0; border-bottom: 1px solid rgba(226, 232, 240, 0.2); font-size: 13.5px; font-weight: 600; color: #f8fafc; display: flex; justify-content: space-between; gap: 12px; }
        .steps span { color: var(--idx-color); font-weight: 800; font-variant-numeric: tabular-nums; }
        .aside-footer {
            position: relative;
            z-index: 2;
            font-size: 12.5px;
            font-weight: 600;
            color: #e2e8f0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .btn-primary {
            background: var(--btn-bg) !important;
        }
        .btn-primary:hover {
            background: var(--btn-hover) !important;
        }
        .inp:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px var(--accent-ring);
        }
        .hidden { display: none !important; }
    </style>
</head>
<body class="{{ $showLeftPanel ? 'has-left-panel' : 'no-left-panel' }}">
    <main class="pane-main">
        <div class="box">
            <div class="brand-row">
                <div class="brand-lockup">
                    <div class="brand-mark {{ $logoUrl !== '' ? 'has-logo' : '' }}" aria-hidden="true">
                        @if($logoUrl !== '')
                            <img src="{{ $logoUrl }}" alt="{{ $siteName }}">
                        @else
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                        @endif
                    </div>
                    <span class="brand-title">{{ $siteName }}</span>
                </div>
                <a href="{{ $backLoginUrl ?? url('/login') }}" class="top-back">→ بازگشت به ورود</a>
            </div>
            <h1>بازیابی رمز عبور</h1>
            <p class="lead">روش بازیابی خود را انتخاب کنید؛ کد تایید ۶ رقمی به موبایل یا لینک و کد امنیتی به ایمیل شما ارسال می‌شود.</p>

            @if(session('status'))
                <div class="alert-ok">{{ session('status') }}</div>
            @endif

            @if(session('dev_recovery_code'))
                <div class="alert-dev">
                    <div>کد آزمایشی بازیابی (حالت توسعه محلی): <strong dir="ltr" style="font-family:monospace;">{{ session('dev_recovery_code') }}</strong></div>
                    @if(session('dev_recovery_link'))
                        <div style="margin-top:4px;word-break:break-all;">لینک مستقیم ایمیل: <a href="{{ session('dev_recovery_link') }}" style="color:#1d4ed8;font-weight:700;">تغییر رمز با لینک</a></div>
                    @endif
                </div>
            @endif

            @if($errors->any())
                <div class="alert-err">
                    @foreach($errors->all() as $err)
                        <div>{{ $err }}</div>
                    @endforeach
                </div>
            @endif

            <div class="segmented" role="tablist">
                <button type="button" id="chMobileBtn" class="seg-btn {{ $activeChannel === 'mobile' ? 'is-active' : '' }}">بازیابی با موبایل</button>
                <button type="button" id="chEmailBtn" class="seg-btn {{ $activeChannel === 'email' ? 'is-active' : '' }}">بازیابی با ایمیل</button>
            </div>

            {{-- بخش موبایل --}}
            <div id="mobilePane" class="{{ $activeChannel === 'mobile' ? '' : 'hidden' }}">
                @if($step === 'verify' && $activeChannel === 'mobile')
                    <form action="{{ route('auth.password.mobile.verify') }}" method="POST">
                        @csrf
                        <input type="hidden" name="mobile" value="{{ $target }}">
                        <input type="hidden" name="from" value="{{ $from ?? '' }}">
                        <div class="field">
                            <label class="lbl">شماره موبایل تاییدشده</label>
                            <input type="text" value="{{ $target }}" disabled dir="ltr" class="inp" style="background:#f8fafc;font-family:monospace;">
                        </div>
                        <div class="field">
                            <label for="m_code" class="lbl">کد ۶ رقمی پیامک‌شده *</label>
                            <input id="m_code" type="text" name="code" required maxlength="6" dir="ltr" placeholder="------" class="inp" style="font-family:monospace;text-align:center;letter-spacing:0.25em;">
                        </div>
                        <div class="field">
                            <label for="m_pass" class="lbl">رمز عبور جدید * (حداقل {{ $passwordMin }} کاراکتر)</label>
                            <div class="input-wrap">
                                <input id="m_pass" type="password" name="password" required minlength="{{ $passwordMin }}" dir="ltr" class="inp has-eye">
                                <button type="button" class="eye-btn js-eye-toggle" data-target="m_pass" aria-label="نمایش رمز عبور">
                                    <svg class="eye-open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg><svg class="eye-closed hidden" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" y1="2" x2="22" y2="22"/></svg>
                                </button>
                            </div>
                        </div>
                        <div class="field">
                            <label for="m_pass_conf" class="lbl">تکرار رمز عبور جدید *</label>
                            <div class="input-wrap">
                                <input id="m_pass_conf" type="password" name="password_confirmation" required minlength="{{ $passwordMin }}" dir="ltr" class="inp has-eye">
                                <button type="button" class="eye-btn js-eye-toggle" data-target="m_pass_conf" aria-label="نمایش تکرار رمز عبور">
                                    <svg class="eye-open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg><svg class="eye-closed hidden" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" y1="2" x2="22" y2="22"/></svg>
                                </button>
                            </div>
                        </div>
                        <button type="submit" class="btn-primary">تایید کد و ثبت رمز جدید</button>
                    </form>
                    <a href="{{ route('auth.password.request', ['channel' => 'mobile']) }}" class="btn-secondary">درخواست کد جدید یا تغییر شماره موبایل</a>
                @else
                    <form action="{{ route('auth.password.mobile.send') }}" method="POST">
                        @csrf
                        <div class="field">
                            <label for="m_input" class="lbl">شماره موبایل ثبت‌شده *</label>
                            <input id="m_input" type="tel" name="mobile" value="{{ old('mobile') }}" required dir="ltr" placeholder="09123456789" class="inp" style="font-family:monospace;">
                        </div>
                        @if($captchaEnabled)
                            <div class="field">
                                <label for="fm_captcha_code" class="lbl">کد امنیتی *</label>
                                <div class="captcha-row">
                                    <input id="fm_captcha_code" type="text" name="captcha_code" required maxlength="5" autocomplete="off" dir="ltr" placeholder="XXXXX" class="inp captcha-input">
                                    <div class="captcha-media">
                                        <div class="captcha-slot js-captcha-slot" aria-label="تصویر کد امنیتی">{!! $captchaSvg !!}</div>
                                        <button type="button" class="captcha-refresh-btn js-captcha-refresh" data-input="fm_captcha_code" aria-label="تولید کد امنیتی جدید" title="تولید کد امنیتی جدید">
                                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/></svg>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @endif
                        <button type="submit" class="btn-primary">ارسال کد تایید به موبایل</button>
                    </form>
                @endif
            </div>

            {{-- بخش ایمیل --}}
            <div id="emailPane" class="{{ $activeChannel === 'email' ? '' : 'hidden' }}">
                @if($step === 'verify' && $activeChannel === 'email')
                    <form action="{{ route('auth.password.email.verify') }}" method="POST">
                        @csrf
                        <input type="hidden" name="email" value="{{ $target }}">
                        <input type="hidden" name="from" value="{{ $from ?? '' }}">
                        <div class="field">
                            <label class="lbl">ایمیل تاییدشده</label>
                            <input type="text" value="{{ $target }}" disabled dir="ltr" class="inp" style="background:#f8fafc;">
                        </div>
                        <div class="field">
                            <label for="e_code" class="lbl">کد ۶ رقمی ارسال‌شده به ایمیل *</label>
                            <input id="e_code" type="text" name="code" required maxlength="6" dir="ltr" placeholder="------" class="inp" style="font-family:monospace;text-align:center;letter-spacing:0.25em;">
                        </div>
                        <div class="field">
                            <label for="e_pass" class="lbl">رمز عبور جدید * (حداقل {{ $passwordMin }} کاراکتر)</label>
                            <div class="input-wrap">
                                <input id="e_pass" type="password" name="password" required minlength="{{ $passwordMin }}" dir="ltr" class="inp has-eye">
                                <button type="button" class="eye-btn js-eye-toggle" data-target="e_pass" aria-label="نمایش رمز عبور">
                                    <svg class="eye-open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg><svg class="eye-closed hidden" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" y1="2" x2="22" y2="22"/></svg>
                                </button>
                            </div>
                        </div>
                        <div class="field">
                            <label for="e_pass_conf" class="lbl">تکرار رمز عبور جدید *</label>
                            <div class="input-wrap">
                                <input id="e_pass_conf" type="password" name="password_confirmation" required minlength="{{ $passwordMin }}" dir="ltr" class="inp has-eye">
                                <button type="button" class="eye-btn js-eye-toggle" data-target="e_pass_conf" aria-label="نمایش تکرار رمز عبور">
                                    <svg class="eye-open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg><svg class="eye-closed hidden" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" y1="2" x2="22" y2="22"/></svg>
                                </button>
                            </div>
                        </div>
                        <button type="submit" class="btn-primary">تغییر رمز عبور</button>
                    </form>
                @else
                    <form action="{{ route('auth.password.email.send') }}" method="POST">
                        @csrf
                        <div class="field">
                            <label for="e_input" class="lbl">آدرس ایمیل حساب کاربری *</label>
                            <input id="e_input" type="email" name="email" value="{{ old('email') }}" required dir="ltr" placeholder="name@domain.com" class="inp">
                        </div>
                        @if($captchaEnabled)
                            <div class="field">
                                <label for="fe_captcha_code" class="lbl">کد امنیتی *</label>
                                <div class="captcha-row">
                                    <input id="fe_captcha_code" type="text" name="captcha_code" required maxlength="5" autocomplete="off" dir="ltr" placeholder="XXXXX" class="inp captcha-input">
                                    <div class="captcha-media">
                                        <div class="captcha-slot js-captcha-slot" aria-label="تصویر کد امنیتی">{!! $captchaSvg !!}</div>
                                        <button type="button" class="captcha-refresh-btn js-captcha-refresh" data-input="fe_captcha_code" aria-label="تولید کد امنیتی جدید" title="تولید کد امنیتی جدید">
                                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/></svg>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @endif
                        <button type="submit" class="btn-primary">ارسال لینک و کد بازیابی به ایمیل</button>
                    </form>
                @endif
            </div>
        </div>
    </main>

    @if($showLeftPanel)
        <aside class="pane-aside" aria-label="معرفی بازیابی امن">
            @if($leftImageUrl !== '')
                <img src="{{ $leftImageUrl }}" alt="{{ $siteName }}" class="left-bg-image">
                <div class="left-bg-scrim"></div>
            @endif
            <div class="arch-grid"></div>
            <div class="aside-inner">
                <div class="aside-kicker">بازیابی دوگانه · موبایل و ایمیل</div>
                <h2>بازیابی امن و سریع دسترسی</h2>
                <p>در هر دو روش موبایل و ایمیل، کد و توکن به‌صورت رمزنگاری‌شده در پایگاه‌داده ذخیره و بلافاصله پس از تغییر رمز منقضی می‌شوند.</p>
                <ul class="steps">
                    <li>تایید مالکیت با موبایل (OTP ۵ دقیقه‌ای) یا ایمیل<span>01</span></li>
                    <li>کنترل حداقل طول رمز منطبق با سیاست امنیتی<span>02</span></li>
                    <li>محافظت در برابر ربات‌ها با کد امنیتی یک‌بارمصرف<span>03</span></li>
                </ul>
            </div>
            <div class="aside-footer">
                <span>{{ $siteName }}</span>
                <span aria-hidden="true">·</span>
                <span>اتصال امن CSRF و نشست محافظت‌شده</span>
            </div>
        </aside>
    @endif

    <script>
        (function () {
            var mBtn = document.getElementById('chMobileBtn');
            var eBtn = document.getElementById('chEmailBtn');
            var mPane = document.getElementById('mobilePane');
            var ePane = document.getElementById('emailPane');

            if (mBtn && eBtn && mPane && ePane) {
                mBtn.addEventListener('click', function () {
                    mBtn.classList.add('is-active');
                    eBtn.classList.remove('is-active');
                    mPane.classList.remove('hidden');
                    ePane.classList.add('hidden');
                });
                eBtn.addEventListener('click', function () {
                    eBtn.classList.add('is-active');
                    mBtn.classList.remove('is-active');
                    ePane.classList.remove('hidden');
                    mPane.classList.add('hidden');
                });
            }

            document.querySelectorAll('.js-eye-toggle').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var target = document.getElementById(btn.getAttribute('data-target'));
                    if (!target) return;
                    var showing = target.type === 'text';
                    target.type = showing ? 'password' : 'text';
                    var o = btn.querySelector('.eye-open');
                    var c = btn.querySelector('.eye-closed');
                    if (o && c) {
                        o.classList.toggle('hidden', !showing);
                        c.classList.toggle('hidden', showing);
                    }
                });
            });

            var refreshUrl = @json($captchaRefreshUrl);
            var refreshing = false;
            document.querySelectorAll('.js-captcha-refresh').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (refreshing) return;
                    refreshing = true;
                    btn.classList.add('is-loading');

                    fetch(refreshUrl, {
                        method: 'GET',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        credentials: 'same-origin'
                    })
                        .then(function (res) { return res.json(); })
                        .then(function (data) {
                            if (data && data.ok && typeof data.svg === 'string') {
                                document.querySelectorAll('.js-captcha-slot').forEach(function (slot) {
                                    slot.innerHTML = data.svg;
                                });
                            }
                            var targetId = btn.getAttribute('data-input');
                            var targetInp = targetId ? document.getElementById(targetId) : null;
                            if (targetInp) {
                                targetInp.value = '';
                                targetInp.focus();
                            }
                        })
                        .catch(function () {})
                        .finally(function () {
                            refreshing = false;
                            btn.classList.remove('is-loading');
                        });
                });
            });
        })();
    </script>
</body>
</html>
