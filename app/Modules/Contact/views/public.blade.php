@php
    $__cpScope = (($page->scope ?? 'platform') === 'workspace') ? 'workspace' : 'platform';
    $__cpPri = config('sazeh.panels.' . $__cpScope . '.color', $__cpScope === 'workspace' ? '#0f766e' : '#3157c8');
    $__cpSide = config('sazeh.panels.' . $__cpScope . '.sidebar', $__cpScope === 'workspace' ? '#0c2b2a' : '#141d3b');
    $__cpFontKey = strtolower(trim((string) config('sazeh.ui_font', 'vazirmatn'), " \t\n\r\0\x0B\"\x27"));
    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('platform_settings')) {
            $__cRows = \Illuminate\Support\Facades\DB::table('platform_settings')
                ->where('scope', 'platform')->whereNull('scope_id')->where('group_name', 'general')
                ->whereIn('setting_key', ['ui_font_family', 'fs_h1', 'fs_body', 'fs_sm', 'primary_color', 'owner_primary_color', 'owner_sidebar_color', 'buyer_primary_color', 'buyer_sidebar_color'])
                ->pluck('setting_value', 'setting_key');
            if (!empty($__cRows['ui_font_family'])) {
                $__cpFontKey = strtolower(trim((string) $__cRows['ui_font_family'], " \t\n\r\0\x0B\"\x27"));
            }
            $__priKey = $__cpScope === 'workspace' ? 'buyer_primary_color' : 'owner_primary_color';
            $__sideKey = $__cpScope === 'workspace' ? 'buyer_sidebar_color' : 'owner_sidebar_color';
            $__rawPri = $__cRows[$__priKey] ?? ($__cpScope === 'platform' ? ($__cRows['primary_color'] ?? null) : null);
            if (!empty($__rawPri) && preg_match('/^#[0-9a-fA-F]{6}$/', trim((string) $__rawPri))) {
                $__cpPri = strtolower(trim((string) $__rawPri));
            }
            if (!empty($__cRows[$__sideKey]) && preg_match('/^#[0-9a-fA-F]{6}$/', trim((string) $__cRows[$__sideKey]))) {
                $__cpSide = strtolower(trim((string) $__cRows[$__sideKey]));
            }
        }
    } catch (\Throwable) {}
    if (!in_array($__cpFontKey, ['vazirmatn', 'sahel', 'shabnam'], true)) {
        $__cpFontKey = 'vazirmatn';
    }
    $__cpFontMeta = [
        'vazirmatn' => ["'Vazirmatn', Tahoma, system-ui, sans-serif", 'https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css'],
        'sahel' => ["'Sahel', 'Vazirmatn', Tahoma, system-ui, sans-serif", 'https://cdn.jsdelivr.net/gh/rastikerdar/sahel-font@v3.4.0/dist/font-face.css'],
        'shabnam' => ["'Shabnam', 'Vazirmatn', Tahoma, system-ui, sans-serif", 'https://cdn.jsdelivr.net/gh/rastikerdar/shabnam-font@v5.0.1/dist/font-face.css'],
    ][$__cpFontKey];
