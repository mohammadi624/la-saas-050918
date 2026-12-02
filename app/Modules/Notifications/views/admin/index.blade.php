@extends('sazeh::layouts.dashboard')

@section('title', 'مرکز اعلان‌ها و لاگ پیامک')
@section('heading', 'مرکز اعلان‌ها، تست درگاه پیامک و گزارش ارسال‌ها')

@php
    $fmtJalali = static function ($dt): string {
        if (empty($dt)) {
            return '—';
        }
        try {
            if (class_exists(\App\Modules\Panels\Models\PanelRules::class)) {
                return \App\Modules\Panels\Models\PanelRules::toJalali($dt, true, true);
            }
            if (class_exists(\Sazeh\Core\Support\Jalali::class)) {
                return \Sazeh\Core\Support\Jalali::format($dt, false, true);
            }
            return \Illuminate\Support\Carbon::parse($dt)->format('Y-m-d H:i');
        } catch (\Throwable) {
            return (string) $dt;
        }
    };
@endphp
@section('content')
<style>
.nf-wrap{display:grid;gap:16px}
.nf-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
@media(max-width:900px){.nf-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}}
.nf-kpi{background:#fff;border:1px solid var(--line,#e2e8f0);border-radius:14px;padding:14px 16px;box-shadow:var(--shadow-sm)}
.nf-kpi-l{font-size:12.5px;color:var(--muted,#64748b);font-weight:700}
.nf-kpi-v{font-size:20px;font-weight:900;color:var(--ink,#0f172a);margin-top:4px}
.nf-card{background:#fff;border:1px solid var(--line,#e2e8f0);border-radius:14px;padding:18px;box-shadow:var(--shadow-sm)}
.nf-form{display:grid;grid-template-columns:1fr 2fr 1fr auto;gap:10px;align-items:end}
@media(max-width:900px){.nf-form{grid-template-columns:1fr}}
.nf-field{display:grid;gap:4px}
.nf-field label{font-size:13px;font-weight:700}
.nf-field input,.nf-field select{padding:8px 10px;border:1px solid var(--line,#cbd5e1);border-radius:9px;font-family:var(--font-ui);font-size:13.5px}
.nf-btn{padding:9px 16px;border-radius:9px;border:1px solid var(--pri,#3157c8);background:var(--pri,#3157c8);color:#fff;font-weight:700;cursor:pointer}
.nf-tbl-wrap{overflow-x:auto}
.nf-tbl{width:100%;border-collapse:collapse;font-size:13.5px}
.nf-tbl th,.nf-tbl td{padding:9px 10px;border-bottom:1px solid #f1f5f9;text-align:right;vertical-align:middle}
.nf-tbl th{background:#f8fafc;color:var(--muted);font-size:12.5px;font-weight:800}
</style>

<div class="nf-wrap" dir="rtl">
    <section class="nf-kpis">
        <div class="nf-kpi">
            <div class="nf-kpi-l">درایور فعال پیامک</div>
            <div class="nf-kpi-v" dir="ltr" style="text-align:right;">{{ $smsProvider }} ({{ $smsEnabled ? 'ON' : 'OFF' }})</div>
        </div>
        <div class="nf-kpi">
            <div class="nf-kpi-l">ارسال موفق واقعی</div>
            <div class="nf-kpi-v" style="color:#047857;">{{ number_format((int) $stats['sent']) }}</div>
        </div>
        <div class="nf-kpi">
            <div class="nf-kpi-l">ثبت‌شده در حالت لاگ/تست</div>
            <div class="nf-kpi-v" style="color:#2563eb;">{{ number_format((int) $stats['logged']) }}</div>
        </div>
        <div class="nf-kpi">
            <div class="nf-kpi-l">خطا در ارسال</div>
            <div class="nf-kpi-v" style="color:#be123c;">{{ number_format((int) $stats['failed']) }}</div>
        </div>
    </section>

    <section class="nf-card">
        <h3 style="margin:0 0 12px;font-size:16px;font-weight:800;">ارسال پیامک آزمایشی (بررسی اتصال کاوه‌نگار / ملی‌پیامک / IPPanel)</h3>
        <form method="POST" action="{{ route('admin.notifications.test') }}" class="nf-form">
            @csrf
            <div class="nf-field">
                <label>شماره موبایل گیرنده</label>
                <input type="text" name="mobile" placeholder="09120000000" dir="ltr" required>
            </div>
            <div class="nf-field">
                <label>متن پیامک آزمایشی</label>
                <input type="text" name="message" value="تست موفق وب‌سرویس پیامک سامانه سازه" required>
            </div>
            <div class="nf-field">
                <label>کد پترن/الگو (اختیاری)</label>
                <input type="text" name="pattern" placeholder="مثال: verify-otp" dir="ltr">
            </div>
            <button type="submit" class="nf-btn">ارسال تست</button>
        </form>
    </section>

    <section class="nf-card">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:12px;">
            <h3 style="margin:0;font-size:16px;font-weight:800;">تاریخچه اعلان‌ها و پیامک‌ها</h3>
            <form method="GET" action="{{ route('admin.notifications.index') }}" style="display:flex;gap:8px;">
                <select name="channel" onchange="this.form.submit()" style="padding:6px 10px;border:1px solid var(--line);border-radius:8px;">
                    <option value="all" @selected($channel === 'all')>همه کانال‌ها</option>
                    <option value="sms" @selected($channel === 'sms')>پیامک (SMS)</option>
                    <option value="mail" @selected($channel === 'mail')>ایمیل (Mail)</option>
                    <option value="in_app" @selected($channel === 'in_app')>اعلان داشبورد</option>
                </select>
                <select name="status" onchange="this.form.submit()" style="padding:6px 10px;border:1px solid var(--line);border-radius:8px;">
                    <option value="all" @selected($status === 'all')>همه وضعیت‌ها</option>
                    <option value="sent" @selected($status === 'sent')>ارسال‌شده</option>
                    <option value="logged" @selected($status === 'logged')>لاگ تست</option>
                    <option value="failed" @selected($status === 'failed')>ناموفق</option>
                    <option value="unread" @selected($status === 'unread')>خوانده‌نشده</option>
                </select>
            </form>
        </div>
        <div class="nf-tbl-wrap">
            <table class="nf-tbl">
                <thead>
                    <tr>
                        <th>کانال</th>
                        <th>رویداد</th>
                        <th>گیرنده</th>
                        <th>عنوان و متن</th>
                        <th>وضعیت</th>
                        <th>زمان</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td><code>{{ $log->channel }}</code></td>
                            <td><code>{{ $log->event_key }}</code></td>
                            <td dir="ltr" style="text-align:left;">{{ $log->recipient }}</td>
                            <td>
                                <strong>{{ $log->title }}</strong>
                                @if($log->body)
                                    <div style="font-size:12.5px;color:var(--muted);">{{ $log->body }}</div>
                                @endif
                            </td>
                            <td>{{ $log->status }}</td>
                            <td style="white-space:nowrap;font-size:12.5px;">{{ $fmtJalali($log->created_at) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align:center;color:var(--muted);padding:20px;">هنوز اعلانی ثبت نشده است.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
