@extends('sazeh::layouts.dashboard')

@section('title', $scope === 'platform' ? 'مدیریت صفحه ارتباط مالک سایت' : 'مدیریت صفحه ارتباط پنل من')

@section('content')
@php
    $prefix = $scope === 'platform' ? 'contact.platform' : 'contact.workspace';
@endphp

<div class="ct-wrap" dir="rtl">
    <style>
        .ct-wrap { width: 100%; max-width: 1120px; margin: 0 auto; color: #0f172a; font-family: var(--font-ui, inherit); font-size: var(--fs-body, 14px); line-height: 1.8; }
        .ct-wrap *, .ct-wrap *::before, .ct-wrap *::after { box-sizing: border-box; }
        .ct-hero { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; padding: 18px 20px; border-radius: 16px; background: linear-gradient(135deg, var(--side, #0f172a) 0%, var(--side-2, #1e293b) 100%); color: #fff; margin-bottom: 16px; }
        .ct-hero h1 { margin: 0; font-size: var(--fs-h1, 19px); font-weight: 800; color: #fff; }
        .ct-hero p { margin: 4px 0 0; font-size: var(--fs-sm, 12.5px); color: #cbd5e1; }
        .ct-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 18px; margin-bottom: 16px; box-shadow: 0 1px 2px rgba(15,23,42,.04); }
        .ct-card h2 { margin: 0 0 12px; font-size: var(--fs-h2, 16px); font-weight: 800; color: #0f172a; }
        .ct-card h3 { margin: 0 0 12px; font-size: var(--fs-h3, 14.5px); font-weight: 700; color: #0f172a; }
        .ct-grid-2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 14px; }
        .ct-grid-3 { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 10px; }
        .ct-grid-item { display: grid; grid-template-columns: 1.1fr 1fr 1fr 1fr auto; gap: 10px; align-items: end; }
        @media (max-width: 900px) { .ct-grid-item { grid-template-columns: 1fr; } }
        .ct-label { display: block; font-size: var(--fs-label, 13px); font-weight: 700; color: #334155; margin-bottom: 5px; }
        .ct-input { width: 100%; padding: 8px 11px; border: 1px solid #cbd5e1; border-radius: 10px; font-family: var(--font-ui, inherit); font-size: var(--fs-input, 14px); background: #fff; color: #0f172a; }
        .ct-input:focus { outline: none; border-color: var(--pri, #2563eb); box-shadow: 0 0 0 3px var(--pri-ring, rgba(37,99,235,.12)); }
        .ct-btn { display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 10px; font-family: var(--font-ui, inherit); font-size: var(--fs-btn, 13.5px); font-weight: 700; border: 1px solid transparent; cursor: pointer; text-decoration: none; }
        .ct-btn-dark { background: var(--pri, #10b981); color: var(--pri-on, #fff); }
        .ct-btn-blue { background: var(--pri, #2563eb); color: var(--pri-on, #fff); }
        .ct-btn-green { background: #059669; color: #fff; }
        .ct-btn-amber { background: #fef3c7; color: #92400e; border-color: #fcd34d; padding: 5px 10px; font-size: 12px; }
        .ct-btn-emerald { background: #d1fae5; color: #065f46; border-color: #6ee7b7; padding: 5px 10px; font-size: 12px; }
        .ct-btn-rose { background: #ffe4e6; color: #be123c; border-color: #fda4af; padding: 5px 10px; font-size: 12px; }
        .ct-alert-ok { padding: 12px 14px; border-radius: 12px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; font-size: 13px; margin-bottom: 14px; }
        .ct-alert-err { padding: 12px 14px; border-radius: 12px; background: #fff1f2; border: 1px solid #fecdd3; color: #9f1239; font-size: 13px; margin-bottom: 14px; }
        .ct-row { padding: 14px; border-radius: 12px; border: 1px solid #e2e8f0; background: #fff; margin-bottom: 10px; }
        .ct-row.is-off { background: #f8fafc; opacity: .75; }
        .ct-logo { width: 34px; height: 34px; border-radius: 9px; display: inline-flex; align-items: center; justify-content: center; color: #fff; font-weight: 800; font-size: 11px; flex-shrink: 0; }
    </style>

    <div class="ct-hero">
        <div>
            <h1>{{ $scope === 'platform' ? 'صفحه ارتباط با ما — مالک سایت' : 'صفحه ارتباط با ما — اختصاصی پنل شما' }}</h1>
            <p>تمام مقادیر (لوگو و لینک پیام‌رسان مثل بله، شماره تماس *، داخلی و وضعیت فعال/غیرفعال) بعداً هم قابل تغییر هستند.</p>
        </div>
        <a href="{{ $publicUrl }}" target="_blank" class="ct-btn ct-btn-dark">
            مشاهده صفحه عمومی ({{ $publicUrl }}) ↗
        </a>
    </div>

    @if(session('status'))
        <div class="ct-alert-ok">{{ session('status') }}</div>
    @endif

    @if($errors->any())
        <div class="ct-alert-err">
            @foreach($errors->all() as $err)
                <div>• {{ $err }}</div>
            @endforeach
        </div>
    @endif

    {{-- تنظیمات کلی صفحه --}}
    <form action="{{ route($prefix . '.page.update') }}" method="POST" class="ct-card">
        @csrf
        @method('PUT')
        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;margin-bottom:12px;">
            <h2 style="margin:0;">مشخصات و وضعیت کلی صفحه ارتباط</h2>
            <label style="display:inline-flex;align-items:center;gap:6px;font-size:12.5px;font-weight:700;cursor:pointer;">
                <input type="hidden" name="is_enabled" value="0">
                <input type="checkbox" name="is_enabled" value="1" @checked($page->is_enabled)>
                <span>صفحه ارتباط فعال و قابل مشاهده باشد</span>
            </label>
        </div>

        <div class="ct-grid-2">
            <div>
                <label class="ct-label">عنوان صفحه *</label>
                <input type="text" name="title" value="{{ old('title', $page->title) }}" required class="ct-input">
            </div>
            <div>
                <label class="ct-label">ساعات پاسخگویی</label>
                <input type="text" name="working_hours" value="{{ old('working_hours', $page->working_hours) }}" class="ct-input">
            </div>
            <div>
                <label class="ct-label">توضیح کوتاه</label>
                <input type="text" name="subtitle" value="{{ old('subtitle', $page->subtitle) }}" class="ct-input">
            </div>
            <div>
                <label class="ct-label">آدرس</label>
                <input type="text" name="address" value="{{ old('address', $page->address) }}" class="ct-input">
            </div>
        </div>

        <div style="display:flex;justify-content:flex-end;margin-top:14px;">
            <button type="submit" class="ct-btn ct-btn-blue">ذخیره مشخصات صفحه</button>
        </div>
    </form>

    <div class="ct-grid-2">
        {{-- افزودن شماره تماس + داخلی --}}
        <form action="{{ route($prefix . '.items.store') }}" method="POST" class="ct-card">
            @csrf
            <input type="hidden" name="kind" value="phone">
            <h3>افزودن شماره تماس * و داخلی</h3>
            <div class="ct-grid-3">
                <div>
                    <label class="ct-label">عنوان واحد *</label>
                    <input type="text" name="label" required placeholder="واحد فروش" class="ct-input">
                </div>
                <div>
                    <label class="ct-label">شماره تماس *</label>
                    <input type="text" dir="ltr" name="phone" required placeholder="021-88990011" class="ct-input">
                </div>
                <div>
                    <label class="ct-label">داخلی</label>
                    <input type="text" dir="ltr" name="extension" placeholder="101" class="ct-input">
                </div>
            </div>
            <div style="display:flex;align-items:center;justify-content:space-between;margin-top:14px;">
                <label style="display:inline-flex;align-items:center;gap:6px;font-size:12.5px;">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" checked>
                    <span>فعال باشد</span>
                </label>
                <button type="submit" class="ct-btn ct-btn-green">+ افزودن شماره</button>
            </div>
        </form>

        {{-- افزودن پیام‌رسان با لوگو و لینک (مثل بله) --}}
        <form action="{{ route($prefix . '.items.store') }}" method="POST" class="ct-card">
            @csrf
            <input type="hidden" name="kind" value="messenger">
            <h3>افزودن لوگو پیام‌رسان + لینک (بله، ایتا، ...)</h3>
            <div class="ct-grid-2">
                <div>
                    <label class="ct-label">لوگو / پیام‌رسان *</label>
                    <select name="platform_key" class="ct-input">
                        @foreach($catalog as $k => $title)
                            <option value="{{ $k }}">{{ $title }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="ct-label">عنوان دکمه *</label>
                    <input type="text" name="label" required placeholder="پشتیبانی در بله" class="ct-input">
                </div>
                <div>
                    <label class="ct-label">لینک مستقیم *</label>
                    <input type="text" dir="ltr" name="url" required placeholder="https://ble.ir/username" class="ct-input">
                </div>
                <div>
                    <label class="ct-label">آدرس لوگوی دلخواه (اختیاری)</label>
                    <input type="text" dir="ltr" name="logo_url" placeholder="https://..." class="ct-input">
                </div>
            </div>
            <div style="display:flex;align-items:center;justify-content:space-between;margin-top:14px;">
                <label style="display:inline-flex;align-items:center;gap:6px;font-size:12.5px;">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" checked>
                    <span>فعال باشد</span>
                </label>
                <button type="submit" class="ct-btn ct-btn-green">+ افزودن لینک ارتباطی</button>
            </div>
        </form>
    </div>

    {{-- ویرایش پویا و فعال/غیرفعال کردن هر ردیف --}}
    <div class="ct-card">
        <h3>کانال‌ها و شماره‌های ثبت‌شده (قابل ویرایش و فعال/غیرفعال)</h3>
        @forelse($page->items as $item)
            <div class="ct-row {{ $item->is_active ? '' : 'is-off' }}">
                <form action="{{ route($prefix . '.items.update', $item->id) }}" method="POST" class="ct-grid-item">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="ct-label">عنوان</label>
                        <input type="text" name="label" value="{{ $item->label }}" required class="ct-input">
                    </div>

                    @if($item->kind === 'phone')
                        <div>
                            <label class="ct-label">شماره تماس *</label>
                            <input type="text" dir="ltr" name="phone" value="{{ $item->phone }}" required class="ct-input">
                        </div>
                        <div>
                            <label class="ct-label">داخلی</label>
                            <input type="text" dir="ltr" name="extension" value="{{ $item->extension }}" class="ct-input">
                        </div>
                        <div style="font-size:12px;color:#64748b;padding-bottom:8px;">نوع: تماس تلفنی</div>
                    @else
                        <div>
                            <label class="ct-label">لوگو پیام‌رسان</label>
                            <select name="platform_key" class="ct-input">
                                @foreach($catalog as $k => $title)
                                    <option value="{{ $k }}" @selected($item->platform_key === $k)>{{ $title }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="ct-label">لینک *</label>
                            <input type="text" dir="ltr" name="url" value="{{ $item->url }}" required class="ct-input">
                        </div>
                        <div>
                            <label class="ct-label">لگو دلخواه URL</label>
                            <input type="text" dir="ltr" name="logo_url" value="{{ $item->logo_url }}" class="ct-input">
                        </div>
                    @endif

                    <div style="display:flex;align-items:center;gap:8px;">
                        <label style="display:inline-flex;align-items:center;gap:4px;font-size:12px;">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" @checked($item->is_active)>
                            <span>فعال</span>
                        </label>
                        <button type="submit" class="ct-btn ct-btn-blue">ذخیره</button>
                    </div>
                </form>

                <div style="display:flex;align-items:center;gap:8px;margin-top:10px;">
                    <form action="{{ route($prefix . '.items.toggle', $item->id) }}" method="POST" style="margin:0;">
                        @csrf
                        <button type="submit" class="ct-btn {{ $item->is_active ? 'ct-btn-amber' : 'ct-btn-emerald' }}">
                            {{ $item->is_active ? 'غیرفعال کردن' : 'فعال کردن' }}
                        </button>
                    </form>
                    <form action="{{ route($prefix . '.items.destroy', $item->id) }}" method="POST" style="margin:0;">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="ct-btn ct-btn-rose">حذف</button>
                    </form>
                </div>
            </div>
        @empty
            <p style="font-size:13px;color:#64748b;margin:0;">موردی ثبت نشده است.</p>
        @endforelse
    </div>
</div>
@endsection