@endphp
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $page->title }} — {{ $ownerLabel }}</title>
    <link rel="stylesheet" href="{{ $__cpFontMeta[1] }}">
    @if($__cpFontKey !== 'vazirmatn')
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css">
    @endif
    <style>
        @php
            $__cpCfgFs = (array) config('sazeh.ui_font_sizes', []);
            $__cpFsH1 = is_numeric($__cRows['fs_h1'] ?? null) ? (float) $__cRows['fs_h1'] : (float) ($__cpCfgFs['h1'] ?? 19);
            $__cpFsBody = is_numeric($__cRows['fs_body'] ?? null) ? (float) $__cRows['fs_body'] : (float) ($__cpCfgFs['body'] ?? 14);
            $__cpFsSm = is_numeric($__cRows['fs_sm'] ?? null) ? (float) $__cRows['fs_sm'] : (float) ($__cpCfgFs['sm'] ?? 12.5);
        @endphp
        :root {
            --font-ui: {!! $__cpFontMeta[0] !!};
            --fs-h1: {{ round(max(14, min(28, $__cpFsH1)), 1) }}px;
            --fs-body: {{ round(max(11, min(18, $__cpFsBody)), 1) }}px;
            --fs-sm: {{ round(max(10.5, min(16, $__cpFsSm)), 1) }}px;
        }
        body { font-family: var(--font-ui); font-size: var(--fs-body); line-height: 1.85; background: #f8fafc; color: #0f172a; margin: 0; padding: 32px 16px; }
        .wrap { max-width: 720px; margin: 0 auto; background: #fff; border: 1px solid #e2e8f0; border-top: 4px solid {{ $__cpPri }}; border-radius: 20px; padding: 28px; box-shadow: 0 10px 30px rgba(15,23,42,.05); }
        .badge { display: inline-block; padding: 4px 10px; border-radius: 999px; background: color-mix(in srgb, {{ $__cpPri }} 12%, #ffffff); color: {{ $__cpPri }}; font-size: 12px; font-weight: bold; }
        h1 { font-size: var(--fs-h1); font-weight: 800; margin: 12px 0 6px; line-height: 1.45; }
        .sub { color: #475569; font-size: var(--fs-body); line-height: 1.8; margin: 0 0 18px; }
        .meta { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 14px; padding: 14px; font-size: var(--fs-body); color: #334155; margin-bottom: 18px; line-height: 1.9; }
        .card { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 14px 16px; border: 1px solid #e2e8f0; border-radius: 14px; text-decoration: none; color: inherit; margin-bottom: 10px; transition: border-color .15s; }
        .card:hover { border-color: {{ $__cpPri }}; background: color-mix(in srgb, {{ $__cpPri }} 5%, #ffffff); }
        .left { display: flex; align-items: center; gap: 12px; }
        .logo { width: 42px; height: 42px; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #fff; font-weight: bold; font-size: 12px; flex-shrink: 0; }
        .ext { display: inline-block; background: color-mix(in srgb, {{ $__cpPri }} 12%, #ffffff); color: {{ $__cpPri }}; padding: 2px 8px; border-radius: 6px; font-size: var(--fs-sm); margin-top: 4px; }
    </style>
</head>
<body>
<div class="wrap">
    <span class="badge">{{ $ownerLabel }}</span>

    @if(!$page->is_enabled)
        <h1>صفحه ارتباط با ما در حال حاضر غیرفعال است</h1>
        <p class="sub">این بخش توسط مدیر مجموعه موقتاً غیرفعال شده است.</p>
    @else
        <h1>{{ $page->title }}</h1>
        @if($page->subtitle)
            <p class="sub">{{ $page->subtitle }}</p>
        @endif

        @if($page->working_hours || $page->address)
            <div class="meta">
                @if($page->working_hours)<div><strong>ساعات پاسخگویی:</strong> {{ $page->working_hours }}</div>@endif
                @if($page->address)<div><strong>نشانی:</strong> {{ $page->address }}</div>@endif
            </div>
        @endif

        @forelse($page->activeItems as $item)
            @if($item->kind === 'phone')
                <a href="tel:{{ preg_replace('/[^0-9+]/', '', (string) $item->phone) }}" class="card">
                    <div class="left">
                        <div class="logo" style="background:{{ $__cpSide }};">تلفن</div>
                        <div>
                            <div style="font-weight:bold;font-size:14px;">{{ $item->label }}</div>
                            @if($item->extension)<span class="ext">داخلی: {{ $item->extension }}</span>@endif
                        </div>
                    </div>
                    <div dir="ltr" style="font-weight:bold;font-size:15px;">{{ $item->phone }}</div>
                </a>
            @else
                <a href="{{ $item->url }}" target="_blank" rel="noopener noreferrer" class="card">
                    <div class="left">
                        @if($item->logo_url)
                            <img src="{{ $item->logo_url }}" alt="{{ $item->label }}" class="logo" style="object-fit:cover;background:#fff;border:1px solid #e2e8f0;">
                        @elseif($item->platform_key === 'bale')
                            <div class="logo" style="background:#059669;" title="بله">
                                <svg viewBox="0 0 24 24" width="22" height="22" fill="#fff"><path d="M12 2.5C6.75 2.5 2.5 6.4 2.5 11.2c0 2.55 1.2 4.85 3.12 6.44L4.7 21.5l3.9-1.8c1.06.33 2.2.5 3.4.5 5.25 0 9.5-3.9 9.5-8.7S17.25 2.5 12 2.5zm3.3 10.65c-.58 1.22-1.82 2.05-3.3 2.05-1.95 0-3.55-1.48-3.55-3.35 0-1.15.6-2.17 1.53-2.77l1.15 1.67c-.42.28-.68.67-.68 1.1 0 .74.68 1.35 1.55 1.35.63 0 1.15-.31 1.41-.82l1.89.77z"/></svg>
                            </div>
                        @else
                            <div class="logo" style="background:{{ $__cpPri }};">{{ strtoupper(substr($item->platform_key, 0, 4)) }}</div>
                        @endif
                        <div>
                            <div style="font-weight:bold;font-size:14px;">{{ $item->label }}</div>
                            <div dir="ltr" style="font-size:12px;color:#64748b;margin-top:2px;">{{ $item->url }}</div>
                        </div>
                    </div>
                    <span style="font-size:12px;color:{{ $__cpPri }};font-weight:bold;">ورود به گفتگو ↗</span>
                </a>
            @endif
        @empty
            <p class="sub">در حال حاضر شماره یا پیام‌رسان فعالی ثبت نشده است.</p>
        @endforelse
    @endif
</div>
</body>
</html>
