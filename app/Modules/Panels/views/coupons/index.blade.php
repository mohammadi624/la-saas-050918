@extends('sazeh::layouts.dashboard')

@section('title', 'مدیریت کدهای تخفیف')
@section('heading', 'مدیریت متمرکز کدهای تخفیف و کوپن‌ها')

@section('content')
<style>
.cp-wrap{display:grid;gap:16px}
.cp-card{background:#fff;border:1px solid var(--line, #e2e8f0);border-radius:14px;padding:18px;box-shadow:var(--shadow-sm)}
.cp-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
@media(max-width:960px){.cp-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:560px){.cp-grid{grid-template-columns:1fr}}
.cp-field{display:grid;gap:5px}
.cp-field label{font-size:var(--fs-label, 13px);font-weight:700;color:var(--ink, #0f172a)}
.cp-field input,.cp-field select{padding:8px 10px;border:1px solid var(--line, #cbd5e1);border-radius:9px;font-family:var(--font-ui);font-size:var(--fs-input, 13.5px)}
.cp-btn{border:1px solid var(--line, #cbd5e1);background:#fff;color:var(--ink);border-radius:9px;padding:8px 14px;font-family:var(--font-ui);font-size:var(--fs-btn, 13px);font-weight:700;cursor:pointer}
.cp-btn-pri{background:var(--pri, #3157c8);border-color:var(--pri, #3157c8);color:#fff}
.cp-btn-ok{background:#ecfdf5;border-color:#a7f3d0;color:#047857}
.cp-btn-no{background:#fef2f2;border-color:#fecaca;color:#be123c}
.cp-tbl-wrap{overflow-x:auto}
.cp-tbl{width:100%;border-collapse:collapse;font-size:var(--fs-body, 13.5px)}
.cp-tbl th,.cp-tbl td{padding:10px;border-bottom:1px solid #f1f5f9;text-align:right;vertical-align:middle}
.cp-tbl th{background:#f8fafc;color:var(--muted, #64748b);font-size:var(--fs-sm, 12.5px);font-weight:800}
.cp-code{font-family:ui-monospace,monospace;direction:ltr;display:inline-block;background:#f1f5f9;padding:2px 8px;border-radius:6px;font-weight:800}
</style>

<div class="cp-wrap" dir="rtl">
    @if ($errors->any())
        <div class="alert no" role="alert">
            @foreach ($errors->all() as $err)
                <div>{{ $err }}</div>
            @endforeach
        </div>
    @endif

    <section class="cp-card">
        <h3 style="margin:0 0 12px;font-size:var(--fs-h2, 16px);font-weight:800;">ایجاد کد تخفیف جدید</h3>
        <form method="POST" action="{{ route('admin.coupons.store') }}">
            @csrf
            <div class="cp-grid">
                <div class="cp-field">
                    <label>کد تخفیف (لاتین)</label>
                    <input type="text" name="code" value="{{ old('code') }}" placeholder="مثال: SPRING20" dir="ltr" required>
                </div>
                <div class="cp-field">
                    <label>عنوان کمپین</label>
                    <input type="text" name="title" value="{{ old('title') }}" placeholder="تخفیف بهاره پلن‌ها" required>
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
                    <label>تاریخ شروع (اختیاری)</label>
                    <input type="datetime-local" name="starts_at" value="{{ old('starts_at') }}">
                </div>
                <div class="cp-field">
                    <label>تاریخ انقضا (اختیاری)</label>
                    <input type="datetime-local" name="ends_at" value="{{ old('ends_at') }}">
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
                            <td colspan="8" style="text-align:center;color:var(--muted);padding:20px;">هنوز کد تخفیفی ثبت نشده است.</td>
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
                            <th>تاریخ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentRedemptions as $red)
                            <tr>
                                <td><span class="cp-code">{{ $red->code }}</span></td>
                                <td dir="ltr" style="text-align:left;font-family:monospace;">{{ $red->reference_code }}</td>
                                <td>{{ number_format((int) $red->discount_minor) }} تومان</td>
                                <td>{{ $red->status === 'applied' ? 'اعمال‌شده' : 'برگشت‌خورده' }}</td>
                                <td dir="ltr" style="text-align:left;">{{ $red->created_at }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</div>
@endsection
