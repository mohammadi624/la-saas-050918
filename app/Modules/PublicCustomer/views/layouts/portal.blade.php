@php
    $user = auth()->user();
    $userName = (string) ($user?->name ?? 'کاربر');
    $userMobile = (string) ($user?->mobile ?? '');
    $fontInfo = class_exists(\App\Modules\Auth\Support\SazehAuthBridge::class)
        ? \App\Modules\Auth\Support\SazehAuthBridge::resolveUiFont()
        : ['key' => 'vazirmatn', 'stack' => "'Vazirmatn', Tahoma, system-ui, sans-serif"];
    $fs = class_exists(\App\Modules\Auth\Support\SazehAuthBridge::class)
        ? \App\Modules\Auth\Support\SazehAuthBridge::resolveUiFontSizes()
        : ['h1' => 19, 'h2' => 16, 'h3' => 14.5, 'menu' => 13.5, 'submenu' => 13, 'input' => 14, 'body' => 14, 'label' => 13, 'btn' => 13.5, 'sm' => 12.5];

    $priColor = (string) (config('sazeh.panels.user.color') ?: '#6d28d9');
    $sideColor = (string) (config('sazeh.panels.user.sidebar') ?: '#1e1b4b');
    $siteTitle = (string) config('app.name', 'پلتفرم');
    $customerMenuItems = $sazehCustomerMenuItems ?? [];
    $hasSaasContext = (bool) ($sazehCustomerHasSaasContext ?? false);
    $canUpgrade = (bool) ($sazehCustomerCanUpgrade ?? false);
