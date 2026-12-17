@extends('sazeh::layouts.dashboard')

@section('title', 'مدیریت دیتابیس‌ها')
@section('heading', 'مدیریت دیتابیس‌های اختصاصی و اتصالات افزونه‌ها')

@section('content')
<style>
.dbm-wrap{display:grid;gap:16px}
.dbm-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
@media(max-width:960px){.dbm-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:560px){.dbm-kpis{grid-template-columns:1fr}}
.dbm-kpi{background:#fff;border:1px solid var(--line,#e2e8f0);border-radius:14px;padding:14px 16px;box-shadow:var(--shadow-sm)}
.dbm-kpi-l{font-size:12px;color:var(--muted,#64748b);font-weight:700}
.dbm-kpi-v{font-size:19px;font-weight:900;color:#0f172a;margin-top:4px;word-break:break-word}
.dbm-kpi-s{font-size:11.5px;color:#64748b;margin-top:3px}
.dbm-card{background:#fff;border:1px solid var(--line,#e2e8f0);border-radius:14px;padding:18px;box-shadow:var(--shadow-sm)}
.dbm-head{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;padding-bottom:12px;border-bottom:1px solid #e2e8f0;margin-bottom:14px}
.dbm-title{margin:0;font-size:15.5px;font-weight:800;color:#0f172a}
.dbm-sub{margin:2px 0 0;font-size:12.5px;color:#64748b}
.dbm-tabs{display:inline-flex;background:#e2e8f0;border-radius:9px;padding:3px;gap:3px}
.dbm-tab{border:none;background:transparent;color:#334155;font-size:12.5px;font-weight:700;padding:7px 14px;border-radius:7px;cursor:pointer;transition:background .15s,color .15s}
.dbm-tab.is-active{background:#fff;color:#0f172a;box-shadow:0 1px 2px rgba(15,23,42,.1)}
.dbm-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}
@media(max-width:900px){.dbm-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:600px){.dbm-grid{grid-template-columns:1fr}}
.dbm-field{display:flex;flex-direction:column;gap:4px}
.dbm-field label{font-size:12px;font-weight:700;color:#334155;display:flex;justify-content:space-between;gap:6px}
.dbm-field label small{font-weight:500;color:#64748b;font-size:11px}
.dbm-field input,.dbm-field select{width:100%;height:38px;padding:0 10px;border:1px solid #cbd5e1;border-radius:8px;background:#fff;color:#0f172a;font-size:13px}
.dbm-field input:focus,.dbm-field select:focus{outline:none;border-color:#0284c7;box-shadow:0 0 0 3px rgba(2,132,199,.12)}
.dbm-actions{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;padding-top:14px;margin-top:14px;border-top:1px solid #e2e8f0}
.dbm-grp{display:flex;flex-wrap:wrap;align-items:center;gap:8px}
.dbm-btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;padding:7px 14px;border-radius:8px;border:1px solid #cbd5e1;background:#fff;color:#0f172a;font-size:12.5px;font-weight:700;cursor:pointer;text-decoration:none;white-space:nowrap;transition:background .15s,border-color .15s}
.dbm-btn:hover{background:#f8fafc;border-color:#94a3b8}
.dbm-btn-sm{padding:5px 10px;font-size:11.5px}
.dbm-btn-pri{background:#0284c7;color:#fff;border-color:#0284c7}
.dbm-btn-pri:hover{background:#0369a1;border-color:#0369a1}
.dbm-btn-ok{background:#059669;color:#fff;border-color:#059669}
.dbm-btn-ok:hover{background:#047857;border-color:#047857}
.dbm-btn-off{background:#fff1f2;color:#be123c;border-color:#fecdd3}
.dbm-btn-off:hover{background:#ffe4e6}
.dbm-btn:disabled{opacity:.6;cursor:not-allowed}
.dbm-badge{display:inline-flex;align-items:center;padding:2px 8px;border-radius:6px;font-size:11.5px;font-weight:700;white-space:nowrap}
.dbm-b-ok{background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0}
.dbm-b-info{background:#f0f9ff;color:#0369a1;border:1px solid #bae6fd}
.dbm-b-warn{background:#fffbeb;color:#92400e;border:1px solid #fde68a}
.dbm-b-muted{background:#f1f5f9;color:#475569;border:1px solid #e2e8f0}
.dbm-alert{padding:11px 14px;border-radius:10px;font-size:13px;font-weight:600;border:1px solid transparent}
.dbm-alert-ok{background:#f0fdf4;border-color:#bbf7d0;color:#166534}
.dbm-alert-err{background:#fef2f2;border-color:#fecaca;color:#991b1b}
.dbm-alert-warn{background:#fffbeb;border-color:#fde68a;color:#92400e}
.dbm-probe{margin-top:12px;padding:10px 13px;border-radius:8px;font-size:12.5px;font-weight:600;display:none}
.dbm-probe.is-show{display:block}
.dbm-note{background:#f8fafc;border:1px solid #e2e8f0;border-radius:9px;padding:10px 13px;font-size:12px;color:#475569;line-height:1.8;margin-top:12px}
.dbm-tbl-wrap{overflow-x:auto}
.dbm-tbl{width:100%;border-collapse:collapse;font-size:12.5px}
.dbm-tbl th,.dbm-tbl td{padding:10px 10px;border-bottom:1px solid #e2e8f0;text-align:right;vertical-align:middle}
.dbm-tbl th{background:#f8fafc;color:#475569;font-size:12px;font-weight:800;white-space:nowrap}
.dbm-drawer{background:#f8fafc;border:1px solid #cbd5e1;border-radius:10px;padding:14px;margin:6px 0}
.dbm-mono{font-family:ui-monospace,SFMono-Regular,Consolas,monospace;direction:ltr;unicode-bidi:isolate;font-size:.9em}
.dbm-check{display:inline-flex;align-items:center;gap:6px;font-size:12.5px;font-weight:600;color:#334155;cursor:pointer}
.dbm-check input{width:15px;height:15px;cursor:pointer}
.dbm-hidden{display:none !important}
</style>

<div class="dbm-wrap" dir="rtl" id="dbmRoot" data-csrf="{{ csrf_token() }}">
    <section class="dbm-kpis">
        <div class="dbm-kpi">
            <div class="dbm-kpi-l">دیتابیس اصلی هسته (Core)</div>
            <div class="dbm-kpi-v dbm-mono" style="font-size:15px;">{{ strtoupper($coreDb['driver']) }} · {{ $coreDb['database'] }}</div>
            <div class="dbm-kpi-s">
                @if($coreDb['driver'] === 'sqlite')
                    فایل محلی ({{ $coreDb['charset'] }})
                @else
                    <span class="dbm-mono">{{ $coreDb['host'] }}:{{ $coreDb['port'] }}</span> · {{ $coreDb['charset'] }}
                @endif
            </div>
        </div>
        <div class="dbm-kpi">
            <div class="dbm-kpi-l">اتصال‌های اختصاصی فعال</div>
            <div class="dbm-kpi-v">{{ $dedicatedCount }}</div>
            <div class="dbm-kpi-s">ذخیره‌شده با رمزنگاری Crypt در هسته</div>
        </div>
        <div class="dbm-kpi">
            <div class="dbm-kpi-l">فایل‌های SQLite محلی</div>
            <div class="dbm-kpi-v">{{ count($sqliteFiles) }}</div>
            <div class="dbm-kpi-s">مسیر امن: <span class="dbm-mono">database/plugins/</span></div>
        </div>
        <div class="dbm-kpi">
            <div class="dbm-kpi-l">افزونه‌های نصب‌شده</div>
            <div class="dbm-kpi-v">{{ $installedCount }}</div>
            <div class="dbm-kpi-s">
                <a href="{{ route('admin.plugins.index') }}" style="color:#0284c7;text-decoration:none;font-weight:700;">رفتن به افزونه‌های دامنه ↗</a>
            </div>
        </div>
    </section>

    <section class="dbm-card">
        <div class="dbm-head">
            <div>
                <h2 class="dbm-title">ساخت دیتابیس جدید یا اتصال به دیتابیس موجود</h2>
                <p class="dbm-sub">حتی قبل از نصب افزونه می‌توانید دیتابیس اختصاصی آن را بسازید یا متصل کنید؛ اتصال به‌صورت خودکار با نام <span class="dbm-mono">plugin_&lt;key&gt;</span> ثبت می‌شود.</p>
            </div>
            @php
                $initialTab = old('main_tab', 'create') === 'connect' ? 'connect' : 'create';
            @endphp
            <div class="dbm-tabs" role="tablist">
                <button type="button" class="dbm-tab {{ $initialTab === 'create' ? 'is-active' : '' }}" data-main-tab="create">ساخت دیتابیس جدید</button>
                <button type="button" class="dbm-tab {{ $initialTab === 'connect' ? 'is-active' : '' }}" data-main-tab="connect">اتصال به دیتابیس موجود</button>
            </div>
        </div>

        <form id="dbmMainForm" method="POST" action="{{ $initialTab === 'connect' ? route('admin.databases.save') : route('admin.databases.create') }}"
              data-action-create="{{ route('admin.databases.create') }}"
              data-action-connect="{{ route('admin.databases.save') }}"
              data-action-test="{{ route('admin.databases.test') }}">
            @csrf
            <input type="hidden" name="mode" value="dedicated">
            <input type="hidden" name="redirect_to" value="databases">
            <input type="hidden" id="dbm_main_tab" name="main_tab" value="{{ $initialTab }}">

            <div class="dbm-grid">
                <div class="dbm-field">
                    <label for="dbm_key">
                        <span>کلید اتصال / افزونه (لاتین)</span>
                        <small class="dbm-mono">plugin_&lt;key&gt;</small>
                    </label>
                    <input id="dbm_key" name="plugin_key" type="text" class="dbm-mono"
                           list="dbmInstalledKeys"
                           placeholder="مثلاً: crm یا billing"
                           pattern="[a-z][a-z0-9_]*"
                           maxlength="64"
                           value="{{ old('plugin_key') }}"
                           required>
                    <datalist id="dbmInstalledKeys">
                        @foreach($installedKeys as $ik)
                            <option value="{{ $ik }}">
                        @endforeach
                    </datalist>
                </div>

                <div class="dbm-field">
                    <label for="dbm_driver">
                        <span>نوع دیتابیس (Driver)</span>
                    </label>
                    <select id="dbm_driver" name="driver" data-driver-select="main">
                        <option value="sqlite" {{ old('driver', 'sqlite') === 'sqlite' ? 'selected' : '' }}>SQLite (فایل محلی — همیشه در دسترس)</option>
                        <option value="mysql" {{ old('driver') === 'mysql' ? 'selected' : '' }}>MySQL</option>
                        <option value="mariadb" {{ old('driver') === 'mariadb' ? 'selected' : '' }}>MariaDB</option>
                    </select>
                </div>

                <div class="dbm-field" data-sqlite-group="main">
                    <label for="dbm_sqlite_path">
                        <span>مسیر فایل SQLite</span>
                        <small>فقط داخل database/plugins/</small>
                    </label>
                    <input id="dbm_sqlite_path" name="sqlite_path" type="text" class="dbm-mono"
                           placeholder="database/plugins/my_plugin.sqlite"
                           value="{{ old('sqlite_path') }}">
                </div>

                <div class="dbm-field dbm-hidden" data-mysql-group="main">
                    <label for="dbm_host"><span>هاست (Host)</span></label>
                    <input id="dbm_host" name="host" type="text" class="dbm-mono"
                           value="{{ old('host', $defaultMysqlHost) }}">
                </div>

                <div class="dbm-field dbm-hidden" data-mysql-group="main">
                    <label for="dbm_port"><span>پورت (Port)</span></label>
                    <input id="dbm_port" name="port" type="number" min="1" max="65535" class="dbm-mono"
                           value="{{ old('port', $defaultMysqlPort) }}">
                </div>

                <div class="dbm-field dbm-hidden" data-mysql-group="main">
                    <label for="dbm_database">
                        <span>نام دیتابیس</span>
                        <small>حروف، عدد و _</small>
                    </label>
                    <input id="dbm_database" name="database" type="text" class="dbm-mono"
                           placeholder="sazeh_plugin_db"
                           value="{{ old('database') }}">
                </div>

                <div class="dbm-field dbm-hidden" data-mysql-group="main">
                    <label for="dbm_username"><span>نام کاربری دیتابیس</span></label>
                    <input id="dbm_username" name="username" type="text" class="dbm-mono"
                           autocomplete="off"
                           value="{{ old('username') }}">
                </div>

                <div class="dbm-field dbm-hidden" data-mysql-group="main">
                    <label for="dbm_password">
                        <span>رمز عبور دیتابیس</span>
                        <small>ذخیره رمزنگاری‌شده</small>
                    </label>
                    <input id="dbm_password" name="password" type="password" class="dbm-mono"
                           autocomplete="new-password"
                           placeholder="رمز عبور">
                </div>

                <div class="dbm-field dbm-hidden" data-mysql-group="main">
                    <label for="dbm_charset"><span>Charset / Collation</span></label>
                    <select id="dbm_charset" name="charset">
                        <option value="utf8mb4" selected>utf8mb4 (پیشنهادی فارسی)</option>
                        <option value="utf8">utf8</option>
                    </select>
                    <input type="hidden" id="dbm_collation" name="collation" value="utf8mb4_unicode_ci">
                </div>

                <div class="dbm-field">
                    <label for="dbm_prefix">
                        <span>پیشوند جدول (اختیاری)</span>
                    </label>
                    <input id="dbm_prefix" name="prefix" type="text" class="dbm-mono"
                           placeholder="خالی بگذارید"
                           value="{{ old('prefix') }}">
                </div>
            </div>

            <div class="dbm-actions">
                <div class="dbm-grp">
                    <label class="dbm-check {{ $initialTab === 'connect' ? 'dbm-hidden' : '' }}" id="dbmAlsoMigrateWrap">
                        <input type="checkbox" name="also_migrate" value="1" {{ old('also_migrate', '1') ? 'checked' : '' }}>
                        <span>اجرای خودکار Migrate (در صورت نصب بودن افزونه)</span>
                    </label>
                    <label class="dbm-check">
                        <input type="checkbox" name="confirm_switch" value="1">
                        <span>تایید تغییر در صورت داشتن داده روی اتصال قبلی</span>
                    </label>
                </div>

                <div class="dbm-grp">
                    <button type="button" class="dbm-btn" id="dbmMainTestBtn">تست اتصال</button>
                    <button type="submit" class="dbm-btn dbm-btn-ok" id="dbmMainSubmitBtn">{{ $initialTab === 'connect' ? 'ذخیره و اتصال به دیتابیس موجود' : 'ساخت دیتابیس جدید و اتصال' }}</button>
                </div>
            </div>

            <div class="dbm-probe" id="dbmMainProbe" role="status" aria-live="polite"></div>

            <div class="dbm-note">
                <strong>راهنمای سریع:</strong>
                در حالت <strong>SQLite</strong> ساخت فایل جدید (<span class="dbm-mono">database/plugins/&lt;key&gt;.sqlite</span>) همیشه ممکن است و نیازی به مجوز سرور ندارد.
                در حالت <strong>MySQL / MariaDB</strong>، ساخت دیتابیس جدید نیازمند مجوز <span class="dbm-mono">CREATE DATABASE</span> است (در لوکال و سرور اختصاصی فعال است؛ روی هاست اشتراکی cPanel/DirectAdmin ابتدا دیتابیس خالی را در پنل هاست بسازید و از تب «اتصال به دیتابیس موجود» وصل کنید).
                رمز عبور پس از ذخیره هرگز به‌صورت متن ساده نمایش داده نمی‌شود.
            </div>
        </form>
    </section>

    <section class="dbm-card">
        <div class="dbm-head">
            <div>
                <h2 class="dbm-title">فهرست اتصالات دیتابیس ثبت‌شده و افزونه‌ها</h2>
                <p class="dbm-sub">اتصال‌های اختصاصی هنگام بوت لاراول به‌صورت خودکار بدون ویرایش <span class="dbm-mono">config/database.php</span> رجیستر می‌شوند.</p>
            </div>
            <span class="dbm-badge dbm-b-muted">{{ count($connections) }} مورد</span>
        </div>

        @if(empty($connections))
            <div style="padding:20px;text-align:center;color:#64748b;font-size:13.5px;">
                هنوز هیچ اتصال دیتابیس اختصاصی یا افزونه دامنه‌ای ثبت نشده است. از فرم بالا اولین دیتابیس را بسازید یا متصل کنید.
            </div>
        @else
            <div class="dbm-tbl-wrap">
                <table class="dbm-tbl">
                    <thead>
                        <tr>
                            <th>کلید / نام اتصال</th>
                            <th>وضعیت افزونه</th>
                            <th>حالت دیتابیس</th>
                            <th>درایور و مقصد</th>
                            <th>جداول / رکوردها</th>
                            <th>عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($connections as $item)
                            @php
                                $k = $item['key'];
                                $db = $item['db'];
                                $stats = $item['db_stats'];
                                $isDed = ($db['mode'] ?? 'shared') === 'dedicated';
                                $isOpen = $openDbPlugin === $k;
                            @endphp
                            <tr>
                                <td>
                                    <div style="font-weight:800;color:#0f172a;">{{ $item['label'] }}</div>
                                    <div class="dbm-mono" style="font-size:11.5px;color:#475569;">{{ $db['connection_name'] }}</div>
                                </td>
                                <td>
                                    @if($item['is_installed'])
                                        <span class="dbm-badge {{ $item['is_active'] ? 'dbm-b-ok' : 'dbm-b-warn' }}">
                                            {{ $item['is_active'] ? 'نصب‌شده · فعال' : 'نصب‌شده · غیرفعال' }}
                                        </span>
                                    @else
                                        <span class="dbm-badge dbm-b-muted">پیش‌پیکربندی‌شده</span>
                                    @endif
                                </td>
                                <td>
                                    @if($isDed)
                                        <span class="dbm-badge dbm-b-info">اختصاصی ({{ strtoupper($db['driver']) }})</span>
                                    @else
                                        <span class="dbm-badge dbm-b-muted">مشترک (هسته)</span>
                                    @endif
                                </td>
                                <td class="dbm-mono" style="font-size:11.5px;">
                                    @if($isDed)
                                        @if($db['driver'] === 'sqlite')
                                            {{ $db['sqlite_path'] }}
                                            @if($db['sqlite_exists'])
                                                <div style="color:#059669;direction:rtl;font-family:inherit;">فایل موجود ({{ $db['sqlite_size_kb'] }} KB)</div>
                                            @else
                                                <div style="color:#be123c;direction:rtl;font-family:inherit;">فایل یافت نشد</div>
                                            @endif
                                        @else
                                            {{ $db['host'] }}:{{ $db['port'] }} / {{ $db['database'] }}
                                        @endif
                                    @else
                                        {{ $coreDb['database'] }} (اصلی)
                                    @endif
                                </td>
                                <td>
                                    @if(!empty($stats['reachable']))
                                        <span>{{ (int) ($stats['tables_found'] ?? $stats['tables_count'] ?? 0) }} جدول</span>
                                        <span style="color:#94a3b8;">·</span>
                                        <span>{{ number_format((int) ($stats['total_rows'] ?? 0)) }} رکورد</span>
                                    @else
                                        <span class="dbm-badge dbm-b-warn">نامشخص / قطع</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="dbm-grp">
                                        <button type="button" class="dbm-btn dbm-btn-sm dbm-btn-pri" data-toggle-row="{{ $k }}">ویرایش</button>

                                        @if($item['is_installed'])
                                            <form method="POST" action="{{ route('admin.plugins.database.migrate', ['key' => $k]) }}" style="display:inline;">
                                                @csrf
                                                <input type="hidden" name="redirect_to" value="databases">
                                                <button type="submit" class="dbm-btn dbm-btn-sm">Migrate</button>
                                            </form>
                                        @endif

                                        @if($isDed && $item['is_installed'])
                                            <form method="POST" action="{{ route('admin.plugins.database.reset', ['key' => $k]) }}" style="display:inline;">
                                                @csrf
                                                <input type="hidden" name="redirect_to" value="databases">
                                                <button type="submit" class="dbm-btn dbm-btn-sm dbm-btn-off"
                                                        data-confirm="آیا اتصال این افزونه به دیتابیس اصلی هسته بازگردانده شود؟ (داده‌های دیتابیس فعلی حذف نمی‌شوند)">
                                                    بازگشت به اصلی
                                                </button>
                                            </form>
                                        @elseif(!$item['is_installed'])
                                            <form method="POST" action="{{ route('admin.databases.forget', ['key' => $k]) }}" style="display:inline;">
                                                @csrf
                                                <input type="hidden" name="redirect_to" value="databases">
                                                <button type="submit" class="dbm-btn dbm-btn-sm dbm-btn-off"
                                                        data-confirm="آیا رکورد این اتصال از پنل حذف شود؟ (فایل یا دیتابیس واقعی روی سرور پاک نمی‌شود)">
                                                    حذف اتصال
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            <tr id="dbm-row-{{ $k }}" class="{{ $isOpen ? '' : 'dbm-hidden' }}">
                                <td colspan="6" style="background:#f1f5f9;">
                                    <div class="dbm-drawer">
                                        @if((int) ($stats['total_rows'] ?? 0) > 0)
                                            <div class="dbm-alert dbm-alert-warn" style="margin-bottom:12px;">
                                                هشدار: روی اتصال فعلی «{{ $k }}» حدود {{ number_format((int) $stats['total_rows']) }} رکورد ثبت شده است. تغییر دیتابیس، داده‌ها را به‌صورت خودکار منتقل نمی‌کند؛ برای تغییر، تیک تایید را فعال کنید.
                                            </div>
                                        @endif
                                        <form method="POST" action="{{ route('admin.plugins.database.save', ['key' => $k]) }}"
                                              class="dbm-row-form"
                                              data-test-url="{{ route('admin.plugins.database.test', ['key' => $k]) }}"
                                              data-probe-id="dbm-probe-{{ $k }}">
                                            @csrf
                                            <input type="hidden" name="mode" value="dedicated">
                                            <input type="hidden" name="redirect_to" value="databases">

                                            <div class="dbm-grid">
                                                <div class="dbm-field">
                                                    <label><span>درایور</span></label>
                                                    <select name="driver" data-driver-select="row-{{ $k }}">
                                                        <option value="sqlite" {{ $db['driver'] === 'sqlite' ? 'selected' : '' }}>SQLite</option>
                                                        <option value="mysql" {{ $db['driver'] === 'mysql' ? 'selected' : '' }}>MySQL</option>
                                                        <option value="mariadb" {{ $db['driver'] === 'mariadb' ? 'selected' : '' }}>MariaDB</option>
                                                    </select>
                                                </div>

                                                <div class="dbm-field {{ $db['driver'] === 'sqlite' ? '' : 'dbm-hidden' }}" data-sqlite-group="row-{{ $k }}">
                                                    <label><span>مسیر SQLite</span></label>
                                                    <input type="text" name="sqlite_path" class="dbm-mono" value="{{ $db['sqlite_path'] }}">
                                                </div>

                                                <div class="dbm-field {{ $db['driver'] === 'sqlite' ? 'dbm-hidden' : '' }}" data-mysql-group="row-{{ $k }}">
                                                    <label><span>هاست</span></label>
                                                    <input type="text" name="host" class="dbm-mono" value="{{ $db['host'] }}">
                                                </div>

                                                <div class="dbm-field {{ $db['driver'] === 'sqlite' ? 'dbm-hidden' : '' }}" data-mysql-group="row-{{ $k }}">
                                                    <label><span>پورت</span></label>
                                                    <input type="number" name="port" min="1" max="65535" class="dbm-mono" value="{{ $db['port'] }}">
                                                </div>

                                                <div class="dbm-field {{ $db['driver'] === 'sqlite' ? 'dbm-hidden' : '' }}" data-mysql-group="row-{{ $k }}">
                                                    <label><span>نام دیتابیس</span></label>
                                                    <input type="text" name="database" class="dbm-mono" value="{{ $db['database'] }}">
                                                </div>

                                                <div class="dbm-field {{ $db['driver'] === 'sqlite' ? 'dbm-hidden' : '' }}" data-mysql-group="row-{{ $k }}">
                                                    <label><span>نام کاربری</span></label>
                                                    <input type="text" name="username" class="dbm-mono" autocomplete="off" value="{{ $db['username'] }}">
                                                </div>

                                                <div class="dbm-field {{ $db['driver'] === 'sqlite' ? 'dbm-hidden' : '' }}" data-mysql-group="row-{{ $k }}">
                                                    <label>
                                                        <span>رمز عبور جدید</span>
                                                        @if(!empty($db['has_password']))
                                                            <small style="color:#059669;">رمز ذخیره شده</small>
                                                        @endif
                                                    </label>
                                                    <input type="password" name="password" class="dbm-mono" autocomplete="new-password"
                                                           placeholder="{{ !empty($db['has_password']) ? 'برای حفظ رمز فعلی خالی بگذارید' : 'رمز عبور' }}">
                                                </div>

                                                <div class="dbm-field">
                                                    <label><span>پیشوند جدول</span></label>
                                                    <input type="text" name="prefix" class="dbm-mono" value="{{ $db['prefix'] }}">
                                                </div>
                                            </div>

                                            <div class="dbm-actions">
                                                <div class="dbm-grp">
                                                    @if(!empty($db['has_password']))
                                                        <label class="dbm-check">
                                                            <input type="checkbox" name="clear_password" value="1">
                                                            <span>پاک کردن رمز عبور ذخیره‌شده</span>
                                                        </label>
                                                    @endif
                                                    <label class="dbm-check">
                                                        <input type="checkbox" name="confirm_switch" value="1">
                                                        <span>تایید تغییر اتصال</span>
                                                    </label>
                                                </div>
                                                <div class="dbm-grp">
                                                    <button type="button" class="dbm-btn dbm-btn-sm dbm-row-test-btn">تست اتصال</button>
                                                    <button type="submit" class="dbm-btn dbm-btn-sm dbm-btn-ok">ذخیره تغییرات</button>
                                                </div>
                                            </div>
                                            <div class="dbm-probe" id="dbm-probe-{{ $k }}" role="status" aria-live="polite"></div>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="dbm-card">
        <div class="dbm-head">
            <div>
                <h2 class="dbm-title">فایل‌های SQLite موجود در <span class="dbm-mono">database/plugins/</span></h2>
                <p class="dbm-sub">برای اتصال هر فایل، کافی است مسیر آن را در تب «اتصال به دیتابیس موجود» انتخاب کنید.</p>
            </div>
            <span class="dbm-badge dbm-b-muted">{{ count($sqliteFiles) }} فایل</span>
        </div>

        @if(empty($sqliteFiles))
            <div style="padding:14px;text-align:center;color:#64748b;font-size:13px;">
                هنوز هیچ فایل SQLite در پوشه <span class="dbm-mono">database/plugins/</span> ساخته نشده است.
            </div>
        @else
            <div class="dbm-tbl-wrap">
                <table class="dbm-tbl">
                    <thead>
                        <tr>
                            <th>نام فایل</th>
                            <th>مسیر نسبی</th>
                            <th>حجم</th>
                            <th>آخرین تغییر</th>
                            <th>وضعیت اتصال</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($sqliteFiles as $sf)
                            <tr>
                                <td class="dbm-mono" style="font-weight:700;">{{ $sf['filename'] }}</td>
                                <td class="dbm-mono">{{ $sf['relative'] }}</td>
                                <td>{{ number_format($sf['size_kb']) }} KB</td>
                                <td class="dbm-mono">{{ $sf['modified_at'] }}</td>
                                <td>
                                    @if($sf['linked_key'])
                                        <span class="dbm-badge dbm-b-ok">متصل به plugin_{{ $sf['linked_key'] }}</span>
                                    @else
                                        <span class="dbm-badge dbm-b-muted">بدون اتصال</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>

<script>
(function () {
    var root = document.getElementById('dbmRoot');
    if (!root) return;
    var csrf = root.getAttribute('data-csrf') || '';

    function syncDriverFields(scope, driver) {
        var isSqlite = driver === 'sqlite';
        var sqlEls = root.querySelectorAll('[data-sqlite-group="' + scope + '"]');
        var myEls = root.querySelectorAll('[data-mysql-group="' + scope + '"]');
        for (var i = 0; i < sqlEls.length; i++) {
            sqlEls[i].classList.toggle('dbm-hidden', !isSqlite);
        }
        for (var j = 0; j < myEls.length; j++) {
            myEls[j].classList.toggle('dbm-hidden', isSqlite);
        }
    }

    var driverSelects = root.querySelectorAll('[data-driver-select]');
    for (var i = 0; i < driverSelects.length; i++) {
        (function (sel) {
            var scope = sel.getAttribute('data-driver-select');
            syncDriverFields(scope, sel.value);
            sel.addEventListener('change', function () {
                syncDriverFields(scope, sel.value);
            });
        })(driverSelects[i]);
    }

    var keyInput = document.getElementById('dbm_key');
    var sqliteInput = document.getElementById('dbm_sqlite_path');
    var userEditedSqlite = false;
    if (sqliteInput) {
        sqliteInput.addEventListener('input', function () {
            userEditedSqlite = sqliteInput.value.trim() !== '';
        });
    }
    if (keyInput && sqliteInput) {
        keyInput.addEventListener('input', function () {
            var clean = keyInput.value.toLowerCase().replace(/[^a-z0-9_]/g, '');
            if (!userEditedSqlite && clean !== '') {
                sqliteInput.value = 'database/plugins/' + clean + '.sqlite';
            }
        });
    }

    var charsetSel = document.getElementById('dbm_charset');
    var collationInp = document.getElementById('dbm_collation');
    if (charsetSel && collationInp) {
        charsetSel.addEventListener('change', function () {
            collationInp.value = charsetSel.value === 'utf8' ? 'utf8_unicode_ci' : 'utf8mb4_unicode_ci';
        });
    }

    var mainForm = document.getElementById('dbmMainForm');
    var mainSubmitBtn = document.getElementById('dbmMainSubmitBtn');
    var alsoMigrateWrap = document.getElementById('dbmAlsoMigrateWrap');
    var tabs = root.querySelectorAll('[data-main-tab]');
    for (var t = 0; t < tabs.length; t++) {
        (function (btn) {
            btn.addEventListener('click', function () {
                var mode = btn.getAttribute('data-main-tab');
                for (var k = 0; k < tabs.length; k++) {
                    tabs[k].classList.toggle('is-active', tabs[k] === btn);
                }
                if (mainForm) {
                    mainForm.action = mode === 'connect'
                        ? mainForm.getAttribute('data-action-connect')
                        : mainForm.getAttribute('data-action-create');
                }
                if (mainSubmitBtn) {
                    mainSubmitBtn.textContent = mode === 'connect'
                        ? 'ذخیره و اتصال به دیتابیس موجود'
                        : 'ساخت دیتابیس جدید و اتصال';
                }
                var tabInp = document.getElementById('dbm_main_tab');
                if (tabInp) {
                    tabInp.value = mode === 'connect' ? 'connect' : 'create';
                }
                if (alsoMigrateWrap) {
                    alsoMigrateWrap.classList.toggle('dbm-hidden', mode === 'connect');
                }
            });
        })(tabs[t]);
    }

    function showProbe(box, ok, text) {
        if (!box) return;
        box.className = 'dbm-probe is-show ' + (ok ? 'dbm-alert-ok' : 'dbm-alert-err');
        box.textContent = text;
    }

    function runAjaxTest(formEl, url, probeBox, btnEl) {
        if (!formEl || !url) return;
        var origText = btnEl ? btnEl.textContent : '';
        if (btnEl) {
            btnEl.disabled = true;
            btnEl.textContent = 'در حال تست...';
        }
        var fd = new FormData(formEl);
        fetch(url, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrf
            },
            body: fd,
            credentials: 'same-origin'
        })
        .then(function (res) {
            return res.json().catch(function () {
                return { ok: false, error: 'پاسخ نامعتبر از سرور (کد ' + res.status + ')' };
            });
        })
        .then(function (data) {
            if (data && data.ok) {
                showProbe(probeBox, true, data.message || 'اتصال با موفقیت برقرار شد.');
            } else {
                showProbe(probeBox, false, (data && data.error) ? data.error : 'اتصال برقرار نشد.');
            }
        })
        .catch(function () {
            showProbe(probeBox, false, 'خطا در ارتباط با سرور هنگام تست اتصال.');
        })
        .finally(function () {
            if (btnEl) {
                btnEl.disabled = false;
                btnEl.textContent = origText;
            }
        });
    }

    var mainTestBtn = document.getElementById('dbmMainTestBtn');
    var mainProbe = document.getElementById('dbmMainProbe');
    if (mainTestBtn && mainForm) {
        mainTestBtn.addEventListener('click', function () {
            runAjaxTest(mainForm, mainForm.getAttribute('data-action-test'), mainProbe, mainTestBtn);
        });
    }

    var rowToggleBtns = root.querySelectorAll('[data-toggle-row]');
    for (var r = 0; r < rowToggleBtns.length; r++) {
        (function (btn) {
            btn.addEventListener('click', function () {
                var key = btn.getAttribute('data-toggle-row');
                var row = document.getElementById('dbm-row-' + key);
                if (row) {
                    row.classList.toggle('dbm-hidden');
                }
            });
        })(rowToggleBtns[r]);
    }

    var rowTestBtns = root.querySelectorAll('.dbm-row-test-btn');
    for (var rt = 0; rt < rowTestBtns.length; rt++) {
        (function (btn) {
            btn.addEventListener('click', function () {
                var form = btn.closest('.dbm-row-form');
                if (!form) return;
                var probe = document.getElementById(form.getAttribute('data-probe-id'));
                runAjaxTest(form, form.getAttribute('data-test-url'), probe, btn);
            });
        })(rowTestBtns[rt]);
    }
})();
</script>
@endsection
