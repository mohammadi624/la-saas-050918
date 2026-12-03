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
.pl-kpi-v{font-size:18px;font-weight:900;color:var(--ink,#0f172a);margin-top:4px}
.pl-card{background:#fff;border:1px solid var(--line,#e2e8f0);border-radius:14px;padding:18px;box-shadow:var(--shadow-sm)}
.pl-code{background:#0f172a;color:#e2e8f0;padding:10px 14px;border-radius:10px;font-family:monospace;font-size:13px;direction:ltr;text-align:left;overflow-x:auto}
.pl-tbl-wrap{overflow-x:auto}
.pl-tbl{width:100%;border-collapse:collapse;font-size:13.5px}
.pl-tbl th,.pl-tbl td{padding:9px 10px;border-bottom:1px solid #f1f5f9;text-align:right;vertical-align:middle}
.pl-tbl th{background:#f8fafc;color:var(--muted);font-size:12.5px;font-weight:800}
.pl-badge{display:inline-flex;align-items:center;padding:2px 8px;border-radius:999px;font-size:11.5px;font-weight:800}
.pl-ok{background:#ecfdf5;color:#065f46}
.pl-warn{background:#fffbeb;color:#92400e}
.pl-off{background:#fef2f2;color:#991b1b}
.pl-muted{background:#f1f5f9;color:#475569}
.pl-btn{padding:5px 11px;border-radius:8px;border:1px solid #cbd5e1;background:#fff;font-size:12px;font-weight:700;cursor:pointer}
.pl-btn-on{background:#059669;color:#fff;border-color:#059669}
.pl-btn-off{background:#fff1f2;color:#be123c;border-color:#fecdd3}
</style>

<div class="pl-wrap" dir="rtl">
    <section class="pl-kpis">
        <div class="pl-kpi">
            <div class="pl-kpi-l">افزونه‌های ثبت‌شده / فعال</div>
            <div class="pl-kpi-v">{{ count($plugins) }} / {{ collect($plugins)->where('is_active', true)->count() }}</div>
        </div>
        <div class="pl-kpi">
            <div class="pl-kpi-l">حالت بهره‌برداری فعلی</div>
            <div class="pl-kpi-v" dir="ltr" style="text-align:right;">{{ $currentMode }}</div>
        </div>
        <div class="pl-kpi">
            <div class="pl-kpi-l">مسیر ریشه (/) و صفحه اصلی</div>
            <div class="pl-kpi-v" style="font-size:14px;">
                {{ $homeInfo['plugin_key'] ?: $homeInfo['configured'] }}
                <a href="{{ url('/') }}" target="_blank" style="font-size:12px;color:var(--pri);margin-right:6px;">پیش‌نمایش / ↗</a>
            </div>
        </div>
        <div class="pl-kpi">
            <div class="pl-kpi-l">موضوعات قابل پرداخت / قابلیت‌ها</div>
            <div class="pl-kpi-v">{{ count($allPayableTypes) }} / {{ count($allBillableFeatures) }}</div>
        </div>
    </section>

    <section class="pl-card">
        <h3 style="margin:0 0 8px;font-size:15.5px;font-weight:800;">ساخت افزونه جدید در کمتر از ۱۰ ثانیه (Domain Plugin Scaffold)</h3>
        <p style="margin:0 0 10px;font-size:13.5px;color:var(--muted);">
            هر افزونه جدید (املاک، فروشگاه، سرویس خودرو و...) با دستور زیر در پوشه <code dir="ltr">app/Plugins/</code> ساخته می‌شود و به‌صورت خودکار در <code dir="ltr">core_plugin_manifests</code> ثبت خواهد شد:
        </p>
        <div class="pl-code">php artisan sazeh:make-plugin RealEstate --title="سامانه املاک هوشمند"</div>
    </section>

    <section class="pl-card">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;flex-wrap:wrap;gap:8px;">
            <h3 style="margin:0;font-size:16px;font-weight:800;">فهرست افزونه‌های دامنه متصل‌شده به هسته (core_plugin_manifests)</h3>
            @if(\Illuminate\Support\Facades\Route::has('admin.platform-config.index'))
                <a href="{{ route('admin.platform-config.index') }}" class="pl-badge pl-ok" style="text-decoration:none;padding:6px 12px;">پیکربندی تنظیمات در Platform Config ↗</a>
            @endif
        </div>

        @if(empty($plugins))
            <div style="padding:20px;text-align:center;color:var(--muted);font-size:14px;">
                هنوز هیچ افزونه دامنه‌ای در رجیستری ثبت نشده است. برای شروع دستور بالا را اجرا کنید.
            </div>
        @else
            <div class="pl-tbl-wrap">
                <table class="pl-tbl">
                    <thead>
                        <tr>
                            <th>کلید افزونه</th>
                            <th>عنوان و پیش‌نیازها</th>
                            <th>وضعیت در دیتابیس</th>
                            <th>سازگاری با حالت فعلی</th>
                            <th>صفحه اصلی دامنه</th>
                            <th>قابلیت‌ها / پرداخت</th>
                            <th>عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($plugins as $p)
                        <tr>
                            <td>
                                <strong dir="ltr">{{ $p['key'] }}</strong>
                                <span style="font-size:11px;color:var(--muted);">v{{ $p['version'] }} (Core ≥ {{ $p['min_core_version'] ?? '1.0.0' }})</span>
                                <div style="font-size:11.5px;color:var(--muted);" dir="ltr">{{ $p['class'] }}</div>
                            </td>
                            <td>
                                {{ $p['settings_label'] }}
                                @if($p['has_settings'] && $p['is_active'])
                                    <div style="font-size:11.5px;color:#047857;">تب فعال در تنظیمات پلتفرم ({{ $p['settings_group'] }})</div>
                                @endif
                                @if(! empty($p['dependencies']))
                                    <div style="font-size:11.5px;color:{{ ! empty($p['dep_check']['ok']) ? '#0369a1' : '#be123c' }};">وابستگی‌ها: <span dir="ltr">{{ implode(', ', $p['dependencies']) }}</span></div>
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
                                @if($p['supports_current'])
                                    <span class="pl-badge pl-ok">سازگار ({{ $currentMode }})</span>
                                @else
                                    <span class="pl-badge pl-warn">فقط: {{ implode('، ', $p['supported_modes']) }}</span>
                                @endif
                            </td>
                            <td>
                                @if($p['home_url'])
                                    <a href="{{ $p['home_url'] }}" target="_blank" style="color:var(--pri);font-weight:700;">{{ $p['home_route'] }} ↗</a>
                                @elseif($p['home_route'])
                                    <span class="pl-badge pl-muted" dir="ltr">{{ $p['home_route'] }}</span>
                                @else
                                    <span style="color:var(--muted);">—</span>
                                @endif
                            </td>
                            <td>{{ count($p['billable_features']) }} / {{ count($p['payable_types']) }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.plugins.toggle', $p['key']) }}" style="display:inline;">
                                    @csrf
                                    <input type="hidden" name="active" value="{{ $p['is_active'] ? '0' : '1' }}">
                                    <button type="submit" class="pl-btn {{ $p['is_active'] ? 'pl-btn-off' : 'pl-btn-on' }}">
                                        {{ $p['is_active'] ? 'غیرفعال‌سازی' : 'فعال‌سازی' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    @if(! empty($allBillableFeatures) || ! empty($allPayableTypes))
    <section class="pl-card">
        <h3 style="margin:0 0 12px;font-size:15.5px;font-weight:800;">قابلیت‌های قابل فروش و موضوعات پرداخت تجمیعی افزونه‌های فعال</h3>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:14px;">
            <div>
                <h4 style="margin:0 0 8px;font-size:13.5px;color:var(--muted);">Billable Features (برای سهمیه پلن‌ها)</h4>
                @forelse($allBillableFeatures as $fk => $fMeta)
                    <div style="padding:6px 10px;border:1px solid #f1f5f9;border-radius:8px;margin-bottom:6px;font-size:13px;">
                        <strong dir="ltr">{{ $fk }}</strong> — {{ $fMeta['label'] ?? $fk }}
                        <span class="pl-badge pl-muted" dir="ltr">{{ $fMeta['plugin'] ?? '' }}</span>
                    </div>
                @empty
                    <div style="font-size:13px;color:var(--muted);">موردی ثبت نشده است.</div>
                @endforelse
            </div>
            <div>
                <h4 style="margin:0 0 8px;font-size:13.5px;color:var(--muted);">Payable Types (متصل به UnifiedCheckout)</h4>
                @forelse($allPayableTypes as $pk => $pMeta)
                    <div style="padding:6px 10px;border:1px solid #f1f5f9;border-radius:8px;margin-bottom:6px;font-size:13px;">
                        <strong dir="ltr">{{ $pk }}</strong> — {{ $pMeta['label'] ?? $pk }}
                        <span class="pl-badge pl-muted" dir="ltr">{{ $pMeta['plugin'] ?? '' }}</span>
                    </div>
                @empty
                    <div style="font-size:13px;color:var(--muted);">موردی ثبت نشده است.</div>
                @endforelse
            </div>
        </div>
    </section>
    @endif
</div>
@endsection
