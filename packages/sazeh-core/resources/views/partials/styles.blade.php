@php
    if (!function_exists('sazeh_norm_hex')) {
        function sazeh_norm_hex($val, string $fallback): string {
            $val = trim((string) $val);
            if (preg_match('/^#?([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $val, $m)) {
                $h = $m[1];
                if (strlen($h) === 3) {
                    $h = $h[0].$h[0].$h[1].$h[1].$h[2].$h[2];
                }
                return '#' . strtolower($h);
            }
            return $fallback;
        }
    }
    if (!function_exists('sazeh_hex_rgb')) {
        function sazeh_hex_rgb(string $hex): array {
            $h = ltrim(sazeh_norm_hex($hex, '#3157c8'), '#');
            return [hexdec(substr($h, 0, 2)), hexdec(substr($h, 2, 2)), hexdec(substr($h, 4, 2))];
        }
    }
    if (!function_exists('sazeh_mix_hex')) {
        function sazeh_mix_hex(string $hexA, string $hexB, float $weightB): string {
            [$r1, $g1, $b1] = sazeh_hex_rgb($hexA);
            [$r2, $g2, $b2] = sazeh_hex_rgb($hexB);
            $w = max(0.0, min(1.0, $weightB));
            $r = (int) round($r1 * (1 - $w) + $r2 * $w);
            $g = (int) round($g1 * (1 - $w) + $g2 * $w);
            $b = (int) round($b1 * (1 - $w) + $b2 * $w);
            return sprintf('#%02x%02x%02x', $r, $g, $b);
        }
    }
    if (!function_exists('sazeh_contrast_on')) {
        function sazeh_contrast_on(string $hex): string {
            [$r, $g, $b] = sazeh_hex_rgb($hex);
            $lum = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255.0;
            return $lum > 0.62 ? '#0f172a' : '#ffffff';
        }
    }
    $__pri = sazeh_norm_hex($color ?? null, '#3157c8');
    $__side = sazeh_norm_hex($sidebar ?? null, '#141d3b');
    [$__pr, $__pg, $__pb] = sazeh_hex_rgb($__pri);
    $__priHover = sazeh_mix_hex($__pri, '#000000', 0.18);
    $__priDark = sazeh_mix_hex($__pri, '#0f172a', 0.28);
    $__priSoft = sazeh_mix_hex($__pri, '#ffffff', 0.90);
    $__priSoftBorder = sazeh_mix_hex($__pri, '#ffffff', 0.72);
    $__priRing = "rgba({$__pr}, {$__pg}, {$__pb}, 0.18)";
    $__priShadow = "rgba({$__pr}, {$__pg}, {$__pb}, 0.30)";
    $__priOn = sazeh_contrast_on($__pri);
    $__side2 = sazeh_mix_hex($__side, '#020617', 0.32);
    $__sideAccent = sazeh_mix_hex($__side, $__pri, 0.22);
    $__uiFontKey = strtolower(trim((string) ($uiFont ?? config('sazeh.ui_font', 'vazirmatn')), " \t\n\r\0\x0B\"\x27"));
    if (!in_array($__uiFontKey, ['vazirmatn', 'sahel', 'shabnam'], true)) {
        $__uiFontKey = 'vazirmatn';
    }
    $__fontStack = match ($__uiFontKey) {
        'sahel' => "'Sahel', 'Vazirmatn', Tahoma, system-ui, sans-serif",
        'shabnam' => "'Shabnam', 'Vazirmatn', Tahoma, system-ui, sans-serif",
        default => "'Vazirmatn', Tahoma, system-ui, sans-serif",
    };
    $__fsDefaults = [
        'h1' => 19.0, 'h2' => 16.0, 'h3' => 14.5,
        'menu' => 13.5, 'submenu' => 13.0, 'input' => 14.0,
        'body' => 14.0, 'label' => 13.0, 'btn' => 13.5, 'sm' => 12.5,
    ];
    $__fsCfg = is_array($uiFontSizes ?? null) ? $uiFontSizes : (array) config('sazeh.ui_font_sizes', []);
    $__fsResolved = [];
    foreach ($__fsDefaults as $__fk => $__fDef) {
        $__rawFs = $__fsCfg[$__fk] ?? $__fDef;
        $__fsResolved[$__fk] = round(max(10.5, min(28.0, is_numeric($__rawFs) ? (float) $__rawFs : $__fDef)), 1);
    }
@endphp
<style>
:root{
    --bg:#f3f6fb;
    --card:#ffffff;
    --ink:#0f172a;
    --muted:#64748b;
    --line:#e2e8f0;
    --pri:{{ $__pri }};
    --pri-hover:{{ $__priHover }};
    --pri-dark:{{ $__priDark }};
    --pri2:{{ $__priSoft }};
    --pri-soft-border:{{ $__priSoftBorder }};
    --pri-ring:{{ $__priRing }};
    --pri-shadow:{{ $__priShadow }};
    --pri-on:{{ $__priOn }};
    --side:{{ $__side }};
    --side-2:{{ $__side2 }};
    --side-accent:{{ $__sideAccent }};
    --ok:#059669;
    --oks:#ecfdf5;
    --no:#dc2626;
    --nos:#fef2f2;
    --warn:#b45309;
    --warns:#fffbeb;
    --r:14px;
    --shadow-sm:0 1px 2px rgba(15,23,42,.04),0 2px 8px rgba(15,23,42,.03);
    --shadow-md:0 6px 20px rgba(15,23,42,.06);
    --font-ui:{!! $__fontStack !!};
    --fs-h1:{{ $__fsResolved['h1'] }}px;
    --fs-h2:{{ $__fsResolved['h2'] }}px;
    --fs-h3:{{ $__fsResolved['h3'] }}px;
    --fs-menu:{{ $__fsResolved['menu'] }}px;
    --fs-submenu:{{ $__fsResolved['submenu'] }}px;
    --fs-body:{{ $__fsResolved['body'] }}px;
    --fs-label:{{ $__fsResolved['label'] }}px;
    --fs-input:{{ $__fsResolved['input'] }}px;
    --fs-btn:{{ $__fsResolved['btn'] }}px;
    --fs-sm:{{ $__fsResolved['sm'] }}px;
}
*{box-sizing:border-box}
html,body{margin:0;padding:0}
body{
    background:var(--bg);
    color:var(--ink);
    font-family:var(--font-ui);
    font-size:var(--fs-body);
    line-height:1.85;
    overflow-x:hidden;
    -webkit-font-smoothing:antialiased;
    -moz-osx-font-smoothing:grayscale;
}
h1{font-size:var(--fs-h1);font-weight:800;line-height:1.45}
h2{font-size:var(--fs-h2);font-weight:800;line-height:1.5}
h3{font-size:var(--fs-h3);font-weight:700;line-height:1.5}
a{color:var(--pri)}
button,input,select,textarea{font-family:var(--font-ui);color:inherit}
.ic{width:18px;height:18px;flex:none;display:inline-block;vertical-align:middle}

/* چیدمان اصلی و وضعیت‌های باز/بسته/مخفی منوی سمت راست */
.app{
    display:grid;
    grid-template-columns:268px minmax(0,1fr);
    min-height:100vh;
    transition:grid-template-columns .24s cubic-bezier(.4,0,.2,1);
}
body.side-compact .app{
    grid-template-columns:76px minmax(0,1fr);
}
body.side-hidden .app{
    grid-template-columns:0 minmax(0,1fr);
}

/* سایدبار سمت راست */
aside.side{
    background:linear-gradient(180deg, rgba(255,255,255,.04) 0%, rgba(255,255,255,0) 36%), var(--side);
    color:#cbd5e1;
    padding:14px 12px 20px;
    position:sticky;
    top:0;
    height:100vh;
    overflow-y:auto;
    overflow-x:hidden;
    border-left:1px solid rgba(255,255,255,.07);
    transition:width .24s ease, opacity .2s ease, padding .24s ease;
    z-index:30;
}
aside.side::-webkit-scrollbar{width:5px}
aside.side::-webkit-scrollbar-thumb{background:rgba(255,255,255,.14);border-radius:99px}
body.side-hidden aside.side{
    width:0 !important;
    padding:0 !important;
    border:0 !important;
    opacity:0;
    pointer-events:none;
    overflow:hidden;
}

.side-hd{
    display:flex;
    align-items:flex-start;
    justify-content:space-between;
    gap:8px;
    padding:4px 4px 14px;
    border-bottom:1px solid rgba(255,255,255,.09);
    margin-bottom:12px;
}
.brand{
    display:flex;
    gap:10px;
    align-items:center;
    color:#fff;
    font-weight:700;
    min-width:0;
    flex:1;
}
.brand .logo{
    width:38px;
    height:38px;
    border-radius:11px;
    background:linear-gradient(135deg, var(--pri), var(--pri-hover));
    box-shadow:0 4px 12px var(--pri-shadow);
    display:grid;
    place-items:center;
    flex:none;
    color:var(--pri-on);
}
.brand-text{min-width:0;flex:1}
.brand-title{
    font-size:var(--fs-h3);
    font-weight:800;
    color:#fff;
    white-space:nowrap;
    overflow:hidden;
    text-overflow:ellipsis;
    line-height:1.45;
}
.brand small{
    display:block;
    font-weight:500;
    color:#94a3b8;
    font-size:12px;
    white-space:nowrap;
    overflow:hidden;
    text-overflow:ellipsis;
    line-height:1.5;
}
.side-compact-btn{
    width:30px;
    height:30px;
    border-radius:8px;
    border:1px solid rgba(255,255,255,.12);
    background:rgba(255,255,255,.06);
    color:#cbd5e1;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    cursor:pointer;
    flex:none;
    transition:background .15s, color .15s, transform .2s;
}
.side-compact-btn:hover{
    background:rgba(255,255,255,.14);
    color:#fff;
}
body.side-compact .side-compact-btn svg{transform:rotate(180deg)}

/* آیتم‌های منوی سایدبار */
.mi{
    display:flex;
    gap:10px;
    align-items:center;
    padding:8px 11px;
    border-radius:10px;
    color:#cbd5e1;
    text-decoration:none;
    margin:2px 0;
    font-size:var(--fs-menu);
    font-weight:600;
    line-height:1.6;
    position:relative;
    transition:background .16s, color .16s, transform .12s;
}
.mi .ic{opacity:.86;transition:opacity .16s, transform .16s}
.mi:hover{background:rgba(255,255,255,.08);color:#fff}
.mi:hover .ic{opacity:1}
.mi.on{
    background:linear-gradient(135deg, var(--pri), var(--pri-hover));
    color:var(--pri-on);
    font-weight:700;
    box-shadow:0 4px 12px var(--pri-shadow);
}
.mi.on .ic{opacity:1}
.mi-ext{margin-right:auto;width:14px;height:14px;opacity:.65}

details.mg{margin-top:6px}
details.mg>summary{
    display:flex;
    gap:9px;
    align-items:center;
    padding:8px 11px;
    border-radius:10px;
    cursor:pointer;
    color:#e2e8f0;
    font-size:var(--fs-menu);
    font-weight:700;
    line-height:1.6;
    list-style:none;
    transition:background .15s;
}
details.mg>summary::-webkit-details-marker{display:none}
details.mg>summary:hover{background:rgba(255,255,255,.06)}
.mg-chev{
    margin-right:auto;
    width:15px;
    height:15px;
    opacity:.65;
    transition:transform .2s ease;
    flex:none;
}
details.mg[open]>summary .mg-chev{transform:rotate(180deg)}
.sub{
    margin:3px 14px 4px 0;
    border-right:1px solid rgba(255,255,255,.11);
    padding-right:8px;
}
.sub .mi{
    font-size:var(--fs-submenu);
    font-weight:500;
    padding:7px 11px;
}
.sub .mi.on{
    font-weight:700;
}

/* حالت فشرده (فقط آیکن) سایدبار */
body.side-compact aside.side{padding:14px 9px}
body.side-compact .side-hd{flex-direction:column;align-items:center;gap:10px;padding-bottom:12px}
body.side-compact .brand{justify-content:center}
body.side-compact .brand-text{display:none}
body.side-compact .mi{justify-content:center;padding:10px 8px}
body.side-compact .mi span,
body.side-compact .mi-ext,
body.side-compact details.mg>summary span,
body.side-compact .mg-chev{display:none}
body.side-compact details.mg>summary{justify-content:center;padding:9px 8px;opacity:.7}
body.side-compact .sub{margin:4px 0 0;border-right:0;padding-right:0;border-top:1px solid rgba(255,255,255,.08);padding-top:4px}

/* بخش اصلی و منوی بالای داشبورد */
.main{min-width:0;display:flex;flex-direction:column}
.top{
    display:flex;
    gap:10px;
    align-items:center;
    justify-content:space-between;
    background:rgba(255,255,255,.92);
    backdrop-filter:blur(10px);
    -webkit-backdrop-filter:blur(10px);
    border-bottom:1px solid var(--line);
    padding:9px 20px;
    min-height:60px;
    position:sticky;
    top:0;
    z-index:20;
    box-shadow:0 1px 3px rgba(15,23,42,.03);
}
.top-right{
    display:flex;
    align-items:center;
    gap:10px;
    min-width:0;
    flex:1;
}
.top-left{
    display:flex;
    align-items:center;
    gap:8px;
    flex-shrink:0;
}
.side-toggle-btn{
    height:36px;
    padding:0 10px;
    border-radius:10px;
    border:1px solid var(--line);
    background:#fff;
    color:var(--ink);
    display:inline-flex;
    align-items:center;
    gap:6px;
    font-size:var(--fs-submenu);
    font-weight:700;
    cursor:pointer;
    flex:none;
    transition:background .15s, border-color .15s, color .15s;
}
.side-toggle-btn:hover{
    background:#f8fafc;
    border-color:#cbd5e1;
    color:var(--pri);
}
.top-nav{
    display:flex;
    align-items:center;
    gap:4px;
    overflow-x:auto;
    scrollbar-width:none;
    padding:2px 0;
    min-width:0;
}
.top-nav::-webkit-scrollbar{display:none}
.top-nav-link{
    display:inline-flex;
    align-items:center;
    gap:6px;
    padding:6px 11px;
    border-radius:9px;
    text-decoration:none;
    color:#475569;
    font-size:var(--fs-submenu);
    font-weight:600;
    white-space:nowrap;
    border:1px solid transparent;
    transition:background .15s, color .15s, border-color .15s;
}
.top-nav-link .ic{width:15px;height:15px;opacity:.8}
.top-nav-link:hover{
    background:#f1f5f9;
    color:var(--ink);
}
.top-nav-link.on{
    background:var(--pri2);
    color:var(--pri);
    border-color:var(--pri-soft-border);
    font-weight:700;
}
.top-nav-link.on .ic{opacity:1}

.ctx-switch{
    display:inline-flex;
    align-items:center;
    gap:6px;
    background:#f8fafc;
    border:1px solid var(--line);
    border-radius:10px;
    padding:3px 9px 3px 4px;
}
.ctx-switch select{
    border:0;
    background:transparent;
    font-size:var(--fs-submenu);
    font-weight:700;
    padding:3px 4px;
    cursor:pointer;
}
.ctx-switch select:focus{outline:none}
.user-chip{
    display:inline-flex;
    align-items:center;
    gap:7px;
    padding:4px 10px 4px 12px;
    border-radius:999px;
    background:#f8fafc;
    border:1px solid var(--line);
    font-size:var(--fs-submenu);
    font-weight:700;
    color:var(--ink);
    text-decoration:none;
}
.user-avatar{
    width:24px;
    height:24px;
    border-radius:999px;
    background:var(--pri);
    color:var(--pri-on);
    display:inline-grid;
    place-items:center;
    font-size:12px;
    font-weight:800;
}
.btn-logout{
    height:34px;
    padding:0 11px;
    border-radius:10px;
    border:1px solid #fecaca;
    background:#fff5f5;
    color:#b91c1c;
    font-size:var(--fs-submenu);
    font-weight:700;
    display:inline-flex;
    align-items:center;
    gap:6px;
    cursor:pointer;
    transition:background .15s, border-color .15s;
}
.btn-logout:hover{
    background:#fee2e2;
    border-color:#fca5a5;
}

/* محتوا و کارت‌ها */
.content{
    padding:22px 24px 32px;
    max-width:1340px;
    width:100%;
    margin:0 auto;
    transition:opacity .15s ease;
}
.page-hd{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:12px;
    flex-wrap:wrap;
    margin-bottom:18px;
}
.page-hd-title{
    display:flex;
    align-items:center;
    gap:10px;
}
.page-hd-ic{
    width:38px;
    height:38px;
    border-radius:11px;
    background:var(--pri2);
    color:var(--pri);
    border:1px solid var(--pri-soft-border);
    display:inline-grid;
    place-items:center;
    flex:none;
}
.page-hd h1{font-size:var(--fs-h1);font-weight:800;margin:0;color:var(--ink);line-height:1.45}
.page-hd-meta{
    display:inline-flex;
    align-items:center;
    gap:6px;
    padding:5px 12px;
    border-radius:999px;
    background:#fff;
    border:1px solid var(--line);
    color:var(--muted);
    font-size:var(--fs-sm);
    font-weight:600;
}

.card{
    background:var(--card);
    border:1px solid var(--line);
    border-radius:var(--r);
    padding:20px;
    margin-bottom:16px;
    box-shadow:var(--shadow-sm);
}
.card h2{
    font-size:var(--fs-h2);
    font-weight:800;
    line-height:1.5;
    margin:0 0 8px;
    display:flex;
    align-items:center;
    gap:8px;
    color:var(--ink);
}
.card-ic{
    width:28px;
    height:28px;
    border-radius:8px;
    background:#f1f5f9;
    color:var(--pri);
    display:inline-grid;
    place-items:center;
    flex:none;
}
.muted{color:var(--muted)}
.small{font-size:var(--fs-sm)}
.desc{color:var(--muted);font-size:var(--fs-sm);margin:0 0 12px;line-height:1.75}
.hd{display:flex;gap:10px;align-items:flex-start;flex-wrap:wrap;margin-bottom:12px}.hd>div:first-child{margin-left:auto}
.grid{display:grid;gap:16px}.g2{grid-template-columns:1fr 1fr}.g4{grid-template-columns:repeat(4,1fr)}.g75{grid-template-columns:7fr 5fr}

/* کارت‌های آمار (KPI) */
.stat{
    background:var(--card);
    border:1px solid var(--line);
    border-radius:var(--r);
    padding:16px 18px;
    box-shadow:var(--shadow-sm);
    position:relative;
    overflow:hidden;
    transition:transform .16s ease, box-shadow .16s ease, border-color .16s ease;
}
.stat::before{
    content:'';
    position:absolute;
    top:0;
    right:0;
    left:0;
    height:3px;
    background:var(--stat-accent, var(--pri));
    opacity:.85;
}
.stat:hover{
    transform:translateY(-2px);
    box-shadow:var(--shadow-md);
    border-color:#cbd5e1;
}
.stat-top{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:10px;
    margin-bottom:6px;
}
.stat-ic{
    width:38px;
    height:38px;
    border-radius:11px;
    background:var(--stat-bg, var(--pri2));
    color:var(--stat-accent, var(--pri));
    display:inline-grid;
    place-items:center;
    flex:none;
}
.stat b{
    display:block;
    font-size:23px;
    font-weight:800;
    line-height:1.25;
    font-variant-numeric:tabular-nums;
    color:var(--ink);
}
.stat span{color:var(--muted);font-size:var(--fs-sm);font-weight:600}

/* دکمه‌ها، جداول و ورودی‌ها */
.btn{
    border:1px solid var(--line);
    background:#fff;
    border-radius:9px;
    padding:6px 13px;
    cursor:pointer;
    display:inline-flex;
    gap:6px;
    align-items:center;
    white-space:nowrap;
    text-decoration:none;
    color:var(--ink);
    font-family:var(--font-ui);
    font-size:var(--fs-btn);
    font-weight:600;
    transition:background .15s, border-color .15s;
}
.btn:hover{background:#f8fafc;border-color:#cbd5e1}
.btn.pri{background:var(--pri);border-color:var(--pri);color:var(--pri-on)}.btn.pri:hover{filter:brightness(.93)}
.btn.dng{color:var(--no)}.btn.sm{padding:4px 10px;font-size:var(--fs-sm);border-radius:8px}
.btn:disabled{opacity:.4;cursor:not-allowed}
table{width:100%;border-collapse:collapse}
th,td{padding:10px 12px;border-bottom:1px solid var(--line);text-align:right;vertical-align:middle;font-size:var(--fs-body)}
th{font-size:var(--fs-sm);color:var(--muted);font-weight:700;background:#f8fafc}
.tw{overflow:auto;border:1px solid var(--line);border-radius:12px;background:#fff}
.b{display:inline-block;font-size:var(--fs-sm);border-radius:999px;padding:2px 9px;font-weight:700;white-space:nowrap}
.b-ok{background:var(--oks);color:var(--ok)}.b-no{background:var(--nos);color:var(--no)}.b-warn{background:var(--warns);color:var(--warn)}.b-pri{background:var(--pri2);color:var(--pri)}.b-mut{background:#f1f5f9;color:var(--muted)}
code{direction:ltr;unicode-bidi:isolate;font-family:Consolas,monospace;font-size:12px;background:#f1f5f9;border-radius:6px;padding:1px 6px}
input[type=text],input[type=password],input[type=email],input[type=tel],input[type=number]:not(.pc-fs-num):not(.pp-step-val),input[type=url],input[type=search],select,textarea{
    border:1px solid var(--line);
    border-radius:9px;
    padding:8px 12px;
    background:#fff;
    font-family:var(--font-ui);
    font-size:var(--fs-input);
    line-height:1.6;
    min-width:0;
}
input::placeholder,textarea::placeholder{font-family:var(--font-ui);font-size:var(--fs-sm);color:#94a3b8}
input:focus,select:focus,textarea:focus{outline:2px solid var(--pri-ring);border-color:var(--pri)}
label.f{display:block;margin-bottom:10px}label.f>span{display:block;font-size:var(--fs-label);color:var(--muted);margin-bottom:4px;font-weight:700}
label.f input,label.f select{width:100%}
.row{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.alert{
    display:flex;
    align-items:flex-start;
    gap:11px;
    padding:12px 14px;
    border-radius:14px;
    margin:0 0 14px;
    font-size:var(--fs-submenu);
    font-weight:600;
    border:1px solid transparent;
    border-right-width:4px;
    box-shadow:0 4px 14px rgba(15,23,42,.05);
    animation:szAlertIn .2s ease-out;
}
@keyframes szAlertIn{from{opacity:0;transform:translateY(-4px)}to{opacity:1;transform:translateY(0)}}
.alert-ic{
    width:30px;height:30px;border-radius:9px;
    display:inline-grid;place-items:center;flex:none;margin-top:1px;
    background:rgba(255,255,255,.72);
}
.alert-body{flex:1;min-width:0;line-height:1.75}
.alert-title{font-weight:800;margin-bottom:3px}
.alert-list{margin:4px 0 0;padding-right:18px}
.alert-close{
    border:0;background:transparent;color:currentColor;opacity:.65;
    width:26px;height:26px;border-radius:8px;font-size:18px;line-height:1;
    cursor:pointer;display:grid;place-items:center;flex:none;transition:background .15s,opacity .15s;
}
.alert-close:hover{opacity:1;background:rgba(15,23,42,.08)}
.alert.no{background:linear-gradient(135deg,#fff5f5,#fef2f2);color:#991b1b;border-color:#fecaca;border-right-color:#dc2626}
.alert.no .alert-ic{color:#dc2626;border:1px solid #fecaca}
.alert.ok{background:linear-gradient(135deg,#f0fdf4,#ecfdf5);color:#065f46;border-color:#a7f3d0;border-right-color:#059669}
.alert.ok .alert-ic{color:#059669;border:1px solid #a7f3d0}
.alert.info{background:linear-gradient(135deg,#f8fafc,var(--pri2));color:var(--pri);border-color:var(--pri-soft-border);border-right-color:var(--pri)}
.alert.info .alert-ic{color:var(--pri);border:1px solid var(--pri-soft-border)}
.alert.warn{background:linear-gradient(135deg,#fffbeb,#fef3c7);color:#92400e;border-color:#fde68a;border-right-color:#d97706}
.alert.warn .alert-ic{color:#d97706;border:1px solid #fde68a}

/* پنجره تایید زیبا (جایگزین confirm پیش‌فرض مرورگر) */
.sz-modal-backdrop{
    position:fixed;inset:0;z-index:9990;
    background:rgba(15,23,42,.52);
    backdrop-filter:blur(4px);
    display:none;align-items:center;justify-content:center;padding:18px;
}
.sz-modal-backdrop.open{display:flex;animation:szFadeIn .16s ease-out}
@keyframes szFadeIn{from{opacity:0}to{opacity:1}}
.sz-modal-card{
    width:min(440px,100%);
    background:#fff;border:1px solid var(--line);border-radius:18px;
    box-shadow:0 24px 64px rgba(15,23,42,.26);
    overflow:hidden;
    animation:szModalPop .18s cubic-bezier(.16,1,.3,1);
}
@keyframes szModalPop{from{opacity:0;transform:scale(.95) translateY(8px)}to{opacity:1;transform:scale(1) translateY(0)}}
.sz-modal-hd{
    padding:16px 18px 12px;display:flex;align-items:center;gap:12px;
    border-bottom:1px solid #f1f5f9;
}
.sz-modal-ic{
    width:42px;height:42px;border-radius:12px;flex:none;
    display:inline-grid;place-items:center;
    background:#fef2f2;color:#dc2626;border:1px solid #fecaca;
}
.sz-modal-card.is-warn .sz-modal-ic{background:#fffbeb;color:#d97706;border-color:#fde68a}
.sz-modal-card.is-info .sz-modal-ic{background:var(--pri2);color:var(--pri);border-color:var(--pri-soft-border)}
.sz-modal-title{font-size:15px;font-weight:800;color:var(--ink);margin:0}
.sz-modal-sub{font-size:12px;color:var(--muted);margin-top:2px}
.sz-modal-body{padding:15px 18px;font-size:14px;color:#334155;line-height:1.85}
.sz-modal-ft{
    padding:12px 18px 16px;background:#f8fafc;border-top:1px solid #f1f5f9;
    display:flex;align-items:center;justify-content:flex-end;gap:8px;
}
.sz-modal-btn{
    height:38px;padding:0 16px;border-radius:10px;border:1px solid var(--line);
    font-family:var(--font-ui);font-size:13.5px;font-weight:700;cursor:pointer;
    display:inline-flex;align-items:center;gap:6px;transition:all .15s ease;
}
.sz-modal-btn-cancel{background:#fff;color:#475569}
.sz-modal-btn-cancel:hover{background:#f1f5f9;color:#0f172a}
.sz-modal-btn-ok{background:#dc2626;border-color:#dc2626;color:#fff}
.sz-modal-btn-ok:hover{background:#b91c1c;border-color:#b91c1c}
.sz-modal-card.is-warn .sz-modal-btn-ok{background:#d97706;border-color:#d97706}
.sz-modal-card.is-warn .sz-modal-btn-ok:hover{background:#b45309;border-color:#b45309}
.sz-modal-card.is-info .sz-modal-btn-ok{background:var(--pri);border-color:var(--pri)}

/* اعلان‌های شناور (Toast) */
.sz-toast-stack{
    position:fixed;bottom:18px;left:18px;z-index:9995;
    display:flex;flex-direction:column;gap:9px;
    width:min(370px,calc(100vw - 32px));pointer-events:none;
}
.sz-toast{
    pointer-events:auto;
    display:flex;align-items:flex-start;gap:10px;
    padding:12px 14px;border-radius:14px;
    background:#0f172a;color:#f8fafc;
    border:1px solid rgba(255,255,255,.12);
    box-shadow:0 16px 38px rgba(15,23,42,.28);
    font-size:13px;font-weight:600;line-height:1.7;
    animation:szToastIn .22s cubic-bezier(.16,1,.3,1);
    transition:opacity .2s ease,transform .2s ease;
}
@keyframes szToastIn{from{opacity:0;transform:translateY(12px)}to{opacity:1;transform:translateY(0)}}
.sz-toast.is-ok{background:#064e3b;border-color:#10b981;color:#ecfdf5}
.sz-toast.is-no{background:#7f1d1d;border-color:#ef4444;color:#fef2f2}
.sz-toast.is-warn{background:#78350f;border-color:#f59e0b;color:#fffbeb}
.sz-toast-ic{width:24px;height:24px;border-radius:8px;display:grid;place-items:center;flex:none;background:rgba(255,255,255,.14);margin-top:1px}
.sz-toast-msg{flex:1;min-width:0}
.sz-toast-x{border:0;background:transparent;color:#fff;opacity:.7;cursor:pointer;font-size:16px;padding:0 4px;line-height:1}
.sz-toast-x:hover{opacity:1}
.node{display:flex;align-items:center;gap:6px;padding:7px 10px;border:1px solid var(--line);border-radius:10px;margin:4px 0;background:#fff;flex-wrap:wrap}
.node.sel{border-color:var(--pri);box-shadow:0 0 0 2px var(--pri-ring)}.node.off{opacity:.55}
.kids{margin-right:24px;border-right:2px dashed var(--line);padding-right:8px}
.node .acts{margin-right:auto;display:flex;gap:3px}.node form{display:inline}
.trace li{margin:4px 0}.trace .chosen{color:var(--ok);font-weight:700}.trace .rejected{color:var(--no)}.trace .skipped,.trace .empty{color:#94a3b8}
.mx td.c,.mx th.c{text-align:center}
.pager{display:flex;gap:6px;margin-top:10px}
.side-backdrop{display:none}

@media (max-width:1120px){
    .g2,.g75{grid-template-columns:1fr}
    .g4{grid-template-columns:1fr 1fr}
    .top-nav{display:none}
}
@media (max-width:860px){
    .app,body.side-compact .app,body.side-hidden .app{grid-template-columns:1fr}
    aside.side{
        position:fixed;
        right:-290px;
        width:272px !important;
        padding:14px 12px !important;
        opacity:1 !important;
        pointer-events:auto !important;
        z-index:50;
        transition:right .22s ease;
    }
    aside.side.open{right:0;box-shadow:-12px 0 32px rgba(15,23,42,.35)}
    .side-backdrop.show{
        display:block;
        position:fixed;
        inset:0;
        background:rgba(15,23,42,.45);
        backdrop-filter:blur(2px);
        z-index:45;
    }
    .side-compact-btn{display:none}
    .content{padding:16px 14px}
    .top{padding:8px 12px}
    .user-chip .user-name-txt{display:none}
}
@media (max-width:520px){
    .g4{grid-template-columns:1fr}
}

/* auth */
.auth{min-height:100vh;display:grid;place-items:center;padding:24px 16px;background:linear-gradient(135deg,var(--side),var(--pri) 60%,var(--side-2))}
.auth-card{background:#fff;border-radius:18px;width:min(420px,100%);padding:28px 26px;box-shadow:0 30px 60px rgba(0,0,0,.25)}
.auth-card h1{font-size:var(--fs-h1);text-align:center;margin:8px 0 2px}.auth-card .desc{text-align:center}
.auth-card .btn.pri{width:100%;justify-content:center;padding:9px;font-weight:700;font-size:var(--fs-btn);border-radius:10px}
.auth-card input{padding:9px 12px!important;border-radius:10px!important;font-family:var(--font-ui);font-size:var(--fs-input)}
.tabs{display:grid;grid-template-columns:1fr 1fr;background:#f1f4f9;border-radius:11px;padding:4px;margin:16px 0}
.tabs a{padding:7px;border-radius:8px;text-align:center;font-weight:600;color:var(--muted);text-decoration:none}
.tabs a.on{background:#fff;color:var(--ink);box-shadow:0 1px 4px rgba(0,0,0,.08)}
.otp{letter-spacing:10px;text-align:center;font-size:20px!important;direction:ltr;font-family:Consolas,monospace}
.ctx{display:flex;gap:10px;align-items:center;border:1px solid var(--line);border-radius:12px;padding:10px 12px;margin:8px 0;width:100%;background:#fff;text-align:right;cursor:pointer}
.ctx:hover:not(:disabled){border-color:var(--pri)}.ctx:disabled{opacity:.55;cursor:not-allowed}

/* پنل شخصی تنظیم فونت و اندازه برای هر کاربر */
.typo-wrap{position:relative;display:inline-flex;align-items:center}
.typo-btn{
    height:34px;padding:0 10px;border-radius:10px;border:1px solid var(--line);
    background:#fff;color:var(--ink);font-family:var(--font-ui);font-size:var(--fs-submenu);font-weight:700;
    display:inline-flex;align-items:center;gap:6px;cursor:pointer;white-space:nowrap;
    transition:background .15s,border-color .15s,color .15s;
}
.typo-btn:hover,.typo-btn[aria-expanded="true"]{background:var(--pri2);border-color:var(--pri-soft-border);color:var(--pri)}
.typo-badge-aa{
    display:inline-grid;place-items:center;width:22px;height:20px;border-radius:6px;
    background:var(--pri2);color:var(--pri);font-size:11.5px;font-weight:800;line-height:1;
}
.typo-pop{
    position:absolute;top:calc(100% + 8px);left:0;width:min(360px,92vw);
    background:#fff;border:1px solid var(--line);border-radius:14px;
    box-shadow:0 18px 42px rgba(15,23,42,.16);z-index:60;display:none;overflow:hidden;
}
.typo-pop.open{display:block;animation:typoPopIn .14s ease-out}
@keyframes typoPopIn{from{opacity:0;transform:translateY(-4px)}to{opacity:1;transform:translateY(0)}}
.typo-pop-hd{
    padding:11px 14px;border-bottom:1px solid var(--line);background:#f8fafc;
    display:flex;align-items:center;justify-content:space-between;gap:8px;
}
.typo-pop-hd strong{font-size:13.5px;font-weight:800;color:var(--ink)}
.typo-reset-btn{
    border:1px solid #cbd5e1;background:#fff;color:#334155;border-radius:8px;
    padding:4px 9px;font-family:var(--font-ui);font-size:12px;font-weight:700;cursor:pointer;
    display:inline-flex;align-items:center;gap:4px;
}
.typo-reset-btn:hover{background:#fef2f2;border-color:#fecaca;color:#b91c1c}
.typo-pop-body{padding:12px 14px;max-height:72vh;overflow-y:auto;display:grid;gap:11px}
.typo-sec-lbl{font-size:12px;font-weight:800;color:var(--muted);margin-bottom:5px;display:block}
.typo-fonts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:6px}
.typo-font-chip{
    border:1px solid var(--line);background:#f8fafc;color:var(--ink);border-radius:9px;
    padding:6px 9px;font-size:12.5px;font-weight:700;cursor:pointer;text-align:center;
    transition:all .14s ease;
}
.typo-font-chip:hover{border-color:var(--pri);background:#fff}
.typo-font-chip.is-on{background:var(--pri2);border-color:var(--pri);color:var(--pri);box-shadow:0 0 0 2px var(--pri-ring)}
.typo-rows{display:grid;gap:6px}
.typo-row{
    display:flex;align-items:center;justify-content:space-between;gap:8px;
    padding:6px 9px;border:1px solid #f1f5f9;border-radius:9px;background:#fcfdff;
}
.typo-row-name{font-size:12.5px;font-weight:700;color:var(--ink)}
.typo-stepper{display:inline-flex;align-items:center;gap:4px;background:#fff;border:1px solid var(--line);border-radius:8px;padding:2px}
.typo-step-btn{
    width:24px;height:24px;border:0;border-radius:6px;background:#f1f5f9;color:var(--ink);
    font-weight:800;font-size:14px;cursor:pointer;display:grid;place-items:center;line-height:1;
}
.typo-step-btn:hover{background:var(--pri);color:var(--pri-on)}
.typo-val{min-width:52px;text-align:center;font-size:13px;font-weight:800;color:#0f172a;font-variant-numeric:tabular-nums;direction:ltr;padding:0 4px}
@media (max-width:860px){.typo-btn-lbl{display:none}}
</style>
