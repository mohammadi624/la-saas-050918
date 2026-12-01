@php
    $contract = \App\Modules\Auth\Support\SazehAuthBridge::resolveContract();
    $siteName = $contract['siteName'];
    $logoUrl = $contract['logoUrl'] ?? '';
    $showLeftPanel = (bool) ($contract['showLeftPanel'] ?? true);
    $leftImageUrl = $contract['leftImageUrl'] ?? '';
    $rightVisual = $contract['rightVisual'] ?? 'none';
    $rightImageUrl = $contract['rightImageUrl'] ?? '';
    $colorTheme = $contract['colorTheme'] ?? 'cobalt';
    $showTerms = (bool) ($contract['showTerms'] ?? true);
    $termsUrl = $contract['termsUrl'] ?? url('/terms');
    $allowOtp = isset($allowOtp) ? (bool) $allowOtp : $contract['allowOtp'];
    $allowRegister = isset($allowRegister) ? (bool) $allowRegister : $contract['allowRegister'];
    $registerUrl = $registerUrl ?? $contract['registerUrl'];
    $captchaEnabled = isset($captchaEnabled) ? (bool) $captchaEnabled : (bool) ($contract['captchaEnabled'] ?? true);
    $captchaRefreshUrl = $contract['captchaRefreshUrl'] ?? url('/auth/captcha');
    $captchaSvg = $captchaEnabled ? \App\Modules\Auth\Support\SazehAuthBridge::issueCaptcha()['svg'] : '';
    $loginAction = $contract['loginAction'];
    $loginIdentifier = $contract['loginIdentifierName'];
    $otpSendAction = $contract['otpSendAction'];
    $otpVerifyAction = $contract['otpVerifyAction'];
    $otpIdentifier = $contract['otpIdentifierName'];
    $initialTab = ($allowOtp && (old('_auth_tab') === 'otp' || session('otp_sent'))) ? 'otp' : 'password';

    $themes = [
        'cobalt' => [
            'accent' => '#1d4ed8',
            'accentHover' => '#1e40af',
            'accentRing' => 'rgba(29, 78, 216, 0.16)',
            'accentSoft' => '#eff6ff',
            'accentSoftBorder' => '#bfdbfe',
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
            'accentSoftBorder' => '#a7f3d0',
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
            'accentSoftBorder' => '#c7d2fe',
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
            'accentSoftBorder' => '#bae6fd',
            'btnBg' => '#0c4a6e',
            'btnHover' => '#082f49',
            'paneBg' => 'linear-gradient(155deg, #06131f 0%, #0f172a 55%, #0c4a6e 100%)',
            'idxColor' => '#38bdf8',
        ],
    ];
    $t = $themes[$colorTheme] ?? $themes['cobalt'];
