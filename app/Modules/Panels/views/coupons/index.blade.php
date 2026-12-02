@extends('sazeh::layouts.dashboard')

@section('title', 'مدیریت کدهای تخفیف')
@section('heading', 'مدیریت متمرکز کدهای تخفیف و کوپن‌ها')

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
@include('sazeh::partials.jalali-picker')
<style>
.cp-wrap{display:grid;gap:18px}
.cp-card{background:#fff;border:1px solid var(--line,#e2e8f0);border-radius:16px;padding:18px}
.cp-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
@media(max-width:960px){.cp-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:560px){.cp-grid{grid-template-columns:1fr}}
.cp-field{display:grid;gap:5px}
.cp-field label{font-size:12.5px;font-weight:700;color:var(--ink,#0f172a)}
.cp-field input,.cp-field select{width:100%;padding:9px 11px;border:1px solid var(--line,#cbd5e1);border-radius:10px;font-family:inherit;font-size:13.5px}
.cp-btn{padding:9px 16px;border-radius:10px;border:1px solid transparent;font-weight:700;cursor:pointer;font-family:inherit;font-size:13px}
.cp-btn-pri{background:var(--pri,#3157c8);color:#fff}
.cp-btn-ok{background:#ecfdf5;border-color:#a7f3d0;color:#047857}
.cp-btn-no{background:#fff1f2;border-color:#fecdd3;color:#be123c}
.cp-tbl-wrap{overflow:auto}
.cp-tbl{width:100%;border-collapse:collapse;font-size:13.5px}
.cp-tbl th,.cp-tbl td{padding:9px 10px;border-bottom:1px solid #f1f5f9;text-align:right;vertical-align:middle}
.cp-tbl th{background:#f8fafc;color:var(--muted);font-size:12.5px;font-weight:800}
.cp-code{font-family:monospace;font-weight:800;background:#f1f5f9;padding:3px 8px;border-radius:7px;letter-spacing:.4px}
.cp-hint{font-size:11.5px;color:#64748b}
</style>

<div class="cp-wrap" dir="rtl">
    @if ($errors->any())
        <div style="background:#fff1f2;border:1px solid #fecdd3;color:#be123c;padding:12px 16px;border-radius:12px;font-size:13px;font-weight:700;">
            {{ $errors->first() }}
        </div>
    @endif

    <section class="cp-card">
        <h3 style="margin:0 0 14px;font-size:var(--fs-h2, 16px);font-weight:800;">ایجاد کد تخفیف جدید</h3>
        <form method="POST" action="{{ route('admin.coupons.store') }}">
            @csrf
            <div class="cp-grid">
                <div class="cp-field">
                    <label>کد تخفیف (لاتین)</label>
                    <input type="text" name="code" placeholder="مثال: SPRING20" value="{{ old('code') }}" required style="text-transform:uppercase" dir="ltr">
                </div>
                <div class="cp-field">
                    <label>عنوان کمپین</label>
                    <input type="text" name="title" placeholder="تخفیف بهاره پنل‌ها" value="{{ old('title') }}" required>
                </div>
                <div class="cp-field">
                    <label>نوع تخفیف</label>
                    <select name="type">
                        <option value="percent" @selected(old('type') === 'percent')>درصدی (٪)</option>
                        <option value="fixed" @selected(old('type') === 'fixed')>مبلغ ثابت (تومان)</option>
                    </select>
                </div>
                <div class="cp-field">
                    <label>مقدار (درصد یا تومان)</label>
                    <input type="number" name="value" min="1" value="{{ old('value', 10) }}" required>
                </div>
                <div class="cp-field">
                    <label>سقف مبلغ تخفیف (۰ = نامحدود)</label>
                    <input type="number" name="max_discount_minor" min="0" value="{{ old('max_discount_minor', 0) }}">
                </div>
                <div class="cp-field">
                    <label>حداقل مبلغ خرید (۰ = بدون شرط)</label>
                    <input type="number" name="min_purchase_minor" min="0" value="{{ old('min_purchase_minor', 0) }}">
                </div>
                <div class="cp-field">
                    <label>حداکثر تعداد کل استفاده (خالی = نامحدود)</label>
                    <input type="number" name="max_uses" min="1" value="{{ old('max_uses') }}">
                </div>
                <div class="cp-field">
                    <label>سقف استفاده هر کاربر (۰ = نامحدود)</label>
                    <input type="number" name="per_user_limit" min="0" value="{{ old('per_user_limit', 1) }}">
                </div>
                <div class="cp-field">
                    <label>دامنه کاربرد</label>
                    <select name="scope">
                        <option value="all" @selected(old('scope') === 'all')>همه بخش‌ها (پنل‌ها و افزونه‌ها)</option>
                        <option value="panels" @selected(old('scope') === 'panels')>فقط خرید و تمدید پنل (SaaS)</option>
                        <option value="plugins" @selected(old('scope') === 'plugins')>فقط سفارش‌های افزونه‌ها</option>
                    </select>
                </div>
                <div class="cp-field">
                    <label>تاریخ شروع شمسی (اختیاری)</label>
                    <input type="text" name="starts_at" data-jalali-picker="datetime" data-default-time="00:00" placeholder="1405/09/11 00:00" value="{{ old('starts_at') }}">
                    <span class="cp-hint">انتخاب از تقویم شمسی یا تایپ: 1405/09/11 00:00</span>
                </div>
                <div class="cp-field">
                    <label>تاریخ انقضا شمسی (اختیاری)</label>
                    <input type="text" name="ends_at" data-jalali-picker="datetime" data-default-time="23:59" placeholder="1405/09/30 23:59" value="{{ old('ends_at') }}">
                    <span class="cp-hint">انتخاب از تقویم شمسی یا تایپ: 1405/09/30 23:59</span>
                </div>
                <div class="cp-field" style="align-self:end;">
                    <button type="submit" class="cp-btn cp-btn-pri">ثبت کد تخفیف</button>
                </div>
            </div>
        </form>
    </section>

    <section class="cp-card">
        <h3 style="margin:0 0 12px;font-size:var(--fs-h2, 16px);font-weight:800;">فهرست کدهای تخفیف ({{ $coupons->count() }})</h3>
        <div class="cp-tbl-wrap">
            <table class="cp-tbl">
                <thead>
                    <tr>
                        <th>کد</th>
                        <th>عنوان</th>
                        <th>مقدار</th>
                        <th>حداقل خرید / سقف</th>
                        <th>بازه اعتبار (شمسی)</th>
                        <th>مصرف‌شده</th>
                        <th>دامنه</th>
                        <th>وضعیت</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($coupons as $c)
                        <tr>
                            <td><span class="cp-code">{{ $c->code }}</span></td>
                            <td>{{ $c->title }}</td>
                            <td>
                                @if($c->type === 'percent')
                                    {{ number_format((int) $c->value) }}٪
                                @else
                                    {{ number_format((int) $c->value) }} تومان
                                @endif
                            </td>
                            <td style="font-size:12.5px;color:var(--muted);">
                                حداقل: {{ (int) $c->min_purchase_minor > 0 ? number_format((int) $c->min_purchase_minor) : '—' }}
                                / سقف: {{ (int) $c->max_discount_minor > 0 ? number_format((int) $c->max_discount_minor) : 'نامحدود' }}
                            </td>
                            <td style="font-size:12px;color:var(--muted);white-space:nowrap;">
                                @if($c->starts_at || $c->ends_at)
                                    <div>شروع: <strong>{{ $fmtJalali($c->starts_at) }}</strong></div>
                                    <div>انقضا: <strong>{{ $fmtJalali($c->ends_at) }}</strong></div>
                                @else
                                    بدون محدودیت زمانی
                                @endif
                            </td>
                            <td>
                                {{ number_format((int) $c->used_count) }}
                                / {{ $c->max_uses ? number_format((int) $c->max_uses) : '∞' }}
                            </td>
                            <td>{{ $c->scope }}</td>
                            <td>
                                @if($c->is_active)
                                    <span style="color:#047857;font-weight:800;">فعال</span>
                                @else
                                    <span style="color:#be123c;font-weight:800;">غیرفعال</span>
                                @endif
                            </td>
                            <td style="display:flex;gap:6px;flex-wrap:wrap;">
                                <form method="POST" action="{{ route('admin.coupons.toggle', $c->id) }}">
                                    @csrf
                                    <button type="submit" class="cp-btn cp-btn-ok">{{ $c->is_active ? 'غیرفعال کن' : 'فعال کن' }}</button>
                                </form>
                                <form method="POST" action="{{ route('admin.coupons.destroy', $c->id) }}" onsubmit="return confirm('آیا از حذف این کد تخفیف مطمئن هستید؟')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="cp-btn cp-btn-no">حذف</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" style="text-align:center;color:var(--muted);padding:20px;">هنوز کد تخفیفی ثبت نشده است.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @if($recentRedemptions->count() > 0)
        <section class="cp-card">
            <h3 style="margin:0 0 12px;font-size:var(--fs-h2, 16px);font-weight:800;">آخرین استفاده‌های ثبت‌شده</h3>
            <div class="cp-tbl-wrap">
                <table class="cp-tbl">
                    <thead>
                        <tr>
                            <th>کد</th>
                            <th>شماره مرجع سفارش</th>
                            <th>مبلغ تخفیف</th>
                            <th>وضعیت</th>
                            <th>تاریخ (شمسی)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentRedemptions as $red)
                            <tr>
                                <td><span class="cp-code">{{ $red->code }}</span></td>
                                <td dir="ltr" style="text-align:left;font-family:monospace;">{{ $red->reference_code }}</td>
                                <td>{{ number_format((int) $red->discount_minor) }} تومان</td>
                                <td>{{ $red->status === 'applied' ? 'اعمال‌شده' : 'برگشت‌خورده' }}</td>
                                <td style="white-space:nowrap;">{{ $fmtJalali($red->created_at) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</div>
@endsection
