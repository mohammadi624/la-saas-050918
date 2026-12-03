@extends('sazeh::layouts.dashboard')

@section('title', 'مدیریت لایسنس محصولات')
@section('heading', 'مدیریت مستقل لایسنس نصب و امضای دیجیتال')

@php
    $fmtJalali = static function ($dt): string {
        if (empty($dt)) {
            return '—';
        }
        try {
            if (class_exists(\App\Modules\Panels\Models\PanelRules::class)) {
                return \App\Modules\Panels\Models\PanelRules::toJalali($dt, true, false);
            }
            return \Illuminate\Support\Carbon::parse($dt)->format('Y-m-d');
        } catch (\Throwable) {
            return (string) $dt;
        }
    };
@endphp

@section('content')
<style>
.lc-wrap{display:grid;gap:16px}
.lc-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
@media(max-width:860px){.lc-stats{grid-template-columns:repeat(2,minmax(0,1fr))}}
.lc-card{background:#fff;border:1px solid var(--line,#e2e8f0);border-radius:16px;padding:18px}
.lc-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}
@media(max-width:860px){.lc-grid{grid-template-columns:1fr}}
.lc-field{display:grid;gap:5px}
.lc-field label{font-size:12.5px;font-weight:700}
.lc-field input{padding:9px 11px;border:1px solid #cbd5e1;border-radius:10px;font-family:inherit;font-size:13.5px}
.lc-btn{padding:7px 12px;border-radius:9px;border:1px solid transparent;font-weight:700;cursor:pointer;font-size:12.5px;font-family:inherit}
.lc-pri{background:var(--pri,#3157c8);color:#fff}
.lc-ok{background:#ecfdf5;border-color:#a7f3d0;color:#047857}
.lc-warn{background:#fffbeb;border-color:#fde68a;color:#92400e}
.lc-tbl{width:100%;border-collapse:collapse;font-size:13px}
.lc-tbl th,.lc-tbl td{padding:9px 10px;border-bottom:1px solid #f1f5f9;text-align:right;vertical-align:top}
.lc-tbl th{background:#f8fafc;color:var(--muted);font-weight:800;font-size:12px}
.lc-code{font-family:monospace;background:#f1f5f9;padding:3px 8px;border-radius:6px;font-weight:800;font-size:12.5px}
</style>

<div class="lc-wrap" dir="rtl">
    <div class="lc-stats">
        <div class="lc-card"><div style="font-size:12px;color:var(--muted);">کل لایسنس‌ها</div><div style="font-size:22px;font-weight:800;">{{ $stats['total'] }}</div></div>
        <div class="lc-card"><div style="font-size:12px;color:var(--muted);">فعال</div><div style="font-size:22px;font-weight:800;color:#047857;">{{ $stats['active'] }}</div></div>
        <div class="lc-card"><div style="font-size:12px;color:var(--muted);">معلق</div><div style="font-size:22px;font-weight:800;color:#b45309;">{{ $stats['suspended'] }}</div></div>
        <div class="lc-card"><div style="font-size:12px;color:var(--muted);">منقضی‌شده</div><div style="font-size:22px;font-weight:800;color:#be123c;">{{ $stats['expired'] }}</div></div>
    </div>

    <section class="lc-card">
        <h3 style="margin:0 0 12px;font-size:15.5px;font-weight:800;">صدور لایسنس سالانه جدید (مستقل از اشتراک SaaS)</h3>
        <form method="POST" action="{{ route('admin.license.store') }}">
            @csrf
            <div class="lc-grid">
                <div class="lc-field">
                    <label>نام دارنده / سازمان</label>
                    <input type="text" name="holder_name" required placeholder="مثال: شرکت آتیه‌ساز">
                </div>
                <div class="lc-field">
                    <label>ایمیل دارنده</label>
                    <input type="email" name="holder_email" placeholder="ops@example.com">
                </div>
                <div class="lc-field">
                    <label>شناسه محصول</label>
                    <input type="text" name="product_code" value="sazeh-core">
                </div>
                <div class="lc-field">
                    <label>حداکثر نصب مجاز (دستگاه)</label>
                    <input type="number" name="max_installations" value="1" min="1" max="500">
                </div>
                <div class="lc-field">
                    <label>مهلت استفاده آفلاین (روز)</label>
                    <input type="number" name="offline_grace_days" value="7" min="0" max="365">
                </div>
                <div class="lc-field">
                    <label>مدت اعتبار (روز)</label>
                    <input type="number" name="validity_days" value="365" min="1" max="3650">
                </div>
            </div>
            <div style="margin-top:12px;">
                <button type="submit" class="lc-btn lc-pri">صدور کلید لایسنس جدید</button>
            </div>
        </form>
    </section>

    <section class="lc-card">
        <h3 style="margin:0 0 12px;font-size:15.5px;font-weight:800;">فهرست لایسنس‌های صادرشده (تمدید، تعلیق و انتقال)</h3>
        <div style="overflow:auto;">
            <table class="lc-tbl">
                <thead>
                    <tr>
                        <th>کلید لایسنس</th>
                        <th>دارنده و محصول</th>
                        <th>نصب‌ها / مهلت آفلاین</th>
                        <th>انقضا (شمسی)</th>
                        <th>وضعیت</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($licenses as $lic)
                    <tr>
                        <td><span class="lc-code" dir="ltr">{{ $lic->license_key }}</span></td>
                        <td>
                            <strong>{{ $lic->holder_name }}</strong>
                            <div style="font-size:11.5px;color:var(--muted);" dir="ltr">{{ $lic->product_code }} {{ $lic->holder_email ? '· ' . $lic->holder_email : '' }}</div>
                        </td>
                        <td>
                            {{ $lic->active_installations_count }} / {{ $lic->max_installations }} دستگاه
                            <div style="font-size:11.5px;color:var(--muted);">آفلاین: {{ $lic->offline_grace_days }} روز</div>
                        </td>
                        <td>{{ $fmtJalali($lic->expires_at) }}</td>
                        <td><strong>{{ $lic->status }}</strong></td>
                        <td style="display:flex;gap:6px;flex-wrap:wrap;">
                            <form method="POST" action="{{ route('admin.license.renew', $lic->license_key) }}" style="display:inline;">
                                @csrf
                                <input type="hidden" name="days" value="365">
                                <button type="submit" class="lc-btn lc-ok">+۱ سال تمدید</button>
                            </form>
                            <form method="POST" action="{{ route('admin.license.suspend', $lic->license_key) }}" style="display:inline;">
                                @csrf
                                <input type="hidden" name="action" value="{{ $lic->status === 'active' ? 'suspend' : 'reactivate' }}">
                                <button type="submit" class="lc-btn lc-warn">{{ $lic->status === 'active' ? 'تعلیق' : 'رفع تعلیق' }}</button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:18px;">هنوز لایسنسی صادر نشده است.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
