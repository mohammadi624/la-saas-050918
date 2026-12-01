@php
    $contract = \App\Modules\Auth\Support\SazehAuthBridge::resolveContract();
    $regContract = \App\Modules\Auth\Support\SazehAuthBridge::resolveRegisterContract();
    $siteName = $contract['siteName'];
    $logoUrl = $contract['logoUrl'] ?? '';
    $showLeftPanel = (bool) ($contract['showLeftPanel'] ?? true);
    $leftImageUrl = $contract['leftImageUrl'] ?? '';
    $rightVisual = $contract['rightVisual'] ?? 'none';
    $rightImageUrl = $contract['rightImageUrl'] ?? '';
    $colorTheme = $contract['colorTheme'] ?? 'cobalt';
    $showTerms = (bool) ($contract['showTerms'] ?? true);
    $termsUrl = $contract['termsUrl'] ?? url('/terms');
    $captchaEnabled = isset($captchaEnabled) ? (bool) $captchaEnabled : (bool) ($contract['captchaEnabled'] ?? true);
    $captchaRefreshUrl = $contract['captchaRefreshUrl'] ?? url('/auth/captcha');
    $captchaSvg = $captchaEnabled ? \App\Modules\Auth\Support\SazehAuthBridge::issueCaptcha()['svg'] : '';
    $passwordMin = max(4, min(64, (int) ($contract['passwordMin'] ?? 10)));

    $registerAction = $regContract['registerAction'] ?? url('/register');
    $loginUrl = $regContract['loginUrl'] ?? url('/login');
    $sendCodeUrl = $regContract['sendCodeUrl'] ?? url('/register/verification/send');
    $nameField = $regContract['nameField'] ?? 'name';
    $mobileField = $regContract['mobileField'] ?? 'mobile';
    $emailField = $regContract['emailField'] ?? 'email';
    $emailRequired = (bool) ($regContract['emailRequired'] ?? false);
    $businessField = $regContract['businessField'] ?? 'business_name';
    $hasBusinessField = (bool) ($regContract['hasBusinessField'] ?? true);
    $rawPolicies = $regContract['policies'] ?? [];
    $custSvc = (class_exists(\App\Modules\PublicCustomer\Services\PublicCustomerService::class)
        && app()->bound(\App\Modules\PublicCustomer\Services\PublicCustomerService::class))
        ? app(\App\Modules\PublicCustomer\Services\PublicCustomerService::class)
        : null;
    $allowPublicCustomer = isset($allowPublicCustomer) ? (bool) $allowPublicCustomer : ($custSvc ? $custSvc->isPublicCustomerEnabled() : false);
    $allowWorkspaceOwner = isset($allowWorkspaceOwner) ? (bool) $allowWorkspaceOwner : ($custSvc ? ($custSvc->isPanelsEnabled() && $custSvc->isMultiTenant()) : true);
    $showTypeChoice = isset($showAccountTypeChoice)
        ? (bool) $showAccountTypeChoice
        : ($custSvc ? $custSvc->shouldShowRegistrationTypeChoice() : false);
    $selectedAccountType = old('account_type', $defaultAccountType ?? ($custSvc ? $custSvc->resolveRegistrationAccountType(request()->query('type')) : 'workspace_owner'));
    if (!in_array($selectedAccountType, ['public_customer', 'workspace_owner'], true)) {
        $selectedAccountType = $allowWorkspaceOwner ? 'workspace_owner' : 'public_customer';
    }
    if (request()->query('type') === 'customer' && $allowPublicCustomer && !old('account_type')) {
        $selectedAccountType = 'public_customer';
    } elseif (request()->query('type') === 'workspace' && $allowWorkspaceOwner && !old('account_type')) {
        $selectedAccountType = 'workspace_owner';
    }

    $visiblePolicies = array_values(array_filter($rawPolicies, function ($p) use ($showTypeChoice, $selectedAccountType) {
        if (($p['state'] ?? 'optional') === 'hidden') {
            return false;
        }
        if (!$showTypeChoice && $selectedAccountType === 'public_customer' && in_array($p['key'] ?? '', ['company_name', 'business_name'], true)) {
            return false;
        }
        return true;
    }));
    $hasMobileVisible = count(array_filter($visiblePolicies, fn ($p) => ($p['key'] ?? '') === 'mobile')) > 0;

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
    $t = !empty($contract['themePalette']) ? $contract['themePalette'] : ($themes[$colorTheme] ?? $themes['cobalt']);
