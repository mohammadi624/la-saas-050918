@php
    $bridgeOk = class_exists(\App\Modules\Auth\Support\SazehAuthBridge::class);
    $contract = $bridgeOk ? \App\Modules\Auth\Support\SazehAuthBridge::resolveContract() : ['loginSettings' => []];
    $siteTitle = $siteTitle ?? (string) ($contract['loginSettings']['site_title'] ?? config('app.name', 'پلتفرم سازه'));
    $modeMap = [
        'saas_multi_tenant' => 'SaaS چندمستاجری',
        'single_owner' => 'تک‌مالک',
        'single_team' => 'تیم واحد',
        'marketplace' => 'مارکت‌پلیس',
    ];
    $modeTitle = $modeTitle ?? ($modeMap[$operatingMode ?? 'single_owner'] ?? (string) ($operatingMode ?? 'تک‌مالک'));
    $plugins = $plugins ?? [];
@endphp
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>انتخاب داشبورد مالک سایت — {{ $siteTitle }}</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css">
    <style>
        :root {
            --pri: #2563eb;
            --pri-hover: #1d4ed8;
            --bg: #0b1220;
            --surface: #111827;
            --surface-2: #0f172a;
            --line: #1f2937;
            --line-strong: #334155;
            --txt: #f8fafc;
            --muted: #94a3b8;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: 'Vazirmatn', Tahoma, sans-serif;
            background:
                radial-gradient(circle at top right, rgba(37, 99, 235, 0.16), transparent 42%),
                radial-gradient(circle at bottom left, rgba(16, 185, 129, 0.1), transparent 45%),
                var(--bg);
            color: var(--txt);
            line-height: 1.75;
        }
        .tabular-nums { font-variant-numeric: tabular-nums; }
        .mono { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; }
        .wrap { max-width: 960px; margin-inline: auto; padding-inline: 24px; }
        .topbar {
            border-bottom: 1px solid var(--line);
            background: rgba(17, 24, 39, 0.92);
            position: sticky;
            top: 0;
            z-index: 30;
        }
        .topbar-inner {
            min-height: 64px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            padding-block: 10px;
        }
        .brand { font-size: 16px; font-weight: 800; color: #fff; text-decoration: none; }
        .top-meta {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 12.5px;
            color: var(--muted);
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            min-height: 42px;
            padding: 8px 18px;
            border-radius: 10px;
            border: 1px solid var(--line-strong);
            background: var(--surface-2);
            color: var(--txt);
            font-family: inherit;
            font-size: 13.5px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            white-space: nowrap;
        }
        .btn:hover { border-color: #60a5fa; color: #fff; }
        .btn-pri { background: var(--pri); border-color: var(--pri); color: #fff; }
        .btn-pri:hover { background: var(--pri-hover); }
        .btn-ghost { background: transparent; min-height: 38px; padding: 6px 14px; font-size: 13px; }
        .main { padding-block: 42px 64px; }
        .hero { margin-bottom: 28px; }
        .hero h1 { margin: 0 0 6px; font-size: clamp(1.35rem, 2.4vw, 1.8rem); font-weight: 800; color: #fff; }
        .hero p { margin: 0; font-size: 13.5px; color: var(--muted); max-width: 62ch; }
        .alert { padding: 12px 15px; border-radius: 10px; font-size: 13px; margin-bottom: 20px; }
        .alert-ok { background: rgba(22, 163, 74, 0.14); border: 1px solid rgba(74, 222, 128, 0.35); color: #bbf7d0; }
        .alert-err { background: rgba(220, 38, 38, 0.14); border: 1px solid rgba(248, 113, 113, 0.35); color: #fecaca; }
        .platform-card {
            background: var(--surface);
            border: 1px solid var(--line-strong);
            border-radius: 16px;
            padding: 26px;
            margin-bottom: 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            flex-wrap: wrap;
        }
        .platform-card h2 { margin: 0 0 6px; font-size: 19px; font-weight: 800; color: #fff; }
        .platform-card p { margin: 0; font-size: 13.5px; color: var(--muted); max-width: 54ch; }
        .section-head { margin-bottom: 16px; }
        .section-head h2 { margin: 0 0 4px; font-size: 17px; font-weight: 800; color: #fff; }
        .section-sub { font-size: 13px; color: var(--muted); }
        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 16px; }
        .plugin-card {
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: 14px;
            padding: 22px;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .plugin-card:hover { border-color: var(--line-strong); }
        .plugin-title { margin: 0; font-size: 16px; font-weight: 800; color: #fff; }
        .meta-line { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; font-size: 12px; color: var(--muted); }
        .status-on { color: #4ade80; font-weight: 700; }
        .status-off { color: #fbbf24; font-weight: 700; }
        .plugin-desc { margin: 0; font-size: 13px; color: #cbd5e1; line-height: 1.75; }
        .plugin-actions {
            margin-top: auto;
            padding-top: 12px;
            border-top: 1px solid var(--line);
            display: flex;
        }
        .empty-box {
            background: var(--surface);
            border: 1px dashed var(--line-strong);
            border-radius: 14px;
            padding: 24px;
            font-size: 13.5px;
            color: var(--muted);
        }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="wrap topbar-inner">
            <a href="{{ route('sazeh.platform.portal') }}" class="brand">درگاه اختصاصی مالک سایت · {{ $siteTitle }}</a>
            <div class="top-meta tabular-nums">
                <span>{{ $user->name ?? $user->email ?? 'مالک پلتفرم' }}</span>
                <span aria-hidden="true">·</span>
                <span>حالت: {{ $modeTitle }}</span>
            </div>
            <form method="POST" action="{{ route('sazeh.logout') }}" style="margin:0;">
                @csrf
                <button type="submit" class="btn btn-ghost">خروج</button>
            </form>
        </div>
    </header>

    <main class="wrap main">
        <div class="hero">
            <h1>انتخاب داشبورد مالک سایت</h1>
            <p>از این بخش می‌توانید وارد داشبورد پلتفرم شوید یا در صورت ایجاد پنل و پلاگین اختصاصی، داشبورد تنظیمات مالک سایت آن را باز کنید.</p>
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

        <section class="platform-card" aria-label="داشبورد پلتفرم">
            <div>
                <h2>داشبورد پلتفرم</h2>
                <p>ورود مستقیم به پنل مدیریت کل پلتفرم</p>
            </div>
            <a href="{{ $adminUrl }}" class="btn btn-pri">ورود به داشبورد پلتفرم</a>
        </section>

        <section aria-label="داشبورد پنل‌ها مخصوص مالک سایت">
            <div class="section-head">
                <h2>داشبورد پنل‌ها (مخصوص مالک سایت)</h2>
                <div class="section-sub">در صورت ایجاد پنل یا پلاگین، لینک داشبورد اختصاصی مالک سایت برای هر مورد در اینجا نمایش داده می‌شود.</div>
            </div>

            @if(count($plugins) > 0)
                <div class="grid">
                    @foreach($plugins as $p)
                        <article class="plugin-card">
                            <div>
                                <h3 class="plugin-title">{{ $p['name'] }}</h3>
                                <div class="meta-line tabular-nums">
                                    <span class="mono">{{ $p['key'] }}</span>
                                    <span aria-hidden="true">·</span>
                                    <span class="{{ $p['is_active'] ? 'status-on' : 'status-off' }}">{{ $p['is_active'] ? 'فعال' : 'غیرفعال' }}</span>
                                    @if(!empty($p['created_panels_count']))
                                        <span aria-hidden="true">·</span>
                                        <span>{{ $p['created_panels_count'] }} پنل ایجادشده</span>
                                    @endif
                                </div>
                            </div>
                            <p class="plugin-desc">{{ $p['description'] }}</p>
                            <div class="plugin-actions">
                                <a href="{{ $p['portal_url'] }}" class="btn btn-pri">ورود به داشبورد مالک</a>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="empty-box">
                    در حال حاضر پنل یا پلاگین اختصاصی ایجاد نشده است. به محض ایجاد پنل جدید، لینک داشبورد مخصوص مالک سایت در همین بخش نمایش داده می‌شود.
                </div>
            @endif
        </section>
    </main>
</body>
</html>
