@extends('sazeh::layouts.dashboard')

@section('title', 'مدیریت افزونه‌های دامنه')
@section('heading', 'رجیستری افزونه‌های دامنه و اتصال به هسته (Domain Plugins)')

@section('content')
<style>
.pl-wrap{display:grid;gap:16px}
.pl-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
@media(max-width:900px){.pl-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}}
.pl-kpi{background:#fff;border:1px solid var(--line,#e2e8f0);border-radius:14px;padding:14px 16px;box-shadow:var(--shadow-sm)}
.pl-kpi-l{font-size:12.5px;color:var(--muted,#64748b);font-weight:700}
.pl-kpi-v{font-size:18px;font-weight:900;color:var(--ink,#0f172a);margin-top:4px;font-variant-numeric:tabular-nums}
.pl-card{background:#fff;border:1px solid var(--line,#e2e8f0);border-radius:14px;padding:18px;box-shadow:var(--shadow-sm)}
.pl-code{background:#0f172a;color:#e2e8f0;padding:10px 14px;border-radius:10px;font-family:monospace;font-size:13px;direction:ltr;text-align:left;overflow-x:auto}
.pl-tbl-wrap{overflow-x:auto}
.pl-tbl{width:100%;border-collapse:collapse;font-size:13.5px}
.pl-tbl th,.pl-tbl td{padding:9px 10px;border-bottom:1px solid #f1f5f9;text-align:right;vertical-align:middle}
.pl-tbl th{background:#f8fafc;color:var(--muted,#64748b);font-size:12.5px;font-weight:800;white-space:nowrap}
.pl-badge{display:inline-flex;align-items:center;padding:2px 8px;border-radius:6px;font-size:11.5px;font-weight:700;white-space:nowrap}
.pl-ok{background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0}
.pl-warn{background:#fffbeb;color:#92400e;border:1px solid #fde68a}
.pl-off{background:#fef2f2;color:#991b1b;border:1px solid #fecaca}
.pl-info{background:#f0f9ff;color:#0369a1;border:1px solid #bae6fd}
.pl-muted{background:#f1f5f9;color:#475569;border:1px solid #e2e8f0}
.pl-btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;padding:6px 12px;border-radius:8px;border:1px solid #cbd5e1;background:#fff;color:#0f172a;font-size:12px;font-weight:700;cursor:pointer;white-space:nowrap;transition:background .15s,border-color .15s}
.pl-btn:hover{background:#f8fafc;border-color:#94a3b8}
.pl-btn-on{background:#059669;color:#fff;border-color:#059669}
.pl-btn-on:hover{background:#047857;border-color:#047857}
.pl-btn-off{background:#fff1f2;color:#be123c;border-color:#fecdd3}
.pl-btn-off:hover{background:#ffe4e6}
.pl-btn-pri{background:#0284c7;color:#fff;border-color:#0284c7}
.pl-btn-pri:hover{background:#0369a1;border-color:#0369a1}
.pl-btn-dark{background:#0f172a;color:#fff;border-color:#0f172a}
.pl-btn-dark:hover{background:#1e293b}
.pl-btn:disabled{opacity:.6;cursor:not-allowed}
.pl-alert{padding:11px 14px;border-radius:10px;font-size:13px;font-weight:600;border:1px solid transparent}
.pl-alert-ok{background:#f0fdf4;border-color:#bbf7d0;color:#166534}
.pl-alert-err{background:#fef2f2;border-color:#fecaca;color:#991b1b}
.pl-alert-warn{background:#fffbeb;border-color:#fde68a;color:#92400e}

/* Database Manager Drawer Row */
.pl-db-panel{background:#f8fafc;border:1px solid #cbd5e1;border-radius:12px;padding:18px;margin-top:14px}
.pl-db-head{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;padding-bottom:12px;border-bottom:1px solid #e2e8f0;margin-bottom:14px}
.pl-db-tabs{display:inline-flex;background:#e2e8f0;border-radius:8px;padding:3px;gap:3px}
.pl-db-tab{border:none;background:transparent;color:#334155;font-size:12px;font-weight:700;padding:6px 12px;border-radius:6px;cursor:pointer}
.pl-db-tab.is-active{background:#fff;color:#0f172a;box-shadow:0 1px 2px rgba(15,23,42,.08)}
.pl-db-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}
@media(max-width:900px){.pl-db-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:600px){.pl-db-grid{grid-template-columns:1fr}}
.pl-field{display:flex;flex-direction:column;gap:4px}
.pl-field label{font-size:12px;font-weight:700;color:#334155;display:flex;justify-content:space-between;gap:6px}
.pl-field label small{font-weight:500;color:#64748b;font-size:11px}
.pl-field input,.pl-field select{width:100%;height:36px;padding:0 10px;border:1px solid #cbd5e1;border-radius:8px;background:#fff;color:#0f172a;font-size:13px}
.pl-field input:focus,.pl-field select:focus{outline:none;border-color:#0284c7;box-shadow:0 0 0 3px rgba(2,132,199,.12)}
.pl-db-actions{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;padding-top:14px;margin-top:14px;border-top:1px solid #e2e8f0}
.pl-db-actions-grp{display:flex;flex-wrap:wrap;align-items:center;gap:8px}
.pl-probe-box{margin-top:12px;padding:10px 13px;border-radius:8px;font-size:12.5px;font-weight:600;display:none}
.pl-probe-box.is-show{display:block}
.pl-note-box{background:#fff;border:1px solid #e2e8f0;border-radius:9px;padding:10px 13px;font-size:12px;color:#475569;line-height:1.75;margin-top:12px}
.pl-mono{font-family:ui-monospace,SFMono-Regular,Consolas,monospace;direction:ltr;unicode-bidi:isolate;font-size:.9em}
.pl-hidden{display:none !important}
</style>

<div class="pl-wrap" dir="rtl">
    <section class="pl-kpis">
        <div class="pl-kpi">
            <div class="pl-kpi-l">افزونه‌های ثبت‌شده / فعال</div>
            <div class="pl-kpi-v">{{ count($plugins) }} / {{ collect($plugins)->where('is_active', true)->count() }}</div>
        </div>
        <div class="pl-kpi">
            <div class="pl-kpi-l">دیتابیس اختصاصی فعال</div>
            <div class="pl-kpi-v">{{ $dedicatedDbCount ?? 0 }} / {{ count($plugins) }}</div>
        </div>
        <div class="pl-kpi">
            <div class="pl-kpi-l">حالت بهره‌برداری / ریشه (/)</div>
            <div class="pl-kpi-v" style="font-size:13.5px;">
                <span class="pl-mono">{{ $currentMode }}</span>
                <span style="color:#cbd5e1;margin:0 4px;">·</span>
                <span>{{ $homeInfo['plugin_key'] ?: $homeInfo['configured'] }}</span>
                <a href="{{ url('/') }}" target="_blank" style="font-size:11.5px;color:var(--pri,#0284c7);margin-right:4px;">↗</a>
            </div>
        </div>
        <div class="pl-kpi">
            <div class="pl-kpi-l">موضوعات قابل پرداخت / قابلیت‌ها</div>
            <div class="pl-kpi-v">{{ count($allPayableTypes) }} / {{ count($allBillableFeatures) }}</div>
        </div>
    </section>

    <section class="pl-card">
        <h3 style="margin:0 0 8px;font-size:15.5px;font-weight:800;">ساخت افزونه جدید در کمتر از ۱۰ ثانیه (Domain Plugin Scaffold)</h3>
        <p style="margin:0 0 10px;font-size:13.5px;color:var(--muted,#64748b);">
            هر افزونه جدید با دستور زیر در پوشه <code class="pl-mono">app/Plugins/</code> ساخته می‌شود و به‌صورت خودکار در <code class="pl-mono">core_plugin_manifests</code> و <code class="pl-mono">ModuleRegistry</code> ثبت خواهد شد:
        </p>
        <div class="pl-code">php artisan sazeh:make-plugin &lt;Name&gt; --title="عنوان افزونه"</div>
    </section>

    <section class="pl-card">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;flex-wrap:wrap;gap:8px;">
            <h3 style="margin:0;font-size:16px;font-weight:800;">فهرست افزونه‌های دامنه متصل‌شده به هسته (<span class="pl-mono">core_plugin_manifests</span>)</h3>
            <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
                @if(\Illuminate\Support\Facades\Route::has('admin.databases.index'))
                    <a href="{{ route('admin.databases.index') }}" class="pl-badge pl-info" style="text-decoration:none;padding:6px 12px;">مدیریت دیتابیس‌ها ↗</a>
                @endif
                @if(\Illuminate\Support\Facades\Route::has('admin.platform-config.index'))
                    <a href="{{ route('admin.platform-config.index') }}" class="pl-badge pl-ok" style="text-decoration:none;padding:6px 12px;">پیکربندی تنظیمات در Platform Config ↗</a>
                @endif
            </div>
        </div>

        @if(empty($plugins))
            <div style="padding:20px;text-align:center;color:var(--muted,#64748b);font-size:14px;">
                هنوز هیچ افزونه دامنه‌ای در رجیستری ثبت نشده است. برای شروع دستور بالا را اجرا کنید.
                @if(\Illuminate\Support\Facades\Route::has('admin.databases.index'))
                    <div style="margin-top:12px;">
                        <a href="{{ route('admin.databases.index') }}" class="pl-btn pl-btn-pri" style="text-decoration:none;">ساخت یا اتصال دیتابیس در صفحه مدیریت دیتابیس‌ها ↗</a>
                    </div>
                @endif
            </div>
        @else
            <div class="pl-tbl-wrap">
                <table class="pl-tbl">
                    <thead>
                        <tr>
                            <th>کلید افزونه</th>
                            <th>عنوان و پیش‌نیازها</th>
                            <th>وضعیت</th>
                            <th>دیتابیس فعلی</th>
                            <th>سازگاری</th>
                            <th>صفحه اصلی</th>
                            <th>قابلیت / پرداخت</th>
                            <th>عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($plugins as $p)
                        @php
                            $dbCfg = $p['db'];
                            $dbStats = $p['db_stats'];
                            $isDedicated = ($dbCfg['mode'] ?? 'shared') === 'dedicated';
                        @endphp
                        <tr>
                            <td>
                                <strong class="pl-mono">{{ $p['key'] }}</strong>
                                <span style="font-size:11px;color:var(--muted,#64748b);">v{{ $p['version'] }}</span>
                                <div style="font-size:11px;color:var(--muted,#64748b);" class="pl-mono">{{ $p['class'] }}</div>
                            </td>
                            <td>
                                {{ $p['settings_label'] }}
                                @if($p['has_settings'] && $p['is_active'])
                                    <div style="font-size:11px;color:#047857;">تب فعال (<span class="pl-mono">{{ $p['settings_group'] }}</span>)</div>
                                @endif
                                @if(! empty($p['dependencies']))
                                    <div style="font-size:11px;color:{{ ! empty($p['dep_check']['ok']) ? '#0369a1' : '#be123c' }};">وابستگی: <span class="pl-mono">{{ implode(', ', $p['dependencies']) }}</span></div>
                                @endif
                            </td>
                            <td>
                                @if($p['is_active'])
                                    <span class="pl-badge pl-ok">فعال</span>
                                @else
                                    <span class="pl-badge pl-off">غیرفعال</span>
                                @endif
                            </td>
                            <td>
                                @if($isDedicated)
                                    <span class="pl-badge pl-info">اختصاصی · {{ strtoupper($dbCfg['driver']) }}</span>
                                    <div style="font-size:11px;color:#475569;margin-top:3px;">
                                        <span class="pl-mono">{{ $dbCfg['driver'] === 'sqlite' ? basename($dbCfg['sqlite_path']) : $dbCfg['database'] }}</span>
                                        · {{ $dbStats['tables_found'] }} جدول ({{ number_format($dbStats['total_rows']) }} رکورد)
                                    </div>
                                @else
                                    <span class="pl-badge pl-muted">مشترک (هسته)</span>
                                    <div style="font-size:11px;color:#64748b;margin-top:3px;">
                                        {{ $dbStats['tables_found'] }} جدول · {{ number_format($dbStats['total_rows']) }} رکورد
                                    </div>
                                @endif
                            </td>
                            <td>
                                @if($p['supports_current'])
                                    <span class="pl-badge pl-ok">سازگار</span>
                                @else
                                    <span class="pl-badge pl-warn">{{ implode('، ', $p['supported_modes']) }}</span>
                                @endif
                            </td>
                            <td>
                                @if($p['home_url'])
                                    <a href="{{ $p['home_url'] }}" target="_blank" style="color:var(--pri,#0284c7);font-weight:700;" class="pl-mono">{{ $p['home_route'] }} ↗</a>
                                @elseif($p['home_route'])
                                    <span class="pl-badge pl-muted pl-mono">{{ $p['home_route'] }}</span>
                                @else
                                    <span style="color:var(--muted,#64748b);">—</span>
                                @endif
                            </td>
                            <td style="font-variant-numeric:tabular-nums;">{{ count($p['billable_features']) }} / {{ count($p['payable_types']) }}</td>
                            <td>
                                <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;">
                                    <button type="button"
                                            class="pl-btn js-toggle-db-panel"
                                            data-target="db-panel-{{ $p['key'] }}">
                                        تنظیم دیتابیس
                                    </button>
                                    <form method="POST" action="{{ route('admin.plugins.toggle', $p['key']) }}" style="display:inline;">
                                        @csrf
                                        <input type="hidden" name="active" value="{{ $p['is_active'] ? '0' : '1' }}">
                                        <button type="submit" class="pl-btn {{ $p['is_active'] ? 'pl-btn-off' : 'pl-btn-on' }}">
                                            {{ $p['is_active'] ? 'غیرفعال‌سازی' : 'فعال‌سازی' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- پنل‌های مدیریت دیتابیس اختصاصی برای هر افزونه --}}
            @foreach($plugins as $p)
            @php
                $dbCfg = $p['db'];
                $dbStats = $p['db_stats'];
                $isOpen = ($openDbKey ?? '') === $p['key'];
                $isDedicated = ($dbCfg['mode'] ?? 'shared') === 'dedicated';
                $hasExistingData = (int) ($dbStats['total_rows'] ?? 0) > 0;
            @endphp
            <div id="db-panel-{{ $p['key'] }}"
                 class="pl-db-panel js-db-panel {{ $isOpen ? '' : 'pl-hidden' }}"
                 data-plugin-key="{{ $p['key'] }}"
                 data-test-url="{{ route('admin.plugins.database.test', $p['key']) }}"
                 data-save-url="{{ route('admin.plugins.database.save', $p['key']) }}"
                 data-create-url="{{ route('admin.plugins.database.create', $p['key']) }}"
                 data-has-data="{{ $hasExistingData ? '1' : '0' }}"
                 data-rows="{{ (int) ($dbStats['total_rows'] ?? 0) }}">

                <div class="pl-db-head">
                    <div>
                        <h4 style="margin:0;font-size:15px;font-weight:800;color:#0f172a;">
                            مدیریت دیتابیس افزونه «{{ $p['settings_label'] }}»
                            <span class="pl-mono" style="color:#0369a1;font-size:12.5px;margin-right:6px;">{{ $dbCfg['connection_name'] }}</span>
                        </h4>
                        <div style="font-size:12px;color:#64748b;margin-top:3px;">
                            وضعیت فعلی:
                            <strong>{{ $isDedicated ? 'دیتابیس اختصاصی (' . strtoupper($dbCfg['driver']) . ')' : 'دیتابیس اصلی مشترک پلتفرم (' . strtoupper($coreDbDriver ?? 'mysql') . ')' }}</strong>
                            · {{ $dbStats['tables_found'] }} از {{ $p['declared_tables_count'] ?: $dbStats['tables_found'] }} جدول
                            · {{ number_format($dbStats['total_rows']) }} رکورد
                            @if(! empty($dbCfg['last_migrated_at']))
                                · آخرین Migrate: <span class="pl-mono">{{ $dbCfg['last_migrated_at'] }}</span>
                            @endif
                        </div>
                    </div>

                    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                        <div class="pl-db-tabs" role="tablist">
                            <button type="button" class="pl-db-tab is-active js-db-action-tab" data-tab="connect">اتصال به دیتابیس موجود</button>
                            <button type="button" class="pl-db-tab js-db-action-tab" data-tab="create">ساخت دیتابیس جدید</button>
                        </div>
                        <button type="button" class="pl-btn js-close-db-panel" data-target="db-panel-{{ $p['key'] }}">بستن</button>
                    </div>
                </div>

                @if($hasExistingData)
                    <div class="pl-alert pl-alert-warn" style="margin-bottom:12px;font-size:12.5px;">
                        هشدار حفظ داده: روی دیتابیس فعلی این افزونه <strong>{{ number_format($dbStats['total_rows']) }} رکورد</strong> در {{ $dbStats['tables_found'] }} جدول ثبت شده است.
                        تغییر دیتابیس یا ساخت دیتابیس جدید، داده‌های قبلی را حذف نمی‌کند اما به‌طور خودکار منتقل هم نمی‌شوند.
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.plugins.database.save', $p['key']) }}" class="js-db-form">
                    @csrf
                    <input type="hidden" name="mode" value="dedicated">

                    <div class="pl-db-grid">
                        <div class="pl-field">
                            <label>
                                <span>نوع دیتابیس (Driver)</span>
                                <small class="pl-mono">driver</small>
                            </label>
                            <select name="driver" class="js-db-driver">
                                <option value="mysql" {{ $dbCfg['driver'] === 'mysql' ? 'selected' : '' }}>MySQL</option>
                                <option value="mariadb" {{ $dbCfg['driver'] === 'mariadb' ? 'selected' : '' }}>MariaDB</option>
                                <option value="sqlite" {{ $dbCfg['driver'] === 'sqlite' ? 'selected' : '' }}>SQLite (فایل محلی)</option>
                            </select>
                        </div>

                        <div class="pl-field js-mysql-only {{ $dbCfg['driver'] === 'sqlite' ? 'pl-hidden' : '' }}">
                            <label>
                                <span>آدرس سرور (Host)</span>
                                <small class="pl-mono">host</small>
                            </label>
                            <input type="text" name="host" class="pl-mono" value="{{ $dbCfg['host'] }}" placeholder="127.0.0.1">
                        </div>

                        <div class="pl-field js-mysql-only {{ $dbCfg['driver'] === 'sqlite' ? 'pl-hidden' : '' }}">
                            <label>
                                <span>پورت (Port)</span>
                                <small class="pl-mono">port</small>
                            </label>
                            <input type="number" name="port" class="pl-mono" min="1" max="65535" value="{{ $dbCfg['port'] }}">
                        </div>

                        <div class="pl-field js-mysql-only {{ $dbCfg['driver'] === 'sqlite' ? 'pl-hidden' : '' }}">
                            <label>
                                <span>نام دیتابیس</span>
                                <small class="pl-mono">a-z 0-9 _</small>
                            </label>
                            <input type="text" name="database" class="pl-mono" value="{{ $dbCfg['database'] }}" placeholder="sazeh_{{ $p['key'] }}">
                        </div>

                        <div class="pl-field js-mysql-only {{ $dbCfg['driver'] === 'sqlite' ? 'pl-hidden' : '' }}">
                            <label>
                                <span>نام کاربری دیتابیس</span>
                                <small class="pl-mono">username</small>
                            </label>
                            <input type="text" name="username" class="pl-mono" value="{{ $dbCfg['username'] }}" autocomplete="off" placeholder="root">
                        </div>

                        <div class="pl-field js-mysql-only {{ $dbCfg['driver'] === 'sqlite' ? 'pl-hidden' : '' }}">
                            <label>
                                <span>رمز عبور (ذخیره رمزنگاری‌شده)</span>
                                @if($dbCfg['has_password'])
                                    <small style="color:#047857;font-weight:700;">رمز ذخیره شده</small>
                                @else
                                    <small>بدون رمز / جدید</small>
                                @endif
                            </label>
                            <input type="password" name="password" class="pl-mono" value="" autocomplete="new-password"
                                   placeholder="{{ $dbCfg['has_password'] ? 'برای حفظ رمز فعلی خالی بگذارید' : 'رمز عبور دیتابیس' }}">
                        </div>

                        <div class="pl-field js-sqlite-only {{ $dbCfg['driver'] === 'sqlite' ? '' : 'pl-hidden' }}" style="grid-column:span 2;">
                            <label>
                                <span>مسیر فایل SQLite (داخل <span class="pl-mono">database/plugins/</span>)</span>
                                <small>
                                    @if($dbCfg['sqlite_exists'])
                                        موجود ({{ $dbCfg['sqlite_size_kb'] }} KB)
                                    @else
                                        هنوز ساخته نشده
                                    @endif
                                </small>
                            </label>
                            <input type="text" name="sqlite_path" class="pl-mono" value="{{ $dbCfg['sqlite_path'] }}" placeholder="database/plugins/{{ $p['key'] }}.sqlite">
                        </div>

                        <div class="pl-field">
                            <label>
                                <span>پیشوند اضافی جداول (اختیاری)</span>
                                <small class="pl-mono">prefix</small>
                            </label>
                            <input type="text" name="prefix" class="pl-mono" value="{{ $dbCfg['prefix'] }}" placeholder="خالی (پیشنهادی)">
                        </div>

                        <div class="pl-field js-mysql-only {{ $dbCfg['driver'] === 'sqlite' ? 'pl-hidden' : '' }}">
                            <label><span>Charset</span></label>
                            <select name="charset" class="pl-mono">
                                <option value="utf8mb4" {{ $dbCfg['charset'] === 'utf8mb4' ? 'selected' : '' }}>utf8mb4 (پیشنهادی)</option>
                                <option value="utf8" {{ $dbCfg['charset'] === 'utf8' ? 'selected' : '' }}>utf8</option>
                            </select>
                        </div>

                        <div class="pl-field js-mysql-only {{ $dbCfg['driver'] === 'sqlite' ? 'pl-hidden' : '' }}">
                            <label><span>Collation</span></label>
                            <select name="collation" class="pl-mono">
                                <option value="utf8mb4_unicode_ci" {{ $dbCfg['collation'] === 'utf8mb4_unicode_ci' ? 'selected' : '' }}>utf8mb4_unicode_ci</option>
                                <option value="utf8mb4_persian_ci" {{ $dbCfg['collation'] === 'utf8mb4_persian_ci' ? 'selected' : '' }}>utf8mb4_persian_ci</option>
                                <option value="utf8mb4_general_ci" {{ $dbCfg['collation'] === 'utf8mb4_general_ci' ? 'selected' : '' }}>utf8mb4_general_ci</option>
                                <option value="utf8mb4_0900_ai_ci" {{ $dbCfg['collation'] === 'utf8mb4_0900_ai_ci' ? 'selected' : '' }}>utf8mb4_0900_ai_ci</option>
                                <option value="utf8_unicode_ci" {{ $dbCfg['collation'] === 'utf8_unicode_ci' ? 'selected' : '' }}>utf8_unicode_ci</option>
                            </select>
                        </div>
                    </div>

                    <div style="display:flex;flex-wrap:wrap;gap:16px;margin-top:12px;font-size:12.5px;color:#334155;">
                        @if($dbCfg['has_password'])
                            <label class="js-mysql-only {{ $dbCfg['driver'] === 'sqlite' ? 'pl-hidden' : '' }}" style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;">
                                <input type="checkbox" name="clear_password" value="1">
                                <span>پاک کردن رمز ذخیره‌شده (رمز خالی)</span>
                            </label>
                        @endif

                        <label class="js-create-only pl-hidden" style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;">
                            <input type="checkbox" name="also_migrate" value="1" checked>
                            <span>اجرای خودکار ساخت جداول (Migrate) بلافاصله پس از ساخت دیتابیس</span>
                        </label>

                        @if($hasExistingData)
                            <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;color:#92400e;font-weight:700;">
                                <input type="checkbox" name="confirm_switch" value="1">
                                <span>آگاهم که {{ number_format($dbStats['total_rows']) }} رکورد فعلی منتقل نمی‌شود و تغییر دیتابیس را تایید می‌کنم</span>
                            </label>
                        @endif
                    </div>

                    <div class="pl-probe-box js-probe-box" role="status" aria-live="polite"></div>

                    <div class="pl-db-actions">
                        <div class="pl-db-actions-grp">
                            <button type="button" class="pl-btn js-test-db-btn">تست اتصال</button>

                            <button type="submit" class="pl-btn pl-btn-pri js-connect-only">
                                ذخیره و اتصال به دیتابیس موجود
                            </button>

                            <button type="submit"
                                    formaction="{{ route('admin.plugins.database.create', $p['key']) }}"
                                    class="pl-btn pl-btn-on js-create-only pl-hidden">
                                ساخت دیتابیس جدید و اتصال
                            </button>
                        </div>

                        <div class="pl-db-actions-grp">
                            <button type="submit"
                                    formaction="{{ route('admin.plugins.database.migrate', $p['key']) }}"
                                    class="pl-btn pl-btn-dark">
                                ساخت جداول پلاگین (Migrate)
                            </button>

                            @if($isDedicated)
                                <button type="submit"
                                        formaction="{{ route('admin.plugins.database.reset', $p['key']) }}"
                                        class="pl-btn pl-btn-off"
                                        data-confirm="آیا افزونه «{{ $p['key'] }}» به دیتابیس اصلی پلتفرم بازگردد؟ (داده‌های دیتابیس اختصاصی حذف نمی‌شوند)">
                                    بازگشت به دیتابیس اصلی
                                </button>
                            @endif
                        </div>
                    </div>
                </form>

                <div class="pl-note-box">
                    <strong>راهنمای سریع:</strong>
                    رمز عبور به‌صورت رمزنگاری‌شده (<span class="pl-mono">Crypt</span>) ذخیره می‌شود و هرگز به‌صورت متن ساده برگردانده نمی‌شود؛ اتصال <span class="pl-mono">{{ $dbCfg['connection_name'] }}</span> در زمان بوت بدون دستکاری <span class="pl-mono">config/database.php</span> فعال می‌شود.
                    در حالت <strong>SQLite</strong> ساخت فایل جدید همیشه داخل <span class="pl-mono">database/plugins/</span> انجام می‌شود.
                    در حالت <strong>MySQL/MariaDB</strong> ساخت دیتابیس جدید نیازمند مجوز <span class="pl-mono">CREATE DATABASE</span> است (در هاست اشتراکی cPanel/DirectAdmin ابتدا دیتابیس خالی را از پنل هاست بسازید و سپس از تب «اتصال به دیتابیس موجود» متصل کنید).
                </div>
            </div>
            @endforeach
        @endif
    </section>

    @if(! empty($allBillableFeatures) || ! empty($allPayableTypes))
    <section class="pl-card">
        <h3 style="margin:0 0 12px;font-size:15.5px;font-weight:800;">قابلیت‌های قابل فروش و موضوعات پرداخت تجمیعی افزونه‌های فعال</h3>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:14px;">
            <div>
                <h4 style="margin:0 0 8px;font-size:13.5px;color:var(--muted,#64748b);">Billable Features (برای سهمیه پلن‌ها)</h4>
                @forelse($allBillableFeatures as $fk => $fMeta)
                    <div style="padding:6px 10px;border:1px solid #f1f5f9;border-radius:8px;margin-bottom:6px;font-size:13px;">
                        <strong class="pl-mono">{{ $fk }}</strong> — {{ $fMeta['label'] ?? $fk }}
                        <span class="pl-badge pl-muted pl-mono">{{ $fMeta['plugin'] ?? '' }}</span>
                    </div>
                @empty
                    <div style="font-size:13px;color:var(--muted,#64748b);">موردی ثبت نشده است.</div>
                @endforelse
            </div>
            <div>
                <h4 style="margin:0 0 8px;font-size:13.5px;color:var(--muted,#64748b);">Payable Types (متصل به UnifiedCheckout)</h4>
                @forelse($allPayableTypes as $pk => $pMeta)
                    <div style="padding:6px 10px;border:1px solid #f1f5f9;border-radius:8px;margin-bottom:6px;font-size:13px;">
                        <strong class="pl-mono">{{ $pk }}</strong> — {{ $pMeta['label'] ?? $pk }}
                        <span class="pl-badge pl-muted pl-mono">{{ $pMeta['plugin'] ?? '' }}</span>
                    </div>
                @empty
                    <div style="font-size:13px;color:var(--muted,#64748b);">موردی ثبت نشده است (فروش صرفاً از طریق پنل‌های مرکزی).</div>
                @endforelse
            </div>
        </div>
    </section>
    @endif

    <section style="background:#fff;border:1px solid var(--line,#e2e8f0);border-radius:16px;padding:18px;box-shadow:var(--shadow-sm);display:grid;gap:14px;">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
            <div>
                <h2 style="margin:0;font-size:16px;font-weight:900;color:var(--ink,#0f172a);">صفحه شروع اختصاصی هر نقش پس از ورود</h2>
                <p style="margin:4px 0 0;font-size:12.5px;color:var(--muted,#64748b);line-height:1.7;">
                    به‌صورت پیش‌فرض، هر کاربر پس از ورود به اولین صفحه مجاز خود می‌رود. در اینجا می‌توانید برای هر نقش مشخص (<code>role:&lt;id&gt;</code>) یا الگوی کلید نقش (<code>workspace:&lt;key&gt;</code>) صفحه شروع دلخواه تعیین کنید. اگر کاربر مجوز آن صفحه را نداشته باشد، سیستم خودکار به حالت پیش‌فرض بازمی‌گردد.
                </p>
            </div>
            <span class="pl-badge pl-muted pl-mono">{{ count($roleStartRules ?? []) }} قاعده فعال</span>
        </div>

        <form method="post" action="{{ route('admin.plugins.role_start_pages.save') }}" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:10px;align-items:end;">
            @csrf
            <label style="display:grid;gap:6px;font-size:12.5px;font-weight:700;color:var(--ink,#0f172a);">
                <span>نقش یا الگوی نقش</span>
                <select name="scope_key" required style="height:40px;border:1px solid var(--line,#cbd5e1);border-radius:10px;padding:0 10px;font-size:13px;background:#fff;">
                    <option value="">— انتخاب نقش —</option>
                    @foreach (($roleStartRoles ?? []) as $opt)
                        <option value="{{ $opt['scope_key'] }}">{{ $opt['label'] }}</option>
                    @endforeach
                </select>
            </label>
            <label style="display:grid;gap:6px;font-size:12.5px;font-weight:700;color:var(--ink,#0f172a);">
                <span>صفحه شروع پس از ورود</span>
                <select name="start_route" style="height:40px;border:1px solid var(--line,#cbd5e1);border-radius:10px;padding:0 10px;font-size:13px;background:#fff;">
                    <option value="">— پیش‌فرض خودکار (حذف قاعده) —</option>
                    @foreach (($roleStartPages ?? []) as $pg)
                        <option value="{{ $pg['route'] }}">[{{ $pg['panel'] === 'platform' ? 'پلتفرم' : 'فضای کاری' }}] {{ $pg['title'] }} ({{ $pg['route'] }})</option>
                    @endforeach
                </select>
            </label>
            <div>
                <button type="submit" style="height:40px;padding:0 18px;border:none;border-radius:10px;background:var(--pri,#0f766e);color:#fff;font-size:13px;font-weight:800;cursor:pointer;">
                    ذخیره صفحه شروع
                </button>
            </div>
        </form>

        @if (!empty($roleStartRules))
            <div style="display:grid;gap:6px;border-top:1px solid var(--line,#e2e8f0);padding-top:12px;">
                @foreach ($roleStartRules as $sKey => $rName)
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;padding:8px 12px;border-radius:10px;background:#f8fafc;border:1px solid var(--line,#e2e8f0);font-size:12.5px;">
                        <div>
                            <strong class="pl-mono">{{ $sKey }}</strong>
                            <span style="color:var(--muted,#64748b);margin:0 6px;">←</span>
                            <code class="pl-mono">{{ $rName }}</code>
                        </div>
                        <form method="post" action="{{ route('admin.plugins.role_start_pages.save') }}" style="margin:0;">
                            @csrf
                            <input type="hidden" name="scope_key" value="{{ $sKey }}">
                            <input type="hidden" name="start_route" value="">
                            <button type="submit" style="border:1px solid #fecaca;background:#fef2f2;color:#b91c1c;border-radius:8px;padding:4px 10px;font-size:11.5px;font-weight:700;cursor:pointer;">
                                حذف
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

</div>

<script>
(function () {
    'use strict';

    document.querySelectorAll('.js-toggle-db-panel').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id = btn.getAttribute('data-target');
            var panel = id ? document.getElementById(id) : null;
            if (!panel) return;
            var wasHidden = panel.classList.contains('pl-hidden');
            document.querySelectorAll('.js-db-panel').forEach(function (p) {
                p.classList.add('pl-hidden');
            });
            if (wasHidden) {
                panel.classList.remove('pl-hidden');
                panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        });
    });

    document.querySelectorAll('.js-close-db-panel').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id = btn.getAttribute('data-target');
            var panel = id ? document.getElementById(id) : null;
            if (panel) panel.classList.add('pl-hidden');
        });
    });

    document.querySelectorAll('.js-db-panel').forEach(function (panel) {
        var driverSelect = panel.querySelector('.js-db-driver');
        var tabs = panel.querySelectorAll('.js-db-action-tab');
        var testBtn = panel.querySelector('.js-test-db-btn');
        var probeBox = panel.querySelector('.js-probe-box');
        var form = panel.querySelector('.js-db-form');

        function syncDriverFields() {
            var isSqlite = driverSelect && driverSelect.value === 'sqlite';
            panel.querySelectorAll('.js-mysql-only').forEach(function (el) {
                el.classList.toggle('pl-hidden', isSqlite);
            });
            panel.querySelectorAll('.js-sqlite-only').forEach(function (el) {
                el.classList.toggle('pl-hidden', !isSqlite);
            });
        }

        function syncActionTab(tabName) {
            var isCreate = tabName === 'create';
            tabs.forEach(function (t) {
                t.classList.toggle('is-active', t.getAttribute('data-tab') === tabName);
            });
            panel.querySelectorAll('.js-connect-only').forEach(function (el) {
                el.classList.toggle('pl-hidden', isCreate);
            });
            panel.querySelectorAll('.js-create-only').forEach(function (el) {
                el.classList.toggle('pl-hidden', !isCreate);
            });
        }

        if (driverSelect) {
            driverSelect.addEventListener('change', syncDriverFields);
            syncDriverFields();
        }

        tabs.forEach(function (t) {
            t.addEventListener('click', function () {
                syncActionTab(t.getAttribute('data-tab') || 'connect');
            });
        });

        if (testBtn && form && probeBox) {
            testBtn.addEventListener('click', function () {
                var url = panel.getAttribute('data-test-url');
                if (!url) return;
                var prevText = testBtn.textContent;
                testBtn.disabled = true;
                testBtn.textContent = 'در حال بررسی اتصال...';
                probeBox.className = 'pl-probe-box is-show pl-alert-warn';
                probeBox.textContent = 'در حال برقراری ارتباط با سرور دیتابیس...';

                var body = new FormData(form);
                fetch(url, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: body,
                    credentials: 'same-origin'
                })
                .then(function (res) {
                    return res.json().catch(function () {
                        return { ok: false, error: 'پاسخ نامعتبر از سرور دریافت شد (HTTP ' + res.status + ').' };
                    });
                })
                .then(function (data) {
                    if (data && data.ok) {
                        probeBox.className = 'pl-probe-box is-show pl-alert-ok';
                        probeBox.textContent = data.message || 'اتصال برقرار است.';
                    } else {
                        probeBox.className = 'pl-probe-box is-show pl-alert-err';
                        probeBox.textContent = (data && data.error) ? data.error : 'برقراری اتصال ناموفق بود.';
                    }
                })
                .catch(function () {
                    probeBox.className = 'pl-probe-box is-show pl-alert-err';
                    probeBox.textContent = 'خطا در ارتباط با سرور برنامه. لطفاً دوباره تلاش کنید.';
                })
                .finally(function () {
                    testBtn.disabled = false;
                    testBtn.textContent = prevText;
                });
            });
        }
    });
})();
</script>
@endsection