@endphp
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>ثبت‌نام — {{ $siteName }}</title>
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
            font-family: var(--font-ui);
            font-size: var(--fs-body);
            background: var(--bg-canvas);
            color: var(--text-main);
            display: grid;
            grid-template-columns: minmax(0, 1fr);
        }
        @media (min-width: 1024px) {
            body.has-left-panel { grid-template-columns: minmax(520px, 54%) minmax(420px, 46%); }
        }
        .auth-form-pane {
            background: var(--surface);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 28px 24px;
            border-left: 1px solid var(--border);
        }
        body.no-left-panel .auth-form-pane {
            background: radial-gradient(circle at top right, var(--accent-soft), #f1f5f9 55%);
            border-left: 0;
            padding: 32px 18px;
        }
        .auth-box {
            width: 100%;
            max-width: 460px;
        }
        body.no-left-panel .auth-box {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            padding: 26px 26px;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.07);
            max-width: 472px;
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
        .brand-mark.has-logo { background: #ffffff; padding: 3px; }
        .brand-mark img { width: 100%; height: 100%; object-fit: contain; display: block; }
        .brand-title { font-size: var(--fs-h3); font-weight: 800; color: var(--text-main); letter-spacing: -0.01em; }
        .right-visual-card {
            margin-bottom: 18px;
            border-radius: 14px;
            border: 1px solid var(--accent-soft-border);
            background: var(--accent-soft);
            overflow: hidden;
        }
        .right-visual-card img { display: block; width: 100%; height: 118px; object-fit: cover; }
        .right-visual-banner { display: flex; align-items: center; gap: 14px; padding: 12px 14px; }
        .right-visual-banner-text strong { display: block; font-size: 13px; font-weight: 800; color: var(--text-main); margin-bottom: 2px; }
        .right-visual-banner-text span { display: block; font-size: 12px; color: var(--text-muted); line-height: 1.6; }
        h1 {
            margin: 0 0 5px;
            font-size: var(--fs-h1);
            font-weight: 800;
            color: var(--text-main);
            text-align: center;
            line-height: 1.45;
        }
        .lead {
            margin: 0 0 18px;
            font-size: var(--fs-sm);
            font-weight: 500;
            color: var(--text-muted);
            text-align: center;
            line-height: 1.7;
        }
        .alert-ok {
            padding: 10px 13px;
            border-radius: 10px;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
            font-size: 12.5px;
            font-weight: 600;
            margin-bottom: 14px;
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
            margin-bottom: 14px;
            line-height: 1.7;
        }
        .row-2col {
            display: grid;
            grid-template-columns: 1fr;
            gap: 12px;
            margin-bottom: 14px;
        }
        @media (min-width: 560px) {
            .row-2col { grid-template-columns: 1fr 1fr; }
        }
        .field { margin-bottom: 14px; }
        .row-2col .field { margin-bottom: 0; }
        .field-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 7px;
        }
        label.lbl {
            display: block;
            font-size: var(--fs-label);
            font-weight: 700;
            color: var(--text-secondary);
            margin-bottom: 7px;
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
            font-family: var(--font-ui);
            font-size: var(--fs-input);
            color: #0f172a;
            background: #ffffff;
            transition: border-color .15s, box-shadow .15s;
        }
        .inp::placeholder { font-family: var(--font-ui); color: #64748b; font-size: var(--fs-sm); }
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
        .mobile-otp-row {
            display: flex;
            align-items: stretch;
            gap: 8px;
        }
        .mobile-otp-row .inp {
            flex: 1;
            min-width: 0;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-variant-numeric: tabular-nums;
        }
        .send-code-btn {
            height: 42px;
            padding: 0 14px;
            border-radius: 10px;
            border: 1px solid var(--accent-soft-border);
            background: var(--accent-soft);
            color: var(--accent);
            font-family: inherit;
            font-size: 12.5px;
            font-weight: 700;
            white-space: nowrap;
            cursor: pointer;
            transition: background .15s, border-color .15s, opacity .15s;
            flex-shrink: 0;
        }
        .send-code-btn:hover:not(:disabled) {
            background: #ffffff;
            border-color: var(--accent);
        }
        .send-code-btn:disabled {
            opacity: 0.65;
            cursor: not-allowed;
        }
        .otp-feedback {
            margin-top: 8px;
            padding: 9px 12px;
            border-radius: 9px;
            font-size: 12px;
            font-weight: 600;
            line-height: 1.7;
            display: none;
        }
        .otp-feedback.is-ok {
            display: block;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
        }
        .otp-feedback.is-err {
            display: block;
            background: #fff1f2;
            border: 1px solid #fecdd3;
            color: #9f1239;
        }
        .otp-dev-row {
            margin-top: 5px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding-top: 5px;
            border-top: 1px dashed rgba(6, 95, 70, 0.25);
        }
        .otp-fill-btn {
            border: 1px solid #047857;
            background: #ffffff;
            color: #065f46;
            font-family: inherit;
            font-size: 11px;
            font-weight: 700;
            padding: 3px 9px;
            border-radius: 6px;
            cursor: pointer;
        }
        .otp-fill-btn:hover { background: #d1fae5; }
        .pass-hint-row {
            margin-top: 6px;
            font-size: 11.5px;
            font-weight: 600;
            min-height: 16px;
        }
        .pass-hint-ok { color: #047857; }
        .pass-hint-err { color: #be123c; }
        .caps-hint {
            display: none;
            margin-top: 5px;
            font-size: 11.5px;
            color: #b45309;
            font-weight: 700;
        }
        .caps-hint.is-on { display: block; }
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
        .field-err { margin-top: 5px; font-size: 12px; color: #be123c; font-weight: 700; }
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
            margin-top: 4px;
            transition: background .15s, transform .1s;
        }
        .submit-btn:hover { background: var(--btn-hover); }
        .submit-btn:active { transform: translateY(1px); }
        .terms-note {
            margin: 13px 0 0;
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
        .login-footer {
            margin-top: 15px;
            text-align: center;
            font-size: 13px;
            font-weight: 600;
            color: var(--text-muted);
        }
        .login-footer a {
            color: var(--accent);
            font-weight: 800;
            text-decoration: none;
        }
        .login-footer a:hover { text-decoration: underline; }
        .account-type-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-bottom: 16px;
        }
        .account-type-card {
            border: 1.5px solid #cbd5e1;
            border-radius: 12px;
            background: #f8fafc;
            padding: 11px 12px;
            text-align: right;
            cursor: pointer;
            transition: border-color .15s, background .15s, box-shadow .15s;
            font-family: inherit;
        }
        .account-type-card strong {
            display: block;
            font-size: 13px;
            font-weight: 800;
            color: var(--text-main);
            margin-bottom: 3px;
        }
        .account-type-card span {
            display: block;
            font-size: 11.5px;
            color: var(--text-muted);
            line-height: 1.5;
        }
        .account-type-card.is-active {
            border-color: var(--accent);
            background: var(--accent-soft);
            box-shadow: 0 0 0 3px var(--accent-ring);
        }
        .account-type-card.is-active strong { color: var(--accent); }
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
        .left-bg-image { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; opacity: 0.28; pointer-events: none; }
        .left-bg-scrim { position: absolute; inset: 0; background: linear-gradient(180deg, rgba(7, 13, 25, 0.58) 0%, rgba(15, 23, 42, 0.86) 100%); pointer-events: none; }
        .arch-grid {
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(to left, rgba(226, 232, 240, 0.06) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(226, 232, 240, 0.06) 1px, transparent 1px);
            background-size: 42px 42px;
            pointer-events: none;
        }
        .brand-pane-content { position: relative; z-index: 2; max-width: 470px; margin: auto 0; }
        .kicker { font-size: 12.5px; font-weight: 700; color: var(--idx-color); margin-bottom: 12px; }
        .brand-pane-content h2 { margin: 0 0 16px; font-size: 30px; font-weight: 800; line-height: 1.45; color: #ffffff; }
        .brand-pane-content p { margin: 0 0 28px; font-size: 14.5px; line-height: 1.9; color: #f1f5f9; }
        .feature-list { list-style: none; margin: 0; padding: 0; border-top: 1px solid rgba(226, 232, 240, 0.2); }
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
        .feature-list span.idx { font-variant-numeric: tabular-nums; color: var(--idx-color); font-weight: 800; }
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
                        <svg width="44" height="44" viewBox="0 0 48 48" fill="none" aria-hidden="true" style="flex-shrink:0;">
                            <rect width="48" height="48" rx="12" fill="{{ $t['btnBg'] }}"/>
                            <path d="M14 20h20l-1.5 13h-17L14 20Z" stroke="#ffffff" stroke-width="2" stroke-linejoin="round"/>
                            <path d="M19 20v-2a5 5 0 0 1 10 0v2" stroke="{{ $t['idxColor'] }}" stroke-width="2" stroke-linecap="round"/>
                        </svg>
                        <div class="right-visual-banner-text">
                            <strong>ساخت فوری حساب و فضای کاری</strong>
                            <span>پس از تایید شماره موبایل، مستقیم به پنل خود هدایت می‌شوید</span>
                        </div>
                    </div>
                </div>
            @elseif($rightVisual === 'workspace_portal')
                <div class="right-visual-card">
                    <div class="right-visual-banner">
                        <svg width="44" height="44" viewBox="0 0 48 48" fill="none" aria-hidden="true" style="flex-shrink:0;">
                            <rect width="48" height="48" rx="12" fill="{{ $t['btnBg'] }}"/>
                            <rect x="13" y="14" width="9" height="9" rx="2" stroke="#ffffff" stroke-width="2"/>
                            <rect x="26" y="14" width="9" height="9" rx="2" stroke="{{ $t['idxColor'] }}" stroke-width="2"/>
                            <rect x="13" y="27" width="22" height="7" rx="2" stroke="#ffffff" stroke-width="2"/>
                        </svg>
                        <div class="right-visual-banner-text">
                            <strong>ثبت‌نام یکپارچه فضای کاری</strong>
                            <span>مدیریت امن اشتراک‌ها، سفارش‌ها و دسترسی تیمی</span>
                        </div>
                    </div>
                </div>
            @endif

            <h1 style="margin-bottom: 18px;">ایجاد حساب کاربری</h1>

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

            <form id="registerForm" action="{{ $registerAction }}" method="POST">
                @csrf
                <input type="hidden" id="reg_account_type" name="account_type" value="{{ $selectedAccountType }}">

                @if($showTypeChoice)
                    <div class="field">
                        <label class="lbl">نوع حساب کاربری *</label>
                        <div class="account-type-grid" role="radiogroup" aria-label="انتخاب نوع حساب کاربری">
                            <button
                                type="button"
                                class="account-type-card js-account-type-btn {{ $selectedAccountType === 'public_customer' ? 'is-active' : '' }}"
                                data-type="public_customer"
                            >
                                <strong>مشتری / خریدار عمومی</strong>
                                <span>حساب کاربری شخصی برای خرید و کیف پول بدون ساخت پنل</span>
                            </button>
                            <button
                                type="button"
                                class="account-type-card js-account-type-btn {{ $selectedAccountType === 'workspace_owner' ? 'is-active' : '' }}"
                                data-type="workspace_owner"
                            >
                                <strong>صاحب پنل کسب‌وکار (SaaS)</strong>
                                <span>ساخت فضای کاری اختصاصی و مدیریت تیم و اشتراک‌ها</span>
                            </button>
                        </div>
                    </div>
                @endif

                @php
                    $policyCount = count($visiblePolicies);
                    $skipNext = false;
                @endphp

                @for($pi = 0; $pi < $policyCount; $pi++)
                    @if($skipNext)
                        @php $skipNext = false; @endphp
                        @continue
                    @endif

                    @php
                        $cur = $visiblePolicies[$pi];
                        $curKey = $cur['key'];
                        $next = ($pi + 1 < $policyCount) ? $visiblePolicies[$pi + 1] : null;
                        $nextKey = $next ? $next['key'] : null;

                        $pairFirstLast = ($curKey === 'first_name' && $nextKey === 'last_name') || ($curKey === 'last_name' && $nextKey === 'first_name');
                        $pairPasswords = ($curKey === 'password' && $nextKey === 'password_confirmation') || ($curKey === 'password_confirmation' && $nextKey === 'password');
                        $renderList = ($pairFirstLast || $pairPasswords) ? [$cur, $next] : [$cur];
                        if ($pairFirstLast || $pairPasswords) {
                            $skipNext = true;
                        }
                    @endphp

                    @if($pairFirstLast || $pairPasswords)
                        <div class="row-2col">
                    @endif

                    @foreach($renderList as $item)
                        @php
                            $fKey = $item['key'];
                            $fLabel = $item['label'] ?? $fKey;
                            $isReq = ($item['state'] ?? 'optional') === 'required';
                            $reqSuffix = $isReq ? ' *' : ' (اختیاری)';
                        @endphp

                        @if($fKey === 'mobile')
                            <div class="field">
                                <div class="field-head">
                                    <label for="reg_mobile" class="lbl">{{ $fLabel }}{{ $reqSuffix }}</label>
                                    <span style="font-size:11px;color:#64748b;">برای دریافت کد تایید پیامکی</span>
                                </div>
                                <div class="mobile-otp-row">
                                    <input
                                        id="reg_mobile"
                                        type="tel"
                                        name="{{ $mobileField }}"
                                        value="{{ old($mobileField) }}"
                                        {{ $isReq ? 'required' : '' }}
                                        dir="ltr"
                                        inputmode="tel"
                                        autocomplete="tel"
                                        placeholder="09123456789"
                                        class="inp"
                                    >
                                    <button type="button" id="sendRegCodeBtn" class="send-code-btn">
                                        ارسال کد تایید
                                    </button>
                                </div>
                                <div id="regOtpFeedback" class="otp-feedback" role="status" aria-live="polite"></div>
                            </div>

                            <div class="field">
                                <div class="field-head">
                                    <label for="reg_verification_code" class="lbl">کد تایید پیامکی (۶ رقمی){{ $isReq ? ' *' : '' }}</label>
                                    <span style="font-size:11px;color:#64748b;">اعتبار ۵ دقیقه</span>
                                </div>
                                <input
                                    id="reg_verification_code"
                                    type="text"
                                    name="verification_code"
                                    value="{{ old('verification_code') }}"
                                    {{ $isReq ? 'required' : '' }}
                                    maxlength="6"
                                    inputmode="numeric"
                                    autocomplete="one-time-code"
                                    dir="ltr"
                                    placeholder="------"
                                    class="inp"
                                    style="font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-weight: 700; font-size: 16px; letter-spacing: 0.28em; text-align: center;"
                                >
                                @error('verification_code')
                                    <div class="field-err">{{ $message }}</div>
                                @enderror
                            </div>
                        @elseif($fKey === 'password')
                            <div class="field">
                                <label for="reg_password" class="lbl">{{ $fLabel }}{{ $isReq ? ' *' : ' (اختیاری)' }} (حداقل {{ $passwordMin }} نویسه)</label>
                                <div class="input-wrap">
                                    <input
                                        id="reg_password"
                                        type="password"
                                        name="password"
                                        {{ $isReq ? 'required' : '' }}
                                        minlength="{{ $passwordMin }}"
                                        autocomplete="new-password"
                                        placeholder="••••••••"
                                        dir="ltr"
                                        class="inp has-eye"
                                    >
                                    <button
                                        type="button"
                                        class="eye-btn js-reg-eye"
                                        data-target="reg_password"
                                        aria-label="نمایش یا مخفی‌کردن رمز عبور"
                                        title="نمایش رمز عبور"
                                    >
                                        <svg class="eye-open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                        <svg class="eye-closed hidden" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" y1="2" x2="22" y2="22"/></svg>
                                    </button>
                                </div>
                            </div>
                        @elseif($fKey === 'password_confirmation')
                            <div class="field">
                                <label for="reg_password_confirmation" class="lbl">{{ $fLabel }}{{ $reqSuffix }}</label>
                                <div class="input-wrap">
                                    <input
                                        id="reg_password_confirmation"
                                        type="password"
                                        name="password_confirmation"
                                        {{ $isReq ? 'required' : '' }}
                                        minlength="{{ $passwordMin }}"
                                        autocomplete="new-password"
                                        placeholder="••••••••"
                                        dir="ltr"
                                        class="inp has-eye"
                                    >
                                    <button
                                        type="button"
                                        class="eye-btn js-reg-eye"
                                        data-target="reg_password_confirmation"
                                        aria-label="نمایش یا مخفی‌کردن تکرار رمز عبور"
                                        title="نمایش تکرار رمز عبور"
                                    >
                                        <svg class="eye-open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                        <svg class="eye-closed hidden" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" y1="2" x2="22" y2="22"/></svg>
                                    </button>
                                </div>
                            </div>
                        @elseif($fKey === 'email')
                            <div class="field">
                                <label for="reg_email" class="lbl">{{ $fLabel }}{{ $reqSuffix }}</label>
                                <input
                                    id="reg_email"
                                    type="email"
                                    name="{{ $emailField }}"
                                    value="{{ old($emailField) }}"
                                    {{ $isReq ? 'required' : '' }}
                                    autocomplete="email"
                                    dir="ltr"
                                    placeholder="name@domain.com"
                                    class="inp"
                                >
                            </div>
                        @else
                            @php
                                $inputName = match ($fKey) {
                                    'name', 'full_name' => $nameField,
                                    'business_name' => $businessField,
                                    default => $fKey,
                                };
                                $isLtr = in_array($fKey, ['username', 'national_code', 'phone', 'postal_code', 'referral_code'], true);
                                $inputType = $fKey === 'phone' ? 'tel' : 'text';
                                $prefillVal = old($inputName);
                                if ($fKey === 'referral_code' && ($prefillVal === null || $prefillVal === '')) {
                                    $prefillVal = request()->query('ref', session('sazeh_referral_code', ''));
                                }
                                $placeholder = match ($fKey) {
                                    'first_name' => 'مثلاً علی',
                                    'last_name' => 'مثلاً محمدی',
                                    'name', 'full_name' => 'مثلاً علی محمدی',
                                    'username' => 'ali_mohammadi',
                                    'company_name', 'business_name' => 'نام فروشگاه یا مجموعه',
                                    'national_code' => '۱۰ یا ۱۱ رقم بدون خط تیره',
                                    'phone' => '02188000000',
                                    'address' => 'استان، شهر، خیابان، پلاک...',
                                    'referral_code' => 'مثلاً SZ8K2M4P',
                                    default => $fLabel . ' را وارد کنید',
                                };
                            @endphp
                            @php
                                $isWorkspaceOnlyField = in_array($fKey, ['company_name', 'business_name'], true);
                            @endphp
                            <div class="field" @if($isWorkspaceOnlyField) data-workspace-only="1" @endif>
                                <label for="reg_{{ $fKey }}" class="lbl">{{ $fLabel }}{{ $reqSuffix }}</label>
                                <input
                                    id="reg_{{ $fKey }}"
                                    type="{{ $inputType }}"
                                    name="{{ $inputName }}"
                                    value="{{ $prefillVal }}"
                                    {{ $isReq ? 'required' : '' }}
                                    @if($isReq && $isWorkspaceOnlyField) data-orig-required="1" @endif
                                    @if($isLtr) dir="ltr" @endif
                                    @if($fKey === 'national_code') inputmode="numeric" maxlength="11" @endif
                                    @if($fKey === 'referral_code') maxlength="32" style="text-transform:uppercase;letter-spacing:0.06em;font-weight:700;" @endif
                                    placeholder="{{ $placeholder }}"
                                    class="inp"
                                >
                                @error($inputName)
                                    <div class="field-err">{{ $message }}</div>
                                @enderror
                            </div>
                        @endif
                    @endforeach

                    @if($pairFirstLast || $pairPasswords)
                        </div>
                    @endif

                    @if($pairPasswords || ($curKey === 'password' && !$pairPasswords))
                        <div id="regCapsHint" class="caps-hint">کلید Caps Lock روشن است؛ به حروف بزرگ و کوچک دقت کنید.</div>
                        <div id="regPassMatchHint" class="pass-hint-row"></div>
                    @endif
                @endfor

                @if($captchaEnabled)
                    <div class="field">
                        <div class="field-head">
                            <label for="reg_captcha_code" class="lbl">کد امنیتی *</label>
                            <span style="font-size:11.5px;color:#64748b;">حروف و اعداد تصویر</span>
                        </div>
                        <div class="captcha-row">
                            <input
                                id="reg_captcha_code"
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
                                    data-input="reg_captcha_code"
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

                <button type="submit" class="submit-btn">
                    {{ $hasMobileVisible ? 'تایید کد و ثبت‌نام' : 'ثبت‌نام و ایجاد حساب' }}
                </button>
            </form>

            @if($showTerms)
                <p class="terms-note">
                    با ثبت‌نام و ایجاد حساب کاربری، <a href="{{ $termsUrl }}" target="_blank" rel="noopener noreferrer">قوانین و شرایط فروشگاه</a> را می‌پذیرید.
                </p>
            @endif

            <p class="login-footer">
                حساب کاربری دارید؟ <a href="{{ $loginUrl }}">ورود به حساب</a>
                @if($allowPublicCustomer && \Illuminate\Support\Facades\Route::has('customer.login'))
                    <span style="margin:0 6px;color:#cbd5e1;">|</span>
                    <a href="{{ route('customer.login') }}">پورتال مشتریان عمومی</a>
                @endif
            </p>
        </div>
    </main>

    @if($showLeftPanel)
        <aside class="auth-brand-pane" aria-label="معرفی ثبت‌نام امن">
            @if($leftImageUrl !== '')
                <img src="{{ $leftImageUrl }}" alt="{{ $siteName }}" class="left-bg-image">
                <div class="left-bg-scrim"></div>
            @endif
            <div class="arch-grid"></div>
            <div class="brand-pane-content">
                <div class="kicker">شروع سریع · احراز هویت با کد تایید</div>
                <h2>ایجاد حساب کاربری و فضای کاری اختصاصی</h2>
                <p>ثبت‌نام با تایید پیامکی شماره موبایل، نمایش کنترل‌شده رمز عبور و ورود مستقیم به پنل مدیریت پس از تکمیل اطلاعات.</p>
                <ul class="feature-list">
                    <li>
                        <span>تایید آنی شماره موبایل با کد ۶ رقمی یک‌بارمصرف</span>
                        <span class="idx">01</span>
                    </li>
                    <li>
                        <span>نمایش و کنترل هم‌زمان رمز عبور و تکرار آن پیش از ثبت</span>
                        <span class="idx">02</span>
                    </li>
                    <li>
                        <span>ساخت خودکار فضای کاری و دسترسی فوری به داشبورد</span>
                        <span class="idx">03</span>
                    </li>
                </ul>
            </div>
            <div class="pane-footer">
                <span>{{ $siteName }}</span>
                <span aria-hidden="true">·</span>
                <span>ثبت‌نام محافظت‌شده با کد تایید و CSRF</span>
            </div>
        </aside>
    @endif

    <script>
        (function () {
            // مدیریت تغییر نوع حساب (مشتری عمومی / صاحب پنل SaaS)
            var accountTypeInput = document.getElementById("reg_account_type");
            var accountTypeBtns = document.querySelectorAll(".js-account-type-btn");
            function syncAccountTypeUi(typeVal) {
                var isCust = typeVal === "public_customer";
                if (accountTypeInput) {
                    accountTypeInput.value = typeVal;
                }
                accountTypeBtns.forEach(function (btn) {
                    btn.classList.toggle("is-active", btn.getAttribute("data-type") === typeVal);
                });
                document.querySelectorAll('[data-workspace-only="1"]').forEach(function (box) {
                    box.style.display = isCust ? "none" : "";
                    box.querySelectorAll("input, select, textarea").forEach(function (inp) {
                        if (isCust) {
                            inp.removeAttribute("required");
                        } else if (inp.getAttribute("data-orig-required") === "1") {
                            inp.setAttribute("required", "required");
                        }
                    });
                });
            }
            if (accountTypeInput) {
                syncAccountTypeUi(accountTypeInput.value || "workspace_owner");
                accountTypeBtns.forEach(function (btn) {
                    btn.addEventListener("click", function () {
                        syncAccountTypeUi(btn.getAttribute("data-type") || "workspace_owner");
                    });
                });
            }

            function normalizeDigits(val) {
                var p = ["۰","۱","۲","۳","۴","۵","۶","۷","۸","۹","٠","١","٢","٣","٤","٥","٦","٧","٨","٩"];
                var out = String(val || "");
                for (var i = 0; i < p.length; i++) {
                    out = out.split(p[i]).join(String(i % 10));
                }
                return out;
            }

            // نمایش/مخفی‌سازی هم‌زمان یا مستقل رمز عبور و تکرار رمز عبور
            document.querySelectorAll(".js-reg-eye").forEach(function (btn) {
                btn.addEventListener("click", function () {
                    var targetId = btn.getAttribute("data-target");
                    var inp = targetId ? document.getElementById(targetId) : null;
                    if (!inp) return;
                    var showing = inp.type === "text";
                    inp.type = showing ? "password" : "text";
                    var openSvg = btn.querySelector(".eye-open");
                    var closedSvg = btn.querySelector(".eye-closed");
                    if (openSvg && closedSvg) {
                        openSvg.classList.toggle("hidden", !showing);
                        closedSvg.classList.toggle("hidden", showing);
                    }
                    btn.setAttribute("title", showing ? "نمایش" : "مخفی‌کردن");
                });
            });

            var p1 = document.getElementById("reg_password");
            var p2 = document.getElementById("reg_password_confirmation");
            var capsHint = document.getElementById("regCapsHint");
            var matchHint = document.getElementById("regPassMatchHint");
            var minLen = @json($passwordMin);

            function updatePassStatus() {
                if (!p1 || !matchHint) return;
                var v1 = p1.value || "";
                var v2 = p2 ? (p2.value || "") : "";
                if (!v1 && !v2) {
                    matchHint.textContent = "";
                    matchHint.className = "pass-hint-row";
                    return;
                }
                if (v1.length > 0 && v1.length < minLen) {
                    matchHint.textContent = "رمز عبور باید حداقل " + minLen + " نویسه باشد.";
                    matchHint.className = "pass-hint-row pass-hint-err";
                    return;
                }
                if (p2 && v2.length > 0 && v1 !== v2) {
                    matchHint.textContent = "رمز عبور و تکرار آن مطابقت ندارند.";
                    matchHint.className = "pass-hint-row pass-hint-err";
                    return;
                }
                if (!p2 && v1.length >= minLen) {
                    matchHint.textContent = "طول رمز عبور با سیاست امنیتی مطابقت دارد.";
                    matchHint.className = "pass-hint-row pass-hint-ok";
                    return;
                }
                if (p2 && v1.length >= minLen && v1 === v2) {
                    matchHint.textContent = "طول رمز مناسب و هر دو فیلد یکسان هستند.";
                    matchHint.className = "pass-hint-row pass-hint-ok";
                    return;
                }
                matchHint.textContent = "";
                matchHint.className = "pass-hint-row";
            }

            [p1, p2].forEach(function (el) {
                if (!el) return;
                el.addEventListener("input", updatePassStatus);
                el.addEventListener("keyup", function (e) {
                    if (!capsHint || typeof e.getModifierState !== "function") return;
                    capsHint.classList.toggle("is-on", e.getModifierState("CapsLock"));
                });
            });

            // ارسال کد تایید پیامکی موبایل
            var sendBtn = document.getElementById("sendRegCodeBtn");
            var mobileInp = document.getElementById("reg_mobile");
            var codeInp = document.getElementById("reg_verification_code");
            var feedbackEl = document.getElementById("regOtpFeedback");
            var sendUrl = @json($sendCodeUrl);
            var timerId = null;

            function startCooldown(seconds) {
                if (!sendBtn) return;
                if (timerId) window.clearInterval(timerId);
                var left = Number(seconds) || 60;
                sendBtn.disabled = true;
                sendBtn.textContent = "ارسال مجدد (" + left + ")";
                timerId = window.setInterval(function () {
                    left -= 1;
                    if (left <= 0) {
                        window.clearInterval(timerId);
                        timerId = null;
                        sendBtn.disabled = false;
                        sendBtn.textContent = "ارسال مجدد کد";
                    } else {
                        sendBtn.textContent = "ارسال مجدد (" + left + ")";
                    }
                }, 1000);
            }

            function showOtpFeedback(ok, text, devCode) {
                if (!feedbackEl) return;
                feedbackEl.className = "otp-feedback " + (ok ? "is-ok" : "is-err");
                feedbackEl.textContent = text;
                if (ok && devCode) {
                    var row = document.createElement("div");
                    row.className = "otp-dev-row";
                    var lbl = document.createElement("span");
                    lbl.textContent = "کد آزمایشی (حالت توسعه): " + devCode;
                    lbl.style.fontFamily = "ui-monospace, monospace";
                    var fillBtn = document.createElement("button");
                    fillBtn.type = "button";
                    fillBtn.className = "otp-fill-btn";
                    fillBtn.textContent = "درج خودکار کد";
                    fillBtn.addEventListener("click", function () {
                        if (codeInp) {
                            codeInp.value = String(devCode);
                            codeInp.focus();
                        }
                    });
                    row.appendChild(lbl);
                    row.appendChild(fillBtn);
                    feedbackEl.appendChild(row);
                }
            }

            if (sendBtn && mobileInp) {
                sendBtn.addEventListener("click", function () {
                    var cleanMobile = normalizeDigits(mobileInp.value).replace(/[^0-9+]/g, "");
                    if (!/^09\d{9}$/.test(cleanMobile)) {
                        showOtpFeedback(false, "لطفاً شماره موبایل معتبر ۱۱ رقمی با شروع 09 وارد کنید.");
                        mobileInp.focus();
                        return;
                    }
                    mobileInp.value = cleanMobile;

                    var meta = document.querySelector("meta[name=csrf-token]");
                    var csrf = meta ? meta.getAttribute("content") : "";
                    sendBtn.disabled = true;
                    sendBtn.textContent = "در حال ارسال...";

                    fetch(sendUrl, {
                        method: "POST",
                        headers: {
                            "Content-Type": "application/json",
                            "Accept": "application/json",
                            "X-CSRF-TOKEN": csrf || "",
                            "X-Requested-With": "XMLHttpRequest"
                        },
                        credentials: "same-origin",
                        body: JSON.stringify({ mobile: cleanMobile })
                    })
                        .then(function (res) {
                            return res.json().then(function (data) {
                                return { status: res.status, data: data };
                            });
                        })
                        .then(function (result) {
                            var d = result.data || {};
                            if (result.status >= 200 && result.status < 300 && d.ok) {
                                showOtpFeedback(true, d.message || "کد تایید ارسال شد.", d.dev_code || "");
                                startCooldown(d.cooldown || 60);
                                if (codeInp && !d.dev_code) codeInp.focus();
                            } else {
                                showOtpFeedback(false, d.message || "خطا در ارسال کد تایید.");
                                if (d.retry_after) {
                                    startCooldown(d.retry_after);
                                } else {
                                    sendBtn.disabled = false;
                                    sendBtn.textContent = "ارسال کد تایید";
                                }
                            }
                        })
                        .catch(function () {
                            showOtpFeedback(false, "ارتباط با سرور برای ارسال کد برقرار نشد؛ دوباره تلاش کنید.");
                            sendBtn.disabled = false;
                            sendBtn.textContent = "ارسال کد تایید";
                        });
                });
            }

            // تازه‌سازی کد امنیتی (CAPTCHA)
            var refreshUrl = @json($captchaRefreshUrl);
            var refreshing = false;
            document.querySelectorAll(".js-captcha-refresh").forEach(function (btn) {
                btn.addEventListener("click", function () {
                    if (refreshing) return;
                    refreshing = true;
                    btn.classList.add("is-loading");

                    fetch(refreshUrl, {
                        method: "GET",
                        headers: {
                            "Accept": "application/json",
                            "X-Requested-With": "XMLHttpRequest"
                        },
                        credentials: "same-origin"
                    })
                        .then(function (res) { return res.json(); })
                        .then(function (data) {
                            if (data && data.ok && typeof data.svg === "string") {
                                document.querySelectorAll(".js-captcha-slot").forEach(function (slot) {
                                    slot.innerHTML = data.svg;
                                });
                            }
                            var targetId = btn.getAttribute("data-input");
                            var targetInp = targetId ? document.getElementById(targetId) : null;
                            if (targetInp) {
                                targetInp.value = "";
                                targetInp.focus();
                            }
                        })
                        .catch(function () {})
                        .finally(function () {
                            refreshing = false;
                            btn.classList.remove("is-loading");
                        });
                });
            });
        })();
    </script>
</body>
</html>