@endphp
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'حساب کاربری مشتری') — {{ $siteTitle }}</title>
    @php
        $portalFontKey = in_array(($fontInfo['key'] ?? 'vazirmatn'), ['vazirmatn', 'sahel', 'shabnam'], true)
            ? $fontInfo['key']
            : 'vazirmatn';
        $portalFontCdnMap = [
            'vazirmatn' => 'https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css',
            'sahel' => 'https://cdn.jsdelivr.net/gh/rastikerdar/sahel-font@v3.4.0/dist/font-face.css',
            'shabnam' => 'https://cdn.jsdelivr.net/gh/rastikerdar/shabnam-font@v5.0.1/dist/font-face.css',
        ];
        $portalLocalRel = 'fonts/' . $portalFontKey . '/font-face.css';
        $portalFontUrl = is_file(public_path($portalLocalRel))
            ? asset($portalLocalRel)
            : $portalFontCdnMap[$portalFontKey];
    @endphp
    @if(str_starts_with($portalFontUrl, 'https://cdn.jsdelivr.net/'))
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    @endif
    <link rel="stylesheet" href="{{ $portalFontUrl }}">
    <style>
        :root {
            --font-ui: {!! $fontInfo['stack'] !!};
            --pri: {{ $priColor }};
            --side: {{ $sideColor }};
            --bg: #f4f6fb;
            --card: #ffffff;
            --border: #e2e8f0;
            --text: #0f172a;
            --muted: #64748b;
            --fs-h1: {{ $fs['h1'] }}px;
            --fs-h2: {{ $fs['h2'] }}px;
            --fs-h3: {{ $fs['h3'] }}px;
            --fs-menu: {{ $fs['menu'] }}px;
            --fs-body: {{ $fs['body'] }}px;
            --fs-label: {{ $fs['label'] }}px;
            --fs-input: {{ $fs['input'] }}px;
            --fs-btn: {{ $fs['btn'] }}px;
            --fs-sm: {{ $fs['sm'] }}px;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: var(--font-ui);
            font-size: var(--fs-body);
            background: var(--bg);
            color: var(--text);
            line-height: 1.7;
        }
        a { color: inherit; text-decoration: none; }
        .cp-layout { display: grid; grid-template-columns: 264px 1fr; min-height: 100vh; }
        .cp-side {
            background: var(--side);
            color: #e2e8f0;
            padding: 18px 14px;
            display: flex;
            flex-direction: column;
            gap: 14px;
        }
        .cp-brand {
            padding: 12px;
            border-radius: 14px;
            background: rgba(255,255,255,.07);
            border: 1px solid rgba(255,255,255,.1);
        }
        .cp-brand-title { font-weight: 800; font-size: 15px; color: #fff; }
        .cp-brand-sub { font-size: 12px; color: #cbd5e1; margin-top: 2px; }
        .cp-badge {
            display: inline-block;
            margin-top: 6px;
            padding: 2px 9px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            background: rgba(255,255,255,.14);
            color: #fff;
        }
        .cp-nav { display: flex; flex-direction: column; gap: 4px; flex: 1; }
        .cp-link {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            border-radius: 11px;
            font-size: var(--fs-menu);
            color: #e2e8f0;
            transition: background .15s ease;
        }
        .cp-link:hover { background: rgba(255,255,255,.09); }
        .cp-link.on { background: var(--pri); color: #fff; font-weight: 700; }
        .cp-sep { border-top: 1px solid rgba(255,255,255,.12); margin: 8px 0; }
        .cp-main { display: flex; flex-direction: column; min-width: 0; }
        .cp-top {
            background: #fff;
            border-bottom: 1px solid var(--border);
            padding: 12px 22px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .cp-top-left { display: flex; align-items: center; gap: 10px; }
        .cp-mobile-btn {
            display: none;
            border: 1px solid var(--border);
            background: #fff;
            border-radius: 9px;
            padding: 6px 10px;
            cursor: pointer;
            font-family: inherit;
        }
        .cp-top h1 { margin: 0; font-size: var(--fs-h1); font-weight: 800; }
        .cp-top-actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .cp-content { padding: 20px 22px; max-width: 1180px; width: 100%; }
        .card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 16px 18px;
        }
        .card h2 { margin: 0 0 12px; font-size: var(--fs-h2); font-weight: 800; }
        .grid { display: grid; gap: 14px; }
        .g2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .g4 { grid-template-columns: repeat(4, minmax(0, 1fr)); }
        .stat {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 14px 16px;
        }
        .stat b { display: block; font-size: 20px; font-weight: 800; color: var(--text); }
        .stat span { font-size: var(--fs-sm); color: var(--muted); }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            border: 1px solid transparent;
            border-radius: 10px;
            padding: 8px 14px;
            font-family: inherit;
            font-size: var(--fs-btn);
            font-weight: 700;
            cursor: pointer;
            transition: opacity .15s ease;
        }
        .btn:hover { opacity: .92; }
        .btn-pri { background: var(--pri); color: #fff; }
        .btn-out { background: #fff; color: var(--text); border-color: var(--border); }
        .btn-danger { background: #dc2626; color: #fff; }
        .fg { display: grid; gap: 6px; margin-bottom: 12px; }
        .fg label { font-size: var(--fs-label); font-weight: 700; color: #334155; }
        .inp {
            width: 100%;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 9px 12px;
            font-family: inherit;
            font-size: var(--fs-input);
            background: #fff;
            color: var(--text);
        }
        .inp:focus { outline: 2px solid color-mix(in srgb, var(--pri) 22%, transparent); border-color: var(--pri); }
        .alert {
            display: flex; align-items: flex-start; gap: 10px;
            padding: 12px 14px; border-radius: 14px; margin-bottom: 14px; font-size: 13.5px; font-weight: 600;
            border: 1px solid transparent; border-right-width: 4px;
            box-shadow: 0 4px 14px rgba(15,23,42,.05);
        }
        .alert-ok { background: linear-gradient(135deg,#f0fdf4,#ecfdf5); border-color: #a7f3d0; border-right-color: #059669; color: #065f46; }
        .alert-err { background: linear-gradient(135deg,#fff5f5,#fef2f2); border-color: #fecaca; border-right-color: #dc2626; color: #991b1b; }
        .alert-close { border: 0; background: transparent; color: currentColor; opacity: .65; font-size: 18px; cursor: pointer; margin-right: auto; }
        .sz-modal-backdrop{position:fixed;inset:0;z-index:9990;background:rgba(15,23,42,.52);backdrop-filter:blur(4px);display:none;align-items:center;justify-content:center;padding:18px}
        .sz-modal-backdrop.open{display:flex}
        .sz-modal-card{width:min(440px,100%);background:#fff;border:1px solid var(--border);border-radius:18px;box-shadow:0 24px 64px rgba(15,23,42,.26);overflow:hidden}
        .sz-modal-hd{padding:16px 18px 12px;display:flex;align-items:center;gap:12px;border-bottom:1px solid #f1f5f9}
        .sz-modal-ic{width:40px;height:40px;border-radius:12px;display:inline-grid;place-items:center;background:#fef2f2;color:#dc2626;border:1px solid #fecaca}
        .sz-modal-title{font-size:15px;font-weight:800;margin:0}
        .sz-modal-sub{font-size:12px;color:var(--muted)}
        .sz-modal-body{padding:15px 18px;font-size:14px;color:#334155;line-height:1.8}
        .sz-modal-ft{padding:12px 18px 16px;background:#f8fafc;border-top:1px solid #f1f5f9;display:flex;justify-content:flex-end;gap:8px}
        .sz-modal-btn{height:38px;padding:0 16px;border-radius:10px;border:1px solid var(--border);font-family:inherit;font-size:13.5px;font-weight:700;cursor:pointer}
        .sz-modal-btn-cancel{background:#fff;color:#475569}
        .sz-modal-btn-ok{background:#dc2626;border-color:#dc2626;color:#fff}
        .sz-toast-stack{position:fixed;bottom:18px;left:18px;z-index:9995;display:flex;flex-direction:column;gap:8px;width:min(360px,calc(100vw - 32px));pointer-events:none}
        .sz-toast{pointer-events:auto;display:flex;align-items:center;gap:10px;padding:11px 14px;border-radius:13px;background:#0f172a;color:#fff;font-size:13px;font-weight:600;box-shadow:0 16px 36px rgba(15,23,42,.28)}
        .sz-toast.is-ok{background:#064e3b;border:1px solid #10b981}
        .sz-toast.is-no{background:#7f1d1d;border:1px solid #ef4444}
        .tbl-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
        th, td { text-align: right; padding: 10px 10px; border-bottom: 1px solid var(--border); }
        th { color: var(--muted); font-weight: 700; font-size: 12.5px; background: #f8fafc; }
        .pill { display: inline-block; padding: 2px 9px; border-radius: 999px; font-size: 11.5px; font-weight: 700; }
        .pill-ok { background: #dcfce7; color: #166534; }
        .pill-warn { background: #fef3c7; color: #92400e; }
        .pill-no { background: #fee2e2; color: #991b1b; }
        .small { font-size: var(--fs-sm); color: var(--muted); }
        @media (max-width: 960px) {
            .cp-layout { grid-template-columns: 1fr; }
            .cp-side { display: none; position: fixed; inset: 0 0 0 auto; width: 270px; z-index: 60; }
            .cp-side.open { display: flex; }
            .cp-mobile-btn { display: inline-flex; }
            .g4 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .g2 { grid-template-columns: 1fr; }
        }
    </style>
    @stack('head')
</head>
<body>
<div class="cp-layout">
    <aside class="cp-side" id="cpSide">
        <div class="cp-brand">
            <div class="cp-brand-title">{{ $siteTitle }}</div>
            <div class="cp-brand-sub">{{ $userName }} @if($userMobile)· {{ $userMobile }}@endif</div>
            <span class="cp-badge">حساب مشتری عمومی</span>
        </div>

        <nav class="cp-nav">
            <a class="cp-link {{ request()->routeIs('customer.dashboard') ? 'on' : '' }}" href="{{ route('customer.dashboard') }}">
                <span>پیشخوان حساب</span>
            </a>
            <a class="cp-link {{ request()->routeIs('customer.profile*') ? 'on' : '' }}" href="{{ route('customer.profile') }}">
                <span>پروفایل و نشانی ارسال</span>
            </a>
            <a class="cp-link {{ request()->routeIs('customer.wallet*') ? 'on' : '' }}" href="{{ route('customer.wallet') }}">
                <span>کیف پول، معرف و تسویه</span>
            </a>
            <a class="cp-link {{ request()->routeIs('customer.security*') ? 'on' : '' }}" href="{{ route('customer.security') }}">
                <span>امنیت و رمز عبور</span>
            </a>

            @if(!empty($customerMenuItems))
                <div class="cp-sep"></div>
                @foreach($customerMenuItems as $pm)
                    @php
                        $pmUrl = !empty($pm['route']) && \Illuminate\Support\Facades\Route::has($pm['route'])
                            ? route($pm['route'])
                            : ($pm['url'] ?? '#');
                        $pmActive = !empty($pm['route']) && request()->routeIs($pm['route'] . '*');
                    @endphp
                    <a class="cp-link {{ $pmActive ? 'on' : '' }}" href="{{ $pmUrl }}">
                        <span>{{ $pm['title'] ?? 'بخش افزونه' }}</span>
                    </a>
                @endforeach
            @endif

            @if($canUpgrade)
                <div class="cp-sep"></div>
                <a class="cp-link {{ request()->routeIs('customer.upgrade*') ? 'on' : '' }}" href="{{ route('customer.upgrade') }}" style="background:rgba(16,185,129,.18);color:#a7f3d0;">
                    <span>ایجاد پنل کسب‌وکار / فروشنده</span>
                </a>
            @endif

            @if($hasSaasContext)
                <div class="cp-sep"></div>
                <a class="cp-link" href="{{ route('sazeh.home') }}" style="background:rgba(59,130,246,.22);color:#bfdbfe;">
                    <span>ورود به پنل کسب‌وکار / مدیریت</span>
                </a>
            @endif
        </nav>

        <form action="{{ route('customer.logout') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-out" style="width:100%;background:rgba(255,255,255,.08);color:#fff;border-color:rgba(255,255,255,.16);">
                خروج از حساب
            </button>
        </form>
    </aside>

    <div class="cp-main">
        <header class="cp-top">
            <div class="cp-top-left">
                <button type="button" class="cp-mobile-btn" onclick="document.getElementById('cpSide').classList.toggle('open')">منو</button>
                <h1>@yield('heading', 'حساب کاربری مشتری')</h1>
            </div>
            <div class="cp-top-actions">
                <a href="{{ url('/') }}" class="btn btn-out">صفحه اصلی سایت</a>
                @if($hasSaasContext)
                    <a href="{{ route('sazeh.home') }}" class="btn btn-pri">پنل SaaS من</a>
                @endif
            </div>
        </header>

        <main class="cp-content">
            @if(session('status') || session('ok') || session('success'))
                <div class="alert alert-ok">
                    <div style="flex:1">{{ session('status') ?? session('ok') ?? session('success') }}</div>
                    <button type="button" class="alert-close" onclick="this.closest('.alert').remove()">×</button>
                </div>
            @endif
            @if(session('error') || session('no'))
                <div class="alert alert-err">
                    <div style="flex:1">{{ session('error') ?? session('no') }}</div>
                    <button type="button" class="alert-close" onclick="this.closest('.alert').remove()">×</button>
                </div>
            @endif
            @if($errors->any())
                <div class="alert alert-err">
                    <div style="flex:1">
                        @foreach($errors->all() as $err)
                            <div>{{ $err }}</div>
                        @endforeach
                    </div>
                    <button type="button" class="alert-close" onclick="this.closest('.alert').remove()">×</button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
@stack('scripts')
<div class="sz-modal-backdrop" id="sazehConfirmModal" role="dialog" aria-modal="true" hidden>
    <div class="sz-modal-card">
        <div class="sz-modal-hd">
            <span class="sz-modal-ic">!</span>
            <div>
                <h3 class="sz-modal-title">تایید انجام عملیات</h3>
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
(function(){
    window.sazehToast = function(msg, type){
        var stack = document.getElementById('sazehToastStack');
        if(!stack || !msg) return;
        var el = document.createElement('div');
        el.className = 'sz-toast ' + (type === 'ok' ? 'is-ok' : (type === 'no' ? 'is-no' : ''));
        el.textContent = msg;
        stack.appendChild(el);
        setTimeout(function(){ el.remove(); }, 4200);
    };
    window.alert = function(m){ window.sazehToast(String(m || ''), 'info'); };
    var modal = document.getElementById('sazehConfirmModal');
    var msgEl = document.getElementById('szConfirmMsg');
    var okBtn = document.getElementById('szConfirmOk');
    var cancelBtn = document.getElementById('szConfirmCancel');
    var resolver = null;
    function close(v){
        if(!modal) return;
        modal.classList.remove('open');
        modal.setAttribute('hidden','hidden');
        var r = resolver; resolver = null;
        if(r) r(v);
    }
    if(okBtn && cancelBtn && modal){
        okBtn.onclick = function(){ close(true); };
        cancelBtn.onclick = function(){ close(false); };
        modal.onclick = function(e){ if(e.target === modal) close(false); };
    }
    window.sazehConfirm = function(m){
        if(!modal || !msgEl) return Promise.resolve(true);
        msgEl.textContent = m;
        modal.removeAttribute('hidden');
        modal.classList.add('open');
        return new Promise(function(res){ resolver = res; });
    };
    document.addEventListener('submit', function(e){
        var f = e.target;
        if(!f || f.dataset.sazehConfirmed === '1'){ if(f) delete f.dataset.sazehConfirmed; return; }
        var msg = f.getAttribute('data-confirm');
        if(!msg) return;
        e.preventDefault(); e.stopImmediatePropagation();
        window.sazehConfirm(msg).then(function(ok){
            if(!ok) return;
            f.dataset.sazehConfirmed = '1';
            f.submit();
        });
    }, true);
})();
</script>
</body>
</html>
