@extends('sazeh::layouts.dashboard')

@section('title', 'امنیت حساب')

@php
    $user = auth()->user();
    $panel = $sazehCtx->panel();
    $role = $sazehCtx->role();
    $ws = $sazehCtx->workspace();

    $isOwnerTier = ($panel === 'platform') && (($role?->key ?? '') === 'admin' || (bool) ($role?->grants_all ?? false));
    $isBuyerTier = ($panel === 'workspace') && ($sazehCtx->isWorkspaceOwner() || in_array($role?->key, ['owner', 'subscriber'], true));
    $accountTier = $isOwnerTier ? 'owner' : ($isBuyerTier ? 'buyer' : 'user');

    $tierLabel = match ($accountTier) {
        'owner' => 'مالک سایت',
        'buyer' => 'خریدار اشتراک',
        default => 'کاربر',
    };

    $tierSub = match ($accountTier) {
        'owner' => 'مدیریت امنیتی حساب مالک پلتفرم',
        'buyer' => $ws ? ('مالک فضای کاری ' . $ws->name) : 'مدیریت امنیتی حساب خریدار',
        default => ($role?->title ? ('نقش: ' . $role->title) : 'کاربر عضو') . ($ws ? ' · ' . $ws->name : ''),
    };

    $passwordMin = (int) config('sazeh.security.password_min', config('sazeh.password_min', 10));
    $sessionLifetime = (int) config('session.lifetime', 120);
    $maxAttempts = (int) config('sazeh.login.max_attempts', 5);
    $lockMinutes = (int) config('sazeh.login.lock_minutes', 15);

    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('platform_settings')) {
            $secRows = \Illuminate\Support\Facades\DB::table('platform_settings')
                ->where('scope', 'platform')
                ->whereNull('scope_id')
                ->where('group_name', 'security')
                ->whereIn('setting_key', [
                    'password_min',
                    'password_min_length',
                    'session_lifetime',
                    'max_login_attempts',
                    'lockout_minutes',
                ])
                ->pluck('setting_value', 'setting_key')
                ->all();

            $rawMin = $secRows['password_min'] ?? ($secRows['password_min_length'] ?? null);
            if (is_numeric($rawMin) && (int) $rawMin >= 4) {
                $passwordMin = max(4, min(64, (int) $rawMin));
            }
            if (isset($secRows['session_lifetime']) && is_numeric($secRows['session_lifetime']) && (int) $secRows['session_lifetime'] > 0) {
                $sessionLifetime = (int) $secRows['session_lifetime'];
            }
            if (isset($secRows['max_login_attempts']) && is_numeric($secRows['max_login_attempts']) && (int) $secRows['max_login_attempts'] > 0) {
                $maxAttempts = (int) $secRows['max_login_attempts'];
            }
            if (isset($secRows['lockout_minutes']) && is_numeric($secRows['lockout_minutes']) && (int) $secRows['lockout_minutes'] > 0) {
                $lockMinutes = (int) $secRows['lockout_minutes'];
            }
        }
    } catch (\Throwable) {
    }
    $passwordMin = max(4, min(64, $passwordMin));

    $userName = (string) ($user?->name ?? 'کاربر');
    $userInitial = mb_substr(trim($userName), 0, 1, 'UTF-8') ?: 'ک';
@endphp

