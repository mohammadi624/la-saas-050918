@php
    $contract = \App\Modules\Auth\Support\SazehAuthBridge::resolveContract();
    $siteName = $siteName ?? $contract['siteName'];
    $logoUrl = $logoUrl ?? ($contract['logoUrl'] ?? '');
    $termsTitle = $termsTitle ?? $contract['termsTitle'];
    $termsText = $termsText ?? $contract['termsText'];
    $colorTheme = $colorTheme ?? ($contract['colorTheme'] ?? 'cobalt');

    $accentMap = [
        'cobalt' => ['accent' => '#1d4ed8', 'btnBg' => '#1e3a8a', 'soft' => '#eff6ff'],
        'emerald' => ['accent' => '#047857', 'btnBg' => '#065f46', 'soft' => '#ecfdf5'],
        'indigo' => ['accent' => '#4338ca', 'btnBg' => '#312e81', 'soft' => '#eef2ff'],
        'ocean' => ['accent' => '#0369a1', 'btnBg' => '#0c4a6e', 'soft' => '#f0f9ff'],
    ];
    $t = !empty($contract['themePalette']) ? $contract['themePalette'] : ($accentMap[$colorTheme] ?? $accentMap['cobalt']);
    $clauses = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $termsText) ?: [])));
@endphp
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $termsTitle }} — {{ $siteName }}</title>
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
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: var(--font-ui);
            font-size: var(--fs-body);
            background: radial-gradient(circle at top right, {{ $t['soft'] }}, #f1f5f9 55%);
            color: #0f172a;
            padding: 32px 18px 48px;
        }
        .terms-shell {
            max-width: 780px;
            margin: 0 auto;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.06);
        }
        .terms-head {
            padding: 24px 28px;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            background: #fcfdff;
        }
        .brand-wrap {
            display: inline-flex;
            align-items: center;
            gap: 12px;
        }
        .brand-logo {
            width: 42px;
            height: 42px;
            border-radius: 11px;
            background: {{ $t['btnBg'] }};
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            flex-shrink: 0;
        }
        .brand-logo.has-img { background: #ffffff; border: 1px solid #e2e8f0; padding: 3px; }
        .brand-logo img { width: 100%; height: 100%; object-fit: contain; display: block; }
        .brand-name { font-size: var(--fs-h3); font-weight: 800; color: #0f172a; }
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 9px 16px;
            border-radius: 10px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            color: #1e293b;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            transition: background .15s, border-color .15s;
        }
        .back-link:hover { background: #f8fafc; border-color: #94a3b8; }
        .terms-body {
            padding: 30px 28px;
        }
        h1 {
            margin: 0 0 10px;
            font-size: var(--fs-h1);
            font-weight: 800;
            color: #0f172a;
            line-height: 1.45;
        }
        .terms-sub {
            margin: 0 0 24px;
            font-size: 13.5px;
            color: #334155;
            line-height: 1.8;
        }
        .clauses {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .clause-item {
            padding: 15px 18px;
            border-radius: 12px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            font-size: 14px;
            font-weight: 500;
            color: #1e293b;
            line-height: 2;
        }
        .terms-foot {
            padding: 20px 28px;
            border-top: 1px solid #e2e8f0;
            background: #f8fafc;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .foot-note { font-size: 12.5px; color: #475569; font-weight: 600; }
        .cta-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px 20px;
            border-radius: 10px;
            background: {{ $t['btnBg'] }};
            color: #ffffff;
            font-size: var(--fs-btn);
            font-weight: 700;
            text-decoration: none;
        }
        .cta-btn:hover { opacity: 0.94; }
    </style>
</head>
<body>
    <article class="terms-shell">
        <header class="terms-head">
            <div class="brand-wrap">
                <div class="brand-logo {{ $logoUrl !== '' ? 'has-img' : '' }}" aria-hidden="true">
                    @if($logoUrl !== '')
                        <img src="{{ $logoUrl }}" alt="{{ $siteName }}">
                    @else
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    @endif
                </div>
                <span class="brand-name">{{ $siteName }}</span>
            </div>
            <a href="{{ url('/login') }}" class="back-link">→ بازگشت به صفحه ورود</a>
        </header>

        <div class="terms-body">
            <h1>{{ $termsTitle }}</h1>
            <p class="terms-sub">لطفاً پیش از ورود و استفاده از خدمات {{ $siteName }}، مفاد زیر را با دقت مطالعه فرمایید.</p>

            <div class="clauses">
                @forelse($clauses as $clause)
                    <div class="clause-item">{{ $clause }}</div>
                @empty
                    <div class="clause-item">قوانین و شرایط عمومی استفاده از خدمات {{ $siteName }} در این بخش قابل ویرایش است.</div>
                @endforelse
            </div>
        </div>

        <footer class="terms-foot">
            <span class="foot-note">{{ $siteName }} · قوانین قابل ویرایش از بخش تنظیمات پلتفرم</span>
            <a href="{{ url('/login') }}" class="cta-btn">تایید و بازگشت به ورود</a>
        </footer>
    </article>
</body>
</html>
