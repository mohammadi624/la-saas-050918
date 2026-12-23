@php
    $bridgeOk = class_exists(\App\Modules\Auth\Support\SazehAuthBridge::class);
    $contract = $bridgeOk ? \App\Modules\Auth\Support\SazehAuthBridge::resolveContract() : ['loginSettings' => []];
    $fontInfo = $bridgeOk ? \App\Modules\Auth\Support\SazehAuthBridge::resolveUiFont() : ['stack' => "'Vazirmatn', Tahoma, system-ui, sans-serif"];
    $siteTitle = (string) ($contract['loginSettings']['site_title'] ?? config('app.name', 'پلتفرم سازه'));
    $fields = is_array($plugin['settings_fields'] ?? null) ? $plugin['settings_fields'] : [];
    $values = is_array($plugin['settings_values'] ?? null) ? $plugin['settings_values'] : [];
    $isBuiltin = ! empty($plugin['is_builtin']);
@endphp
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>داشبورد مالک: {{ $plugin['name'] }} — {{ $siteTitle }}</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css">
    <style>
        :root {
            --font-ui: {!! $fontInfo['stack'] !!};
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
            font-family: var(--font-ui);
            background:
                radial-gradient(circle at top right, rgba(37, 99, 235, 0.16), transparent 42%),
                var(--bg);
            color: var(--txt);
            line-height: 1.75;
        }
        .tabular-nums { font-variant-numeric: tabular-nums; }
        .mono { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; }
        .wrap { max-width: 1120px; margin-inline: auto; padding-inline: 24px; }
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
            gap: 14px;
            flex-wrap: wrap;
            padding-block: 10px;
        }
        .crumbs { display: flex; align-items: center; gap: 8px; font-size: 13.5px; color: var(--muted); }
        .crumbs a { color: #e2e8f0; text-decoration: none; font-weight: 700; }
        .crumbs a:hover { color: #fff; text-decoration: underline; }
        .top-actions { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            min-height: 40px;
            padding: 8px 16px;
            border-radius: 10px;
            border: 1px solid var(--line-strong);
            background: var(--surface-2);
            color: var(--txt);
            font-family: inherit;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            white-space: nowrap;
        }
        .btn:hover { border-color: #60a5fa; }
        .btn-pri { background: var(--pri); border-color: var(--pri); color: #fff; }
        .btn-pri:hover { background: var(--pri-hover); }
        .btn-ok { background: #16a34a; border-color: #16a34a; color: #fff; }
        .btn-warn { background: #b45309; border-color: #b45309; color: #fff; }
        .main { padding-block: 32px 56px; }
        .header-card {
            background: var(--surface);
            border: 1px solid var(--line-strong);
            border-radius: 16px;
            padding: 22px 24px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            flex-wrap: wrap;
        }
        .header-card h1 { margin: 0 0 6px; font-size: 20px; font-weight: 800; color: #fff; }
        .meta-line { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; font-size: 12.5px; color: var(--muted); }
        .alert { padding: 12px 15px; border-radius: 10px; font-size: 13px; margin-bottom: 18px; }
        .alert-ok { background: rgba(22, 163, 74, 0.14); border: 1px solid rgba(74, 222, 128, 0.35); color: #bbf7d0; }
        .alert-err { background: rgba(220, 38, 38, 0.14); border: 1px solid rgba(248, 113, 113, 0.35); color: #fecaca; }
        .layout { display: grid; grid-template-columns: minmax(0, 1.5fr) minmax(260px, 0.85fr); gap: 20px; align-items: start; }
        .card { background: var(--surface); border: 1px solid var(--line); border-radius: 14px; padding: 22px; }
        .card h2 { margin: 0 0 6px; font-size: 16px; font-weight: 800; color: #fff; }
        .card-sub { margin: 0 0 18px; font-size: 13px; color: var(--muted); }
        .field { margin-bottom: 16px; }
        .field label { display: block; font-size: 13px; font-weight: 700; color: #e2e8f0; margin-bottom: 6px; }
        .field .hint { font-size: 12px; color: var(--muted); margin-top: 5px; }
        input[type="text"], input[type="number"], input[type="email"], input[type="url"], input[type="password"], select, textarea {
            width: 100%;
            padding: 10px 12px;
            border-radius: 10px;
            border: 1px solid var(--line-strong);
            background: var(--surface-2);
            color: #fff;
            font-family: inherit;
            font-size: 13.5px;
            outline: none;
        }
        input:focus, select:focus, textarea:focus { border-color: #60a5fa; }
        .toggle-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 14px;
            border-radius: 10px;
            border: 1px solid var(--line);
            background: var(--surface-2);
        }
        .toggle-row input[type="checkbox"] { width: 18px; height: 18px; accent-color: var(--pri); cursor: pointer; }
        .side-list { list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 10px; }
        .side-item {
            padding: 10px 12px;
            border-radius: 10px;
            border: 1px solid var(--line);
            background: var(--surface-2);
            font-size: 13px;
        }
        .side-links { display: flex; flex-direction: column; gap: 8px; margin-top: 12px; }
        @media (max-width: 900px) { .layout { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="wrap topbar-inner">
            <nav class="crumbs" aria-label="مسیر">
                <a href="{{ route('sazeh.platform.portal') }}">درگاه مالک پلتفرم</a>
                <span aria-hidden="true">/</span>
                <span>داشبورد پلاگین</span>
                <span aria-hidden="true">/</span>
                <strong style="color:#fff;">{{ $plugin['name'] }}</strong>
            </nav>
            <div class="top-actions">
                <a href="{{ route('sazeh.platform.portal') }}" class="btn">بازگشت به انتخاب داشبورد</a>
                <a href="{{ $adminUrl }}" class="btn btn-pri">داشبورد پلتفرم</a>
            </div>
        </div>
    </header>

    <main class="wrap main">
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

        <section class="header-card">
            <div>
                <h1>{{ $plugin['name'] }}</h1>
                <div class="meta-line tabular-nums">
                    <span>{{ $plugin['kind_label'] ?? 'پلاگین' }}</span>
                    <span aria-hidden="true">·</span>
                    <span class="mono">{{ $plugin['key'] }}</span>
                    <span aria-hidden="true">·</span>
                    <span>نسخه {{ $plugin['version'] }}</span>
                    <span aria-hidden="true">·</span>
                    <span style="color:{{ $plugin['is_active'] ? '#4ade80' : '#fbbf24' }};font-weight:700;">{{ $plugin['is_active'] ? 'فعال' : 'غیرفعال' }}</span>
                    <span aria-hidden="true">·</span>
                    <span>گروه تنظیمات: <span class="mono">{{ $plugin['settings_group'] }}</span></span>
                </div>
                <p style="margin:8px 0 0;font-size:13.5px;color:#cbd5e1;">{{ $plugin['description'] }}</p>
            </div>
            @if(! $isBuiltin && $canManageSettings)
                <form method="POST" action="{{ route('sazeh.platform.portal.plugin.toggle', ['key' => $plugin['key']]) }}">
                    @csrf
                    <input type="hidden" name="active" value="{{ $plugin['is_active'] ? '0' : '1' }}">
                    <button type="submit" class="btn {{ $plugin['is_active'] ? 'btn-warn' : 'btn-ok' }}">
                        {{ $plugin['is_active'] ? 'غیرفعال‌سازی پلاگین' : 'فعال‌سازی پلاگین' }}
                    </button>
                </form>
            @endif
        </section>

        <div class="layout">
            <section class="card">
                <h2>تنظیمات اختصاصی مالک سایت</h2>
                <p class="card-sub">تمامی مقادیر این فرم مستقیماً در تنظیمات پلتفرم ذخیره می‌شوند و مختص پیکربندی مالک سایت برای این پلاگین هستند.</p>

                @if(count($fields) === 0)
                    <p style="color:var(--muted);font-size:13.5px;">این پلاگین فیلد تنظیمات مستقیمی تعریف نکرده است.</p>
                @else
                    <form method="POST" action="{{ route('sazeh.platform.portal.plugin.settings', ['key' => $plugin['key']]) }}">
                        @csrf
                        @method('PUT')

                        @foreach($fields as $fieldKey => $meta)
                            @php
                                $fType = (string) ($meta['type'] ?? 'string');
                                $fLabel = (string) ($meta['label'] ?? $fieldKey);
                                $fHelp = (string) ($meta['description'] ?? $meta['help'] ?? '');
                                $curVal = old('settings.' . $fieldKey, $values[$fieldKey] ?? ($meta['default'] ?? ''));
                            @endphp

                            <div class="field">
                                @if(in_array($fType, ['toggle', 'boolean', 'bool'], true))
                                    <div class="toggle-row">
                                        <div>
                                            <label for="f_{{ $fieldKey }}" style="margin:0;">{{ $fLabel }}</label>
                                            @if($fHelp !== '')
                                                <div class="hint">{{ $fHelp }}</div>
                                            @endif
                                        </div>
                                        <div>
                                            <input type="hidden" name="settings[{{ $fieldKey }}]" value="0">
                                            <input id="f_{{ $fieldKey }}" type="checkbox" name="settings[{{ $fieldKey }}]" value="1" {{ filter_var($curVal, FILTER_VALIDATE_BOOLEAN) ? 'checked' : '' }}>
                                        </div>
                                    </div>
                                @elseif($fType === 'select' && !empty($meta['options']) && is_array($meta['options']))
                                    <label for="f_{{ $fieldKey }}">{{ $fLabel }}</label>
                                    <select id="f_{{ $fieldKey }}" name="settings[{{ $fieldKey }}]">
                                        @foreach($meta['options'] as $optVal => $optLabel)
                                            <option value="{{ $optVal }}" {{ (string) $curVal === (string) $optVal ? 'selected' : '' }}>{{ $optLabel }}</option>
                                        @endforeach
                                    </select>
                                    @if($fHelp !== '')
                                        <div class="hint">{{ $fHelp }}</div>
                                    @endif
                                @elseif($fType === 'textarea')
                                    <label for="f_{{ $fieldKey }}">{{ $fLabel }}</label>
                                    <textarea id="f_{{ $fieldKey }}" name="settings[{{ $fieldKey }}]" rows="4">{{ $curVal }}</textarea>
                                    @if($fHelp !== '')
                                        <div class="hint">{{ $fHelp }}</div>
                                    @endif
                                @elseif(in_array($fType, ['number', 'integer', 'int', 'float', 'decimal'], true))
                                    <label for="f_{{ $fieldKey }}">{{ $fLabel }}</label>
                                    <input id="f_{{ $fieldKey }}" type="number" step="{{ in_array($fType, ['float', 'decimal'], true) ? 'any' : '1' }}" dir="ltr" class="tabular-nums" name="settings[{{ $fieldKey }}]" value="{{ $curVal }}">
                                    @if($fHelp !== '')
                                        <div class="hint">{{ $fHelp }}</div>
                                    @endif
                                @elseif($fType === 'password')
                                    <label for="f_{{ $fieldKey }}">{{ $fLabel }}</label>
                                    <input id="f_{{ $fieldKey }}" type="password" dir="ltr" name="settings[{{ $fieldKey }}]" placeholder="در صورت عدم تغییر خالی بگذارید">
                                    @if($fHelp !== '')
                                        <div class="hint">{{ $fHelp }}</div>
                                    @endif
                                @elseif($fType === 'color')
                                    <label for="f_{{ $fieldKey }}">{{ $fLabel }}</label>
                                    <input id="f_{{ $fieldKey }}" type="text" dir="ltr" name="settings[{{ $fieldKey }}]" value="{{ $curVal }}" placeholder="#2563eb">
                                    @if($fHelp !== '')
                                        <div class="hint">{{ $fHelp }}</div>
                                    @endif
                                @else
                                    <label for="f_{{ $fieldKey }}">{{ $fLabel }}</label>
                                    <input id="f_{{ $fieldKey }}" type="text" name="settings[{{ $fieldKey }}]" value="{{ $curVal }}">
                                    @if($fHelp !== '')
                                        <div class="hint">{{ $fHelp }}</div>
                                    @endif
                                @endif
                            </div>
                        @endforeach

                        <div class="field">
                            <label for="reason">توضیح تغییر برای گزارش ممیزی (اختیاری)</label>
                            <input id="reason" type="text" name="reason" placeholder="مثلاً به‌روزرسانی تعرفه یا سهمیه پلاگین">
                        </div>

                        @if($canManageSettings)
                            <button type="submit" class="btn btn-pri">ذخیره تنظیمات اختصاصی پلاگین</button>
                        @endif
                    </form>
                @endif
            </section>

            <aside class="card">
                <h2>امکانات و مسیرهای پلاگین</h2>
                <p class="card-sub">دسترسی سریع به بخش‌های مدیریتی و قابلیت‌های ثبت‌شده توسط این پلاگین.</p>

                @if(! $isBuiltin)
                    <ul class="side-list tabular-nums">
                        <li class="side-item">قابلیت‌های قابل فروش: <strong>{{ count($plugin['billable_features']) }}</strong></li>
                        <li class="side-item">انواع تراکنش پرداختی: <strong>{{ count($plugin['payable_types']) }}</strong></li>
                        <li class="side-item">رویدادهای دامنه: <strong>{{ count($plugin['domain_events']) }}</strong></li>
                    </ul>
                @endif

                <div class="side-links">
                    @foreach($plugin['platform_pages'] as $pg)
                        <a href="{{ $pg['url'] }}" class="btn btn-pri">{{ $pg['title'] }}</a>
                    @endforeach
                    @if(!empty($plugin['platform_config_url']) && $plugin['has_settings'] && $plugin['is_active'])
                        <a href="{{ $plugin['platform_config_url'] }}" class="btn">مشاهده در Platform Config</a>
                    @endif
                    @if(!empty($plugin['plugins_admin_url']))
                        <a href="{{ $plugin['plugins_admin_url'] }}" class="btn">تنظیمات دیتابیس پلاگین</a>
                    @endif
                    @if(!empty($plugin['home_url']))
                        <a href="{{ $plugin['home_url'] }}" target="_blank" class="btn">صفحه عمومی پلاگین ↗</a>
                    @endif
                </div>
            </aside>
        </div>
    </main>
</body>
</html>