@section('content')
<style>
.sec-shell{display:grid;gap:14px;font-family:var(--font-ui);font-size:var(--fs-body,14px);}
.sec-banner{
    background:linear-gradient(135deg, var(--pri2) 0%, #ffffff 74%);
    border:1px solid var(--pri-soft-border);
    border-radius:14px;
    padding:12px 16px;
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:12px;
    flex-wrap:wrap;
    box-shadow:var(--shadow-sm);
}
.sec-banner-main{display:flex;align-items:center;gap:12px;min-width:0;}
.sec-banner-ic{
    width:42px;height:42px;border-radius:12px;
    background:linear-gradient(135deg, var(--pri) 0%, var(--pri-hover) 100%);
    color:var(--pri-on);display:grid;place-items:center;flex:none;
    box-shadow:0 6px 16px -6px var(--pri-shadow);
}
.sec-banner-ic svg{width:20px;height:20px}
.sec-banner-title{display:flex;align-items:center;gap:8px;flex-wrap:wrap;}
.sec-banner-title h1{margin:0;font-size:var(--fs-h1,19px);font-weight:800;color:var(--ink);line-height:1.45;}
.sec-tier-badge{
    display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:999px;
    font-size:var(--fs-sm,12.5px);font-weight:800;background:var(--pri);color:var(--pri-on);
}
.sec-banner-sub{margin:3px 0 0;font-size:var(--fs-sm,12.5px);color:var(--muted);}
.sec-banner-stats{display:flex;align-items:center;gap:8px;flex-wrap:wrap;}
.sec-stat-pill{
    display:inline-flex;align-items:center;gap:6px;padding:6px 11px;border-radius:10px;
    background:#ffffff;border:1px solid var(--pri-soft-border);font-size:var(--fs-sm,12.5px);font-weight:700;color:var(--ink);
}
.sec-stat-pill svg{width:14px;height:14px;color:var(--pri);flex:none;}
.sec-grid{display:grid;grid-template-columns:minmax(0, 1.35fr) minmax(0, 1fr);gap:14px;align-items:start;}
.sec-card{
    background:var(--card);border:1px solid var(--line);border-radius:14px;padding:18px;
    box-shadow:var(--shadow-sm);position:relative;overflow:hidden;
}
.sec-card::before{
    content:'';position:absolute;top:0;right:0;left:0;height:3px;
    background:linear-gradient(90deg, var(--pri), var(--pri-hover));opacity:.92;
}
.sec-card-hd{
    display:flex;align-items:center;justify-content:space-between;gap:10px;
    margin-bottom:12px;padding-bottom:11px;border-bottom:1px solid var(--line);
}
.sec-card-hd-l{display:flex;align-items:center;gap:10px;}
.sec-card-ic{
    width:36px;height:36px;border-radius:10px;background:var(--pri2);color:var(--pri);
    border:1px solid var(--pri-soft-border);display:grid;place-items:center;flex:none;
}
.sec-card-ic svg{width:17px;height:17px}
.sec-card-hd h3{margin:0;font-size:var(--fs-h2,16px);font-weight:800;color:var(--ink);}
.sec-card-hd p{margin:3px 0 0;font-size:var(--fs-sm,12.5px);color:var(--muted);}
.sec-policy-chip{
    display:inline-flex;align-items:center;gap:5px;padding:4px 10px;border-radius:999px;
    background:var(--pri2);color:var(--pri);border:1px solid var(--pri-soft-border);
    font-size:var(--fs-sm,12.5px);font-weight:800;white-space:nowrap;
}
.sec-notice{
    display:flex;align-items:center;gap:8px;padding:9px 12px;border-radius:10px;
    background:var(--pri2);border:1px solid var(--pri-soft-border);color:var(--pri-dark);
    font-size:var(--fs-sm,12.5px);font-weight:600;margin-bottom:12px;
}
.sec-notice svg{width:16px;height:16px;color:var(--pri);flex:none;}
.sec-field{margin-bottom:11px;}
.sec-pass-pair{
    display:grid;
    grid-template-columns:repeat(2, minmax(0, 1fr));
    gap:12px;
    margin-bottom:10px;
}
.sec-pass-pair .sec-field{margin-bottom:0;}
.sec-field-head{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:5px;}
.sec-field-head label{font-size:var(--fs-label,13px);font-weight:700;color:var(--ink);}
.sec-gen-btn{
    border:1px solid var(--pri-soft-border);background:var(--pri2);color:var(--pri);
    border-radius:9px;padding:5px 11px;font-family:var(--font-ui);font-size:var(--fs-sm,12.5px);font-weight:800;cursor:pointer;
    display:inline-flex;align-items:center;gap:5px;transition:all .15s ease;white-space:nowrap;
}
.sec-gen-btn:hover{background:var(--pri);color:var(--pri-on);border-color:var(--pri);}
.sec-gen-btn svg{width:14px;height:14px}
.sec-pass-wrap{position:relative;display:flex;align-items:center;}
.sec-pass-inp{
    width:100%;border:1px solid var(--line) !important;border-radius:10px !important;
    padding:9px 40px 9px 12px !important;background:#f8fafc !important;color:var(--ink);
    font-size:var(--fs-input,14px);text-align:left;
    font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;
    transition:border-color .15s ease, box-shadow .15s ease, background .15s ease;
}
.sec-pass-inp::placeholder{font-family:var(--font-ui);font-size:var(--fs-sm,12.5px);color:#94a3b8;letter-spacing:0;}
.sec-pass-inp:focus{
    background:#ffffff !important;border-color:var(--pri) !important;outline:none !important;
    box-shadow:0 0 0 3px var(--pri-ring) !important;
}
.sec-pass-inp.is-invalid{border-color:#dc2626 !important;box-shadow:0 0 0 3px rgba(220,38,38,.12) !important;}
.sec-eye-btn{
    position:absolute;right:6px;top:50%;transform:translateY(-50%);
    width:30px;height:30px;border-radius:8px;border:0;background:transparent;
    color:var(--muted);display:grid;place-items:center;cursor:pointer;transition:background .15s ease, color .15s ease;
}
.sec-eye-btn:hover{background:var(--pri2);color:var(--pri);}
.sec-eye-btn svg{width:16px;height:16px}
.sec-eye-btn .eye-off{display:none}
.sec-eye-btn[data-visible="1"] .eye-on{display:none}
.sec-eye-btn[data-visible="1"] .eye-off{display:block}
.sec-strength-box{margin:8px 0 12px;padding:11px 13px;border-radius:11px;background:#f8fafc;border:1px solid var(--line);}
.sec-strength-top{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:7px;font-size:var(--fs-sm,12.5px);}
.sec-strength-lbl{font-weight:700;color:var(--muted);}
.sec-strength-badge{
    font-weight:800;font-size:var(--fs-sm,12.5px);padding:2px 10px;border-radius:999px;
    background:#e2e8f0;color:#475569;transition:all .2s ease;
}
.sec-bars{display:grid;grid-template-columns:repeat(4, 1fr);gap:6px;margin-bottom:8px;}
.sec-bar{height:5px;border-radius:999px;background:#e2e8f0;transition:background .22s ease;}
.sec-rules{display:grid;grid-template-columns:repeat(2, minmax(0, 1fr));gap:5px 10px;}
.sec-rule{display:flex;align-items:center;gap:6px;font-size:var(--fs-sm,12.5px);font-weight:600;color:var(--muted);transition:color .18s ease;}
.sec-rule-dot{
    width:15px;height:15px;border-radius:999px;background:#e2e8f0;color:#64748b;
    display:grid;place-items:center;flex:none;font-size:10px;font-weight:800;transition:all .18s ease;
}
.sec-rule.ok{color:#059669;}
.sec-rule.ok .sec-rule-dot{background:#d1fae5;color:#059669;}
.sec-caps-warn{
    display:none;margin-top:7px;padding:5px 10px;border-radius:8px;
    background:#fffbeb;border:1px solid #fde68a;color:#b45309;font-size:var(--fs-sm,12.5px);font-weight:700;
}
.sec-caps-warn.show{display:flex;align-items:center;gap:6px}
.sec-match-hint{margin-top:5px;font-size:var(--fs-sm,12.5px);font-weight:700;min-height:18px;}
.sec-match-hint.ok{color:#059669}
.sec-match-hint.err{color:#dc2626}
.sec-client-alert{
    display:none;padding:9px 12px;border-radius:10px;background:var(--nos);color:var(--no);
    border:1px solid #fecaca;font-size:var(--fs-sm,12.5px);font-weight:700;margin-bottom:10px;
}
.sec-client-alert.show{display:block}
.sec-field-err{margin-top:4px;font-size:var(--fs-sm,12.5px);font-weight:700;color:#dc2626;}
.sec-form-actions{margin-top:12px;display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;}
.sec-submit-btn{
    border:0;border-radius:10px;padding:9px 20px;
    background:linear-gradient(135deg, var(--pri) 0%, var(--pri-hover) 100%);color:var(--pri-on);
    font-family:var(--font-ui);font-size:var(--fs-btn,13.5px);font-weight:800;cursor:pointer;display:inline-flex;align-items:center;gap:7px;
    box-shadow:0 8px 20px -5px var(--pri-shadow);transition:transform .15s ease, filter .15s ease;
}
.sec-submit-btn:hover{filter:brightness(.96);transform:translateY(-1px);}
.sec-submit-btn:active{transform:translateY(0)}
.sec-submit-btn svg{width:16px;height:16px}
.sec-user-box{
    display:flex;align-items:center;gap:11px;padding:10px 12px;border-radius:11px;
    background:var(--pri2);border:1px solid var(--pri-soft-border);margin-bottom:10px;
}
.sec-user-avatar{
    width:40px;height:40px;border-radius:11px;background:var(--pri);color:var(--pri-on);
    font-weight:800;font-size:16px;display:grid;place-items:center;flex:none;
}
.sec-user-name{font-size:var(--fs-h3,14.5px);font-weight:800;color:var(--ink);}
.sec-user-role{font-size:var(--fs-sm,12.5px);color:var(--pri-dark);font-weight:700;margin-top:2px;}
.sec-info-list{display:grid;gap:6px;}
.sec-info-row{
    display:flex;align-items:center;justify-content:space-between;gap:10px;padding:8px 11px;
    border-radius:10px;background:#f8fafc;border:1px solid var(--line);transition:border-color .15s ease;
}
.sec-info-row:hover{border-color:var(--pri-soft-border);}
.sec-info-k{display:inline-flex;align-items:center;gap:6px;font-size:var(--fs-sm,12.5px);font-weight:700;color:var(--muted);}
.sec-info-k svg{width:15px;height:15px;color:var(--pri);flex:none;}
.sec-info-v{font-size:var(--fs-submenu,13px);font-weight:700;color:var(--ink);display:inline-flex;align-items:center;gap:6px;}
.sec-mono{font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;direction:ltr;unicode-bidi:isolate;}
.sec-tips{margin-top:10px;padding:10px 12px;border-radius:10px;background:#f8fafc;border:1px dashed var(--pri-soft-border);}
.sec-tips-title{font-size:var(--fs-label,13px);font-weight:800;color:var(--ink);margin-bottom:4px;display:flex;align-items:center;gap:6px;}
.sec-tips-title svg{width:15px;height:15px;color:var(--pri)}
.sec-tips ul{margin:0;padding-right:16px;font-size:var(--fs-sm,12.5px);color:var(--muted);line-height:1.8;}
@media (max-width:960px){.sec-grid{grid-template-columns:1fr}}
@media (max-width:640px){.sec-pass-pair,.sec-rules{grid-template-columns:1fr}.sec-card{padding:15px}}
</style>

<div class="sec-shell" data-tier="{{ $accountTier }}">
    <div class="sec-banner">
        <div class="sec-banner-main">
            <div class="sec-banner-ic" aria-hidden="true">
                @sazehIcon('shield')
            </div>
            <div>
                <div class="sec-banner-title">
                    <h1>امنیت حساب</h1>
                    <span class="sec-tier-badge">{{ $tierLabel }}</span>
                </div>
                <p class="sec-banner-sub">{{ $tierSub }}</p>
            </div>
        </div>
        <div class="sec-banner-stats">
            <span class="sec-stat-pill">
                @sazehIcon('key')
                <span>حداقل رمز: {{ $passwordMin }} نویسه</span>
            </span>
            <span class="sec-stat-pill">
                @sazehIcon('lock')
                <span>اعتبار نشست: {{ $sessionLifetime }} دقیقه</span>
            </span>
        </div>
    </div>

    <div class="sec-grid">
        <section class="sec-card" aria-label="تغییر رمز عبور">
            <div class="sec-card-hd">
                <div class="sec-card-hd-l">
                    <span class="sec-card-ic" aria-hidden="true">@sazehIcon('key')</span>
                    <div>
                        <h3>تغییر رمز عبور</h3>
                        <p>رمز جدید مطابق سیاست امنیتی فعال تنظیم می‌شود.</p>
                    </div>
                </div>
                <button type="button" class="sec-gen-btn" id="secGenPassBtn">
                    @sazehIcon('key')
                    <span>پیشنهاد رمز قوی</span>
                </button>
            </div>

            <div class="sec-notice">
                @sazehIcon('shield')
                <span>پس از تغییر رمز عبور، نشست‌های فعال در سایر دستگاه‌ها به‌صورت خودکار باطل می‌شوند.</span>
            </div>

            <div id="secClientAlert" class="sec-client-alert" role="alert"></div>

            <form method="post" action="{{ route('sazeh.account.password') }}" id="sazehSecPassForm" novalidate>
                @csrf

                <div class="sec-field">
                    <div class="sec-field-head">
                        <label for="sec_current_password">رمز عبور فعلی</label>
                    </div>
                    <div class="sec-pass-wrap">
                        <input
                            id="sec_current_password"
                            type="password"
                            name="current_password"
                            class="sec-pass-inp @error('current_password') is-invalid @enderror"
                            dir="ltr"
                            autocomplete="current-password"
                            placeholder="••••••••"
                            required
                        >
                        <button type="button" class="sec-eye-btn js-sec-eye" data-target="sec_current_password" data-visible="0" aria-label="نمایش یا مخفی‌کردن رمز فعلی" title="نمایش رمز عبور">
                            <svg class="eye-on" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg class="eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" y1="2" x2="22" y2="22"/></svg>
                        </button>
                    </div>
                    @error('current_password')
                        <div class="sec-field-err">{{ $message }}</div>
                    @enderror
                </div>

                <div class="sec-pass-pair">
                    <div class="sec-field">
                        <div class="sec-field-head">
                            <label for="sec_new_password">رمز عبور جدید (حداقل {{ $passwordMin }} نویسه)</label>
                        </div>
                        <div class="sec-pass-wrap">
                            <input
                                id="sec_new_password"
                                type="password"
                                name="password"
                                class="sec-pass-inp @error('password') is-invalid @enderror"
                                dir="ltr"
                                minlength="{{ $passwordMin }}"
                                autocomplete="new-password"
                                placeholder="••••••••"
                                required
                            >
                            <button type="button" class="sec-eye-btn js-sec-eye" data-target="sec_new_password" data-visible="0" aria-label="نمایش یا مخفی‌کردن رمز جدید" title="نمایش رمز عبور">
                                <svg class="eye-on" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                <svg class="eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" y1="2" x2="22" y2="22"/></svg>
                            </button>
                        </div>
                        @error('password')
                            <div class="sec-field-err">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="sec-field">
                        <div class="sec-field-head">
                            <label for="sec_confirm_password">تکرار رمز عبور جدید</label>
                        </div>
                        <div class="sec-pass-wrap">
                            <input
                                id="sec_confirm_password"
                                type="password"
                                name="password_confirmation"
                                class="sec-pass-inp @error('password_confirmation') is-invalid @enderror"
                                dir="ltr"
                                minlength="{{ $passwordMin }}"
                                autocomplete="new-password"
                                placeholder="••••••••"
                                required
                            >
                            <button type="button" class="sec-eye-btn js-sec-eye" data-target="sec_confirm_password" data-visible="0" aria-label="نمایش یا مخفی‌کردن تکرار رمز" title="نمایش رمز عبور">
                                <svg class="eye-on" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                <svg class="eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" y1="2" x2="22" y2="22"/></svg>
                            </button>
                        </div>
                        <div id="secMatchHint" class="sec-match-hint"></div>
                    </div>
                </div>

                <div class="sec-strength-box" id="secStrengthBox">
                    <div class="sec-strength-top">
                        <span class="sec-strength-lbl">ارزیابی قدرت رمز عبور</span>
                        <span class="sec-strength-badge" id="secStrengthBadge">در انتظار ورود رمز</span>
                    </div>
                    <div class="sec-bars" id="secStrengthBars">
                        <span class="sec-bar"></span>
                        <span class="sec-bar"></span>
                        <span class="sec-bar"></span>
                        <span class="sec-bar"></span>
                    </div>
                    <div class="sec-rules">
                        <div class="sec-rule" id="secRuleLen">
                            <span class="sec-rule-dot">•</span>
                            <span>حداقل {{ $passwordMin }} نویسه</span>
                        </div>
                        <div class="sec-rule" id="secRuleCase">
                            <span class="sec-rule-dot">•</span>
                            <span>حروف کوچک و بزرگ (A-Z, a-z)</span>
                        </div>
                        <div class="sec-rule" id="secRuleNum">
                            <span class="sec-rule-dot">•</span>
                            <span>شامل عدد (0-9)</span>
                        </div>
                        <div class="sec-rule" id="secRuleSym">
                            <span class="sec-rule-dot">•</span>
                            <span>کاراکتر ویژه (!@#$...)</span>
                        </div>
                    </div>
                    <div class="sec-caps-warn" id="secCapsWarn">
                        <span>کلید Caps Lock روشن است؛ به حروف بزرگ و کوچک دقت کنید.</span>
                    </div>
                </div>

                <div class="sec-form-actions">
                    <button type="submit" class="sec-submit-btn" id="secSubmitBtn">
                        @sazehIcon('shield')
                        <span>ذخیره و به‌روزرسانی رمز</span>
                    </button>
                    <span class="small muted">ورود از کیبورد انگلیسی توصیه می‌شود</span>
                </div>
            </form>
        </section>

        <aside class="sec-card" aria-label="اطلاعات ورود و نشست">
            <div class="sec-card-hd">
                <div class="sec-card-hd-l">
                    <span class="sec-card-ic" aria-hidden="true">@sazehIcon('users')</span>
                    <div>
                        <h3>اطلاعات ورود</h3>
                        <p>جزئیات احراز هویت و آخرین فعالیت حساب</p>
                    </div>
                </div>
                <span class="sec-policy-chip">{{ $tierLabel }}</span>
            </div>

            <div class="sec-user-box">
                <span class="sec-user-avatar">{{ $userInitial }}</span>
                <div>
                    <div class="sec-user-name">{{ $userName }}</div>
                    <div class="sec-user-role">{{ $role?->title ?? $tierLabel }} @if($ws) · {{ $ws->name }} @endif</div>
                </div>
            </div>

            <div class="sec-info-list">
                <div class="sec-info-row">
                    <span class="sec-info-k">@sazehIcon('chat') موبایل</span>
                    <span class="sec-info-v">
                        <span class="sec-mono">{{ $user?->mobile ?: '—' }}</span>
                        @if(!empty($user?->mobile_verified_at))
                            <span class="b b-ok">تایید‌شده</span>
                        @endif
                    </span>
                </div>

                <div class="sec-info-row">
                    <span class="sec-info-k">@sazehIcon('globe') ایمیل</span>
                    <span class="sec-info-v sec-mono">{{ $user?->email ?: '—' }}</span>
                </div>

                <div class="sec-info-row">
                    <span class="sec-info-k">@sazehIcon('shield') سطح دسترسی</span>
                    <span class="sec-info-v">
                        <span class="b b-pri">{{ $tierLabel }}</span>
                    </span>
                </div>

                <div class="sec-info-row">
                    <span class="sec-info-k">@sazehIcon('chart') آخرین ورود</span>
                    <span class="sec-info-v sec-mono">{{ $user?->last_login_at ?: '—' }}</span>
                </div>

                <div class="sec-info-row">
                    <span class="sec-info-k">@sazehIcon('flag') IP آخرین ورود</span>
                    <span class="sec-info-v sec-mono">{{ $user?->last_login_ip ?: '—' }}</span>
                </div>

                <div class="sec-info-row">
                    <span class="sec-info-k">@sazehIcon('lock') آخرین تغییر رمز</span>
                    <span class="sec-info-v sec-mono">{{ $user?->password_changed_at ?: 'ثبت نشده' }}</span>
                </div>
            </div>

            <div class="sec-tips">
                <div class="sec-tips-title">
                    @sazehIcon('shield')
                    <span>سیاست امنیتی فعال پلتفرم</span>
                </div>
                <ul>
                    <li>حداقل طول مجاز رمز عبور: <b>{{ $passwordMin }} نویسه</b> (مطابق تنظیمات پلتفرم)</li>
                    <li>سقف تلاش ناموفق ورود: <b>{{ $maxAttempts }} بار</b> (قفل موقت {{ $lockMinutes }} دقیقه)</li>
                </ul>
            </div>
        </aside>
    </div>
</div>

<script>
(function () {
    var root = document.querySelector('.sec-shell');
    if (!root || root.getAttribute('data-sec-init') === '1') return;
    root.setAttribute('data-sec-init', '1');

    var minLen = {{ (int) $passwordMin }};
    var form = document.getElementById('sazehSecPassForm');
    var curEl = document.getElementById('sec_current_password');
    var newEl = document.getElementById('sec_new_password');
    var confEl = document.getElementById('sec_confirm_password');
    var alertEl = document.getElementById('secClientAlert');
    var genBtn = document.getElementById('secGenPassBtn');
    var badgeEl = document.getElementById('secStrengthBadge');
    var barsWrap = document.getElementById('secStrengthBars');
    var bars = barsWrap ? barsWrap.querySelectorAll('.sec-bar') : [];
    var ruleLen = document.getElementById('secRuleLen');
    var ruleCase = document.getElementById('secRuleCase');
    var ruleNum = document.getElementById('secRuleNum');
    var ruleSym = document.getElementById('secRuleSym');
    var capsWarn = document.getElementById('secCapsWarn');
    var matchHint = document.getElementById('secMatchHint');

    function setEyeState(btn, visible) {
        var targetId = btn.getAttribute('data-target');
        var inp = targetId ? document.getElementById(targetId) : null;
        if (!inp) return;
        inp.type = visible ? 'text' : 'password';
        btn.setAttribute('data-visible', visible ? '1' : '0');
        btn.setAttribute('title', visible ? 'مخفی‌کردن رمز عبور' : 'نمایش رمز عبور');
    }

    root.querySelectorAll('.js-sec-eye').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var isVisible = btn.getAttribute('data-visible') === '1';
            setEyeState(btn, !isVisible);
        });
    });

    function toggleRule(el, ok) {
        if (!el) return;
        el.classList.toggle('ok', ok);
        var dot = el.querySelector('.sec-rule-dot');
        if (dot) dot.textContent = ok ? '✓' : '•';
    }

    function evaluateStrength() {
        var val = newEl ? (newEl.value || '') : '';
        var hasLen = val.length >= minLen;
        var hasLower = /[a-z]/.test(val);
        var hasUpper = /[A-Z]/.test(val);
        var hasCase = hasLower && hasUpper;
        var hasNum = /[0-9]/.test(val);
        var hasSym = /[^A-Za-z0-9\s]/.test(val);

        toggleRule(ruleLen, hasLen);
        toggleRule(ruleCase, hasCase);
        toggleRule(ruleNum, hasNum);
        toggleRule(ruleSym, hasSym);

        if (!val) {
            bars.forEach(function (b) { b.style.background = '#e2e8f0'; });
            if (badgeEl) {
                badgeEl.textContent = 'در انتظار ورود رمز';
                badgeEl.style.background = '#e2e8f0';
                badgeEl.style.color = '#475569';
            }
            updateMatchHint();
            return 0;
        }

        var score = 0;
        if (hasLen) score += 1;
        if (hasLower || hasUpper) score += 1;
        if (hasCase) score += 1;
        if (hasNum) score += 1;
        if (hasSym) score += 1;
        if (val.length >= minLen + 4) score += 1;

        var level = 1;
        var label = 'خیلی ضعیف';
        var color = '#dc2626';
        var softBg = '#fef2f2';

        if (!hasLen && score <= 2) {
            level = 1;
            label = 'ضعیف (کوتاه‌تر از ' + minLen + ' نویسه)';
            color = '#dc2626';
            softBg = '#fef2f2';
        } else if (!hasLen || score <= 2) {
            level = 2;
            label = hasLen ? 'متوسط رو به ضعیف' : ('کوتاه (نیازمند ' + minLen + ' نویسه)');
            color = '#d97706';
            softBg = '#fffbeb';
        } else if (score <= 4) {
            level = 3;
            label = 'مناسب و ایمن';
            color = 'var(--pri)';
            softBg = 'var(--pri2)';
        } else {
            level = 4;
            label = 'قوی و بسیار ایمن';
            color = '#059669';
            softBg = '#ecfdf5';
        }

        bars.forEach(function (b, idx) {
            b.style.background = idx < level ? color : '#e2e8f0';
        });
        if (badgeEl) {
            badgeEl.textContent = label;
            badgeEl.style.background = softBg;
            badgeEl.style.color = color;
        }
        updateMatchHint();
        return level;
    }

    function updateMatchHint() {
        if (!matchHint || !newEl || !confEl) return;
        var v1 = newEl.value || '';
        var v2 = confEl.value || '';
        if (!v2) {
            matchHint.textContent = '';
            matchHint.className = 'sec-match-hint';
            return;
        }
        if (v1 === v2) {
            matchHint.textContent = '✓ تکرار رمز با رمز جدید مطابقت دارد.';
            matchHint.className = 'sec-match-hint ok';
        } else {
            matchHint.textContent = '✕ تکرار رمز عبور با رمز جدید یکسان نیست.';
            matchHint.className = 'sec-match-hint err';
        }
    }

    function checkCaps(e) {
        if (!capsWarn || typeof e.getModifierState !== 'function') return;
        capsWarn.classList.toggle('show', Boolean(e.getModifierState('CapsLock')));
    }

    if (newEl) {
        newEl.addEventListener('input', function () {
            if (alertEl) alertEl.classList.remove('show');
            newEl.classList.remove('is-invalid');
            evaluateStrength();
        });
        newEl.addEventListener('keyup', checkCaps);
    }

    if (confEl) {
        confEl.addEventListener('input', function () {
            if (alertEl) alertEl.classList.remove('show');
            confEl.classList.remove('is-invalid');
            updateMatchHint();
        });
        confEl.addEventListener('keyup', checkCaps);
    }

    if (curEl) {
        curEl.addEventListener('input', function () {
            if (alertEl) alertEl.classList.remove('show');
            curEl.classList.remove('is-invalid');
        });
    }

    if (genBtn && newEl && confEl) {
        genBtn.addEventListener('click', function () {
            var targetLen = Math.max(minLen, 12);
            var upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
            var lower = 'abcdefghijkmnopqrstuvwxyz';
            var nums = '23456789';
            var syms = '!@#$%&*?';
            var all = upper + lower + nums + syms;
            var chars = [
                upper.charAt(Math.floor(Math.random() * upper.length)),
                lower.charAt(Math.floor(Math.random() * lower.length)),
                nums.charAt(Math.floor(Math.random() * nums.length)),
                syms.charAt(Math.floor(Math.random() * syms.length))
            ];
            while (chars.length < targetLen) {
                chars.push(all.charAt(Math.floor(Math.random() * all.length)));
            }
            for (var i = chars.length - 1; i > 0; i--) {
                var j = Math.floor(Math.random() * (i + 1));
                var tmp = chars[i];
                chars[i] = chars[j];
                chars[j] = tmp;
            }
            var generated = chars.join('');
            newEl.value = generated;
            confEl.value = generated;
            var eyeNew = root.querySelector('.js-sec-eye[data-target="sec_new_password"]');
            var eyeConf = root.querySelector('.js-sec-eye[data-target="sec_confirm_password"]');
            if (eyeNew) setEyeState(eyeNew, true);
            if (eyeConf) setEyeState(eyeConf, true);
            evaluateStrength();
            newEl.focus();
        });
    }

    if (form) {
        form.addEventListener('submit', function (e) {
            var errs = [];
            var cur = curEl ? curEl.value : '';
            var np = newEl ? newEl.value : '';
            var cp = confEl ? confEl.value : '';

            if (!cur) {
                errs.push('لطفاً رمز عبور فعلی را وارد کنید.');
                if (curEl) curEl.classList.add('is-invalid');
            }
            if (!np || np.length < minLen) {
                errs.push('رمز عبور جدید باید حداقل ' + minLen + ' نویسه باشد.');
                if (newEl) newEl.classList.add('is-invalid');
            }
            if (np !== cp) {
                errs.push('رمز عبور جدید و تکرار آن مطابقت ندارند.');
                if (confEl) confEl.classList.add('is-invalid');
            }

            if (errs.length > 0) {
                e.preventDefault();
                if (alertEl) {
                    alertEl.textContent = errs.join(' ');
                    alertEl.classList.add('show');
                }
            }
        });
    }

    evaluateStrength();
})();
</script>
@endsection
