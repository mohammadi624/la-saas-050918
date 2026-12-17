@extends('sazeh::layouts.dashboard')

@section('title', 'پشتیبان‌گیری و بازیابی کامل سایت')
@section('heading', 'مرکز پشتیبان‌گیری کامل (لوکال و هاست)')

@php
    $fmtDate = static function ($dt): string {
        if (empty($dt)) {
            return '—';
        }
        try {
            if (class_exists(\App\Modules\Panels\Models\PanelRules::class)) {
                return \App\Modules\Panels\Models\PanelRules::toJalali($dt, true);
            }
            return \Illuminate\Support\Carbon::parse($dt)->format('Y-m-d H:i');
        } catch (\Throwable) {
            return (string) $dt;
        }
    };
@endphp

@section('content')
<style>
.bka-wrap{display:grid;gap:16px}
.bka-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
.bka-kpi{
    background:#fff;border:1px solid var(--line);border-radius:14px;padding:14px 16px;
    box-shadow:var(--shadow-sm);display:grid;gap:5px;
}
.bka-kpi-lbl{font-size:var(--fs-sm);color:var(--muted);font-weight:700}
.bka-kpi-val{font-size:16px;font-weight:900;color:var(--ink)}
.bka-kpi-sub{font-size:var(--fs-sm);color:var(--muted)}
.bka-kpi.is-pri{border-color:var(--pri-soft-border);background:linear-gradient(180deg,var(--pri2),#fff 60%)}
.bka-grid-2{display:grid;grid-template-columns:1fr 1fr;gap:16px;align-items:start}
.bka-card{
    background:#fff;border:1px solid var(--line);border-radius:14px;padding:18px;
    box-shadow:var(--shadow-sm);display:grid;gap:14px;
}
.bka-card-hd{
    display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;
    padding-bottom:10px;border-bottom:1px solid #f1f5f9;
}
.bka-card-hd h2{margin:0;font-size:var(--fs-h2);font-weight:800;color:var(--ink)}
.bka-form{display:grid;gap:12px}
.bka-row-2{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.bka-btn{
    border:1px solid var(--line);border-radius:9px;padding:8px 13px;background:#fff;color:var(--ink);
    font-family:var(--font-ui);font-size:var(--fs-sm);font-weight:700;cursor:pointer;
    text-decoration:none;display:inline-flex;align-items:center;gap:6px;
}
.bka-btn:hover{border-color:var(--pri);color:var(--pri);background:var(--pri2)}
.bka-btn-pri{background:var(--pri);border-color:var(--pri);color:var(--pri-on)}
.bka-btn-pri:hover{background:var(--pri-hover);color:var(--pri-on)}
.bka-btn-no{background:#fef2f2;border-color:#fecaca;color:var(--no)}
.bka-btn-no:hover{background:var(--no);border-color:var(--no);color:#fff}
.bka-tbl-wrap{overflow-x:auto}
.bka-tbl{width:100%;border-collapse:collapse;font-size:var(--fs-body)}
.bka-tbl th,.bka-tbl td{padding:9px 10px;border-bottom:1px solid #f1f5f9;text-align:right;vertical-align:middle}
.bka-tbl th{background:#f8fafc;color:var(--muted);font-size:var(--fs-sm);font-weight:800;white-space:nowrap}
.bka-ltr{direction:ltr;text-align:left;font-family:Consolas,ui-monospace,monospace;white-space:nowrap}
.bka-cmd{
    background:#0f172a;color:#a7f3d0;border-radius:10px;padding:10px 14px;
    font-family:Consolas,ui-monospace,monospace;font-size:12.5px;direction:ltr;overflow-x:auto;
}
@media (max-width:980px){.bka-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.bka-grid-2{grid-template-columns:1fr}}
@media (max-width:560px){.bka-kpis,.bka-row-2{grid-template-columns:1fr}}
</style>

<div class="bka-wrap">
    @if ($errors->any())
        <div class="alert no" role="alert">
            @foreach ($errors->all() as $err)
                <div>{{ $err }}</div>
            @endforeach
        </div>
    @endif

    <section class="bka-kpis">
        <div class="bka-kpi is-pri">
            <span class="bka-kpi-lbl">محیط اجرای فعلی</span>
            <span class="bka-kpi-val">{{ $env['env_label'] }}</span>
            <span class="bka-kpi-sub">{{ $env['host'] }} · PHP {{ $env['php_version'] }}</span>
        </div>
        <div class="bka-kpi">
            <span class="bka-kpi-lbl">حالت بهره‌برداری (بخش ۱۳)</span>
            <span class="bka-kpi-val">{{ $env['operating_mode_label'] }}</span>
            <span class="bka-kpi-sub">کد حالت: <code>{{ $env['operating_mode'] }}</code></span>
        </div>
        @php
            $dedicatedList = isset($pluginDatabases) && is_array($pluginDatabases)
                ? $pluginDatabases
                : (is_array($env['dedicated_plugin_dbs'] ?? null) ? $env['dedicated_plugin_dbs'] : []);
        @endphp
        <div class="bka-kpi">
            <span class="bka-kpi-lbl">موتور دیتابیس و جداول</span>
            <span class="bka-kpi-val">{{ strtoupper($env['db_driver']) }} · {{ number_format($tablesCount) }} جدول</span>
            <span class="bka-kpi-sub">
                هسته: {{ $env['db_name'] }}
                @if (count($dedicatedList) > 0)
                    · + {{ count($dedicatedList) }} دیتابیس اختصاصی پلاگین
                @endif
            </span>
        </div>
        <div class="bka-kpi">
            <span class="bka-kpi-lbl">سیاست نگهداری (بخش ۱۱)</span>
            <span class="bka-kpi-val">{{ $env['schedule_label'] }} · {{ $env['retention_days'] }} روز</span>
            <span class="bka-kpi-sub">
                ZipArchive: {{ $env['zip_available'] ? 'فعال' : 'غیرفعال' }}
                @if ($env['free_space_mb'] !== null) · فضای آزاد: {{ number_format($env['free_space_mb']) }} MB @endif
            </span>
        </div>
    </section>

    <section class="bka-grid-2">
        <div class="bka-card">
            <div class="bka-card-hd">
                <h2>تهیه پشتیبان کامل پلتفرم</h2>
                <span class="b b-pri">همه جداول + فایل‌ها</span>
            </div>

            <form method="post" action="{{ route('admin.backups.create') }}" class="bka-form">
                @csrf
                <div class="bka-row-2">
                    <label class="f">
                        <span>فرمت خروجی</span>
                        <select name="format">
                            @if ($env['zip_available'])
                                <option value="zip" selected>آرشیو کامل ZIP (SQL + JSON + فایل‌ها)</option>
                            @endif
                            <option value="sql" @selected(!$env['zip_available'])>فایل دیتابیس SQL (.sql)</option>
                            <option value="json">فایل ساخت‌یافته JSON (.json)</option>
                        </select>
                    </label>

                    <label class="f">
                        <span>محل تحویل بکاپ</span>
                        <select name="destination">
                            <option value="download">دانلود مستقیم در مرورگر</option>
                            <option value="archive">ذخیره در آرشیو سرور / لوکال</option>
                        </select>
                    </label>
                </div>

                <input type="hidden" name="include_plugin_dbs_present" value="1">
                <label style="display:flex;align-items:flex-start;gap:8px;font-size:var(--fs-sm);cursor:pointer">
                    <input type="checkbox" name="include_plugin_dbs" value="1" checked style="margin-top:3px">
                    <span>
                        شامل خودکار دیتابیس‌های اختصاصی پلاگین‌ها در بکاپ ZIP و JSON (<code>plugin-databases/&lt;key&gt;/</code>)
                        @if (count($dedicatedList) > 0)
                            — شناسایی‌شده:
                            @foreach ($dedicatedList as $pdb)
                                <code>{{ $pdb['key'] }} ({{ strtoupper($pdb['driver']) }})</code>@if (!$loop->last)، @endif
                            @endforeach
                        @else
                            <span class="muted">(در حال حاضر دیتابیس اختصاصی فعالی ثبت نشده؛ مدیریت از <a href="{{ \Illuminate\Support\Facades\Route::has('admin.databases.index') ? route('admin.databases.index') : url('/admin/databases') }}" style="text-decoration:underline">مدیریت دیتابیس‌ها</a>)</span>
                        @endif
                    </span>
                </label>

                <label style="display:flex;align-items:center;gap:8px;font-size:var(--fs-sm);cursor:pointer">
                    <input type="checkbox" name="include_files" value="1" @checked($env['include_files'])>
                    <span>شامل فایل‌های آپلودشده و صفحات فایلی در بکاپ ZIP (<code>storage/app/public</code>، <code>uploads</code>، <code>views/pages</code>)</span>
                </label>

                <label style="display:flex;align-items:center;gap:8px;font-size:var(--fs-sm);cursor:pointer">
                    <input type="checkbox" name="include_code" value="1" @checked($env['include_code'])>
                    <span>شامل سورس کد پروژه در بکاپ ZIP (<code>app</code>، <code>packages</code>، <code>config</code>، <code>database</code>، <code>resources</code>، <code>routes</code>، <code>public</code> — بدون <code>vendor</code> و <code>.env</code>)</span>
                </label>

                <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap">
                    <span class="small muted">سازگار با MySQL، MariaDB، SQLite و PostgreSQL بدون نیاز به mysqldump</span>
                    <button type="submit" class="bka-btn bka-btn-pri">تولید بکاپ کامل</button>
                </div>
            </form>
        </div>

        <div class="bka-card">
            <div class="bka-card-hd">
                <h2>بکاپ اختصاصی برای یک مشتری یا فضای کاری</h2>
                <span class="b b-ok">ایزوله</span>
            </div>

            <form method="post" action="{{ route('admin.backups.customer') }}" class="bka-form">
                @csrf
                <label class="f">
                    <span>انتخاب کاربر / مشتری</span>
                    <select name="user_id" required>
                        <option value="">— انتخاب کاربر —</option>
                        @foreach ($users as $u)
                            <option value="{{ $u->id }}">#{{ $u->id }} · {{ $u->name ?: 'کاربر' }} ({{ $u->mobile ?: ($u->email ?: '—') }})</option>
                        @endforeach
                    </select>
                </label>

                <div class="bka-row-2">
                    <label class="f">
                        <span>فیلتر فضای کاری (اختیاری)</span>
                        <select name="workspace_id">
                            <option value="">همه فضاهای متعلق به کاربر انتخاب‌شده</option>
                            @foreach ($workspaces as $w)
                                <option value="{{ $w->id }}">#{{ $w->id }} · {{ $w->name }} (مالک: {{ $w->owner_name ?: $w->owner_id }})</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="f">
                        <span>فرمت فایل</span>
                        <select name="format">
                            @if ($env['zip_available'])
                                <option value="zip">آرشیو ZIP (JSON + SQL + CSV)</option>
                            @endif
                            <option value="json">JSON (.json)</option>
                            <option value="sql">SQL (.sql)</option>
                        </select>
                    </label>
                </div>

                <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap">
                    <span class="small muted">شامل رکوردهای ایزوله مشتری در دیتابیس هسته و دیتابیس‌های اختصاصی پلاگین‌ها (فیلترشده با <code>workspace_id</code>).</span>
                    <button type="submit" class="bka-btn bka-btn-pri">دانلود بکاپ مشتری</button>
                </div>
            </form>
        </div>
    </section>

    <section class="bka-card">
        <div class="bka-card-hd">
            <h2>آرشیو فایل‌های پشتیبان ذخیره‌شده ({{ count($stored) }})</h2>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
                <form method="post" action="{{ route('admin.backups.cleanup') }}" style="margin:0">
                    @csrf
                    <button type="submit" class="bka-btn">پاکسازی منقضی‌شده‌ها (&gt; {{ $env['retention_days'] }} روز)</button>
                </form>
                @if (\Illuminate\Support\Facades\Route::has('admin.platform-config.index'))
                    <a href="{{ route('admin.platform-config.index') }}#group-maintenance" class="bka-btn">تنظیمات نگهداری و زمان‌بندی</a>
                @endif
            </div>
        </div>

        <div class="bka-tbl-wrap">
            <table class="bka-tbl">
                <thead>
                    <tr>
                        <th>نام فایل</th>
                        <th>نوع</th>
                        <th>فرمت</th>
                        <th>حجم</th>
                        <th>تاریخ ثبت</th>
                        <th>وضعیت نگهداری</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($stored as $item)
                        <tr>
                            <td class="bka-ltr"><strong>{{ $item['filename'] }}</strong></td>
                            <td>
                                @if ($item['is_safety'])
                                    <span class="b b-warn">بکاپ ایمنی پیش از بازیابی</span>
                                @elseif ($item['scope'] === 'customer')
                                    <span class="b b-pri">مشتری</span>
                                @else
                                    <span class="b b-ok">بکاپ کامل</span>
                                @endif
                            </td>
                            <td><code>{{ strtoupper($item['format']) }}</code></td>
                            <td>{{ $item['size_human'] }}</td>
                            <td style="white-space:nowrap">{{ $fmtDate($item['created_at']) }}</td>
                            <td>
                                @if ($item['is_expired'])
                                    <span class="b b-warn">منقضی‌شده</span>
                                @else
                                    <span class="b b-ok">معتبر</span>
                                @endif
                            </td>
                            <td>
                                <div style="display:flex;gap:6px;flex-wrap:wrap">
                                    <a href="{{ route('admin.backups.stored.download', $item['filename']) }}" class="bka-btn" download>دانلود</a>
                                    <form method="post" action="{{ route('admin.backups.stored.delete', $item['filename']) }}" style="margin:0" data-confirm="این فایل بکاپ حذف شود؟">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="bka-btn bka-btn-no">حذف</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align:center;padding:22px;color:var(--muted)">
                                هنوز فایل پشتیبانی در آرشیو سرور/لوکال ذخیره نشده است. مسیر ذخیره: <code>storage/app/sazeh-backups</code>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="bka-grid-2">
        <div class="bka-card">
            <div class="bka-card-hd">
                <h2>بازیابی بکاپ (Restore)</h2>
                <span class="b b-warn">همراه با بکاپ ایمنی خودکار</span>
            </div>

            <form method="post" action="{{ route('admin.backups.restore') }}" enctype="multipart/form-data" class="bka-form" data-confirm="آیا از جایگزینی داده‌های فعلی با فایل بکاپ مطمئن هستید؟">
                @csrf
                <label class="f">
                    <span>آپلود فایل بکاپ (.zip, .sql, .json)</span>
                    <input type="file" name="backup_file" accept=".zip,.sql,.json">
                </label>

                <label class="f">
                    <span>یا انتخاب از فایل‌های ذخیره‌شده در آرشیو</span>
                    <select name="stored_file">
                        <option value="">— انتخاب از آرشیو —</option>
                        @foreach ($stored as $item)
                            <option value="{{ $item['filename'] }}">{{ $item['filename'] }} ({{ $item['size_human'] }})</option>
                        @endforeach
                    </select>
                </label>

                <label style="display:flex;align-items:center;gap:8px;font-size:var(--fs-sm);color:var(--no);font-weight:700;cursor:pointer">
                    <input type="checkbox" name="confirm_restore" value="1" required>
                    <span>تایید می‌کنم داده‌های فعلی جایگزین شود (قبل از بازیابی، بکاپ ایمنی خودکار گرفته می‌شود).</span>
                </label>

                <div style="display:flex;justify-content:flex-end">
                    <button type="submit" class="bka-btn bka-btn-no">شروع بازیابی بکاپ</button>
                </div>
            </form>
        </div>

        <div class="bka-card">
            <div class="bka-card-hd">
                <h2>اجرای خودکار در هاست و لوکال (Cron / Artisan)</h2>
            </div>
            <p class="small muted" style="margin:0;line-height:1.75">
                برای بکاپ‌گیری خودکار روی هاست (cPanel / DirectAdmin) یا Task Scheduler در ویندوز لوکال، دستور زیر را زمان‌بندی کنید:
            </p>
            <div class="bka-cmd">php artisan sazeh:backup --format=zip --with-code --cleanup</div>
            <p class="small muted" style="margin:0;line-height:1.75">
                این دستور بدون نیاز به دسترسی Shell یا <code>mysqldump</code> اجرا می‌شود، بکاپ کامل هسته همراه با دیتابیس‌های اختصاصی پلاگین‌ها را در مسیر
                <code>storage/app/sazeh-backups</code> ذخیره می‌کند و فایل‌های قدیمی‌تر از مهلت نگهداری بخش ۱۱ را خودکار پاک می‌کند.
                برای صرف‌نظر از دیتابیس‌های اختصاصی پلاگین‌ها گزینه <code>--no-plugin-dbs</code> را اضافه کنید.
            </p>
        </div>
    </section>

    @if (!empty($pluginDatabases))
        <section class="bka-card">
            <div class="bka-card-hd">
                <h2>بازیابی مستقل دیتابیس یک پلاگین (بدون تغییر هسته)</h2>
                <span class="b b-info">{{ count($pluginDatabases) }} دیتابیس اختصاصی متصل</span>
            </div>
            <p class="small muted" style="margin:0;line-height:1.75">
                می‌توانید فقط دیتابیس اختصاصی یک پلاگین را از فایل <code>database.sql</code> / <code>data.json</code> یا مستقیماً از داخل یک آرشیو <code>.zip</code> کامل پلتفرم (پوشه <code>plugin-databases/&lt;key&gt;/</code>) بازیابی کنید، بدون آنکه دیتابیس اصلی هسته یا سایر پلاگین‌ها تغییر کند.
            </p>
            <form method="post" action="{{ route('admin.backups.restore.plugin') }}" enctype="multipart/form-data" class="bka-form" data-confirm="آیا از بازیابی مستقل دیتابیس این پلاگین مطمئن هستید؟">
                @csrf
                <div class="bka-grid-2">
                    <label class="f">
                        <span>انتخاب پلاگین مقصد</span>
                        <select name="plugin_key" required>
                            @foreach ($pluginDatabases as $pdb)
                                <option value="{{ $pdb['key'] }}">{{ $pdb['key'] }} ({{ $pdb['driver'] ?? 'db' }} · {{ $pdb['connection'] }})</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="f">
                        <span>انتخاب فایل بکاپ از آرشیو (اختیاری)</span>
                        <select name="stored_file">
                            <option value="">— انتخاب از آرشیو —</option>
                            @foreach ($stored as $item)
                                <option value="{{ $item['filename'] }}">{{ $item['filename'] }} ({{ $item['size_human'] }})</option>
                            @endforeach
                        </select>
                    </label>
                </div>
                <label class="f">
                    <span>یا آپلود فایل بکاپ (.zip کامل، .sql یا .json پلاگین)</span>
                    <input type="file" name="backup_file" accept=".zip,.sql,.json">
                </label>
                <label style="display:flex;align-items:center;gap:8px;font-size:var(--fs-sm);color:var(--warn);font-weight:700;cursor:pointer">
                    <input type="checkbox" name="confirm_restore" value="1" required>
                    <span>تایید می‌کنم فقط جداول دیتابیس اختصاصی پلاگین انتخاب‌شده جایگزین شود (پیش از آن بکاپ ایمنی SQL از همان پلاگین ذخیره می‌شود).</span>
                </label>
                <div style="display:flex;justify-content:flex-end">
                    <button type="submit" class="bka-btn bka-btn-pri">بازیابی دیتابیس پلاگین</button>
                </div>
            </form>
        </section>
    @endif
</div>
@endsection
