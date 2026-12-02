<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ app(\Sazeh\Core\Seo\SeoManager::class)->resolvedTitle($siteName) }}</title>
    @include('sazeh::partials.seo')
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css">
    <style>
        :root{--pri:{{ $primaryColor }};}
        *{box-sizing:border-box}
        body{margin:0;font-family:'Vazirmatn',Tahoma,sans-serif;background:linear-gradient(135deg,#f8fafc 0%,#eef2ff 100%);color:#0f172a;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px}
        .card{max-width:780px;width:100%;background:#fff;border:1px solid #e2e8f0;border-radius:20px;padding:34px;box-shadow:0 20px 45px rgba(15,23,42,.08)}
        .tag{display:inline-flex;align-items:center;padding:4px 12px;border-radius:999px;background:#eef2ff;color:var(--pri);font-size:12.5px;font-weight:800;margin-bottom:14px}
        h1{margin:0 0 10px;font-size:26px;font-weight:900}
        p{margin:0 0 22px;color:#475569;line-height:1.8;font-size:15px}
        .actions{display:flex;flex-wrap:wrap;gap:10px}
        .btn{display:inline-flex;align-items:center;justify-content:center;padding:11px 18px;border-radius:11px;font-weight:800;text-decoration:none;font-size:14px;border:1px solid transparent}
        .btn-pri{background:var(--pri);color:#fff}
        .btn-sec{background:#fff;color:#0f172a;border-color:#cbd5e1}
        .meta{margin-top:24px;padding-top:18px;border-top:1px solid #f1f5f9;display:flex;flex-wrap:wrap;gap:14px;font-size:12.5px;color:#64748b}
    </style>
</head>
<body>
    <main class="card">
        <span class="tag">هسته هوشمند و افزونه‌پذیر سازه</span>
        <h1>{{ $siteName }}</h1>
        <p>
            صفحه اصلی سایت به‌صورت خودکار به <code dir="ltr">HomeResolverService</code> و موتور مرکزی سئو متصل است. پس از فعال‌سازی اولین افزونه دامنه (مثل املاک یا فروشگاه) در <code dir="ltr">/admin/plugins</code>، مسیر ریشه (<code dir="ltr">/</code>) بدون تغییر کد و بدون ریدایرکت ۳۰۲ مستقیماً صفحه اصلی افزونه را با وضعیت ۲۰۰ رندر می‌کند.
        </p>

        <div class="actions">
            @if(\Illuminate\Support\Facades\Route::has('sazeh.login'))
                <a href="{{ route('sazeh.login') }}" class="btn btn-pri">ورود به پنل مدیریت / کسب‌وکار</a>
            @endif
            @if($allowsPublicCustomers && \Illuminate\Support\Facades\Route::has('customer.login'))
                <a href="{{ route('customer.login') }}" class="btn btn-sec">ورود / ثبت‌نام مشتریان عمومی</a>
            @endif
            @if($panelsEnabled && \Illuminate\Support\Facades\Route::has('sazeh.panels.subscribe'))
                <a href="{{ route('sazeh.panels.subscribe') }}" class="btn btn-sec">مشاهده و خرید پلن‌ها</a>
            @endif
        </div>

        <div class="meta">
            <span>حالت بهره‌برداری: <strong dir="ltr">{{ $operatingMode }}</strong></span>
            <span>تعداد افزونه‌های دامنه فعال: <strong>{{ count($activePlugins) }}</strong></span>
        </div>
    </main>
</body>
</html>
