<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'ورود') — {{ config('app.name') }}</title>
@php
    $__authReqPanel = request('panel');
    $__authTier = in_array($__authReqPanel, ['workspace', 'buyer'], true)
        ? 'buyer'
        : ($__authReqPanel === 'user' ? 'user' : 'owner');
    $__authPanel = $__authTier === 'buyer' ? 'workspace' : ($__authTier === 'user' ? 'user' : 'platform');
    $__authCfg = config('sazeh.panels.' . $__authPanel, []);
    $__authColor = $__authCfg['color'] ?? match ($__authTier) {
        'buyer' => '#0f766e',
        'user' => '#6d28d9',
        default => '#3157c8',
    };
    $__authSidebar = $__authCfg['sidebar'] ?? match ($__authTier) {
        'buyer' => '#0c2b2a',
        'user' => '#1e1b4b',
        default => '#141d3b',
    };
    $__authUiFont = strtolower(trim((string) config('sazeh.ui_font', 'vazirmatn'), " \t\n\r\0\x0B\"\x27"));
    $__gRows = [];
    try {
        $__authUseCache = !app()->runningUnitTests();
        $__authCacheHit = false;
        if ($__authUseCache) {
            try {
                $__cachedRows = \Illuminate\Support\Facades\Cache::get('sazeh:ui_theme_rows:v1');
                if (is_array($__cachedRows)) {
                    $__gRows = $__cachedRows;
                    $__authCacheHit = true;
                }
            } catch (\Throwable) {
            }
        }
        if (!$__authCacheHit && \Illuminate\Support\Facades\Schema::hasTable('platform_settings')) {
            $__gRows = \Illuminate\Support\Facades\DB::table('platform_settings')
                ->where('scope', 'platform')
                ->whereNull('scope_id')
                ->where('group_name', 'general')
                ->whereIn('setting_key', [
                    'ui_font_family',
                    'fs_h1', 'fs_h2', 'fs_h3', 'fs_menu', 'fs_submenu', 'fs_input', 'fs_body', 'fs_label', 'fs_btn', 'fs_sm',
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
            if ($__authUseCache) {
                try {
                    \Illuminate\Support\Facades\Cache::put('sazeh:ui_theme_rows:v1', $__gRows, 300);
                } catch (\Throwable) {
                }
            }
            $__authCacheHit = true;
        }
        if ($__authCacheHit) {
            if (!empty($__gRows['ui_font_family'])) {
                $__authUiFont = strtolower(trim((string) $__gRows['ui_font_family'], " \t\n\r\0\x0B\"\x27"));
            }
            if ($__authTier === 'buyer') {
                $__authColor = $__gRows['buyer_primary_color'] ?? $__authColor;
                $__authSidebar = $__gRows['buyer_sidebar_color'] ?? $__authSidebar;
            } elseif ($__authTier === 'user') {
                $__authColor = $__gRows['user_primary_color'] ?? $__authColor;
                $__authSidebar = $__gRows['user_sidebar_color'] ?? $__authSidebar;
            } else {
                $__authColor = $__gRows['owner_primary_color'] ?? ($__gRows['primary_color'] ?? $__authColor);
                $__authSidebar = $__gRows['owner_sidebar_color'] ?? $__authSidebar;
            }
        }
    } catch (\Throwable) {
    }
    if (!in_array($__authUiFont, ['vazirmatn', 'sahel', 'shabnam'], true)) {
        $__authUiFont = 'vazirmatn';
    }
    $__authFsDefs = ['h1'=>19.0,'h2'=>16.0,'h3'=>14.5,'menu'=>13.5,'submenu'=>13.0,'input'=>14.0,'body'=>14.0,'label'=>13.0,'btn'=>13.5,'sm'=>12.5];
    $__authCfgFs = (array) config('sazeh.ui_font_sizes', []);
    $__authUiFontSizes = [];
    foreach ($__authFsDefs as $__fk => $__fDef) {
        $__rv = $__gRows['fs_' . $__fk] ?? ($__authCfgFs[$__fk] ?? $__fDef);
        $__authUiFontSizes[$__fk] = round(max(10.5, min(28.0, is_numeric($__rv) ? (float) $__rv : $__fDef)), 1);
    }
@endphp
@php
    $__authFontCdnMap = [
        'vazirmatn' => 'https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css',
        'sahel' => 'https://cdn.jsdelivr.net/gh/rastikerdar/sahel-font@v3.4.0/dist/font-face.css',
        'shabnam' => 'https://cdn.jsdelivr.net/gh/rastikerdar/shabnam-font@v5.0.1/dist/font-face.css',
    ];
    $__authLocalRel = 'fonts/' . $__authUiFont . '/font-face.css';
    $__authFontUrl = is_file(public_path($__authLocalRel))
        ? asset($__authLocalRel)
        : ($__authFontCdnMap[$__authUiFont] ?? $__authFontCdnMap['vazirmatn']);
@endphp
@if(str_starts_with($__authFontUrl, 'https://cdn.jsdelivr.net/'))
<link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
@endif
<link rel="stylesheet" href="{{ $__authFontUrl }}">
@include('sazeh::partials.styles', ['color' => $__authColor, 'sidebar' => $__authSidebar, 'uiFont' => $__authUiFont, 'uiFontSizes' => $__authUiFontSizes])
</head>
<body>
<div class="auth"><div class="auth-card">
    <div class="brand" style="justify-content:center;border:0;color:var(--ink)"><span class="logo" style="color:#fff">@sazehIcon('shield')</span></div>
    @yield('content')
</div></div>
</body>
</html>
