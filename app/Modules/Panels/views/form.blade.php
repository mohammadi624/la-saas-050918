@extends('sazeh::layouts.dashboard')

@section('title', $panel->exists ? 'ویرایش پنل: ' . $panel->title : 'تعریف پنل جدید')

@section('content')
<div class="pf-wrap" dir="rtl">
    <style>
        .pf-wrap {
            max-width: 1220px;
            margin: 0 auto;
            padding: 12px 8px 36px;
            color: #0f172a;
            font-family: var(--font-ui, inherit);
            font-size: var(--fs-body, 14px);
            line-height: 1.75;
        }
        .pf-wrap *, .pf-wrap *::before, .pf-wrap *::after { box-sizing: border-box; }

        .pf-head {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 18px;
        }
        .pf-title { margin: 0; font-size: var(--fs-h1, 19px); font-weight: 800; color: #0f172a; }
        .pf-sub { margin: 4px 0 0; font-size: var(--fs-sm, 12.5px); color: #64748b; }

        .pf-layout {
            display: grid;
            grid-template-columns: minmax(0, 1.65fr) minmax(320px, 1fr);
            gap: 18px;
            align-items: start;
        }
        @media (max-width: 960px) { .pf-layout { grid-template-columns: 1fr; } }

        .pf-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
            overflow: hidden;
        }
        .pf-card-head {
            padding: 14px 18px;
            border-bottom: 1px solid #f1f5f9;
            background: #f8fafc;
            font-weight: 800;
            font-size: var(--fs-h2, 16px);
            color: #0f172a;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .pf-card-body { padding: 18px; }
        .pf-card-foot {
            padding: 14px 18px;
            background: #f8fafc;
            border-top: 1px solid #f1f5f9;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .pf-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px 16px; }
        @media (max-width: 640px) { .pf-grid { grid-template-columns: 1fr; } }
        .pf-col-full { grid-column: 1 / -1; }

        .pf-label { display: block; font-size: var(--fs-label, 13px); font-weight: 700; color: #1e293b; margin-bottom: 6px; }
        .pf-input, .pf-textarea {
            width: 100%;
            padding: 9px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            font-size: var(--fs-input, 14px);
            font-family: var(--font-ui, inherit);
            color: #0f172a;
            background: #ffffff;
            outline: none;
            transition: border-color 150ms ease, box-shadow 150ms ease;
        }
        .pf-input:focus, .pf-textarea:focus { border-color: var(--pri, #3157c8); box-shadow: 0 0 0 3px var(--pri-ring, rgba(49, 87, 200, 0.16)); }
        .pf-input-ltr { direction: ltr; text-align: left; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; }
        .pf-help { font-size: var(--fs-sm, 12.5px); color: #64748b; margin-top: 5px; line-height: 1.6; }
        .pf-error { font-size: var(--fs-sm, 12.5px); color: #be123c; margin-top: 5px; font-weight: 600; }

        .pf-switch-box {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 14px;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            background: #f8fafc;
            cursor: pointer;
        }
        .pf-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            padding: 0.58rem 1.2rem;
            border-radius: 0.6rem;
            font-size: var(--fs-btn, 13.5px);
            font-weight: 700;
            font-family: var(--font-ui, inherit);
            border: 1px solid transparent;
            cursor: pointer;
            text-decoration: none;
            transition: all 150ms ease;
        }
        .pf-btn-primary { background: var(--pri, #3157c8); color: var(--pri-on, #ffffff); box-shadow: 0 3px 10px var(--pri-shadow, rgba(49, 87, 200, 0.22)); }
        .pf-btn-primary:hover { background: var(--pri-hover, #1e40af); }
        .pf-btn-outline { background: #ffffff; color: #334155; border-color: #cbd5e1; }
        .pf-btn-outline:hover { background: #f8fafc; }

        /* جدول سازنده امکانات قیمت‌گذاری‌شده */
        .pf-addons-head {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.65rem;
            margin-bottom: 0.65rem;
        }
        .pf-preset-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 0.35rem;
            margin-bottom: 0.75rem;
        }
        .pf-preset-btn {
            padding: 0.28rem 0.65rem;
            border-radius: 999px;
            border: 1px dashed var(--pri-soft-border, #93c5fd);
            background: var(--pri2, #eff6ff);
            color: var(--pri-dark, #1d4ed8);
            font-size: var(--fs-sm, 12.5px);
            font-weight: 700;
            font-family: var(--font-ui, inherit);
            cursor: pointer;
            transition: all 140ms ease;
        }
        .pf-preset-btn:hover { filter: brightness(0.96); border-color: var(--pri, #3157c8); }
        .pf-addons-list { display: flex; flex-direction: column; gap: 0.75rem; }
        .pf-addon-row {
            border: 1px solid #e2e8f0;
            border-radius: 0.85rem;
            padding: 0.85rem 0.95rem;
            background: #f8fafc;
        }
        .pf-addon-grid {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 0.6rem;
            align-items: end;
        }
        @media (max-width: 820px) { .pf-addon-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        .pf-addon-span2 { grid-column: span 2; }
        .pf-addon-span3 { grid-column: span 3; }
        @media (max-width: 820px) { .pf-addon-span2, .pf-addon-span3 { grid-column: span 2; } }
        .pf-select {
            width: 100%;
            padding: 0.55rem 0.7rem;
            border: 1px solid #cbd5e1;
            border-radius: 0.6rem;
            font-size: 0.82rem;
            font-family: inherit;
            color: #0f172a;
            background: #ffffff;
            outline: none;
        }
        .pf-btn-del {
            background: #fff1f2;
            color: #be123c;
            border: 1px solid #fecdd3;
            padding: 0.45rem 0.7rem;
            border-radius: 0.55rem;
            font-size: 0.75rem;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
        }
        .pf-btn-del:hover { background: #ffe4e6; }

        /* کارت پیش‌نمایش زنده */
        .pf-preview {
            position: sticky;
            top: 1rem;
            background: #ffffff;
            border: 2px solid var(--pri, #3157c8);
            border-radius: 1.1rem;
            padding: 1.35rem;
            box-shadow: 0 12px 28px rgba(37, 99, 235, 0.09);
        }
        .pf-pv-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 0.5rem; margin-bottom: 0.75rem; }
        .pf-pv-code { font-family: monospace; font-size: 0.74rem; background: var(--pri2, #eff6ff); color: var(--pri-dark, #1d4ed8); padding: 0.15rem 0.5rem; border-radius: 0.4rem; direction: ltr; display: inline-block; }
        .pf-pv-prices { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 0.85rem; padding: 0.85rem 1rem; margin: 0.85rem 0; }
        .pf-pv-row { display: flex; justify-content: space-between; align-items: center; font-size: 0.83rem; }
        .pf-pv-row + .pf-pv-row { margin-top: 0.5rem; padding-top: 0.5rem; border-top: 1px dashed #cbd5e1; }
        .pf-pv-badge { display: inline-block; background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; padding: 0.12rem 0.5rem; border-radius: 999px; font-size: 0.72rem; font-weight: 700; }
        .pf-pv-feats { list-style: none; padding: 0; margin: 0.85rem 0 0; display: flex; flex-direction: column; gap: 0.45rem; font-size: 0.8rem; color: #334155; }
        .pf-pv-feats li { display: flex; align-items: center; gap: 0.4rem; }
        .pf-pv-dot { width: 7px; height: 7px; border-radius: 50%; background: #10b981; flex-shrink: 0; }
        .pf-pv-addons { margin-top: 0.9rem; padding-top: 0.8rem; border-top: 1px dashed #cbd5e1; }
        .pf-pv-addon-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            padding: 0.45rem 0.6rem;
            border-radius: 0.55rem;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            font-size: 0.77rem;
            margin-top: 0.4rem;
        }
        .pf-pv-qty {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
        }
        .pf-pv-qty button {
            width: 26px;
            height: 26px;
            border-radius: 6px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            cursor: pointer;
            font-weight: 800;
            font-size: 15px;
        }
        .pf-disc-box {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 12px;
            padding: 13px 15px;
        }
        .pf-disc-rules {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
            margin-top: 10px;
        }
        @media (max-width: 720px) { .pf-disc-rules { grid-template-columns: 1fr; } }
        .pf-disc-summary {
            margin-top: 10px;
            padding: 8px 11px;
            border-radius: 9px;
            background: #ffffff;
            border: 1px dashed var(--pri-soft-border, #93c5fd);
            font-size: 13.5px;
            font-weight: 700;
            color: var(--pri-dark, #1e3a8a);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 6px 12px;
        }
        .pf-triple-row {
            grid-column: 1 / -1;
            display: grid;
            grid-template-columns: minmax(120px, 0.7fr) 1fr 1fr;
            gap: 12px;
            align-items: stretch;
        }
        @media (max-width: 780px) { .pf-triple-row { grid-template-columns: 1fr; } }

        /* رنگ‌بندی متمایز عناوین فیلدها برای خوانایی سریع */
        .pf-lbl-title { color: var(--pri-dark, #1e3a8a); }
        .pf-lbl-code { color: #6d28d9; }
        .pf-lbl-price { color: #047857; }
        .pf-lbl-users { color: #1d4ed8; }
        .pf-lbl-desc { color: #475569; }
        .pf-lbl-disc { color: #b45309; }
        .pf-lbl-disc-step { color: #047857; }
        .pf-lbl-disc-cap { color: #6d28d9; }
        .pf-lbl-disc-max { color: #0369a1; }
        .pf-lbl-sort { color: #0f766e; }
        .pf-lbl-feats { color: #4338ca; }
        .pf-lbl-addons { color: #0e7490; }

        .pf-code-wrap {
            display: flex;
            align-items: stretch;
            gap: 6px;
        }
        .pf-code-wrap .pf-input { flex: 1; }
        .pf-auto-btn {
            padding: 0 10px;
            border-radius: 9px;
            border: 1px solid #ddd6fe;
            background: #f5f3ff;
            color: #6d28d9;
            font-size: 12.5px;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
            white-space: nowrap;
        }
        .pf-auto-btn:hover { background: #ede9fe; }

        .pf-price-stepper {
            display: flex;
            align-items: stretch;
            gap: 6px;
        }
        .pf-price-stepper .pf-input {
            flex: 1;
            border-color: #a7f3d0;
            background: #f0fdf4;
            font-weight: 800;
            color: #065f46;
        }
        .pf-price-stepper .pf-input:focus {
            border-color: #059669;
            box-shadow: 0 0 0 3px rgba(5, 150, 105, 0.14);
        }
        .pf-step-price-btn {
            padding: 0 11px;
            border-radius: 9px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #0f172a;
            font-size: 13px;
            font-weight: 800;
            font-family: inherit;
            cursor: pointer;
            white-space: nowrap;
            transition: all 140ms ease;
        }
        .pf-step-price-btn.is-plus {
            border-color: #a7f3d0;
            background: #ecfdf5;
            color: #047857;
        }
        .pf-step-price-btn.is-plus:hover { background: #d1fae5; }
        .pf-step-price-btn.is-minus {
            border-color: #fecdd3;
            background: #fff1f2;
            color: #be123c;
        }
        .pf-step-price-btn.is-minus:hover { background: #ffe4e6; }
    </style>

    @php
        $isEdit = $panel->exists;
        $actionUrl = $isEdit ? route('panels.update', $panel) : route('panels.store');
        $currencyLabel = match ($currency ?? 'IRT') {
            'IRR' => 'ریال',
            'USD' => 'دلار',
            default => 'تومان',
        };
        $featuresTextValue = old('features_text', is_array($panel->features) ? implode("\n", $panel->features) : '');
        $addonsInitial = old('addons', $panel->normalizedAddons());
        if (! is_array($addonsInitial)) {
            $addonsInitial = [];
        }
        $monthDiscCfg = old('month_discounts', $panel->normalizedMonthDiscounts());
        if (! is_array($monthDiscCfg)) {
            $monthDiscCfg = \App\Modules\Panels\Models\PanelRules::defaultMonthDiscounts();
        }
        $panelStorageMb = $panel->storage_mb ?? null;
        if ($isEdit && $panelStorageMb === null && \Illuminate\Support\Facades\Schema::hasColumn('panel_definitions', 'storage_mb')) {
            $panelStorageMb = \Illuminate\Support\Facades\DB::table('panel_definitions')
                ->where('id', $panel->getKey())
                ->value('storage_mb');
        }
        $oldStorageMb = old('storage_mb', $panelStorageMb !== null ? (int) $panelStorageMb : 250);
        $isStorageUnlimited = (bool) old('storage_unlimited', $panelStorageMb !== null && (int) $panelStorageMb === 0);
        $storagePreviewLabel = $isStorageUnlimited
            ? 'نامحدود'
            : (class_exists(\App\Modules\Media\Services\MediaService::class)
                ? \App\Modules\Media\Services\MediaService::formatStorageMbLabel(is_numeric($oldStorageMb) ? (int) $oldStorageMb : null)
                : ($oldStorageMb . ' مگابایت'));
    @endphp

    <div class="pf-head">
        <div>
            <h1 class="pf-title">{{ $isEdit ? 'ویرایش پنل: ' . $panel->title : 'تعریف پنل اشتراک جدید' }}</h1>
            <p class="pf-sub">تعرفه پایه ۱ ماهه، تخفیف پلکانی چندماهه و قابلیت‌های اضافی پنل در یک فرم خلاصه و یکپارچه</p>
        </div>
        <a href="{{ route('panels.index') }}" class="pf-btn pf-btn-outline">بازگشت به فهرست پنل‌ها</a>
    </div>

    <div class="pf-layout">
        <form method="POST" action="{{ $actionUrl }}" class="pf-card" id="pfPanelForm" data-is-edit="{{ $isEdit ? '1' : '0' }}">
            @csrf
            @if($isEdit)
                @method('PUT')
            @endif
            <input type="hidden" id="pf_yearly" name="price_yearly" value="{{ max(0, (int) old('price_yearly', $panel->price_yearly ?? 0)) }}">

            <div class="pf-card-head">
                <span>مشخصات تجاری و فنی پنل</span>
                @if($isEdit && !empty($panel->core_plan_id))
                    <span class="pf-pv-badge">متصل به core_plan #{{ $panel->core_plan_id }}</span>
                @endif
            </div>

            <div class="pf-card-body">
                <div class="pf-grid">
                    <div>
                        <label class="pf-label pf-lbl-title" for="pf_title">عنوان نمایشی پنل *</label>
                        <input type="text" id="pf_title" name="title" value="{{ old('title', $panel->title) }}" class="pf-input" placeholder="مثلاً: پنل حرفه‌ای املاک" required>
                        @error('title') <div class="pf-error">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label class="pf-label pf-lbl-code" for="pf_code">کد یکتای سیستم (Code) *</label>
                        <div class="pf-code-wrap">
                            <input type="text" id="pf_code" name="code" value="{{ old('code', $panel->code) }}" class="pf-input pf-input-ltr" placeholder="خودکار از عنوان..." required>
                            <button type="button" id="pfAutoCodeBtn" class="pf-auto-btn" title="تولید خودکار کد از عنوان">تولید خودکار</button>
                        </div>
                        <div class="pf-help">به‌صورت خودکار از عنوان ساخته می‌شود (حروف کوچک لاتین، عدد و خط تیره).</div>
                        @error('code') <div class="pf-error">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label class="pf-label pf-lbl-price" for="pf_monthly">قیمت پایه دوره ۱ ماهه ({{ $currencyLabel }}) *</label>
                        <div class="pf-price-stepper">
                            <button type="button" id="pfMonthlyPlus" class="pf-step-price-btn is-plus" title="افزایش ۱۰۰,۰۰۰ {{ $currencyLabel }}">+۱۰۰,۰۰۰</button>
                            <input type="number" min="0" step="100000" id="pf_monthly" name="price_monthly" value="{{ max(0, (int) old('price_monthly', $panel->price_monthly ?? 0)) }}" class="pf-input pf-input-ltr" required>
                            <button type="button" id="pfMonthlyMinus" class="pf-step-price-btn is-minus" title="کاهش ۱۰۰,۰۰۰ {{ $currencyLabel }}">−۱۰۰,۰۰۰</button>
                        </div>
                        <div class="pf-help" id="pfYearlyHint">گام افزایش/کاهش ۱۰۰,۰۰۰ {{ $currencyLabel }} (مقدار منفی مجاز نیست).</div>
                        @error('price_monthly') <div class="pf-error">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label class="pf-label pf-lbl-users" for="pf_max_users">سقف کاربران پایه</label>
                        <input type="number" min="0" id="pf_max_users" name="max_users" value="{{ max(0, (int) old('max_users', $panel->max_users ?? 5)) }}" class="pf-input pf-input-ltr">
                        <div class="pf-help">عدد ۰ به معنای تک‌کاربره است (در صورت غیرفعال بودن نامحدود).</div>
                        @error('max_users') <div class="pf-error">{{ $message }}</div> @enderror
                    </div>
                    <div class="pf-col-full">
                        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;margin-bottom:5px;">
                            <label class="pf-label pf-lbl-sort" for="pf_storage_mb" style="margin-bottom:0;">سهمیه فضای ذخیره‌سازی پایه (مگابایت)</label>
                            <div style="display:flex;flex-wrap:wrap;gap:6px;">
                                <button type="button" class="pf-preset-btn js-pf-storage-preset" data-mb="250">۲۵۰ MB</button>
                                <button type="button" class="pf-preset-btn js-pf-storage-preset" data-mb="1024">۱ GB (۱۰۲۴)</button>
                                <button type="button" class="pf-preset-btn js-pf-storage-preset" data-mb="5120">۵ GB (۵۱۲۰)</button>
                                <button type="button" class="pf-preset-btn js-pf-storage-preset" data-mb="10240">۱۰ GB (۱۰۲۴۰)</button>
                            </div>
                        </div>
                        <input type="number" min="0" id="pf_storage_mb" name="storage_mb" value="{{ $isStorageUnlimited ? 0 : $oldStorageMb }}" class="pf-input pf-input-ltr" placeholder="خالی = پیش‌فرض پلتفرم">
                        <div class="pf-help">مقدار فضای مجاز آپلود فایل/تصویر برای این پنل (بر حسب مگابایت). اگر خریدار افزونه <code>extra-storage</code> بخرد به این سهمیه اضافه می‌شود.</div>
                    </div>

                    <div class="pf-col-full">
                        <label class="pf-label pf-lbl-desc" for="pf_desc">توضیحات کوتاه</label>
                        <textarea id="pf_desc" name="description" rows="2" class="pf-input" placeholder="توضیح مختصر درباره مخاطب و کاربرد این پنل...">{{ old('description', $panel->description) }}</textarea>
                        @error('description') <div class="pf-error">{{ $message }}</div> @enderror
                    </div>

                    <div class="pf-col-full pf-disc-box">
                        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px;">
                            <div>
                                <div class="pf-label pf-lbl-disc" style="margin-bottom:2px;">تخفیف چندماهه (به ازای هر ماه بیشتر از ۱ ماه)</div>
                                <div class="pf-help" style="margin-top:0;">برای ۱ ماهه تخفیف ۰٪ است؛ برای بیشتر از ۱ ماه، تخفیف کل در ماه انتخابی محاسبه و روی کل مبلغ اعمال می‌شود.</div>
                            </div>
                            <div style="display:flex;flex-wrap:wrap;gap:6px;">
                                <button type="button" class="pf-preset-btn js-md-preset" data-step="0" data-cap="0">بدون تخفیف (۰٪)</button>
                                <button type="button" class="pf-preset-btn js-md-preset" data-step="1" data-cap="30">هر ماه بیشتر +۱٪</button>
                                <button type="button" class="pf-preset-btn js-md-preset" data-step="2" data-cap="30">هر ماه بیشتر +۲٪</button>
                            </div>
                        </div>

                        <div class="pf-disc-rules">
                            <div>
                                <label class="pf-label pf-lbl-disc-step" style="font-size:13px;" for="md_step">تخفیف به ازای هر ماه بیشتر از ۱ ماه (٪)</label>
                                <input type="number" min="0" max="50" id="md_step" name="month_discounts[step_pct]" value="{{ max(0, (int) ($monthDiscCfg['step_pct'] ?? 1)) }}" class="pf-input pf-input-ltr js-md-formula">
                            </div>
                            <div>
                                <label class="pf-label pf-lbl-disc-cap" style="font-size:13px;" for="md_cap">سقف حداکثر تخفیف کل (٪)</label>
                                <input type="number" min="0" max="90" id="md_cap" name="month_discounts[max_discount_pct]" value="{{ max(0, (int) ($monthDiscCfg['max_discount_pct'] ?? 30)) }}" class="pf-input pf-input-ltr js-md-formula">
                            </div>
                            <div>
                                <label class="pf-label pf-lbl-disc-max" style="font-size:13px;" for="md_max_months">حداکثر ماه قابل انتخاب خریدار</label>
                                <input type="number" min="1" max="36" id="md_max_months" name="month_discounts[max_months]" value="{{ max(1, (int) ($monthDiscCfg['max_months'] ?? 12)) }}" class="pf-input pf-input-ltr js-md-formula">
                            </div>
                        </div>

                        <div class="pf-disc-summary" id="mdLiveSummary"></div>
                    </div>

                    <div class="pf-triple-row">
                        <div>
                            <label class="pf-label pf-lbl-sort" for="pf_sort">ترتیب نمایش</label>
                            <input type="number" min="0" id="pf_sort" name="sort" value="{{ max(0, (int) old('sort', $panel->sort ?? 1)) }}" class="pf-input pf-input-ltr">
                            @error('sort') <div class="pf-error">{{ $message }}</div> @enderror
                        </div>

                        <label class="pf-switch-box" for="pf_unlimited">
                            <div>
                                <div style="font-size:14px;font-weight:700;color:#1d4ed8;">کاربران نامحدود</div>
                                <div style="font-size:12.5px;color:#64748b;">بدون سقف عضو</div>
                            </div>
                            <input type="hidden" name="users_unlimited" value="0">
                            <input type="checkbox" id="pf_unlimited" name="users_unlimited" value="1" @checked(old('users_unlimited', $panel->users_unlimited)) style="width:19px;height:19px;accent-color:#2563eb;">
                        </label>
                        <label class="pf-switch-box" for="pf_storage_unlimited">
                            <div>
                                <div style="font-size:14px;font-weight:700;color:#0f766e;">فضای ذخیره نامحدود</div>
                                <div style="font-size:12.5px;color:#64748b;">بدون سقف حجم فایل</div>
                            </div>
                            <input type="hidden" name="storage_unlimited" value="0">
                            <input type="checkbox" id="pf_storage_unlimited" name="storage_unlimited" value="1" @checked($isStorageUnlimited) style="width:19px;height:19px;accent-color:#0f766e;">
                        </label>

                        <label class="pf-switch-box" for="pf_active">
                            <div>
                                <div style="font-size:14px;font-weight:700;color:#047857;">وضعیت فعال</div>
                                <div style="font-size:12.5px;color:#64748b;">نمایش به خریدار</div>
                            </div>
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" id="pf_active" name="is_active" value="1" @checked(old('is_active', $panel->exists ? $panel->is_active : true)) style="width:19px;height:19px;accent-color:#059669;">
                        </label>
                    </div>

                    <div class="pf-col-full">
                        <label class="pf-label pf-lbl-feats" for="pf_features">امکانات پایه شامل‌شده در قیمت پایه (هر خط یک مورد)</label>
                        <textarea id="pf_features" name="features_text" rows="2" class="pf-textarea" placeholder="پشتیبانی استاندارد&#10;گزارش‌گیری پایه&#10;گواهی SSL رایگان">{{ $featuresTextValue }}</textarea>
                        @error('features') <div class="pf-error">{{ $message }}</div> @enderror
                    </div>

                    <div class="pf-col-full" style="padding-top:0.5rem;border-top:1px solid #e2e8f0;">
                        <div class="pf-addons-head">
                            <div>
                                <div class="pf-label pf-lbl-addons" style="margin-bottom:0.15rem;">امکانات و قابلیت‌های قابل انتخاب و قیمت‌گذاری شده (Add-ons)</div>
                                <div class="pf-help" style="margin-top:0;">خریدار در صفحه پرداخت می‌تواند هر قابلیت را تیک بزند یا تعداد آن را کم و زیاد کند تا قیمت نهایی به‌صورت لحظه‌ای تغییر کند.</div>
                            </div>
                            <button type="button" class="pf-btn pf-btn-outline" id="pfAddAddonBtn" style="padding:0.42rem 0.85rem;font-size:0.78rem;">
                                + افزودن قابلیت جدید
                            </button>
                        </div>

                        <div class="pf-preset-bar">
                            <button type="button" class="pf-preset-btn js-pf-preset"
                                    data-title="کاربر اضافی"
                                    data-key="extra-users"
                                    data-type="quantity"
                                    data-unit="نفر"
                                    data-max="100"
                                    data-monthly="150000"
                                    data-yearly="1500000"
                                    data-desc="افزودن همکار جدید به فضای کاری">+ کاربر اضافی (تعدادی)</button>
                            <button type="button" class="pf-preset-btn js-pf-preset"
                                    data-title="فضای ذخیره‌سازی اضافه (۱۰ گیگابایت)"
                                    data-key="extra-storage"
                                    data-type="quantity"
                                    data-unit="بسته"
                                    data-max="50"
                                    data-monthly="100000"
                                    data-yearly="1000000"
                                    data-desc="هر بسته ۱۰ گیگابایت فضای فایل">+ فضای ذخیره (تعدادی)</button>
                            <button type="button" class="pf-preset-btn js-pf-preset"
                                    data-title="دامنه اختصاصی اضافه"
                                    data-key="extra-domain"
                                    data-type="quantity"
                                    data-unit="دامنه"
                                    data-max="20"
                                    data-monthly="200000"
                                    data-yearly="2000000"
                                    data-desc="اتصال دامنه مستقل جدید">+ دامنه اضافه (تعدادی)</button>
                            <button type="button" class="pf-preset-btn js-pf-preset"
                                    data-title="ماژول اتصال API و وب‌هوک"
                                    data-key="api-webhooks"
                                    data-type="toggle"
                                    data-unit="فعال‌سازی"
                                    data-max="1"
                                    data-monthly="500000"
                                    data-yearly="5000000"
                                    data-desc="دسترسی کامل REST API و وب‌هوک‌های آنی">+ ماژول API (انتخابی)</button>
                            <button type="button" class="pf-preset-btn js-pf-preset"
                                    data-title="پشتیبانی اختصاصی VIP"
                                    data-key="vip-support"
                                    data-type="toggle"
                                    data-unit="فعال‌سازی"
                                    data-max="1"
                                    data-monthly="750000"
                                    data-yearly="7500000"
                                    data-desc="پاسخ‌گویی فوری و کارشناس اختصاصی">+ پشتیبانی VIP (انتخابی)</button>
                        </div>

                        <div class="pf-addons-list" id="pfAddonsContainer"></div>
                        <div id="pfAddonsEmpty" class="pf-help" style="padding:0.85rem;border:1px dashed #cbd5e1;border-radius:0.75rem;text-align:center;">
                            هنوز قابلیت اضافی قیمت‌گذاری‌شده‌ای تعریف نشده است. از دکمه‌های آماده بالا یا «افزودن قابلیت جدید» استفاده کنید.
                        </div>
                    </div>
                </div>
            </div>

            @php
                $pfDomainPlugins = $domainPlugins ?? \App\Modules\Panels\Services\PlanSynchronizer::availableDomainPlugins();
                $pfPluginState = $panelPluginState ?? \App\Modules\Panels\Services\PlanSynchronizer::readPanelPlugins((int) ($panel->core_plan_id ?? 0));
                $pfOldSelected = old('domain_plugins_present') !== null
                    ? (array) old('domain_plugins', [])
                    : ($pfPluginState['plugins'] ?? []);
                $pfOldFeats = old('domain_plugins_present') !== null
                    ? (array) old('plugin_features', [])
                    : null;
            @endphp
            @if(! empty($pfDomainPlugins))
                <input type="hidden" name="domain_plugins_present" value="1">
                <div style="margin:0 1.25rem 1.25rem;padding:1rem 1.15rem;border:1px solid #bfdbfe;border-radius:0.9rem;background:#f8fbff;">
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:0.65rem;">
                        <div>
                            <div style="font-size:14.5px;font-weight:800;color:#1e3a8a;">افزونه‌های دامنه متصل به این پلن</div>
                            <div style="font-size:12px;color:#475569;margin-top:2px;">با تیک زدن هر افزونه، خریداران این پنل مجوز انجام عملیات در آن افزونه را طبق سهمیه‌های زیر دریافت می‌کنند (برای سقف عددی، مقدار <code>0</code> یعنی نامحدود).</div>
                        </div>
                    </div>

                    <div style="display:grid;gap:0.85rem;">
                        @foreach($pfDomainPlugins as $pKey => $pMeta)
                            @php $isChecked = in_array($pKey, $pfOldSelected, true); @endphp
                            <div style="background:#ffffff;border:1px solid {{ $isChecked ? '#2563eb' : '#cbd5e1' }};border-radius:0.75rem;padding:0.85rem 1rem;" data-plugin-card="{{ $pKey }}">
                                <label style="display:flex;align-items:center;gap:10px;cursor:pointer;font-weight:800;font-size:14px;color:#0f172a;">
                                    <input
                                        type="checkbox"
                                        name="domain_plugins[]"
                                        value="{{ $pKey }}"
                                        {{ $isChecked ? 'checked' : '' }}
                                        onchange="var box=document.getElementById('pf_plugin_feats_{{ $pKey }}'); if(box){box.style.display=this.checked?'grid':'none';} var card=this.closest('[data-plugin-card]'); if(card){card.style.borderColor=this.checked?'#2563eb':'#cbd5e1';}"
                                        style="width:18px;height:18px;accent-color:#2563eb;"
                                    >
                                    <span>{{ $pMeta['label'] }}</span>
                                    <code dir="ltr" style="font-size:11.5px;background:#eff6ff;color:#1d4ed8;padding:2px 7px;border-radius:6px;">plugin.{{ $pKey }}</code>
                                </label>

                                @if(! empty($pMeta['features']))
                                    <div
                                        id="pf_plugin_feats_{{ $pKey }}"
                                        style="display:{{ $isChecked ? 'grid' : 'none' }};grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:10px;margin-top:0.85rem;padding-top:0.8rem;border-top:1px dashed #cbd5e1;"
                                    >
                                        @foreach($pMeta['features'] as $fKey => $fMeta)
                                            @php
                                                $savedF = $pfPluginState['features'][$fKey] ?? null;
                                                $fType = $fMeta['type'] ?? 'boolean';
                                            @endphp
                                            @if($fType === 'numeric')
                                                @php
                                                    $numVal = $pfOldFeats !== null
                                                        ? ($pfOldFeats[$fKey] ?? $fMeta['default'])
                                                        : ($savedF !== null ? ($savedF['is_unlimited'] ? 0 : $savedF['limit_value']) : (int) ($fMeta['default'] ?? 0));
                                                @endphp
                                                <div style="display:grid;gap:4px;">
                                                    <label for="pf_feat_{{ $fKey }}" style="font-size:12px;font-weight:700;color:#334155;">{{ $fMeta['label'] }}</label>
                                                    <input
                                                        id="pf_feat_{{ $fKey }}"
                                                        type="number"
                                                        min="0"
                                                        name="plugin_features[{{ $fKey }}]"
                                                        value="{{ $numVal }}"
                                                        dir="ltr"
                                                        class="pf-input"
                                                        style="height:36px;font-size:13px;"
                                                    >
                                                </div>
                                            @else
                                                @php
                                                    $boolVal = $pfOldFeats !== null
                                                        ? filter_var($pfOldFeats[$fKey] ?? false, FILTER_VALIDATE_BOOLEAN)
                                                        : ($savedF !== null ? (bool) $savedF['enabled'] : (bool) ($fMeta['default'] ?? false));
                                                @endphp
                                                <label style="display:flex;align-items:center;gap:8px;padding:7px 10px;border:1px solid #e2e8f0;border-radius:8px;background:#f8fafc;cursor:pointer;font-size:12.5px;font-weight:600;color:#1e293b;">
                                                    <input type="hidden" name="plugin_features[{{ $fKey }}]" value="0">
                                                    <input
                                                        type="checkbox"
                                                        name="plugin_features[{{ $fKey }}]"
                                                        value="1"
                                                        {{ $boolVal ? 'checked' : '' }}
                                                        style="width:16px;height:16px;accent-color:#059669;"
                                                    >
                                                    <span>{{ $fMeta['label'] }}</span>
                                                </label>
                                            @endif
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="pf-card-foot">
                <a href="{{ route('panels.index') }}" class="pf-btn pf-btn-outline">انصراف</a>
                <button type="submit" class="pf-btn pf-btn-primary">
                    {{ $isEdit ? 'ذخیره و همگام‌سازی پنل' : 'ایجاد و همگام‌سازی پنل' }}
                </button>
            </div>
        </form>

        <!-- پیش‌نمایش زنده کارت برای خریدار (با تست انتخاب تعداد ماه و قابلیت‌ها) -->
        <aside class="pf-preview" aria-label="پیش‌نمایش کارت پنل">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.65rem;gap:8px;flex-wrap:wrap;">
                <span style="font-size:14px;font-weight:800;color:#2563eb;">پیش‌نمایش تعاملی پنل خریدار</span>
                <div style="display:inline-flex;align-items:center;background:#f1f5f9;border:1px solid #cbd5e1;border-radius:8px;padding:2px 6px;gap:6px;">
                    <button type="button" id="pvMonthsMinus" style="border:none;width:24px;height:24px;border-radius:5px;background:#ffffff;color:#0f172a;font-weight:800;font-size:15px;cursor:pointer;">−</button>
                    <span style="font-size:13.5px;font-weight:800;color:#0f172a;min-width:58px;text-align:center;"><span id="pvMonthsVal">1</span> ماهه</span>
                    <button type="button" id="pvMonthsPlus" style="border:none;width:24px;height:24px;border-radius:5px;background:#ffffff;color:#0f172a;font-weight:800;font-size:15px;cursor:pointer;">+</button>
                </div>
            </div>
            <div class="pf-pv-top">
                <div>
                    <h3 id="pvTitle" style="margin:0;font-size:19px;font-weight:800;">{{ $panel->title ?: 'عنوان پنل' }}</h3>
                    <span id="pvCode" class="pf-pv-code" style="margin-top:0.25rem;font-size:13px;">{{ $panel->code ?: 'code' }}</span>
                </div>
                <span id="pvStatus" class="pf-pv-badge" style="font-size:13px;">{{ ($panel->exists ? $panel->is_active : true) ? 'فعال' : 'غیرفعال' }}</span>
            </div>

            <p id="pvDesc" style="font-size:14px;color:#64748b;margin:0.35rem 0 0;">{{ $panel->description ?: 'توضیحات پنل در این بخش نمایش داده می‌شود.' }}</p>

            <div class="pf-pv-prices">
                <div class="pf-pv-row" style="font-size:14.5px;">
                    <span style="color:#475569;">قیمت پایه (<span id="pvPeriodLbl">۱ ماه</span>)</span>
                    <strong id="pvMonthly">{{ number_format((int) ($panel->price_monthly ?? 0)) }} {{ $currencyLabel }}</strong>
                </div>
                <div class="pf-pv-row" style="font-size:14.5px;">
                    <span style="color:#475569;">امکانات انتخاب‌شده</span>
                    <strong id="pvAddonsTotal" style="color:#059669;">۰ {{ $currencyLabel }}</strong>
                </div>
                <div class="pf-pv-row" id="pvDiscountRow" style="display:none;font-size:14.5px;">
                    <span style="color:#059669;font-weight:700;">تخفیف چندماهه (<span id="pvDiscountPctLbl">۰٪</span>)</span>
                    <strong id="pvDiscountAmount" style="color:#059669;">۰ {{ $currencyLabel }}</strong>
                </div>
                <div class="pf-pv-row" style="font-size:15px;">
                    <span style="font-weight:800;color:#0f172a;">مبلغ نهایی تست</span>
                    <strong style="display:flex;align-items:center;gap:0.35rem;">
                        <span id="pvGrandTotal" style="color:#2563eb;font-size:18px;">{{ number_format((int) ($panel->price_monthly ?? 0)) }} {{ $currencyLabel }}</span>
                        <span id="pvDiscount" class="pf-pv-badge" style="display:none;font-size:12.5px;"></span>
                    </strong>
                </div>
            </div>

            <div style="font-size:14px;font-weight:700;color:#1e293b;">
                ظرفیت کاربران پایه: <span id="pvUsers" style="color:#2563eb;">{{ $panel->usersLabel() }}</span>
            </div>
            <div style="font-size:13.5px;font-weight:700;color:#1e293b;margin-top:4px;">
                سهمیه فضای فایل پایه: <span id="pvStorage" style="color:#0f766e;">{{ $storagePreviewLabel }}</span>
            </div>

            <ul class="pf-pv-feats" id="pvFeatures" style="font-size:14px;"></ul>

            <div class="pf-pv-addons" id="pvAddonsBox" style="display:none;">
                <div style="font-size:14px;font-weight:800;color:#1e293b;">تست انتخاب امکانات (تغییر لحظه‌ای قیمت):</div>
                <div id="pvAddonsList"></div>
            </div>
        </aside>
    </div>

    <script>
    (function () {
        const currencyLabel = @json($currencyLabel);
        const initialAddons = @json(array_values($addonsInitial));
        const elTitle = document.getElementById('pf_title');
        const elCode = document.getElementById('pf_code');
        const elDesc = document.getElementById('pf_desc');
        const elMonthly = document.getElementById('pf_monthly');
        const elYearly = document.getElementById('pf_yearly');
        const elSort = document.getElementById('pf_sort');
        const elMaxUsers = document.getElementById('pf_max_users');
        const elUnlimited = document.getElementById('pf_unlimited');
        const elStorageMb = document.getElementById('pf_storage_mb');
        const elStorageUnlimited = document.getElementById('pf_storage_unlimited');
        const elActive = document.getElementById('pf_active');
        const elFeatures = document.getElementById('pf_features');
        const elStepPct = document.getElementById('md_step');
        const elCapPct = document.getElementById('md_cap');
        const elMaxMonths = document.getElementById('md_max_months');
        const elMdSummary = document.getElementById('mdLiveSummary');
        const elYearlyHint = document.getElementById('pfYearlyHint');
        const elPanelForm = document.getElementById('pfPanelForm');
        const elMonthlyPlus = document.getElementById('pfMonthlyPlus');
        const elMonthlyMinus = document.getElementById('pfMonthlyMinus');
        const elAutoCodeBtn = document.getElementById('pfAutoCodeBtn');
        const addonsContainer = document.getElementById('pfAddonsContainer');
        const addonsEmpty = document.getElementById('pfAddonsEmpty');
        const addAddonBtn = document.getElementById('pfAddAddonBtn');

        let addonSeq = 0;
        let previewMonths = 1;
        const previewQtys = {};
        const isEditMode = elPanelForm && elPanelForm.getAttribute('data-is-edit') === '1';
        let codeManuallyEdited = isEditMode && elCode && (elCode.value || '').trim() !== '';

        function fmt(num) {
            return (Number(num) || 0).toLocaleString('en-US');
        }

        function escHtml(s) {
            return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        }

        function titleToSlug(title) {
            let s = String(title || '').toLowerCase().trim();
            s = s.replace(/[۰-۹]/g, function (d) { return String('۰۱۲۳۴۵۶۷۸۹'.indexOf(d)); });
            const words = {
                'پنل': 'panel', 'پایه': 'basic', 'اقتصادی': 'eco', 'استاندارد': 'standard',
                'حرفه‌ای': 'pro', 'حرفه ای': 'pro', 'تخصصی': 'expert', 'ویژه': 'vip',
                'سازمانی': 'enterprise', 'تجاری': 'business', 'طلایی': 'gold', 'نقره‌ای': 'silver',
                'نقره ای': 'silver', 'برنزی': 'bronze', 'رایگان': 'free', 'آزمایشی': 'trial',
                'املاک': 'amlak', 'فروشگاه': 'shop', 'فروشگاهی': 'store', 'کلینیک': 'clinic',
                'خودرو': 'auto', 'سرویس': 'service', 'شرکتی': 'corp', 'شخصی': 'personal'
            };
            Object.keys(words).forEach(function (fa) {
                s = s.split(fa).join(' ' + words[fa] + ' ');
            });
            const chars = {
                'آ':'a','ا':'a','ب':'b','پ':'p','ت':'t','ث':'s','ج':'j','چ':'ch','ح':'h','خ':'kh',
                'د':'d','ذ':'z','ر':'r','ز':'z','ژ':'zh','س':'s','ش':'sh','ص':'s','ض':'z','ط':'t',
                'ظ':'z','ع':'a','غ':'gh','ف':'f','ق':'gh','ک':'k','گ':'g','ل':'l','م':'m','ن':'n',
                'و':'v','ه':'h','ی':'y','ي':'y','ئ':'y','ة':'h'
            };
            let out = '';
            for (let i = 0; i < s.length; i++) {
                out += chars[s[i]] || s[i];
            }
            out = out.replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').replace(/-+/g, '-');
            if (!out) return '';
            if (!/^[a-z]/.test(out)) out = 'panel-' + out;
            if (out.length < 2) out += '-1';
            return out.slice(0, 39);
        }

        function clampNonNegative(inputEl, minVal) {
            if (!inputEl) return;
            const floorVal = minVal === undefined ? 0 : minVal;
            const raw = String(inputEl.value || '').trim();
            if (raw === '') return;
            const num = parseInt(raw, 10);
            if (isNaN(num) || num < floorVal) {
                inputEl.value = String(floorVal);
            }
        }

        function autoSyncCode(force) {
            if (!elTitle || !elCode) return;
            if (!force && codeManuallyEdited) return;
            const slug = titleToSlug(elTitle.value);
            if (slug) {
                elCode.value = slug;
            } else if (force) {
                const sortVal = Math.max(1, parseInt((elSort && elSort.value) || '1', 10) || 1);
                elCode.value = 'panel-' + sortVal;
            }
        }

        if (elTitle) {
            elTitle.addEventListener('input', function () {
                autoSyncCode(false);
            });
        }
        if (elCode) {
            elCode.addEventListener('input', function () {
                const clean = String(elCode.value || '').toLowerCase().replace(/[^a-z0-9-]/g, '');
                if (elCode.value !== clean) elCode.value = clean;
                codeManuallyEdited = clean.trim() !== '';
            });
        }
        if (elAutoCodeBtn) {
            elAutoCodeBtn.addEventListener('click', function () {
                codeManuallyEdited = false;
                autoSyncCode(true);
                syncPreview();
            });
        }
        if (elMonthlyPlus && elMonthly) {
            elMonthlyPlus.addEventListener('click', function () {
                const cur = Math.max(0, parseInt(elMonthly.value || '0', 10) || 0);
                elMonthly.value = String(cur + 100000);
                syncPreview();
            });
        }
        if (elMonthlyMinus && elMonthly) {
            elMonthlyMinus.addEventListener('click', function () {
                const cur = Math.max(0, parseInt(elMonthly.value || '0', 10) || 0);
                elMonthly.value = String(Math.max(0, cur - 100000));
                syncPreview();
            });
        }
        if (elMonthly) {
            elMonthly.addEventListener('input', function () { clampNonNegative(elMonthly, 0); });
            elMonthly.addEventListener('blur', function () { clampNonNegative(elMonthly, 0); syncPreview(); });
        }
        if (elSort) {
            elSort.addEventListener('input', function () { clampNonNegative(elSort, 0); });
            elSort.addEventListener('blur', function () { clampNonNegative(elSort, 0); });
        }
        if (elMaxUsers) {
            elMaxUsers.addEventListener('input', function () { clampNonNegative(elMaxUsers, 0); });
        }

        function getDiscountForMonths(months) {
            const m = Math.max(1, parseInt(months, 10) || 1);
            if (m <= 1) return 0;
            const step = Math.max(0, parseInt((elStepPct && elStepPct.value) || '0', 10) || 0);
            const cap = Math.max(0, Math.min(90, parseInt((elCapPct && elCapPct.value) || '0', 10) || 0));
            if (step === 0 || cap === 0) return 0;
            return Math.min(cap, (m - 1) * step);
        }

        function syncYearlyAndSummary() {
            const m = Math.max(0, parseInt((elMonthly && elMonthly.value) || '0', 10) || 0);
            const disc12 = getDiscountForMonths(12);
            const yearlyVal = Math.round((m * 12 * (100 - disc12)) / 100);
            if (elYearly) {
                elYearly.value = String(yearlyVal);
            }
            if (elYearlyHint) {
                elYearlyHint.textContent = m > 0
                    ? 'معادل ۱۲ ماه (' + disc12 + '٪ تخفیف): ' + fmt(yearlyVal) + ' ' + currencyLabel + ' · گام ۱۰۰,۰۰۰'
                    : 'گام افزایش/کاهش ۱۰۰,۰۰۰ ' + currencyLabel + ' (مقدار منفی مجاز نیست).';
            }
            if (elMdSummary) {
                const maxM = Math.max(1, Math.min(36, parseInt((elMaxMonths && elMaxMonths.value) || '12', 10) || 12));
                const samples = [1, 2, 3, 6, 12].filter(function (x) { return x <= maxM; });
                if (maxM > 12 && samples.indexOf(maxM) === -1) samples.push(maxM);
                elMdSummary.innerHTML =
                    '<span style="color:#475569;">محاسبه تخفیف کل در ماه انتخابی:</span> ' +
                    samples.map(function (sm) {
                        const pct = getDiscountForMonths(sm);
                        const color = pct > 0 ? '#059669' : '#64748b';
                        return '<span style="color:' + color + ';">' + sm + ' ماهه: ' + pct + '٪</span>';
                    }).join('<span style="color:#cbd5e1;">|</span>');
            }
        }

        document.querySelectorAll('.js-md-preset').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (elStepPct) elStepPct.value = btn.getAttribute('data-step') || '0';
                if (elCapPct) elCapPct.value = btn.getAttribute('data-cap') || '0';
                syncPreview();
            });
        });

        document.querySelectorAll('.js-md-formula').forEach(function (inp) {
            inp.addEventListener('input', function () {
                clampNonNegative(inp, inp.id === 'md_max_months' ? 1 : 0);
                syncPreview();
            });
            inp.addEventListener('change', syncPreview);
        });

        function updateEmptyBanner() {
            addonsEmpty.style.display = addonsContainer.children.length === 0 ? 'block' : 'none';
        }

        function addAddonRow(data) {
            const idx = addonSeq++;
            const d = Object.assign({
                key: 'addon-' + (idx + 1),
                title: '',
                description: '',
                pricing_type: 'toggle',
                price_monthly: 0,
                price_yearly: 0,
                max_qty: 20,
                unit_label: 'عدد'
            }, data || {});

            const pmVal = Math.max(0, parseInt(d.price_monthly, 10) || 0);
            const pyVal = Math.max(0, parseInt(d.price_yearly, 10) || (pmVal * 12));

            const row = document.createElement('div');
            row.className = 'pf-addon-row';
            row.setAttribute('data-idx', String(idx));
            row.innerHTML =
                '<input type="hidden" class="js-a-key" name="addons[' + idx + '][key]" value="' + escHtml(d.key) + '">' +
                '<input type="hidden" class="js-a-py" name="addons[' + idx + '][price_yearly]" value="' + pyVal + '">' +
                '<div class="pf-addon-grid">' +
                    '<div class="pf-addon-span2">' +
                        '<label class="pf-label pf-lbl-title" style="font-size:13px;">عنوان قابلیت *</label>' +
                        '<input type="text" class="pf-input js-a-title" name="addons[' + idx + '][title]" value="' + escHtml(d.title) + '" placeholder="مثلاً: کاربر اضافه یا اتصال API" required>' +
                    '</div>' +
                    '<div>' +
                        '<label class="pf-label pf-lbl-addons" style="font-size:13px;">نوع انتخاب</label>' +
                        '<select class="pf-select js-a-type" name="addons[' + idx + '][pricing_type]">' +
                            '<option value="toggle"' + (d.pricing_type === 'toggle' ? ' selected' : '') + '>انتخابی (بله/خیر)</option>' +
                            '<option value="quantity"' + (d.pricing_type === 'quantity' ? ' selected' : '') + '>تعدادی (- / +)</option>' +
                        '</select>' +
                    '</div>' +
                    '<div>' +
                        '<label class="pf-label pf-lbl-price" style="font-size:13px;">قیمت ۱ ماهه</label>' +
                        '<input type="number" min="0" step="50000" class="pf-input pf-input-ltr js-a-pm" name="addons[' + idx + '][price_monthly]" value="' + pmVal + '">' +
                    '</div>' +
                    '<div style="display:flex;justify-content:flex-end;">' +
                        '<button type="button" class="pf-btn-del js-a-del">حذف</button>' +
                    '</div>' +
                    '<div class="pf-addon-span3">' +
                        '<label class="pf-label pf-lbl-desc" style="font-size:13px;">توضیح کوتاه (اختیاری)</label>' +
                        '<input type="text" class="pf-input js-a-desc" name="addons[' + idx + '][description]" value="' + escHtml(d.description) + '" placeholder="توضیح که زیر نام قابلیت به خریدار نمایش داده می‌شود">' +
                    '</div>' +
                    '<div class="js-a-qty-fields" style="' + (d.pricing_type === 'quantity' ? '' : 'opacity:0.45;') + '">' +
                        '<label class="pf-label pf-lbl-users" style="font-size:13px;">واحد شمارش</label>' +
                        '<input type="text" class="pf-input js-a-unit" name="addons[' + idx + '][unit_label]" value="' + escHtml(d.unit_label || 'عدد') + '" placeholder="نفر / گیگ">' +
                    '</div>' +
                    '<div class="js-a-qty-fields" style="' + (d.pricing_type === 'quantity' ? '' : 'opacity:0.45;') + '">' +
                        '<label class="pf-label pf-lbl-sort" style="font-size:13px;">حداکثر تعداد</label>' +
                        '<input type="number" min="1" max="1000" class="pf-input pf-input-ltr js-a-max" name="addons[' + idx + '][max_qty]" value="' + Math.max(1, parseInt(d.max_qty, 10) || 20) + '">' +
                    '</div>' +
                '</div>';

            const pmInp = row.querySelector('.js-a-pm');
            const pyHidden = row.querySelector('.js-a-py');
            if (pmInp && pyHidden) {
                pmInp.addEventListener('input', function () {
                    clampNonNegative(pmInp, 0);
                    const pmNum = Math.max(0, parseInt(pmInp.value || '0', 10) || 0);
                    pyHidden.value = String(pmNum * 12);
                });
            }

            const typeSel = row.querySelector('.js-a-type');
            typeSel.addEventListener('change', function () {
                const isQty = typeSel.value === 'quantity';
                row.querySelectorAll('.js-a-qty-fields').forEach(function (box) {
                    box.style.opacity = isQty ? '1' : '0.45';
                });
                syncPreview();
            });

            row.querySelector('.js-a-del').addEventListener('click', function () {
                row.remove();
                updateEmptyBanner();
                syncPreview();
            });

            row.querySelectorAll('input, select').forEach(function (inp) {
                inp.addEventListener('input', syncPreview);
                inp.addEventListener('change', syncPreview);
            });

            addonsContainer.appendChild(row);
            updateEmptyBanner();
            syncPreview();
        }

        addAddonBtn.addEventListener('click', function () {
            addAddonRow();
        });

        document.querySelectorAll('.js-pf-preset').forEach(function (btn) {
            btn.addEventListener('click', function () {
                addAddonRow({
                    key: btn.getAttribute('data-key'),
                    title: btn.getAttribute('data-title'),
                    description: btn.getAttribute('data-desc'),
                    pricing_type: btn.getAttribute('data-type'),
                    unit_label: btn.getAttribute('data-unit'),
                    max_qty: btn.getAttribute('data-max'),
                    price_monthly: btn.getAttribute('data-monthly'),
                    price_yearly: btn.getAttribute('data-yearly')
                });
            });
        });

        const pvMinus = document.getElementById('pvMonthsMinus');
        const pvPlus = document.getElementById('pvMonthsPlus');
        if (pvMinus) {
            pvMinus.addEventListener('click', function () {
                previewMonths = Math.max(1, previewMonths - 1);
                syncPreview();
            });
        }
        if (pvPlus) {
            pvPlus.addEventListener('click', function () {
                const maxM = Math.max(1, Math.min(36, parseInt((elMaxMonths && elMaxMonths.value) || '12', 10) || 12));
                previewMonths = Math.min(maxM, previewMonths + 1);
                syncPreview();
            });
        }

        function readCurrentAddons() {
            const items = [];
            addonsContainer.querySelectorAll('.pf-addon-row').forEach(function (row) {
                const title = (row.querySelector('.js-a-title').value || '').trim();
                if (!title) return;
                const idx = row.getAttribute('data-idx');
                const key = (row.querySelector('.js-a-key').value || '').trim().toLowerCase();
                const type = row.querySelector('.js-a-type').value === 'quantity' ? 'quantity' : 'toggle';
                const pm = Math.max(0, parseInt(row.querySelector('.js-a-pm').value || '0', 10) || 0);
                const py = Math.max(0, parseInt(row.querySelector('.js-a-py').value || '0', 10) || 0);
                const maxQty = type === 'toggle' ? 1 : Math.max(1, parseInt(row.querySelector('.js-a-max').value || '10', 10) || 10);
                const unit = (row.querySelector('.js-a-unit').value || '').trim() || 'عدد';
                items.push({ id: idx, key: key, title: title, type: type, pm: pm, py: py, maxQty: maxQty, unit: unit });
            });
            return items;
        }

        function isExtraUsersItem(item) {
            const k = (item.key || '').toLowerCase();
            const t = (item.title || '').toLowerCase();
            return k === 'extra-users' || k.indexOf('extra-user') !== -1 || t.indexOf('کاربر اضاف') !== -1 || t.indexOf('کاربر اضافه') !== -1;
        }

        function renderPreviewAddons(planMonthsAmount, discPct) {
            const addons = readCurrentAddons();
            const box = document.getElementById('pvAddonsBox');
            const list = document.getElementById('pvAddonsList');
            list.innerHTML = '';

            let addonsMonthlySum = 0;
            let extraUsersQty = 0;
            if (addons.length === 0) {
                box.style.display = 'none';
            } else {
                box.style.display = 'block';
                addons.forEach(function (a) {
                    const q = Math.min(a.maxQty, Math.max(0, previewQtys[a.id] || 0));
                    previewQtys[a.id] = q;
                    addonsMonthlySum += q * a.pm;
                    if (isExtraUsersItem(a)) {
                        extraUsersQty += q;
                    }

                    const div = document.createElement('div');
                    div.className = 'pf-pv-addon-item';

                    const left = document.createElement('div');
                    left.innerHTML = '<div style="font-weight:700;color:#0f172a;font-size:13.5px;"></div><div style="font-size:12.5px;color:#64748b;"></div>';
                    left.querySelector('div:first-child').textContent = a.title;
                    left.querySelector('div:last-child').textContent = fmt(a.pm) + ' ' + currencyLabel + (a.type === 'quantity' ? ' / ' + a.unit + ' · ماهانه' : ' / ماهانه');
                    div.appendChild(left);

                    if (a.type === 'toggle') {
                        const cb = document.createElement('input');
                        cb.type = 'checkbox';
                        cb.checked = q > 0;
                        cb.style.width = '18px';
                        cb.style.height = '18px';
                        cb.style.accentColor = '#2563eb';
                        cb.addEventListener('change', function () {
                            previewQtys[a.id] = cb.checked ? 1 : 0;
                            syncPreview();
                        });
                        div.appendChild(cb);
                    } else {
                        const wrap = document.createElement('div');
                        wrap.className = 'pf-pv-qty';
                        const minus = document.createElement('button');
                        minus.type = 'button';
                        minus.textContent = '-';
                        const val = document.createElement('span');
                        val.style.minWidth = '22px';
                        val.style.textAlign = 'center';
                        val.style.fontWeight = '800';
                        val.textContent = String(q);
                        const plus = document.createElement('button');
                        plus.type = 'button';
                        plus.textContent = '+';
                        minus.addEventListener('click', function () {
                            previewQtys[a.id] = Math.max(0, (previewQtys[a.id] || 0) - 1);
                            syncPreview();
                        });
                        plus.addEventListener('click', function () {
                            previewQtys[a.id] = Math.min(a.maxQty, (previewQtys[a.id] || 0) + 1);
                            syncPreview();
                        });
                        wrap.appendChild(minus);
                        wrap.appendChild(val);
                        wrap.appendChild(plus);
                        div.appendChild(wrap);
                    }
                    list.appendChild(div);
                });
            }

            const isUnlimPv = !!elUnlimited.checked;
            const rawBaseU = Math.max(0, parseInt(elMaxUsers.value || '0', 10) || 0);
            const effBaseU = Math.max(1, rawBaseU);
            const pvUsersEl = document.getElementById('pvUsers');
            if (pvUsersEl) {
                if (isUnlimPv) {
                    pvUsersEl.textContent = 'نامحدود';
                } else if (extraUsersQty > 0) {
                    pvUsersEl.textContent = (effBaseU + extraUsersQty) + ' کاربر (' + effBaseU + ' پایه + ' + extraUsersQty + ' اضافی)';
                } else {
                    pvUsersEl.textContent = rawBaseU === 0 ? 'تک‌کاربره' : rawBaseU + ' کاربر';
                }
            }

            const addonsTotal = addonsMonthlySum * previewMonths;
            const subtotal = planMonthsAmount + addonsTotal;
            const discountAmt = discPct > 0 ? Math.round((subtotal * discPct) / 100) : 0;
            const grandTotal = Math.max(0, subtotal - discountAmt);

            document.getElementById('pvAddonsTotal').textContent = (addonsTotal > 0 ? '+' : '') + fmt(addonsTotal) + ' ' + currencyLabel;
            const discRow = document.getElementById('pvDiscountRow');
            const discBadge = document.getElementById('pvDiscount');
            if (discountAmt > 0 && discPct > 0) {
                discRow.style.display = 'flex';
                document.getElementById('pvDiscountPctLbl').textContent = discPct + '٪';
                document.getElementById('pvDiscountAmount').textContent = '−' + fmt(discountAmt) + ' ' + currencyLabel;
                discBadge.textContent = discPct + '٪ تخفیف';
                discBadge.style.display = 'inline-block';
            } else {
                discRow.style.display = 'none';
                discBadge.style.display = 'none';
            }
            document.getElementById('pvGrandTotal').textContent = fmt(grandTotal) + ' ' + currencyLabel;
        }

        function syncPreview() {
            syncYearlyAndSummary();
            const maxM = Math.max(1, Math.min(36, parseInt((elMaxMonths && elMaxMonths.value) || '12', 10) || 12));
            if (previewMonths > maxM) previewMonths = maxM;
            document.getElementById('pvMonthsVal').textContent = String(previewMonths);

            document.getElementById('pvTitle').textContent = (elTitle.value || '').trim() || 'عنوان پنل';
            document.getElementById('pvCode').textContent = (elCode.value || '').trim() || 'code';
            document.getElementById('pvDesc').textContent = (elDesc.value || '').trim() || 'توضیحات پنل در این بخش نمایش داده می‌شود.';

            const m = Math.max(0, parseInt(elMonthly.value || '0', 10) || 0);
            const activeBase = m * previewMonths;
            const discPct = getDiscountForMonths(previewMonths);
            document.getElementById('pvPeriodLbl').textContent = previewMonths + ' ماهه';
            document.getElementById('pvMonthly').textContent = fmt(activeBase) + ' ' + currencyLabel;

            const isUnlim = !!elUnlimited.checked;
            elMaxUsers.disabled = isUnlim;
            elMaxUsers.style.opacity = isUnlim ? '0.5' : '1';
            const maxU = Math.max(0, parseInt(elMaxUsers.value || '0', 10) || 0);
            document.getElementById('pvUsers').textContent = isUnlim ? 'نامحدود' : (maxU === 0 ? 'تک‌کاربره' : maxU + ' کاربر');
            if (elStorageMb && elStorageUnlimited) {
                const isStUnlim = !!elStorageUnlimited.checked;
                elStorageMb.disabled = isStUnlim;
                elStorageMb.style.opacity = isStUnlim ? '0.5' : '1';
                const pvSt = document.getElementById('pvStorage');
                if (pvSt) {
                    const rawSt = (elStorageMb.value || '').trim();
                    if (isStUnlim) {
                        pvSt.textContent = 'نامحدود';
                    } else if (rawSt === '') {
                        pvSt.textContent = 'پیش‌فرض پلتفرم';
                    } else {
                        const mb = Math.max(0, parseInt(rawSt, 10) || 0);
                        pvSt.textContent = mb === 0 ? 'نامحدود' : (mb >= 1024 ? (Math.round((mb / 1024) * 10) / 10) + ' گیگابایت (' + mb.toLocaleString('fa-IR') + ' MB)' : mb.toLocaleString('fa-IR') + ' مگابایت');
                    }
                }
            }

            const statusEl = document.getElementById('pvStatus');
            statusEl.textContent = elActive.checked ? 'فعال' : 'غیرفعال';
            statusEl.style.background = elActive.checked ? '#ecfdf5' : '#f1f5f9';
            statusEl.style.color = elActive.checked ? '#059669' : '#64748b';
            statusEl.style.borderColor = elActive.checked ? '#a7f3d0' : '#cbd5e1';

            const featUl = document.getElementById('pvFeatures');
            featUl.innerHTML = '';
            const lines = (elFeatures.value || '').split(/\r?\n/).map(s => s.replace(/^[\-\*•\s]+/, '').trim()).filter(Boolean).slice(0, 10);
            if (lines.length === 0) {
                const li = document.createElement('li');
                li.style.color = '#94a3b8';
                li.textContent = 'امکانات پایه پنل در این قسمت فهرست می‌شوند.';
                featUl.appendChild(li);
            } else {
                lines.forEach(function (line) {
                    const li = document.createElement('li');
                    li.innerHTML = '<span class="pf-pv-dot"></span><span></span>';
                    li.querySelector('span:last-child').textContent = line;
                    featUl.appendChild(li);
                });
            }

            renderPreviewAddons(activeBase, discPct);
        }

        document.querySelectorAll('.js-pf-storage-preset').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (elStorageUnlimited) elStorageUnlimited.checked = false;
                if (elStorageMb) {
                    elStorageMb.disabled = false;
                    elStorageMb.style.opacity = '1';
                    elStorageMb.value = btn.getAttribute('data-mb') || '250';
                }
                syncPreview();
            });
        });

        [elTitle, elCode, elDesc, elMonthly, elMaxUsers, elUnlimited, elStorageMb, elStorageUnlimited, elActive, elFeatures].forEach(function (el) {
            if (el) {
                el.addEventListener('input', syncPreview);
                el.addEventListener('change', syncPreview);
            }
        });

        if (elPanelForm) {
            elPanelForm.addEventListener('submit', function () {
                if (elCode && (elCode.value || '').trim() === '') {
                    autoSyncCode(true);
                }
                clampNonNegative(elMonthly, 0);
                clampNonNegative(elSort, 0);
                clampNonNegative(elMaxUsers, 0);
            });
        }

        initialAddons.forEach(function (item) {
            addAddonRow(item);
        });
        updateEmptyBanner();
        if (!isEditMode && elCode && (elCode.value || '').trim() === '' && elTitle && (elTitle.value || '').trim() !== '') {
            autoSyncCode(true);
        }
        syncPreview();
    })();
    </script>
</div>
@endsection
