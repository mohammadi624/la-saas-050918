@php
    $panel = $sazehCtx->panel();
    $pcfg = config('sazeh.panels.'.$panel, []);
    $ws = $sazehCtx->workspace();
    $role = $sazehCtx->role();
    $isOwnerTier = ($panel === 'platform') && (($role?->key ?? '') === 'admin' || (bool) ($role?->grants_all ?? false));
    $isBuyerTier = ($panel === 'workspace') && ($sazehCtx->isWorkspaceOwner() || in_array($role?->key, ['owner', 'subscriber'], true));
    $roleThemeKey = $isOwnerTier ? 'owner' : ($isBuyerTier ? 'buyer' : 'user');

    // دریافت رنگ اختصاصی مالک، خریدار و کاربر از تنظیمات پلتفرم
    $resolveHex = static function ($v, string $fallback): string {
        $v = trim((string) $v);
        if (preg_match('/^#?([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $v, $m)) {
            $hex = $m[1];
            if (strlen($hex) === 3) {
                $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
            }
            return '#' . strtolower($hex);
        }
        return $fallback;
    };
    $defaultPriHex = match ($roleThemeKey) {
        'buyer' => '#0f766e',
        'user' => '#6d28d9',
        default => '#3157c8',
    };
    $defaultSideHex = match ($roleThemeKey) {
        'buyer' => '#0c2b2a',
        'user' => '#1e1b4b',
        default => '#141d3b',
    };
    $roleCfgKey = $roleThemeKey === 'user' ? 'user' : $panel;
    $roleCfg = config('sazeh.panels.'.$roleCfgKey, $pcfg);
    $panelColor = $resolveHex($roleCfg['color'] ?? ($pcfg['color'] ?? null), $defaultPriHex);
    $panelSidebar = $resolveHex($roleCfg['sidebar'] ?? ($pcfg['sidebar'] ?? null), $defaultSideHex);
    try {
        static $sazehGeneralColorRows = null;
        $sazehIsUnitTest = app()->runningUnitTests();
        if ($sazehIsUnitTest) {
            $sazehGeneralColorRows = null;
        }
        if ($sazehGeneralColorRows === null && !$sazehIsUnitTest) {
            try {
                $cachedThemeRows = \Illuminate\Support\Facades\Cache::get('sazeh:ui_theme_rows:v1');
                if (is_array($cachedThemeRows)) {
                    $sazehGeneralColorRows = $cachedThemeRows;
                }
            } catch (\Throwable) {
            }
        }
        if ($sazehGeneralColorRows === null && \Illuminate\Support\Facades\Schema::hasTable('platform_settings')) {
            $sazehGeneralColorRows = \Illuminate\Support\Facades\DB::table('platform_settings')
                ->where('scope', 'platform')
                ->whereNull('scope_id')
                ->where('group_name', 'general')
                ->whereIn('setting_key', [
                    'ui_font_family',
                    'fs_h1', 'fs_h2', 'fs_h3', 'fs_menu', 'fs_submenu',
                    'fs_input', 'fs_body', 'fs_label', 'fs_btn', 'fs_sm',
                    'primary_color',
                    'owner_primary_color',
                    'owner_sidebar_color',
                    'buyer_primary_color',
                    'buyer_sidebar_color',
                    'user_primary_color',
                    'user_sidebar_color',
                ])
                ->pluck('setting_value', 'setting_key')
                ->all();
            if (!$sazehIsUnitTest) {
                try {
                    \Illuminate\Support\Facades\Cache::put('sazeh:ui_theme_rows:v1', $sazehGeneralColorRows, 300);
                } catch (\Throwable) {
                }
            }
        }
        if (is_array($sazehGeneralColorRows)) {
            if ($roleThemeKey === 'buyer') {
                if (!empty($sazehGeneralColorRows['buyer_primary_color'])) {
                    $panelColor = $resolveHex($sazehGeneralColorRows['buyer_primary_color'], $panelColor);
                }
                if (!empty($sazehGeneralColorRows['buyer_sidebar_color'])) {
                    $panelSidebar = $resolveHex($sazehGeneralColorRows['buyer_sidebar_color'], $panelSidebar);
                }
            } elseif ($roleThemeKey === 'user') {
                if (!empty($sazehGeneralColorRows['user_primary_color'])) {
                    $panelColor = $resolveHex($sazehGeneralColorRows['user_primary_color'], $panelColor);
                }
                if (!empty($sazehGeneralColorRows['user_sidebar_color'])) {
                    $panelSidebar = $resolveHex($sazehGeneralColorRows['user_sidebar_color'], $panelSidebar);
                }
            } else {
                $ownerPriRaw = $sazehGeneralColorRows['owner_primary_color'] ?? ($sazehGeneralColorRows['primary_color'] ?? null);
                if (!empty($ownerPriRaw)) {
                    $panelColor = $resolveHex($ownerPriRaw, $panelColor);
                }
                if (!empty($sazehGeneralColorRows['owner_sidebar_color'])) {
                    $panelSidebar = $resolveHex($sazehGeneralColorRows['owner_sidebar_color'], $panelSidebar);
                }
            }
        }
    } catch (\Throwable) {
    }
    $sazehUiFont = strtolower(trim((string) ($sazehGeneralColorRows['ui_font_family'] ?? config('sazeh.ui_font', 'vazirmatn')), " \t\n\r\0\x0B\"\x27"));
    if (!in_array($sazehUiFont, ['vazirmatn', 'sahel', 'shabnam'], true)) {
        $sazehUiFont = 'vazirmatn';
    }
    $sazehFsDefaults = [
        'h1' => 19.0, 'h2' => 16.0, 'h3' => 14.5,
        'menu' => 13.5, 'submenu' => 13.0, 'input' => 14.0,
        'body' => 14.0, 'label' => 13.0, 'btn' => 13.5, 'sm' => 12.5,
    ];
    $sazehCfgSizes = (array) config('sazeh.ui_font_sizes', []);
    $sazehUiFontSizes = [];
    foreach ($sazehFsDefaults as $fk => $fDef) {
        $rawFs = $sazehGeneralColorRows['fs_' . $fk] ?? ($sazehCfgSizes[$fk] ?? $fDef);
        $sazehUiFontSizes[$fk] = round(max(10.5, min(28.0, is_numeric($rawFs) ? (float) $rawFs : $fDef)), 1);
    }
    $sazehUserId = (int) (auth()->id() ?? 0);
    $userName = (string) (auth()->user()->name ?? 'کاربر');
    $userInitial = mb_substr(trim($userName), 0, 1, 'UTF-8') ?: 'ک';

    // استخراج لینک‌های سریع منوی بالای داشبورد از منوی مجاز کاربر
    $topQuickLinks = [];
    $collectQuickLinks = function ($items) use (&$collectQuickLinks, &$topQuickLinks) {
        if (!is_iterable($items)) {
            return;
        }
        foreach ($items as $it) {
            if (count($topQuickLinks) >= 5) {
                break;
            }
            $type = $it['type'] ?? '';
            if ($type === 'group') {
                $collectQuickLinks($it['children'] ?? []);
                continue;
            }
            if ($type === 'external') {
                continue;
            }
            if ($type === 'html') {
                $hr = 'sazeh.'.($it['panel'] ?? 'workspace').'.html';
                if (\Illuminate\Support\Facades\Route::has($hr)) {
                    $topQuickLinks[] = [
                        'title' => $it['title'] ?? '',
                        'icon' => $it['icon'] ?? 'file',
                        'url' => route($hr, $it['id']),
                        'active' => request()->routeIs($hr) && (int) request()->route('item') === (int) ($it['id'] ?? 0),
                    ];
                }
            } elseif (!empty($it['route']) && \Illuminate\Support\Facades\Route::has($it['route'])) {
                $r = $it['route'];
                $topQuickLinks[] = [
                    'title' => $it['title'] ?? '',
                    'icon' => $it['icon'] ?? 'grid',
                    'url' => route($r),
                    'active' => request()->routeIs($r) || request()->routeIs($r.'.*'),
                ];
            }
        }
    };
    $collectQuickLinks($sazehMenu ?? []);

    $sazehMenuRoutes = [];
    $collectMenuRoutes = function ($items) use (&$collectMenuRoutes, &$sazehMenuRoutes) {
        if (!is_iterable($items)) {
            return;
        }
        foreach ($items as $it) {
            if (($it['type'] ?? '') === 'group') {
                $collectMenuRoutes($it['children'] ?? []);
            } elseif (!empty($it['route'])) {
                $sazehMenuRoutes[$it['route']] = true;
            }
        }
    };
    $collectMenuRoutes($sazehMenu ?? []);

    $sazehWalletEnabled = true;
    $sazehPendingPayoutsCount = 0;
    try {
        $sazehDashUseCache = !app()->runningUnitTests();
        $rawWalletEnabled = null;
        $walletCacheHit = false;
        if ($sazehDashUseCache) {
            try {
                $cachedWallet = \Illuminate\Support\Facades\Cache::get('sazeh:dash_wallet_enabled:v1');
                if ($cachedWallet !== null) {
                    $walletCacheHit = true;
                    $rawWalletEnabled = $cachedWallet === '__null__' ? null : $cachedWallet;
                }
            } catch (\Throwable) {
            }
        }
        if (!$walletCacheHit && \Illuminate\Support\Facades\Schema::hasTable('platform_settings')) {
            $rawWalletEnabled = \Illuminate\Support\Facades\DB::table('platform_settings')
                ->where('scope', 'platform')
                ->whereNull('scope_id')
                ->where('group_name', 'wallet_referral')
                ->where('setting_key', 'wallet_enabled')
                ->value('setting_value');
            if ($sazehDashUseCache) {
                try {
                    \Illuminate\Support\Facades\Cache::put('sazeh:dash_wallet_enabled:v1', $rawWalletEnabled === null ? '__null__' : $rawWalletEnabled, 300);
                } catch (\Throwable) {
                }
            }
        }
        if ($rawWalletEnabled !== null) {
            $sazehWalletEnabled = filter_var($rawWalletEnabled, FILTER_VALIDATE_BOOLEAN);
        }

        if ($panel === 'platform') {
            $payoutCacheHit = false;
            if ($sazehDashUseCache) {
                try {
                    $cachedPayouts = \Illuminate\Support\Facades\Cache::get('sazeh:dash_pending_payouts:v1');
                    if (is_int($cachedPayouts) || (is_string($cachedPayouts) && ctype_digit($cachedPayouts))) {
                        $sazehPendingPayoutsCount = (int) $cachedPayouts;
                        $payoutCacheHit = true;
                    }
                } catch (\Throwable) {
                }
            }
            if (!$payoutCacheHit && \Illuminate\Support\Facades\Schema::hasTable('core_payout_requests')) {
                $sazehPendingPayoutsCount = (int) \Illuminate\Support\Facades\DB::table('core_payout_requests')
                    ->where('status', 'pending')
                    ->count();
                if ($sazehDashUseCache) {
                    try {
                        \Illuminate\Support\Facades\Cache::put('sazeh:dash_pending_payouts:v1', $sazehPendingPayoutsCount, 60);
                    } catch (\Throwable) {
                    }
                }
            }
        }
    } catch (\Throwable) {
    }
    $canSeeWalletReports = ($panel === 'platform')
        && ($isOwnerTier || (method_exists($sazehCtx, 'can') && $sazehCtx->can('platform-config.view')));
@endphp

{{-- بهینه‌سازی: اگر درخواست ایجکس بود، فقط محتوای وسط را برمی‌گردانیم --}}
@if(request()->ajax())
    <div data-sazeh-title="@yield('title', 'داشبورد') — {{ config('app.name') }}" hidden></div>
    @if ($ws && $ws->status !== 'active')
        <div class="alert {{ $ws->status === 'suspended' ? 'no' : 'warn' }}">
            {{ ['grace' => 'مهلت پرداخت: اشتراک به‌زودی منقضی می‌شود.', 'read_only' => 'حالت فقط‌خواندنی: مشاهده آزاد است ولی ثبت و ویرایش ممکن نیست.', 'suspended' => 'اشتراک این فضا معلق است؛ فقط صفحات پرداخت باز است.'][$ws->status] ?? '' }}
        </div>
    @endif
    @hasSection('heading')
        <div class="page-hd">
            <div class="page-hd-title">
                <span class="page-hd-ic" aria-hidden="true">@sazehIcon($panel === 'workspace' ? 'globe' : 'grid')</span>
                <h1>@yield('heading')</h1>
            </div>
            <span class="page-hd-meta">@sazehIcon('shield') {{ $ws?->name ?? ($pcfg['title'] ?? 'پنل مدیریت') }}</span>
        </div>
    @endif
    @include('sazeh::partials.flash')
    @yield('content')
    <template id="sazeh-ajax-head">@stack('head')@stack('styles')</template>
    @stack('scripts')
    @php return; @endphp
@endif

<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="robots" content="noindex, nofollow">
<title>@yield('title', 'داشبورد') — {{ config('app.name') }}</title>
@php
    $sazehFontCdnMap = [
        'vazirmatn' => 'https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css',
        'sahel' => 'https://cdn.jsdelivr.net/gh/rastikerdar/sahel-font@v3.4.0/dist/font-face.css',
        'shabnam' => 'https://cdn.jsdelivr.net/gh/rastikerdar/shabnam-font@v5.0.1/dist/font-face.css',
    ];
    $sazehFontUrls = [];
    foreach ($sazehFontCdnMap as $fk => $cdnUrl) {
        $localRel = 'fonts/' . $fk . '/font-face.css';
        $sazehFontUrls[$fk] = is_file(public_path($localRel)) ? asset($localRel) : $cdnUrl;
    }
    $sazehLoadAllFonts = request()->routeIs('admin.platform-config.*');
    $sazehInitialFonts = $sazehLoadAllFonts ? ['vazirmatn', 'sahel', 'shabnam'] : [$sazehUiFont];
    $sazehUsesFontCdn = false;
    foreach ($sazehInitialFonts as $fk) {
        if (str_starts_with($sazehFontUrls[$fk] ?? '', 'https://cdn.jsdelivr.net/')) {
            $sazehUsesFontCdn = true;
            break;
        }
    }
@endphp
@if($sazehUsesFontCdn)
<link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
@endif
@foreach($sazehInitialFonts as $fk)
<link rel="stylesheet" data-sazeh-font="{{ $fk }}" href="{{ $sazehFontUrls[$fk] }}">
@endforeach
@include('sazeh::partials.styles', ['color' => $panelColor, 'sidebar' => $panelSidebar, 'panel' => $panel, 'uiFont' => $sazehUiFont, 'uiFontSizes' => $sazehUiFontSizes])
<script>
window.__sazehFontUrls = @json($sazehFontUrls);
window.__sazehLoadFont = function(f){
    try{
        if(!f || !window.__sazehFontUrls || !window.__sazehFontUrls[f]) return;
        if(document.querySelector('link[data-sazeh-font="' + f + '"]')) return;
        var l = document.createElement('link');
        l.rel = 'stylesheet';
        l.setAttribute('data-sazeh-font', f);
        l.href = window.__sazehFontUrls[f];
        document.head.appendChild(l);
    }catch(e){}
};
(function(){
    try{
        var k = "sazeh_user_typo_v1_" + {{ $sazehUserId }};
        var raw = localStorage.getItem(k);
        if(!raw) return;
        var p = JSON.parse(raw);
        if(!p || typeof p !== "object") return;
        var stacks = {
            vazirmatn: "'Vazirmatn', Tahoma, system-ui, sans-serif",
            sahel: "'Sahel', 'Vazirmatn', Tahoma, system-ui, sans-serif",
            shabnam: "'Shabnam', 'Vazirmatn', Tahoma, system-ui, sans-serif"
        };
        if(p.font && stacks[p.font]){
            window.__sazehLoadFont(p.font);
            document.documentElement.style.setProperty("--font-ui", stacks[p.font]);
        }
        if(p.sizes && typeof p.sizes === "object"){
            Object.keys(p.sizes).forEach(function(sk){
                var v = parseFloat(p.sizes[sk]);
                if(!isNaN(v) && v >= 10.5 && v <= 28){
                    document.documentElement.style.setProperty("--fs-" + sk, v + "px");
                }
            });
        }
    }catch(e){}
})();
</script>
@stack('head')
@stack('styles')
</head>
<body data-panel="{{ $panel }}" data-role-theme="{{ $roleThemeKey }}" data-ui-font="{{ $sazehUiFont }}">
<div class="side-backdrop" id="sideBackdrop"></div>
<div class="app">
    <aside class="side" id="side">
        <div class="side-hd">
            <div class="brand">
                <span class="logo">@sazehIcon($panel === 'workspace' ? 'globe' : 'shield')</span>
                <div class="brand-text">
                    <div class="brand-title">{{ $ws?->name ?? ($pcfg['title'] ?? config('app.name')) }}</div>
                    <small>{{ $userName }} · {{ $sazehCtx->role()?->title }}</small>
                    @if ($ws && ! $sazehCtx->isWorkspaceOwner())
                        <small>زیرمجموعهٔ {{ $pcfg['owner_label'] ?? 'مالک' }}: {{ $ws->owner?->name }}</small>
                    @endif
                </div>
            </div>
            <button type="button" class="side-compact-btn" id="sideCompactBtn" title="جمع‌کردن یا بازکردن منو" aria-label="جمع‌کردن یا بازکردن منو">
                <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
            </button>
        </div>

        @if ($sazehMenu)
            @include('sazeh::partials.menu', ['items' => $sazehMenu])
        @else
            <p class="small" style="color:#f3b8bb;padding:8px">هیچ آیتم منویی برای شما فعال نیست.</p>
        @endif

        @php
            $managedMenuRoutes = [];
            try {
                $menuRoutesCacheKey = 'sazeh:dash_menu_flags_v1_' . $panel . '_routes';
                $menuRoutesUseCache = !app()->runningUnitTests();
                $cachedManaged = null;
                if ($menuRoutesUseCache) {
                    try {
                        $tmpManaged = \Illuminate\Support\Facades\Cache::get($menuRoutesCacheKey);
                        if (is_array($tmpManaged)) {
                            $cachedManaged = $tmpManaged;
                        }
                    } catch (\Throwable) {
                    }
                }
                if ($cachedManaged !== null) {
                    $managedMenuRoutes = $cachedManaged;
                } elseif (\Illuminate\Support\Facades\Schema::hasTable('core_menu_items')) {
                    $managedMenuRoutes = array_flip(
                        \Illuminate\Support\Facades\DB::table('core_menu_items')
                            ->where('panel', $panel)
                            ->whereNull('deleted_at')
                            ->whereIn('route', [
                                'sazeh.wallet.index',
                                'admin.wallet-reports.index',
                                'sazeh.backup.index',
                                'admin.backups.index',
                                'admin.public-customers.index',
                            ])
                            ->pluck('route')
                            ->all()
                    );
                    if ($menuRoutesUseCache) {
                        try {
                            \Illuminate\Support\Facades\Cache::put($menuRoutesCacheKey, $managedMenuRoutes, 300);
                        } catch (\Throwable) {
                        }
                    }
                }
            } catch (\Throwable) {
            }
            $showWalletLink = $sazehWalletEnabled
                && \Illuminate\Support\Facades\Route::has('sazeh.wallet.index')
                && !isset($sazehMenuRoutes['sazeh.wallet.index'])
                && !isset($managedMenuRoutes['sazeh.wallet.index']);
            $showWalletReportsLink = $canSeeWalletReports
                && \Illuminate\Support\Facades\Route::has('admin.wallet-reports.index')
                && !isset($sazehMenuRoutes['admin.wallet-reports.index'])
                && !isset($managedMenuRoutes['admin.wallet-reports.index']);
            $showCustomerBackupLink = \Illuminate\Support\Facades\Route::has('sazeh.backup.index')
                && !isset($sazehMenuRoutes['sazeh.backup.index'])
                && !isset($managedMenuRoutes['sazeh.backup.index']);
            $showAdminBackupLink = $canSeeWalletReports
                && \Illuminate\Support\Facades\Route::has('admin.backups.index')
                && !isset($sazehMenuRoutes['admin.backups.index'])
                && !isset($managedMenuRoutes['admin.backups.index']);
            $showAdminPublicCustomersLink = $canSeeWalletReports
                && \Illuminate\Support\Facades\Route::has('admin.public-customers.index')
                && !isset($sazehMenuRoutes['admin.public-customers.index'])
                && !isset($managedMenuRoutes['admin.public-customers.index']);
            $isDatabasesDisabled = false;
            try {
                if ($panel === 'platform') {
                    $dbFlagUseCache = !app()->runningUnitTests();
                    $dbFlagHit = false;
                    if ($dbFlagUseCache) {
                        try {
                            $cachedDbFlag = \Illuminate\Support\Facades\Cache::get('sazeh:dash_menu_flags_v1_platform');
                            if (is_bool($cachedDbFlag)) {
                                $isDatabasesDisabled = $cachedDbFlag;
                                $dbFlagHit = true;
                            }
                        } catch (\Throwable) {
                        }
                    }
                    if (!$dbFlagHit && \Illuminate\Support\Facades\Schema::hasTable('core_menu_items')) {
                        $dbMenuRow = \Illuminate\Support\Facades\DB::table('core_menu_items')
                            ->where('panel', 'platform')
                            ->where('route', 'admin.databases.index')
                            ->first(['is_active', 'deleted_at']);
                        if ($dbMenuRow && ($dbMenuRow->deleted_at !== null || (int) $dbMenuRow->is_active === 0)) {
                            $isDatabasesDisabled = true;
                        }
                        if ($dbFlagUseCache) {
                            try {
                                \Illuminate\Support\Facades\Cache::put('sazeh:dash_menu_flags_v1_platform', $isDatabasesDisabled, 300);
                            } catch (\Throwable) {
                            }
                        }
                    }
                }
            } catch (\Throwable) {
            }
            $showAdminDatabasesLink = $canSeeWalletReports
                && \Illuminate\Support\Facades\Route::has('admin.databases.index')
                && !isset($sazehMenuRoutes['admin.databases.index'])
                && !$isDatabasesDisabled;
        @endphp
        @if ($showAdminDatabasesLink || $showWalletLink || $showWalletReportsLink || $showCustomerBackupLink || $showAdminBackupLink || $showAdminPublicCustomersLink)
            <div style="margin-top:8px;padding-top:8px;border-top:1px solid rgba(255,255,255,.08)">
                @if ($showAdminDatabasesLink)
                    <a class="mi {{ request()->routeIs('admin.databases.*') ? 'on' : '' }}" href="{{ route('admin.databases.index') }}" title="مدیریت دیتابیس‌ها">
                        <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/><path d="M3 12c0 1.66 4 3 9 3s9-1.34 9-3"/></svg>
                        <span>مدیریت دیتابیس‌ها</span>
                    </a>
                @endif
                @if ($showWalletLink)
                    <a class="mi {{ request()->routeIs('sazeh.wallet.*') ? 'on' : '' }}" href="{{ route('sazeh.wallet.index') }}" title="کیف پول و معرف">
                        <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/></svg>
                        <span>کیف پول و معرف</span>
                    </a>
                @endif
                @if ($showWalletReportsLink)
                    <a class="mi {{ request()->routeIs('admin.wallet-reports.*') ? 'on' : '' }}" href="{{ route('admin.wallet-reports.index') }}" title="گزارش معرف و تسویه">
                        @sazehIcon('chart')
                        <span>گزارش معرف و تسویه</span>
                        @if ($sazehPendingPayoutsCount > 0)
                            <span style="margin-right:auto;background:#f59e0b;color:#0f172a;border-radius:999px;padding:1px 7px;font-size:11px;font-weight:800;line-height:1.5">{{ $sazehPendingPayoutsCount }}</span>
                        @endif
                    </a>
                @endif
                @if ($showCustomerBackupLink)
                    <a class="mi {{ request()->routeIs('sazeh.backup.*') ? 'on' : '' }}" href="{{ route('sazeh.backup.index') }}" title="پشتیبان‌گیری اطلاعات من">
                        <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/><path d="M3 12c0 1.66 4 3 9 3s9-1.34 9-3"/></svg>
                        <span>پشتیبان‌گیری اطلاعات من</span>
                    </a>
                @endif
                @if ($showAdminBackupLink)
                    <a class="mi {{ request()->routeIs('admin.backups.*') ? 'on' : '' }}" href="{{ route('admin.backups.index') }}" title="پشتیبان‌گیری کامل سایت">
                        <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
                        <span>پشتیبان‌گیری کامل سایت</span>
                    </a>
                @endif
                @if ($showAdminPublicCustomersLink)
                    <a class="mi {{ request()->routeIs('admin.public-customers.*') ? 'on' : '' }}" href="{{ route('admin.public-customers.index') }}" title="مشتریان عمومی">
                        <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        <span>مشتریان عمومی</span>
                    </a>
                @endif
            </div>
        @endif
    </aside>

    <div class="main">
        <header class="top">
            <div class="top-right">
                <button class="side-toggle-btn" type="button" id="sideToggleBtn" title="نمایش یا مخفی کردن منوی کناری" aria-label="نمایش یا مخفی کردن منوی کناری">
                    <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M15 3v18"/></svg>
                    <span class="side-toggle-lbl">منو</span>
                </button>

                @if(count($topQuickLinks) > 0)
                    <nav class="top-nav" aria-label="منوی بالای داشبورد">
                        @foreach($topQuickLinks as $ql)
                            <a href="{{ $ql['url'] }}" class="top-nav-link {{ $ql['active'] ? 'on' : '' }}">
                                @sazehIcon($ql['icon'])
                                <span>{{ $ql['title'] }}</span>
                            </a>
                        @endforeach
                    </nav>
                @endif
            </div>

            <div class="top-left">
                @if ($sazehContexts->count() > 1)
                    <form method="post" action="{{ route('sazeh.context.select') }}" class="ctx-switch">@csrf
                        <span class="small muted" style="display:inline-flex;align-items:center;gap:4px">
                            <svg class="ic" style="width:15px;height:15px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83Z"/><path d="m22 17.65-9.17 4.16a2 2 0 0 1-1.66 0L2 17.65"/><path d="m22 12.65-9.17 4.16a2 2 0 0 1-1.66 0L2 12.65"/></svg>
                            بخش:
                        </span>
                        <select name="context" onchange="this.form.submit()">
                            @foreach ($sazehContexts as $c)<option value="{{ $c['key'] }}" @selected($c['key'] === $sazehCtx->key())>{{ $c['title'] }}</option>@endforeach
                        </select>
                    </form>
                @endif

                <div class="typo-wrap" id="sazehTypoWrap">
                    <button type="button" class="typo-btn" id="sazehTypoBtn" aria-expanded="false" aria-controls="sazehTypoPop" title="تنظیم فونت و اندازه نوشته هر قسمت">
                        <span class="typo-badge-aa">Aa</span>
                        <span class="typo-btn-lbl">فونت و اندازه</span>
                    </button>
                    <div class="typo-pop" id="sazehTypoPop" role="dialog" aria-label="تنظیم فونت و اندازه">
                        <div class="typo-pop-hd">
                            <strong>تنظیم شخصی فونت و اندازه</strong>
                            <button type="button" class="typo-reset-btn" id="sazehTypoResetBtn" title="بازگشت همه تنظیمات شخصی به پیش‌فرض سایت">
                                ↺ بازگشت به پیش‌فرض
                            </button>
                        </div>
                        <div class="typo-pop-body">
                            <div>
                                <span class="typo-sec-lbl">انتخاب فونت (۳ فونت فارسی)</span>
                                <div class="typo-fonts">
                                    <button type="button" class="typo-font-chip js-typo-font" data-font="">پیش‌فرض سایت</button>
                                    <button type="button" class="typo-font-chip js-typo-font" data-font="vazirmatn" style="font-family:'Vazirmatn',Tahoma,sans-serif">وزیرمتن</button>
                                    <button type="button" class="typo-font-chip js-typo-font" data-font="sahel" style="font-family:'Sahel',Tahoma,sans-serif">ساحل</button>
                                    <button type="button" class="typo-font-chip js-typo-font" data-font="shabnam" style="font-family:'Shabnam',Tahoma,sans-serif">شبنم</button>
                                </div>
                            </div>
                            <div>
                                <span class="typo-sec-lbl">اندازه فونت هر قسمت (پیکسل)</span>
                                <div class="typo-rows" id="sazehTypoRows">
                                    <div class="typo-row" data-fs-key="h1"><span class="typo-row-name">عنوان صفحات (H1)</span><div class="typo-stepper"><button type="button" class="typo-step-btn js-typo-step" data-dir="-0.5">−</button><span class="typo-val" data-val-for="h1">{{ $sazehUiFontSizes['h1'] }}px</span><button type="button" class="typo-step-btn js-typo-step" data-dir="0.5">+</button></div></div>
                                    <div class="typo-row" data-fs-key="h2"><span class="typo-row-name">عنوان کارت‌ها (H2)</span><div class="typo-stepper"><button type="button" class="typo-step-btn js-typo-step" data-dir="-0.5">−</button><span class="typo-val" data-val-for="h2">{{ $sazehUiFontSizes['h2'] }}px</span><button type="button" class="typo-step-btn js-typo-step" data-dir="0.5">+</button></div></div>
                                    <div class="typo-row" data-fs-key="h3"><span class="typo-row-name">زیرعنوان‌ها (H3)</span><div class="typo-stepper"><button type="button" class="typo-step-btn js-typo-step" data-dir="-0.5">−</button><span class="typo-val" data-val-for="h3">{{ $sazehUiFontSizes['h3'] }}px</span><button type="button" class="typo-step-btn js-typo-step" data-dir="0.5">+</button></div></div>
                                    <div class="typo-row" data-fs-key="menu"><span class="typo-row-name">منوهای اصلی</span><div class="typo-stepper"><button type="button" class="typo-step-btn js-typo-step" data-dir="-0.5">−</button><span class="typo-val" data-val-for="menu">{{ $sazehUiFontSizes['menu'] }}px</span><button type="button" class="typo-step-btn js-typo-step" data-dir="0.5">+</button></div></div>
                                    <div class="typo-row" data-fs-key="submenu"><span class="typo-row-name">زیرمنوها و نوار بالا</span><div class="typo-stepper"><button type="button" class="typo-step-btn js-typo-step" data-dir="-0.5">−</button><span class="typo-val" data-val-for="submenu">{{ $sazehUiFontSizes['submenu'] }}px</span><button type="button" class="typo-step-btn js-typo-step" data-dir="0.5">+</button></div></div>
                                    <div class="typo-row" data-fs-key="input"><span class="typo-row-name">فیلدهای ورودی</span><div class="typo-stepper"><button type="button" class="typo-step-btn js-typo-step" data-dir="-0.5">−</button><span class="typo-val" data-val-for="input">{{ $sazehUiFontSizes['input'] }}px</span><button type="button" class="typo-step-btn js-typo-step" data-dir="0.5">+</button></div></div>
                                    <div class="typo-row" data-fs-key="body"><span class="typo-row-name">متن پایه و جداول</span><div class="typo-stepper"><button type="button" class="typo-step-btn js-typo-step" data-dir="-0.5">−</button><span class="typo-val" data-val-for="body">{{ $sazehUiFontSizes['body'] }}px</span><button type="button" class="typo-step-btn js-typo-step" data-dir="0.5">+</button></div></div>
                                    <div class="typo-row" data-fs-key="label"><span class="typo-row-name">برچسب فیلدها</span><div class="typo-stepper"><button type="button" class="typo-step-btn js-typo-step" data-dir="-0.5">−</button><span class="typo-val" data-val-for="label">{{ $sazehUiFontSizes['label'] }}px</span><button type="button" class="typo-step-btn js-typo-step" data-dir="0.5">+</button></div></div>
                                    <div class="typo-row" data-fs-key="btn"><span class="typo-row-name">متن دکمه‌ها</span><div class="typo-stepper"><button type="button" class="typo-step-btn js-typo-step" data-dir="-0.5">−</button><span class="typo-val" data-val-for="btn">{{ $sazehUiFontSizes['btn'] }}px</span><button type="button" class="typo-step-btn js-typo-step" data-dir="0.5">+</button></div></div>
                                    <div class="typo-row" data-fs-key="sm"><span class="typo-row-name">متن راهنما و بج‌ها</span><div class="typo-stepper"><button type="button" class="typo-step-btn js-typo-step" data-dir="-0.5">−</button><span class="typo-val" data-val-for="sm">{{ $sazehUiFontSizes['sm'] }}px</span><button type="button" class="typo-step-btn js-typo-step" data-dir="0.5">+</button></div></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <span class="user-chip" title="{{ $userName }} · {{ $sazehCtx->role()?->title }}">
                    <span class="user-avatar">{{ $userInitial }}</span>
                    <span class="user-name-txt">{{ $userName }}</span>
                </span>

                <form method="post" action="{{ route('sazeh.logout') }}" style="margin:0">@csrf
                    <button class="btn-logout" type="submit" title="خروج از حساب">
                        @sazehIcon('logout')
                        <span>خروج</span>
                    </button>
                </form>
            </div>
        </header>

        {{-- شناسه main-content برای آپدیت شدن --}}
        <div class="content" id="main-content">
            @if ($ws && $ws->status !== 'active')
                <div class="alert {{ $ws->status === 'suspended' ? 'no' : 'warn' }}">
                    {{ ['grace' => 'مهلت پرداخت: اشتراک به‌زودی منقضی می‌شود.', 'read_only' => 'حالت فقط‌خواندنی: مشاهده آزاد است ولی ثبت و ویرایش ممکن نیست.', 'suspended' => 'اشتراک این فضا معلق است؛ فقط صفحات پرداخت باز است.'][$ws->status] ?? '' }}
                </div>
            @endif
            @hasSection('heading')
                <div class="page-hd">
                    <div class="page-hd-title">
                        <span class="page-hd-ic" aria-hidden="true">@sazehIcon($panel === 'workspace' ? 'globe' : 'grid')</span>
                        <h1>@yield('heading')</h1>
                    </div>
                    <span class="page-hd-meta">@sazehIcon('shield') {{ $ws?->name ?? ($pcfg['title'] ?? 'پنل مدیریت') }}</span>
                </div>
            @endif
            @include('sazeh::partials.flash')
            @yield('content')
        </div>
    </div>
</div>

@stack('scripts')

{{-- اسکریپت مدیریت منوی باز/بسته/مخفی، زیباسازی آیکن کارت‌های آمار و ناوبری سریع --}}
<script>
(function () {
    var side = document.getElementById('side');
    var backdrop = document.getElementById('sideBackdrop');
    var toggleBtn = document.getElementById('sideToggleBtn');
    var compactBtn = document.getElementById('sideCompactBtn');

    function isMobile() {
        return window.matchMedia('(max-width: 860px)').matches;
    }

    function applySavedSidebarState() {
        try {
            if (!isMobile()) {
                if (localStorage.getItem('sazeh_side_hidden') === '1') {
                    document.body.classList.add('side-hidden');
                }
                if (localStorage.getItem('sazeh_side_compact') === '1') {
                    document.body.classList.add('side-compact');
                }
            }
        } catch (e) {}
    }

    function closeMobileDrawer() {
        if (side) side.classList.remove('open');
        if (backdrop) backdrop.classList.remove('show');
    }

    if (toggleBtn) {
        toggleBtn.addEventListener('click', function () {
            if (isMobile()) {
                var willOpen = side && !side.classList.contains('open');
                if (side) side.classList.toggle('open', willOpen);
                if (backdrop) backdrop.classList.toggle('show', willOpen);
            } else {
                var hiddenNow = document.body.classList.toggle('side-hidden');
                try { localStorage.setItem('sazeh_side_hidden', hiddenNow ? '1' : '0'); } catch (e) {}
            }
        });
    }

    if (compactBtn) {
        compactBtn.addEventListener('click', function () {
            document.body.classList.remove('side-hidden');
            var compactNow = document.body.classList.toggle('side-compact');
            try {
                localStorage.setItem('sazeh_side_compact', compactNow ? '1' : '0');
                localStorage.setItem('sazeh_side_hidden', '0');
            } catch (e) {}
        });
    }

    if (backdrop) {
        backdrop.addEventListener('click', closeMobileDrawer);
    }

    function statIconForLabel(label) {
        var t = String(label || '');
        if (t.indexOf('کاربر') !== -1 || t.indexOf('عضو') !== -1) {
            return { bg: '#eff6ff', fg: '#2563eb', svg: '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>' };
        }
        if (t.indexOf('تیم') !== -1 || t.indexOf('نقش') !== -1) {
            return { bg: '#f5f3ff', fg: '#7c3aed', svg: '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>' };
        }
        if (t.indexOf('فضا') !== -1 || t.indexOf('پنل') !== -1 || t.indexOf('اشتراک') !== -1) {
            return { bg: '#ecfdf5', fg: '#059669', svg: '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/></svg>' };
        }
        if (t.indexOf('ورود') !== -1 || t.indexOf('ساعت') !== -1 || t.indexOf('لاگ') !== -1) {
            return { bg: '#fff7ed', fg: '#d97706', svg: '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>' };
        }
        return { bg: '#f1f5f9', fg: '#334155', svg: '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-3 3"/></svg>' };
    }

    function enhanceDashboardCards() {
        var area = document.getElementById('main-content');
        if (!area) return;

        area.querySelectorAll('.stat').forEach(function (card) {
            if (card.getAttribute('data-enhanced') === '1') return;
            var numEl = card.querySelector('b');
            var lblEl = card.querySelector('span');
            if (!numEl || !lblEl) return;

            var meta = statIconForLabel(lblEl.textContent);
            card.style.setProperty('--stat-accent', meta.fg);
            card.style.setProperty('--stat-bg', meta.bg);

            var top = document.createElement('div');
            top.className = 'stat-top';
            var icWrap = document.createElement('span');
            icWrap.className = 'stat-ic';
            icWrap.innerHTML = meta.svg;

            card.insertBefore(top, numEl);
            top.appendChild(lblEl);
            top.appendChild(icWrap);
            card.setAttribute('data-enhanced', '1');
        });

        // آیکن کارت خوش‌آمدید در صورت نداشتن آیکن
        area.querySelectorAll('.card h2').forEach(function (h2) {
            if (h2.querySelector('.card-ic') || h2.querySelector('svg')) return;
            var txt = (h2.textContent || '').trim();
            if (txt.indexOf('خوش آمدید') !== -1) {
                var ic = document.createElement('span');
                ic.className = 'card-ic';
                ic.innerHTML = '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l1.9 5.8a2 2 0 0 0 1.3 1.3L21 12l-5.8 1.9a2 2 0 0 0-1.3 1.3L12 21l-1.9-5.8a2 2 0 0 0-1.3-1.3L3 12l5.8-1.9a2 2 0 0 0 1.3-1.3Z"/></svg>';
                h2.insertBefore(ic, h2.firstChild);
            }
        });
    }

    function syncActiveNav(targetUrl) {
        var targetPath = new URL(targetUrl, window.location.origin).pathname.replace(/\/+$/, '') || '/';
        document.querySelectorAll('aside.side a.mi, .top-nav a.top-nav-link').forEach(function (a) {
            try {
                var linkPath = new URL(a.href, window.location.origin).pathname.replace(/\/+$/, '') || '/';
                a.classList.toggle('on', linkPath === targetPath);
            } catch (e) {}
        });
    }

    applySavedSidebarState();
    enhanceDashboardCards();
            if (window.sazehSyncFlashToasts) window.sazehSyncFlashToasts();

    document.addEventListener('click', function (e) {
        var link = e.target.closest('a');
        if (!link) return;

        var hrefAttr = link.getAttribute('href') || '';
        if (!hrefAttr || hrefAttr.startsWith('#') || hrefAttr.startsWith('javascript:')) return;
        if (link.hasAttribute('download')) return;
        if (link.getAttribute('target') === '_blank') return;
        if (e.ctrlKey || e.metaKey || e.shiftKey) return;
        if (link.hasAttribute('data-method') && link.getAttribute('data-method').toUpperCase() !== 'GET') return;

        var url = new URL(link.href, window.location.origin);
        if (url.origin !== window.location.origin) return;

        e.preventDefault();
        closeMobileDrawer();

        var contentArea = document.getElementById('main-content');
        if (!contentArea) {
            window.location.href = url.href;
            return;
        }

        contentArea.style.opacity = '0.45';

        fetch(url.href, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'text/html'
            }
        })
        .then(function (response) {
            if (response.redirected) {
                window.location.href = response.url;
                return null;
            }
            if (!response.ok) throw new Error('Network error');
            return response.text();
        })
        .then(function (html) {
            if (html === null) return;
            if (/^\s*<(?:!doctype|html)\b/i.test(html)) {
                window.location.href = url.href;
                return;
            }
            document.querySelectorAll('head [data-sazeh-ajax-style="1"]').forEach(function (el) {
                el.remove();
            });
            contentArea.innerHTML = html;
            var ajaxHeadTpl = contentArea.querySelector('#sazeh-ajax-head');
            if (ajaxHeadTpl) {
                var headSource = ajaxHeadTpl.content ? ajaxHeadTpl.content : ajaxHeadTpl;
                Array.from(headSource.children || []).forEach(function (node) {
                    if (!node || node.nodeType !== 1) return;
                    var tag = (node.tagName || '').toUpperCase();
                    if (tag === 'STYLE') {
                        var styleEl = document.createElement('style');
                        styleEl.setAttribute('data-sazeh-ajax-style', '1');
                        styleEl.textContent = node.textContent || '';
                        document.head.appendChild(styleEl);
                    } else if (tag === 'LINK') {
                        var href = node.getAttribute('href') || '';
                        var alreadyLoaded = false;
                        if (href) {
                            document.head.querySelectorAll('link[href]').forEach(function (existing) {
                                if (existing.getAttribute('href') === href) alreadyLoaded = true;
                            });
                        }
                        if (!alreadyLoaded) {
                            var linkEl = document.createElement('link');
                            Array.from(node.attributes).forEach(function (attr) {
                                linkEl.setAttribute(attr.name, attr.value);
                            });
                            linkEl.setAttribute('data-sazeh-ajax-style', '1');
                            document.head.appendChild(linkEl);
                        }
                    } else if (tag === 'SCRIPT') {
                        var headScript = document.createElement('script');
                        Array.from(node.attributes).forEach(function (attr) {
                            headScript.setAttribute(attr.name, attr.value);
                        });
                        headScript.setAttribute('data-sazeh-ajax-style', '1');
                        headScript.textContent = node.textContent || '';
                        document.head.appendChild(headScript);
                    }
                });
                ajaxHeadTpl.remove();
            }
            var titleMeta = contentArea.querySelector('[data-sazeh-title]');
            if (titleMeta && titleMeta.getAttribute('data-sazeh-title')) {
                document.title = titleMeta.getAttribute('data-sazeh-title');
            }
            contentArea.style.opacity = '1';
            window.history.pushState({}, '', url.href);
            syncActiveNav(url.href);
            enhanceDashboardCards();
            if (window.sazehSyncFlashToasts) window.sazehSyncFlashToasts();

            contentArea.querySelectorAll('script').forEach(function (oldScript) {
                var newScript = document.createElement('script');
                Array.from(oldScript.attributes).forEach(function (attr) {
                    newScript.setAttribute(attr.name, attr.value);
                });
                newScript.appendChild(document.createTextNode(oldScript.innerHTML));
                oldScript.parentNode.replaceChild(newScript, oldScript);
            });
        })
        .catch(function () {
            window.location.href = url.href;
        });
    });

    window.addEventListener('popstate', function () {
        window.location.reload();
    });

    // مدیریت پنل شخصی تنظیم فونت و اندازه هر قسمت توسط کاربر
    var typoWrap = document.getElementById('sazehTypoWrap');
    var typoBtn = document.getElementById('sazehTypoBtn');
    var typoPop = document.getElementById('sazehTypoPop');
    var typoResetBtn = document.getElementById('sazehTypoResetBtn');
    if (typoWrap && typoBtn && typoPop) {
        var typoStorageKey = 'sazeh_user_typo_v1_' + {{ $sazehUserId }};
        var siteDefaults = {
            font: @json($sazehUiFont),
            sizes: @json($sazehUiFontSizes)
        };
        var fontStacks = {
            vazirmatn: "'Vazirmatn', Tahoma, system-ui, sans-serif",
            sahel: "'Sahel', 'Vazirmatn', Tahoma, system-ui, sans-serif",
            shabnam: "'Shabnam', 'Vazirmatn', Tahoma, system-ui, sans-serif"
        };
        var limits = {
            h1: [14, 28], h2: [13, 24], h3: [12, 20],
            menu: [11, 18], submenu: [11, 17], input: [11, 18],
            body: [11, 18], label: [11, 17], btn: [11, 18], sm: [10.5, 16]
        };

        function readPrefs() {
            try {
                var raw = localStorage.getItem(typoStorageKey);
                if (raw) {
                    var parsed = JSON.parse(raw);
                    if (parsed && typeof parsed === 'object') {
                        return {
                            font: parsed.font || '',
                            sizes: (parsed.sizes && typeof parsed.sizes === 'object') ? parsed.sizes : {}
                        };
                    }
                }
            } catch (e) {}
            return { font: '', sizes: {} };
        }

        function savePrefs(prefs) {
            try {
                if (!prefs.font && Object.keys(prefs.sizes || {}).length === 0) {
                    localStorage.removeItem(typoStorageKey);
                } else {
                    localStorage.setItem(typoStorageKey, JSON.stringify(prefs));
                }
            } catch (e) {}
        }

        function syncTypoUI() {
            var prefs = readPrefs();
            var activeFont = prefs.font && fontStacks[prefs.font] ? prefs.font : siteDefaults.font;
            if (window.__sazehLoadFont) {
                window.__sazehLoadFont(activeFont);
            }
            document.documentElement.style.setProperty('--font-ui', fontStacks[activeFont] || fontStacks.vazirmatn);

            typoPop.querySelectorAll('.js-typo-font').forEach(function (btn) {
                var f = btn.getAttribute('data-font') || '';
                btn.classList.toggle('is-on', f === (prefs.font || ''));
            });

            Object.keys(siteDefaults.sizes).forEach(function (sk) {
                var cur = (prefs.sizes && prefs.sizes[sk] !== undefined)
                    ? parseFloat(prefs.sizes[sk])
                    : parseFloat(siteDefaults.sizes[sk]);
                if (isNaN(cur)) cur = parseFloat(siteDefaults.sizes[sk]);
                cur = Math.round(cur * 10) / 10;
                document.documentElement.style.setProperty('--fs-' + sk, cur + 'px');
                var valEl = typoPop.querySelector('[data-val-for="' + sk + '"]');
                if (valEl) valEl.textContent = cur + 'px';
            });
        }

        typoBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            var isOpen = typoPop.classList.toggle('open');
            typoBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });

        document.addEventListener('click', function (e) {
            if (typoPop.classList.contains('open') && !typoWrap.contains(e.target)) {
                typoPop.classList.remove('open');
                typoBtn.setAttribute('aria-expanded', 'false');
            }
        });

        typoPop.querySelectorAll('.js-typo-font').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var prefs = readPrefs();
                prefs.font = btn.getAttribute('data-font') || '';
                savePrefs(prefs);
                syncTypoUI();
            });
        });

        typoPop.querySelectorAll('.js-typo-step').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var row = btn.closest('[data-fs-key]');
                if (!row) return;
                var sk = row.getAttribute('data-fs-key');
                var delta = parseFloat(btn.getAttribute('data-dir') || '0');
                var prefs = readPrefs();
                var base = (prefs.sizes && prefs.sizes[sk] !== undefined)
                    ? parseFloat(prefs.sizes[sk])
                    : parseFloat(siteDefaults.sizes[sk]);
                var bounds = limits[sk] || [10.5, 28];
                var next = Math.round(Math.max(bounds[0], Math.min(bounds[1], base + delta)) * 10) / 10;
                if (!prefs.sizes) prefs.sizes = {};
                prefs.sizes[sk] = next;
                savePrefs(prefs);
                syncTypoUI();
            });
        });

        if (typoResetBtn) {
            typoResetBtn.addEventListener('click', function () {
                try { localStorage.removeItem(typoStorageKey); } catch (e) {}
                syncTypoUI();
            });
        }

        syncTypoUI();
    }
})();
</script>