@endphp
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ورود به حساب — {{ $siteName }}</title>
    <style>
        :root {
            --bg-canvas: #f1f5f9;
            --surface: #ffffff;
            --border: #e2e8f0;
            --text-main: #0f172a;
            --text-secondary: #1e293b;
            --text-muted: #334155;
            --accent: {{ $t['accent'] }};
            --accent-hover: {{ $t['accentHover'] }};
            --accent-ring: {{ $t['accentRing'] }};
            --accent-soft: {{ $t['accentSoft'] }};
            --accent-soft-border: {{ $t['accentSoftBorder'] }};
            --btn-bg: {{ $t['btnBg'] }};
            --btn-hover: {{ $t['btnHover'] }};
            --pane-bg: {{ $t['paneBg'] }};
            --idx-color: {{ $t['idxColor'] }};
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: Vazirmatn, IRANSansX, IRANSans, 'Segoe UI', Tahoma, system-ui, sans-serif;
            background: var(--bg-canvas);
            color: var(--text-main);
            display: grid;
            grid-template-columns: minmax(0, 1fr);
        }
        @media (min-width: 1024px) {
            body.has-left-panel { grid-template-columns: minmax(480px, 52%) minmax(420px, 48%); }
        }
        .auth-form-pane {
            background: var(--surface);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 32px 24px;
            border-left: 1px solid var(--border);
        }
        body.no-left-panel .auth-form-pane {
            background: radial-gradient(circle at top right, var(--accent-soft), #f1f5f9 55%);
            border-left: 0;
            padding: 36px 20px;
        }
        .auth-box {
            width: 100%;
            max-width: 410px;
        }
        body.no-left-panel .auth-box {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            padding: 28px 26px;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.07);
            max-width: 420px;
        }
        .brand-lockup {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-bottom: 10px;
            text-align: center;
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
            flex-shrink: 0;
            overflow: hidden;
            border: 1px solid rgba(15, 23, 42, 0.08);
        }
        .brand-mark.has-logo {
            background: #ffffff;
            padding: 3px;
        }
        .brand-mark img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            display: block;
        }
        .brand-title {
            font-size: 15.5px;
            font-weight: 800;
            color: var(--text-main);
            letter-spacing: -0.01em;
        }
        .right-visual-card {
            margin-bottom: 20px;
            border-radius: 14px;
            border: 1px solid var(--accent-soft-border);
            background: var(--accent-soft);
            overflow: hidden;
        }
        .right-visual-card img {
            display: block;
            width: 100%;
            height: 126px;
            object-fit: cover;
        }
        .right-visual-banner {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 13px 15px;
        }
        .right-visual-banner-text strong {
            display: block;
            font-size: 13px;
            font-weight: 800;
            color: var(--text-main);
            margin-bottom: 3px;
        }
        .right-visual-banner-text span {
            display: block;
            font-size: 12px;
            color: var(--text-muted);
            line-height: 1.65;
        }
        h1 {
            margin: 0 0 18px;
            font-size: 15.5px;
            font-weight: 700;
            color: var(--text-muted);
            text-align: center;
            line-height: 1.5;
        }
        .lead {
            margin: 0 0 18px;
            font-size: 13px;
            font-weight: 500;
            color: var(--text-muted);
            line-height: 1.8;
        }
        .segmented {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4px;
            padding: 3px;
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            border-radius: 11px;
            margin-bottom: 18px;
        }
        .seg-btn {
            border: 0;
            background: transparent;
            color: #334155;
            font-family: inherit;
            font-size: 12.5px;
            font-weight: 700;
            padding: 8px 10px;
            border-radius: 8px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: background .15s, color .15s, box-shadow .15s;
        }
        .seg-btn.is-active {
            background: #ffffff;
            color: var(--accent);
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.1);
        }
        .alert-ok {
            padding: 10px 13px;
            border-radius: 10px;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
            font-size: 12.5px;
            font-weight: 600;
            margin-bottom: 16px;
            line-height: 1.7;
        }
        .alert-err {
            padding: 10px 13px;
            border-radius: 10px;
            background: #fff1f2;
            border: 1px solid #fecdd3;
            color: #9f1239;
            font-size: 12.5px;
            font-weight: 600;
            margin-bottom: 16px;
            line-height: 1.7;
        }
        .field { margin-bottom: 16px; }
        .field-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 8px;
        }
        label.lbl {
            display: block;
            font-size: 12.5px;
            font-weight: 700;
            color: var(--text-secondary);
            margin-bottom: 8px;
        }
        .field-head label.lbl { margin-bottom: 0; }
        .input-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }
        .inp {
            width: 100%;
            height: 42px;
            padding: 0 13px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            font-family: inherit;
            font-size: 13.5px;
            color: #0f172a;
            background: #ffffff;
            transition: border-color .15s, box-shadow .15s;
        }
        .inp::placeholder { color: #64748b; font-size: 12.5px; }
        .inp.has-eye { padding-left: 44px; }
        .inp:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px var(--accent-ring);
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
            color: #475569;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: background .15s, color .15s;
        }
        .eye-btn:hover { background: #f1f5f9; color: #0f172a; }
        .caps-hint {
            display: none;
            margin-top: 5px;
            font-size: 12px;
            color: #b45309;
            font-weight: 700;
        }
        .caps-hint.is-on { display: block; }
        .captcha-row {
            display: flex;
            align-items: stretch;
            gap: 8px;
        }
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
        .captcha-media {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            flex-shrink: 0;
        }
        .captcha-slot {
            width: 146px;
            height: 42px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            background: #f8fafc;
            overflow: hidden;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            user-select: none;
        }
        .captcha-slot svg { display: block; width: 146px; height: 42px; }
        .captcha-refresh-btn {
            width: 42px;
            height: 42px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            background: #ffffff;
            color: #334155;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: background .15s, color .15s, border-color .15s;
        }
        .captcha-refresh-btn:hover { background: #f8fafc; color: #0f172a; border-color: #94a3b8; }
        .captcha-refresh-btn.is-loading svg { animation: spinCaptcha .6s linear infinite; }
        @keyframes spinCaptcha { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
        .field-err {
            margin-top: 6px;
            font-size: 12px;
            color: #be123c;
            font-weight: 700;
        }
        .meta-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin: 6px 0 18px;
            font-size: 12.5px;
        }
        .check-lbl {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            color: var(--text-secondary);
            font-weight: 600;
            cursor: pointer;
        }
        .forgot-link {
            color: var(--accent);
            font-weight: 700;
            text-decoration: none;
            font-size: 12px;
        }
        .forgot-link:hover { text-decoration: underline; }
        .submit-btn {
            width: 100%;
            height: 43px;
            border: 0;
            border-radius: 10px;
            background: var(--btn-bg);
            color: #ffffff;
            font-family: inherit;
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
            transition: background .15s, transform .1s;
        }
        .submit-btn:hover { background: var(--btn-hover); }
        .submit-btn:active { transform: translateY(1px); }
        .terms-note {
            margin: 14px 0 0;
            text-align: center;
            font-size: 12px;
            color: var(--text-muted);
            line-height: 1.75;
        }
        .terms-note a {
            color: var(--accent);
            font-weight: 700;
            text-decoration: underline;
            text-underline-offset: 3px;
        }
        .terms-note a:hover { color: var(--accent-hover); }
        .recovery-strip {
            margin-top: 16px;
            padding-top: 15px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            font-size: 12.5px;
            color: var(--text-muted);
            font-weight: 600;
        }
        .recovery-links {
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        .recovery-links a {
            color: var(--accent);
            font-weight: 700;
            text-decoration: none;
        }
        .recovery-links a:hover { text-decoration: underline; }
        .register-footer {
            margin-top: 18px;
            text-align: center;
            font-size: 13.5px;
            font-weight: 600;
            color: var(--text-muted);
        }
        .register-footer a {
            color: var(--accent);
            font-weight: 800;
            text-decoration: none;
        }
        .register-footer a:hover { text-decoration: underline; }
        /* ستون معماری / تصویر سمت چپ (RTL) */
        .auth-brand-pane {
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
            body.has-left-panel .auth-brand-pane { display: flex; }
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
        .brand-pane-content {
            position: relative;
            z-index: 2;
            max-width: 470px;
            margin: auto 0;
        }
        .kicker {
            font-size: 12.5px;
            font-weight: 700;
            color: var(--idx-color);
            margin-bottom: 12px;
        }
        .brand-pane-content h2 {
            margin: 0 0 16px;
            font-size: 30px;
            font-weight: 800;
            line-height: 1.45;
            color: #ffffff;
        }
        .brand-pane-content p {
            margin: 0 0 30px;
            font-size: 14.5px;
            line-height: 1.9;
            color: #f1f5f9;
        }
        .feature-list {
            list-style: none;
            margin: 0;
            padding: 0;
            border-top: 1px solid rgba(226, 232, 240, 0.2);
        }
        .feature-list li {
            padding: 15px 0;
            border-bottom: 1px solid rgba(226, 232, 240, 0.2);
            font-size: 13.5px;
            font-weight: 600;
            color: #f8fafc;
            display: flex;
            justify-content: space-between;
            gap: 12px;
        }
        .feature-list span.idx {
            font-variant-numeric: tabular-nums;
            color: var(--idx-color);
            font-weight: 800;
        }
        .pane-footer {
            position: relative;
            z-index: 2;
            font-size: 12.5px;
            font-weight: 600;
            color: #e2e8f0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .hidden { display: none !important; }
    </style>
</head>
<body class="{{ $showLeftPanel ? 'has-left-panel' : 'no-left-panel' }}">
    <main class="auth-form-pane">
        <div class="auth-box">
            <div class="brand-lockup">
                <div class="brand-mark {{ $logoUrl !== '' ? 'has-logo' : '' }}" aria-hidden="true">
                    @if($logoUrl !== '')
                        <img src="{{ $logoUrl }}" alt="{{ $siteName }}">
                    @else
                        <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    @endif
                </div>
                <span class="brand-title">{{ $siteName }}</span>
            </div>

            @if($rightVisual === 'custom' && $rightImageUrl !== '')
                <div class="right-visual-card">
                    <img src="{{ $rightImageUrl }}" alt="{{ $siteName }}">
                </div>
            @elseif($rightVisual === 'storefront_banner')
                <div class="right-visual-card">
                    <div class="right-visual-banner">
                        <svg width="46" height="46" viewBox="0 0 48 48" fill="none" aria-hidden="true" style="flex-shrink:0;">
                            <rect width="48" height="48" rx="12" fill="{{ $t['btnBg'] }}"/>
                            <path d="M14 20h20l-1.5 13h-17L14 20Z" stroke="#ffffff" stroke-width="2" stroke-linejoin="round"/>
                            <path d="M19 20v-2a5 5 0 0 1 10 0v2" stroke="{{ $t['idxColor'] }}" stroke-width="2" stroke-linecap="round"/>
                        </svg>
                        <div class="right-visual-banner-text">
                            <strong>ورود سریع به پنل فروشگاه و خدمات</strong>
                            <span>مدیریت سفارش‌ها، اشتراک‌ها و کیف پول در محیط یکپارچه</span>
                        </div>
                    </div>
                </div>
            @elseif($rightVisual === 'workspace_portal')
                <div class="right-visual-card">
                    <div class="right-visual-banner">
                        <svg width="46" height="46" viewBox="0 0 48 48" fill="none" aria-hidden="true" style="flex-shrink:0;">
                            <rect width="48" height="48" rx="12" fill="{{ $t['btnBg'] }}"/>
                            <rect x="13" y="14" width="9" height="9" rx="2" stroke="#ffffff" stroke-width="2"/>
                            <rect x="26" y="14" width="9" height="9" rx="2" stroke="{{ $t['idxColor'] }}" stroke-width="2"/>
                            <rect x="13" y="27" width="22" height="7" rx="2" stroke="#ffffff" stroke-width="2"/>
                        </svg>
                        <div class="right-visual-banner-text">
                            <strong>پورتال اختصاصی فضای کاری</strong>
                            <span>دسترسی هماهنگ با سطح دسترسی و نقش کاربری شما</span>
                        </div>
                    </div>
                </div>
            @endif

            <h1>ورود یا ثبت نام</h1>

            @if(session('status'))
                <div class="alert-ok" role="status">{{ session('status') }}</div>
            @endif

            @if($errors->any())
                <div class="alert-err" role="alert">
                    @foreach($errors->all() as $err)
                        <div>{{ $err }}</div>
                    @endforeach
                </div>
            @endif

            @if($allowOtp)
                <div class="segmented" role="tablist" aria-label="روش ورود">
                    <button type="button" id="tabPasswordBtn" class="seg-btn {{ $initialTab === 'password' ? 'is-active' : '' }}">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        <span>رمز عبور</span>
                    </button>
                    <button type="button" id="tabOtpBtn" class="seg-btn {{ $initialTab === 'otp' ? 'is-active' : '' }}">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="5" y="2" width="14" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>
                        <span>کد پیامکی</span>
                    </button>
                </div>
            @endif

            {{-- فرم ورود با رمز عبور --}}
            <form id="passwordLoginForm" action="{{ $loginAction }}" method="POST" class="{{ $initialTab === 'password' ? '' : 'hidden' }}">
                @csrf
                <input type="hidden" name="_auth_tab" value="password">

                <div class="field">
                    <label for="auth_identifier" class="lbl">ایمیل، موبایل یا نام کاربری</label>
                    <div class="input-wrap">
                        <input
                            id="auth_identifier"
                            type="text"
                            name="{{ $loginIdentifier }}"
                            value="{{ old($loginIdentifier, old('email', old('login', ''))) }}"
                            required
                            autofocus
                            autocomplete="username"
                            placeholder="ایمیل، شماره موبایل یا نام کاربری را وارد کنید"
                            class="inp"
                            dir="auto"
                        >
                    </div>
                </div>

                <div class="field">
                    <div class="field-head">
                        <label for="auth_password" class="lbl">رمز عبور</label>
                        <a href="{{ route('auth.password.request') }}" class="forgot-link">فراموشی رمز عبور؟</a>
                    </div>
                    <div class="input-wrap">
                        <input
                            id="auth_password"
                            type="password"
                            name="password"
                            required
                            autocomplete="current-password"
                            placeholder="••••••••"
                            class="inp has-eye"
                            dir="ltr"
                        >
                        <button
                            type="button"
                            id="toggleLoginPassBtn"
                            class="eye-btn"
                            aria-label="نمایش یا مخفی‌کردن رمز عبور"
                            title="نمایش رمز عبور"
                        >
                            <svg id="eyeOpenSvg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg id="eyeClosedSvg" class="hidden" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" y1="2" x2="22" y2="22"/></svg>
                        </button>
                    </div>
                    <div id="capsHint" class="caps-hint">کلید Caps Lock روشن است؛ به حروف بزرگ و کوچک دقت کنید.</div>
                </div>

                @if($captchaEnabled)
                    <div class="field">
                        <div class="field-head">
                            <label for="login_captcha_code" class="lbl">کد امنیتی *</label>
                            <span style="font-size:11.5px;color:#64748b;">حروف و اعداد تصویر</span>
                        </div>
                        <div class="captcha-row">
                            <input
                                id="login_captcha_code"
                                type="text"
                                name="captcha_code"
                                required
                                maxlength="5"
                                autocomplete="off"
                                dir="ltr"
                                placeholder="XXXXX"
                                class="inp captcha-input"
                            >
                            <div class="captcha-media">
                                <div class="captcha-slot js-captcha-slot" aria-label="تصویر کد امنیتی">{!! $captchaSvg !!}</div>
                                <button
                                    type="button"
                                    class="captcha-refresh-btn js-captcha-refresh"
                                    data-input="login_captcha_code"
                                    aria-label="تولید کد امنیتی جدید"
                                    title="تولید کد امنیتی جدید"
                                >
                                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/></svg>
                                </button>
                            </div>
                        </div>
                        @error('captcha_code')
                            <div class="field-err">{{ $message }}</div>
                        @enderror
                    </div>
                @endif

                <div class="meta-row">
                    <label class="check-lbl">
                        <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                        <span>مرا به خاطر بسپار</span>
                    </label>
                </div>

                <button type="submit" class="submit-btn">ورود به داشبورد</button>
            </form>

            {{-- فرم ورود با کد پیامکی (OTP) --}}
            @if($allowOtp)
                <form id="otpLoginForm" action="{{ session('otp_sent') ? $otpVerifyAction : $otpSendAction }}" method="POST" class="{{ $initialTab === 'otp' ? '' : 'hidden' }}">
                    @csrf
                    <input type="hidden" name="_auth_tab" value="otp">

                    <div class="field">
                        <label for="otp_mobile" class="lbl">شماره موبایل</label>
                        <input
                            id="otp_mobile"
                            type="tel"
                            name="{{ $otpIdentifier }}"
                            value="{{ old($otpIdentifier, session('otp_mobile', '')) }}"
                            required
                            dir="ltr"
                            placeholder="09123456789"
                            class="inp"
                            style="font-family: ui-monospace, monospace;"
                        >
                    </div>

                    @if(session('otp_sent'))
                        <div class="field">
                            <label for="otp_code" class="lbl">کد تایید پیامکی</label>
                            <input
                                id="otp_code"
                                type="text"
                                name="code"
                                required
                                dir="ltr"
                                maxlength="6"
                                placeholder="123456"
                                class="inp"
                                style="font-family: ui-monospace, monospace; letter-spacing: 0.25em; text-align: center;"
                            >
                        </div>
                        <button type="submit" class="submit-btn">تایید کد و ورود</button>
                    @else
                        @if($captchaEnabled)
                            <div class="field">
                                <div class="field-head">
                                    <label for="otp_captcha_code" class="lbl">کد امنیتی *</label>
                                    <span style="font-size:11.5px;color:#64748b;">حروف و اعداد تصویر</span>
                                </div>
                                <div class="captcha-row">
                                    <input
                                        id="otp_captcha_code"
                                        type="text"
                                        name="captcha_code"
                                        required
                                        maxlength="5"
                                        autocomplete="off"
                                        dir="ltr"
                                        placeholder="XXXXX"
                                        class="inp captcha-input"
                                    >
                                    <div class="captcha-media">
                                        <div class="captcha-slot js-captcha-slot" aria-label="تصویر کد امنیتی">{!! $captchaSvg !!}</div>
                                        <button
                                            type="button"
                                            class="captcha-refresh-btn js-captcha-refresh"
                                            data-input="otp_captcha_code"
                                            aria-label="تولید کد امنیتی جدید"
                                            title="تولید کد امنیتی جدید"
                                        >
                                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/></svg>
                                        </button>
                                    </div>
                                </div>
                                @error('captcha_code')
                                    <div class="field-err">{{ $message }}</div>
                                @enderror
                            </div>
                        @endif
                        <button type="submit" class="submit-btn">ارسال کد یک‌بارمصرف</button>
                    @endif
                </form>
            @endif

            @if($showTerms)
                <p class="terms-note">
                    با ورود به حساب کاربری، <a href="{{ $termsUrl }}" target="_blank" rel="noopener noreferrer">قوانین و شرایط فروشگاه</a> را می‌پذیرید.
                </p>
            @endif

            @if($allowRegister)
                <p class="register-footer">
                    حساب کاربری ندارید؟ <a href="{{ $registerUrl }}">ثبت‌نام</a>
                </p>
            @endif
        </div>
    </main>

    @if($showLeftPanel)
        <aside class="auth-brand-pane" aria-label="معرفی امنیت ورود">
            @if($leftImageUrl !== '')
                <img src="{{ $leftImageUrl }}" alt="{{ $siteName }}" class="left-bg-image">
                <div class="left-bg-scrim"></div>
            @endif
            <div class="arch-grid"></div>
            <div class="brand-pane-content">
                <div class="kicker">احراز هویت یکپارچه · چندمستاجری</div>
                <h2>دروازه امن دسترسی به پنل مدیریت و فضاهای کاری</h2>
                <p>مدیریت متمرکز نشست‌ها، محافظت در برابر تلاش‌های غیرمجاز و بازیابی فوری حساب از طریق شماره موبایل و ایمیل ثبت‌شده.</p>
                <ul class="feature-list">
                    <li>
                        <span>احراز هویت دوگانه رمز عبور و کد پیامکی یک‌بارمصرف</span>
                        <span class="idx">01</span>
                    </li>
                    <li>
                        <span>نمایش امن رمز عبور هنگام تایپ با هشدار Caps Lock</span>
                        <span class="idx">02</span>
                    </li>
                    <li>
                        <span>بازیابی رمز عبور از هر دو مسیر موبایل (OTP) و ایمیل</span>
                        <span class="idx">03</span>
                    </li>
                </ul>
            </div>
            <div class="pane-footer">
                <span>{{ $siteName }}</span>
                <span aria-hidden="true">·</span>
                <span>اتصال امن CSRF و نشست محافظت‌شده</span>
            </div>
        </aside>
    @endif

    <script>
        (function () {
            var tabPass = document.getElementById('tabPasswordBtn');
            var tabOtp = document.getElementById('tabOtpBtn');
            var formPass = document.getElementById('passwordLoginForm');
            var formOtp = document.getElementById('otpLoginForm');

            if (tabPass && tabOtp && formPass && formOtp) {
                tabPass.addEventListener('click', function () {
                    tabPass.classList.add('is-active');
                    tabOtp.classList.remove('is-active');
                    formPass.classList.remove('hidden');
                    formOtp.classList.add('hidden');
                });
                tabOtp.addEventListener('click', function () {
                    tabOtp.classList.add('is-active');
                    tabPass.classList.remove('is-active');
                    formOtp.classList.remove('hidden');
                    formPass.classList.add('hidden');
                });
            }

            var pwdInput = document.getElementById('auth_password');
            var toggleBtn = document.getElementById('toggleLoginPassBtn');
            var eyeOpen = document.getElementById('eyeOpenSvg');
            var eyeClosed = document.getElementById('eyeClosedSvg');
            var capsHint = document.getElementById('capsHint');

            if (pwdInput && toggleBtn) {
                toggleBtn.addEventListener('click', function () {
                    var showing = pwdInput.type === 'text';
                    pwdInput.type = showing ? 'password' : 'text';
                    if (eyeOpen && eyeClosed) {
                        eyeOpen.classList.toggle('hidden', !showing);
                        eyeClosed.classList.toggle('hidden', showing);
                    }
                    toggleBtn.setAttribute('title', showing ? 'نمایش رمز عبور' : 'مخفی‌کردن رمز عبور');
                });

                pwdInput.addEventListener('keyup', function (e) {
                    if (!capsHint || typeof e.getModifierState !== 'function') return;
                    capsHint.classList.toggle('is-on', e.getModifierState('CapsLock'));
                });
            }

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