<div class="sz-modal-backdrop" id="sazehConfirmModal" role="dialog" aria-modal="true" aria-labelledby="szConfirmTitle" hidden>
    <div class="sz-modal-card" id="szConfirmCard">
        <div class="sz-modal-hd">
            <span class="sz-modal-ic" aria-hidden="true">
                <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
            </span>
            <div>
                <h3 class="sz-modal-title" id="szConfirmTitle">تایید انجام عملیات</h3>
                <div class="sz-modal-sub">لطفاً پیش از ادامه بررسی کنید</div>
            </div>
        </div>
        <div class="sz-modal-body" id="szConfirmMsg"></div>
        <div class="sz-modal-ft">
            <button type="button" class="sz-modal-btn sz-modal-btn-cancel" id="szConfirmCancel">انصراف</button>
            <button type="button" class="sz-modal-btn sz-modal-btn-ok" id="szConfirmOk">تایید و ادامه</button>
        </div>
    </div>
</div>
<div class="sz-toast-stack" id="sazehToastStack" aria-live="polite"></div>

<script>
(function () {
    if (window.__sazehMsgInit) return;
    window.__sazehMsgInit = true;

    window.sazehToast = function (message, type, duration) {
        var msg = String(message || '').trim();
        if (!msg) return;
        var stack = document.getElementById('sazehToastStack');
        if (!stack) return;

        var kind = (type === 'ok' || type === 'success') ? 'ok'
            : (type === 'no' || type === 'error') ? 'no'
            : (type === 'warn' || type === 'warning') ? 'warn'
            : 'info';

        var toast = document.createElement('div');
        toast.className = 'sz-toast is-' + kind;
        var icSvg = kind === 'ok'
            ? '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m9 11 3 3L22 4"/></svg>'
            : (kind === 'no'
                ? '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/></svg>'
                : '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>');

        var icEl = document.createElement('span');
        icEl.className = 'sz-toast-ic';
        icEl.innerHTML = icSvg;

        var textEl = document.createElement('div');
        textEl.className = 'sz-toast-msg';
        textEl.textContent = msg;

        var closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'sz-toast-x';
        closeBtn.setAttribute('aria-label', 'بستن');
        closeBtn.textContent = '×';
        closeBtn.addEventListener('click', function () {
            toast.style.opacity = '0';
            setTimeout(function () { toast.remove(); }, 180);
        });

        toast.appendChild(icEl);
        toast.appendChild(textEl);
        toast.appendChild(closeBtn);
        stack.appendChild(toast);

        setTimeout(function () {
            if (!toast.parentNode) return;
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(8px)';
            setTimeout(function () { toast.remove(); }, 200);
        }, duration || 4500);
    };

    window.alert = function (msg) {
        window.sazehToast(String(msg || ''), 'info');
    };

    var modal = document.getElementById('sazehConfirmModal');
    var card = document.getElementById('szConfirmCard');
    var titleEl = document.getElementById('szConfirmTitle');
    var msgEl = document.getElementById('szConfirmMsg');
    var okBtn = document.getElementById('szConfirmOk');
    var cancelBtn = document.getElementById('szConfirmCancel');
    var activeResolver = null;

    function closeConfirmModal(accepted) {
        if (!modal) return;
        modal.classList.remove('open');
        modal.setAttribute('hidden', 'hidden');
        var res = activeResolver;
        activeResolver = null;
        if (typeof res === 'function') res(Boolean(accepted));
    }

    if (okBtn && cancelBtn && modal) {
        okBtn.addEventListener('click', function () { closeConfirmModal(true); });
        cancelBtn.addEventListener('click', function () { closeConfirmModal(false); });
        modal.addEventListener('click', function (e) {
            if (e.target === modal) closeConfirmModal(false);
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && modal.classList.contains('open')) {
                closeConfirmModal(false);
            }
        });
    }

    window.sazehConfirm = function (message, options) {
        options = options || {};
        if (!modal || !msgEl || !card) {
            return Promise.resolve(true);
        }
        if (activeResolver) {
            closeConfirmModal(false);
        }
        var tone = options.tone || (String(message || '').indexOf('حذف') !== -1 ? 'danger' : 'warn');
        card.className = 'sz-modal-card ' + (tone === 'info' ? 'is-info' : (tone === 'warn' ? 'is-warn' : ''));
        if (titleEl) {
            titleEl.textContent = options.title || (tone === 'danger' ? 'تایید حذف / عملیات حساس' : 'تایید انجام عملیات');
        }
        if (okBtn) {
            okBtn.textContent = options.okText || (tone === 'danger' ? 'بله، تایید می‌کنم' : 'تایید و ادامه');
        }
        msgEl.textContent = String(message || 'آیا از انجام این عملیات مطمئن هستید؟');
        modal.removeAttribute('hidden');
        modal.classList.add('open');
        setTimeout(function () { if (okBtn) okBtn.focus(); }, 20);

        return new Promise(function (resolve) {
            activeResolver = resolve;
        });
    };

    function extractConfirmMessage(rawAttr) {
        if (!rawAttr) return null;
        var m = String(rawAttr).match(/confirm\s*\(\s*(['"])([\s\S]*?)\1\s*\)/);
        return m ? m[2] : null;
    }

    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form || form.nodeType !== 1) return;
        if (form.dataset.sazehConfirmed === '1') {
            delete form.dataset.sazehConfirmed;
            return;
        }
        var msg = form.getAttribute('data-confirm') || extractConfirmMessage(form.getAttribute('onsubmit'));
        if (!msg) return;

        e.preventDefault();
        e.stopImmediatePropagation();

        var submitter = e.submitter || null;
        window.sazehConfirm(msg).then(function (yes) {
            if (!yes) return;
            form.dataset.sazehConfirmed = '1';
            var inlineSubmit = form.getAttribute('onsubmit');
            if (inlineSubmit && inlineSubmit.indexOf('confirm') !== -1) {
                form.removeAttribute('onsubmit');
            }
            if (submitter && typeof form.requestSubmit === 'function' && form.contains(submitter)) {
                form.requestSubmit(submitter);
            } else if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            } else {
                form.submit();
            }
        });
    }, true);

    document.addEventListener('click', function (e) {
        var el = e.target.closest('[data-confirm], [onclick*="confirm("]');
        if (!el) return;
        if (el.tagName === 'FORM') return;
        if (el.dataset.sazehConfirmed === '1') {
            delete el.dataset.sazehConfirmed;
            return;
        }
        var msg = el.getAttribute('data-confirm') || extractConfirmMessage(el.getAttribute('onclick'));
        if (!msg) return;

        e.preventDefault();
        e.stopImmediatePropagation();

        window.sazehConfirm(msg).then(function (yes) {
            if (!yes) return;
            el.dataset.sazehConfirmed = '1';
            var rawOnclick = el.getAttribute('onclick');
            if (rawOnclick && rawOnclick.indexOf('confirm(') !== -1) {
                var cleaned = rawOnclick.replace(/confirm\s*\(\s*(['"])[\s\S]*?\1\s*\)/g, 'true');
                if (/^\s*return\s+true\s*;?\s*$/i.test(cleaned)) {
                    el.removeAttribute('onclick');
                } else {
                    el.setAttribute('onclick', cleaned);
                }
            }
            var targetFormId = el.getAttribute('data-submit-form');
            if (targetFormId) {
                var targetForm = document.getElementById(targetFormId);
                if (targetForm) {
                    targetForm.dataset.sazehConfirmed = '1';
                    targetForm.submit();
                    return;
                }
            }
            el.click();
        });
    }, true);

    window.sazehSyncFlashToasts = function () {
        document.querySelectorAll('#main-content [data-sazeh-flash]').forEach(function (el) {
            if (el.dataset.toastShown === '1') return;
            el.dataset.toastShown = '1';
            var kind = el.getAttribute('data-sazeh-flash') || 'info';
            var msgEl = el.querySelector('.alert-msg');
            if (msgEl && msgEl.textContent.trim()) {
                window.sazehToast(msgEl.textContent.trim(), kind, 4800);
            }
        });
    };

    window.sazehSyncFlashToasts();
})();
</script>
</body>
</html>
