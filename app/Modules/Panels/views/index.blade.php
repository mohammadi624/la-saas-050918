@extends('sazeh::layouts.dashboard')

@section('title', 'تعریف و مدیریت پنل‌ها')

@section('content')
<div class="pa-wrap" dir="rtl">
    <style>
        .pa-wrap {
            width: 100%;
            max-width: 100%;
            margin: -1.25rem 0 0;
            padding: 0 0 24px;
            color: #0f172a;
            font-family: var(--font-ui, inherit);
            font-size: var(--fs-body, 14px);
            line-height: 1.65;
        }
        @media (max-width: 768px) { .pa-wrap { margin-top: 0; } }
        .pa-wrap *, .pa-wrap *::before, .pa-wrap *::after { box-sizing: border-box; }

        .pa-head {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 14px 18px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--side, #141d3b) 0%, var(--side-2, #0f172a) 100%);
            color: #ffffff;
            margin-bottom: 12px;
        }
        .pa-title {
            margin: 0;
            font-size: var(--fs-h1, 19px);
            font-weight: 800;
            color: #ffffff;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .pa-title-icon {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            background: var(--pri, #3157c8);
            border: 1px solid rgba(255, 255, 255, 0.28);
            color: var(--pri-on, #ffffff);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .pa-sub { margin: 4px 0 0; font-size: var(--fs-sm, 12.5px); color: #cbd5e1; }
        .pa-sub code { color: #e2e8f0; background: rgba(255,255,255,0.12); padding: 1px 6px; border-radius: 5px; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 13px; }
        .pa-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }

        .pa-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 8px 15px;
            border-radius: 9px;
            font-size: var(--fs-btn, 13.5px);
            font-weight: 700;
            font-family: var(--font-ui, inherit);
            border: 1px solid transparent;
            cursor: pointer;
            text-decoration: none;
            white-space: nowrap;
            transition: background-color 140ms ease, border-color 140ms ease, color 140ms ease;
        }
        .pa-btn-primary { background: var(--pri, #3157c8); color: var(--pri-on, #ffffff); font-weight: 800; }
        .pa-btn-primary:hover { background: var(--pri-hover, #1e40af); }
        .pa-btn-ghost-dark { background: rgba(255,255,255,0.08); color: #f8fafc; border-color: rgba(255,255,255,0.18); }
        .pa-btn-ghost-dark:hover { background: rgba(255,255,255,0.15); }
        .pa-btn-outline { background: #ffffff; color: #334155; border-color: #cbd5e1; }
        .pa-btn-outline:hover { background: #f8fafc; border-color: #94a3b8; color: #0f172a; }
        .pa-btn-sm { padding: 5px 11px; font-size: var(--fs-sm, 12.5px); border-radius: 8px; }
        .pa-btn-danger { background: #fff1f2; color: #be123c; border-color: #fecdd3; }
        .pa-btn-danger:hover { background: #ffe4e6; }
        .pa-btn-warn { background: #fffbeb; color: #b45309; border-color: #fde68a; }
        .pa-btn-warn:hover { background: #fef3c7; }
        .pa-btn-ok { background: #ecfdf5; color: #047857; border-color: #a7f3d0; }
        .pa-btn-ok:hover { background: #d1fae5; }
        .pa-btn-locked {
            background: #f1f5f9;
            color: #64748b;
            border-color: #cbd5e1;
            cursor: not-allowed;
            opacity: 0.78;
        }

        .pa-kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
            margin-bottom: 12px;
        }
        @media (max-width: 980px) { .pa-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 540px) { .pa-kpi-grid { grid-template-columns: 1fr; } }

        .pa-kpi {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 12px 15px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .pa-kpi-lbl { font-size: var(--fs-label, 13px); font-weight: 600; color: #64748b; }
        .pa-kpi-val { font-size: 19px; font-weight: 800; color: #0f172a; margin: 3px 0 2px; font-variant-numeric: tabular-nums; }
        .pa-kpi-sub { font-size: var(--fs-sm, 12.5px); color: #059669; font-weight: 600; }
        .pa-kpi-ico {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: var(--pri2, #eef2ff);
            color: var(--pri, #3157c8);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .pa-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            overflow: hidden;
        }
        .pa-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 10px 16px;
            border-bottom: 1px solid #e2e8f0;
            background: #f8fafc;
        }
        .pa-filters {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px;
            background: #e2e8f0;
            border-radius: 9px;
        }
        .pa-filter-tab {
            padding: 6px 13px;
            border-radius: 7px;
            font-size: var(--fs-submenu, 13px);
            font-weight: 700;
            text-decoration: none;
            color: #475569;
            transition: background-color 140ms ease, color 140ms ease;
        }
        .pa-filter-tab.is-active {
            background: #ffffff;
            color: #0f172a;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.08);
        }
        .pa-search-form { display: flex; align-items: center; gap: 6px; }
        .pa-input {
            padding: 7px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: var(--fs-input, 14px);
            font-family: var(--font-ui, inherit);
            color: #0f172a;
            background: #ffffff;
            outline: none;
        }
        .pa-input:focus { border-color: var(--pri, #3157c8); box-shadow: 0 0 0 2px var(--pri-ring, rgba(49, 87, 200, 0.16)); }

        .pa-table-wrap { width: 100%; overflow-x: auto; }
        .pa-table { width: 100%; border-collapse: collapse; text-align: right; font-size: var(--fs-body, 14px); }
        .pa-table th {
            padding: 11px 14px;
            background: #f8fafc;
            color: #475569;
            font-size: var(--fs-sm, 12.5px);
            font-weight: 700;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
        }
        .pa-table td {
            padding: 12px 14px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
        }
        .pa-table tbody tr:hover { background: #f8fafc; }
        .pa-code {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 13.5px;
            color: #475569;
            direction: ltr;
            display: inline-block;
        }
        .pa-meta-line {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 6px;
            margin-top: 3px;
            font-size: var(--fs-sm, 12.5px);
            color: #64748b;
        }
        .pa-status {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 13.5px;
            font-weight: 700;
            white-space: nowrap;
        }
        .pa-status-ok { color: #047857; }
        .pa-status-muted { color: #64748b; }
        .pa-status-warn { color: #b45309; }
        .pa-row-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
        .pa-empty { padding: 36px 16px; text-align: center; color: #64748b; font-size: 15px; }
        .pa-pagination { padding: 0.75rem 1rem; border-top: 1px solid #f1f5f9; }

        .pa-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 10px;
            border-radius: 8px;
            font-size: var(--fs-sm, 12.5px);
            font-weight: 700;
            border: 1px solid transparent;
            white-space: nowrap;
        }
        .pa-pill-ok { background: #ecfdf5; color: #047857; border-color: #a7f3d0; }
        .pa-pill-warn { background: #fffbeb; color: #b45309; border-color: #fde68a; }
        .pa-pill-neutral { background: #f1f5f9; color: #475569; border-color: #cbd5e1; }

        /* پنجره تاییدیه اختصاصی و حرفه‌ای (به‌جای پنجره پیش‌فرض مرورگر) */
        .pa-modal-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.58);
            backdrop-filter: blur(4px);
            z-index: 9995;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }
        .pa-modal-backdrop.is-open { display: flex; }
        .pa-modal {
            width: 100%;
            max-width: 470px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            box-shadow: 0 24px 60px rgba(15, 23, 42, 0.28);
            overflow: hidden;
            animation: paModalIn 160ms ease-out;
        }
        @keyframes paModalIn {
            from { opacity: 0; transform: translateY(10px) scale(0.97); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        .pa-modal-head {
            padding: 15px 18px;
            background: linear-gradient(135deg, var(--side, #141d3b) 0%, var(--side-2, #0f172a) 100%);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .pa-modal-head-title {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 0;
            font-size: var(--fs-h2, 16px);
            font-weight: 800;
            color: #ffffff;
        }
        .pa-modal-ico {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .pa-modal-ico.is-warn {
            background: rgba(245, 158, 11, 0.2);
            border: 1px solid rgba(251, 191, 36, 0.45);
            color: #fcd34d;
        }
        .pa-modal-ico.is-danger {
            background: rgba(244, 63, 94, 0.2);
            border: 1px solid rgba(251, 113, 133, 0.45);
            color: #fda4af;
        }
        .pa-modal-close {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            border: 1px solid rgba(255,255,255,0.2);
            background: rgba(255,255,255,0.08);
            color: #ffffff;
            font-size: 18px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .pa-modal-close:hover { background: rgba(255,255,255,0.18); }
        .pa-modal-body {
            padding: 18px 20px;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .pa-modal-panel-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            align-self: flex-start;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            padding: 6px 12px;
            font-size: 13.5px;
            font-weight: 800;
            color: #0f172a;
        }
        .pa-modal-msg {
            margin: 0;
            font-size: 14.5px;
            line-height: 1.8;
            color: #334155;
        }
        .pa-modal-note {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 10px;
            padding: 10px 12px;
            font-size: 13px;
            line-height: 1.65;
            color: #065f46;
            font-weight: 600;
        }
        .pa-modal-foot {
            padding: 12px 20px;
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 8px;
        }
    </style>

    @php
        $currencyLabel = match ($currency ?? 'IRT') {
            'IRR' => 'ریال',
            'USD' => 'دلار',
            default => 'تومان',
        };
    @endphp

    <div class="pa-head">
        <div>
            <h1 class="pa-title">
                <span class="pa-title-icon" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/></svg>
                </span>
                <span>مدیریت پنل‌های اشتراک و فروش</span>
            </h1>
            <p class="pa-sub">همگام‌سازی خودکار با <code dir="ltr">core_plans</code> و <code dir="ltr">ps_plans</code> · نمایش آنی در داشبورد خریداران</p>
        </div>

        <div class="pa-actions">
            <a href="{{ url('admin/platform-config#group-finance') }}" class="pa-btn pa-btn-ghost-dark">
                تنظیمات درگاه‌های پرداخت
            </a>
            @if($canManage)
                <a href="{{ route('panels.create') }}" class="pa-btn pa-btn-primary">
                    + تعریف پنل جدید
                </a>
            @endif
        </div>
    </div>

    <div class="pa-kpi-grid">
        <div class="pa-kpi">
            <div>
                <div class="pa-kpi-lbl">کل پنل‌ها</div>
                <div class="pa-kpi-val">{{ number_format($counts['all'] ?? 0) }}</div>
                <div class="pa-kpi-sub">{{ number_format($counts['active'] ?? 0) }} فعال در فروشگاه</div>
            </div>
            <span class="pa-kpi-ico" aria-hidden="true">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
            </span>
        </div>
        <div class="pa-kpi">
            <div>
                <div class="pa-kpi-lbl">پنل‌های غیرفعال</div>
                <div class="pa-kpi-val">{{ number_format(max(0, ($counts['all'] ?? 0) - ($counts['active'] ?? 0))) }}</div>
                <div class="pa-kpi-sub" style="color:#64748b;">عدم نمایش به خریدار</div>
            </div>
            <span class="pa-kpi-ico" style="color:#64748b;" aria-hidden="true">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
            </span>
        </div>
        <div class="pa-kpi">
            <div>
                <div class="pa-kpi-lbl">سفارش‌های موفق</div>
                <div class="pa-kpi-val">{{ number_format($paidOrdersCount ?? 0) }}</div>
                <div class="pa-kpi-sub">خرید و تمدید آنلاین</div>
            </div>
            <span class="pa-kpi-ico" style="color:#2563eb;" aria-hidden="true">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
            </span>
        </div>
        <div class="pa-kpi">
            <div>
                <div class="pa-kpi-lbl">مجموع درآمد اشتراک</div>
                <div class="pa-kpi-val" style="font-size:1.12rem;">{{ number_format($totalRevenue ?? 0) }} <span style="font-size:0.72rem;font-weight:600;color:#64748b;">{{ $currencyLabel }}</span></div>
                <div class="pa-kpi-sub">با احتساب قابلیت‌های اضافی</div>
            </div>
            <span class="pa-kpi-ico" style="color:#059669;" aria-hidden="true">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
            </span>
        </div>
    </div>

    <div class="pa-card">
        <div class="pa-toolbar">
            <div class="pa-filters">
                <a href="{{ route('panels.index', array_filter(['q' => $q])) }}"
                   class="pa-filter-tab {{ empty($status) ? 'is-active' : '' }}">
                    همه ({{ $counts['all'] ?? 0 }})
                </a>
                <a href="{{ route('panels.index', array_filter(['status' => 'active', 'q' => $q])) }}"
                   class="pa-filter-tab {{ $status === 'active' ? 'is-active' : '' }}">
                    فعال ({{ $counts['active'] ?? 0 }})
                </a>
                <a href="{{ route('panels.index', array_filter(['status' => 'inactive', 'q' => $q])) }}"
                   class="pa-filter-tab {{ $status === 'inactive' ? 'is-active' : '' }}">
                    غیرفعال
                </a>
            </div>

            <form method="GET" action="{{ route('panels.index') }}" class="pa-search-form">
                @if($status)
                    <input type="hidden" name="status" value="{{ $status }}">
                @endif
                <input type="search" name="q" value="{{ $q }}" class="pa-input" placeholder="جست‌وجو عنوان یا کد پنل...">
                <button type="submit" class="pa-btn pa-btn-outline pa-btn-sm">جست‌وجو</button>
            </form>
        </div>

        <div class="pa-table-wrap">
            <table class="pa-table">
                <thead>
                    <tr>
                        <th>ترتیب</th>
                        <th>عنوان و جزئیات</th>
                        <th>تعرفه ۱ ماهه و تخفیف چندماهه</th>
                        <th>ظرفیت</th>
                        <th>اتصال Core</th>
                        <th>فروش / درآمد</th>
                        <th>وضعیت</th>
                        @if($canManage)
                            <th>عملیات</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($panels as $panel)
                        @php
                            $mdCfg = $panel->normalizedMonthDiscounts();
                            $stepPct = (int) ($mdCfg['step_pct'] ?? 1);
                            $disc6 = $panel->discountForMonths(6);
                            $disc12 = $panel->discountForMonths(12);
                            $stat = $panelStats[$panel->id] ?? null;
                            $usage = $panelUsage[$panel->id] ?? ['active_subscribers' => 0, 'pending_orders' => 0, 'total_orders' => 0, 'can_delete' => true];
                            $activeSubs = (int) ($usage['active_subscribers'] ?? 0);
                            $pendingOrd = (int) ($usage['pending_orders'] ?? 0);
                            $totalOrd = (int) ($usage['total_orders'] ?? 0);
                            $canDel = (bool) ($usage['can_delete'] ?? true);
                            $toggleConfirmMsg = ($panel->is_active && $activeSubs > 0)
                                ? "در حال حاضر {$activeSubs} فضای کاری روی این پنل اشتراک فعال دارند. با غیرفعال‌سازی، فروش جدید متوقف می‌شود اما سرویس خریداران فعلی تا پایان دوره برقرار می‌ماند. ادامه می‌دهید؟"
                                : '';
                            $deleteConfirmMsg = $totalOrd > 0
                                ? "پنل «{$panel->title}» اشتراک فعال جاری ندارد اما {$totalOrd} فاکتور قبلی برای آن ثبت شده است؛ بنابراین به‌صورت امن بایگانی و از لیست حذف می‌شود تا فاکتورها حفظ بمانند. ادامه می‌دهید؟"
                                : "آیا از حذف کامل پنل «{$panel->title}» مطمئن هستید؟";
                        @endphp
                        <tr>
                            <td style="font-weight:700;color:#64748b;font-variant-numeric:tabular-nums;">#{{ $panel->sort }}</td>
                            <td>
                                <div style="font-weight:800;color:#0f172a;font-size:15.5px;">{{ $panel->title }}</div>
                                <div class="pa-meta-line">
                                    <span class="pa-code">{{ $panel->code }}</span>
                                    @if(is_array($panel->features) && count($panel->features) > 0)
                                        <span>· {{ count($panel->features) }} ویژگی</span>
                                    @endif
                                    @if(is_array($panel->addon_features) && count($panel->addon_features) > 0)
                                        <span style="color:#1d4ed8;font-weight:600;">· {{ count($panel->addon_features) }} قابلیت قیمت‌گذاری‌شده</span>
                                    @endif
                                </div>
                                @php
                                    $rowPlugins = !empty($panel->core_plan_id)
                                        ? \App\Modules\Panels\Services\PlanSynchronizer::readPanelPlugins((int) $panel->core_plan_id)['plugins']
                                        : [];
                                    $pluginCatalog = $rowPlugins !== []
                                        ? \App\Modules\Panels\Services\PlanSynchronizer::availableDomainPlugins()
                                        : [];
                                @endphp
                                @if(!empty($rowPlugins))
                                    <div style="display:flex;gap:5px;flex-wrap:wrap;margin-top:5px;">
                                        @foreach($rowPlugins as $rpKey)
                                            <span style="display:inline-flex;align-items:center;padding:2px 8px;border-radius:6px;background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;font-size:11px;font-weight:700;">
                                                {{ $pluginCatalog[$rpKey]['label'] ?? ('افزونه: ' . $rpKey) }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td style="font-variant-numeric:tabular-nums;">
                                <div style="font-weight:800;font-size:15px;">{{ number_format($panel->price_monthly) }} {{ $currencyLabel }} <span style="font-weight:600;color:#64748b;font-size:13px;">/ ۱ ماه</span></div>
                                <div style="margin-top:3px;font-size:13px;color:{{ $stepPct > 0 ? '#047857' : '#64748b' }};font-weight:600;">
                                    @if($stepPct > 0)
                                        <span>هر ماه بیشتر: +{{ $stepPct }}٪</span>
                                        <span>· ۶ ماه: {{ $disc6 }}٪</span>
                                        <span>· ۱۲ ماه: {{ $disc12 }}٪</span>
                                    @else
                                        <span>بدون تخفیف چندماهه · تا {{ $panel->maxSelectableMonths() }} ماه</span>
                                    @endif
                                </div>
                            </td>
                            <td style="font-weight:600;color:#1e293b;">
                                <div>{{ $panel->usersLabel() }}</div>
                                @php
                                    $pStorageMb = $panel->storage_mb ?? null;
                                    if ($pStorageMb === null && \Illuminate\Support\Facades\Schema::hasColumn('panel_definitions', 'storage_mb')) {
                                        $pStorageMb = \Illuminate\Support\Facades\DB::table('panel_definitions')->where('id', $panel->getKey())->value('storage_mb');
                                    }
                                    $pStorageLabel = class_exists(\App\Modules\Media\Services\MediaService::class)
                                        ? \App\Modules\Media\Services\MediaService::formatStorageMbLabel($pStorageMb !== null ? (int) $pStorageMb : null)
                                        : ($pStorageMb === null ? 'پیش‌فرض پلتفرم' : ($pStorageMb . ' MB'));
                                @endphp
                                <div style="font-size:12px;color:#0f766e;margin-top:2px;">فضا: {{ $pStorageLabel }}</div>
                            </td>
                            <td>
                                @if(!empty($panel->core_plan_id))
                                    <span class="pa-status pa-status-ok">متصل (#{{ $panel->core_plan_id }})</span>
                                @else
                                    <span class="pa-status pa-status-warn">در انتظار ذخیره</span>
                                @endif
                            </td>
                            <td style="font-variant-numeric:tabular-nums;">
                                <div style="font-weight:700;">{{ (int) ($stat->orders_count ?? 0) }} سفارش</div>
                                <div style="font-size:13px;color:#059669;font-weight:600;">{{ number_format((int) ($stat->revenue_sum ?? 0)) }} {{ $currencyLabel }}</div>
                                @if($activeSubs > 0)
                                    <div style="font-size:12px;color:#1d4ed8;font-weight:700;margin-top:2px;">{{ $activeSubs }} اشتراک فعال جاری</div>
                                @endif
                                @if($pendingOrd > 0)
                                    <div style="font-size:12px;color:#b45309;font-weight:700;">{{ $pendingOrd }} در انتظار پرداخت</div>
                                @endif
                            </td>
                            <td>
                                @if($panel->is_active)
                                    <span class="pa-status pa-status-ok">فعال</span>
                                @else
                                    <span class="pa-status pa-status-muted">غیرفعال</span>
                                @endif
                            </td>
                            @if($canManage)
                                <td>
                                    <div class="pa-row-actions">
                                        <a href="{{ route('panels.edit', $panel) }}" class="pa-btn pa-btn-outline pa-btn-sm">ویرایش</a>

                                        <form method="POST"
                                              action="{{ route('panels.toggle', $panel) }}"
                                              style="margin:0;"
                                              class="js-pa-confirm-form"
                                              data-confirm="{{ $toggleConfirmMsg }}"
                                              data-confirm-title="تایید غیرفعال‌سازی پنل"
                                              data-confirm-panel="{{ $panel->title }}"
                                              data-confirm-note="سرویس، کاربران و داده‌های تمام فضاهای کاری دارای اشتراک فعال تا پایان دوره جاری بدون تغییر حفظ می‌شوند و برای دوره بعد می‌توانند پنل جدیدی انتخاب کنند."
                                              data-confirm-kind="warn"
                                              data-confirm-btn="بله، غیرفعال شود">
                                            @csrf
                                            <button type="submit" class="pa-btn pa-btn-sm {{ $panel->is_active ? 'pa-btn-warn' : 'pa-btn-ok' }}">
                                                {{ $panel->is_active ? 'غیرفعال‌سازی' : 'فعال‌سازی' }}
                                            </button>
                                        </form>

                                        @if($canDel)
                                            <form method="POST"
                                                  action="{{ route('panels.destroy', $panel) }}"
                                                  style="margin:0;"
                                                  class="js-pa-confirm-form"
                                                  data-confirm="{{ $deleteConfirmMsg }}"
                                                  data-confirm-title="تایید حذف پنل"
                                                  data-confirm-panel="{{ $panel->title }}"
                                                  data-confirm-note="{{ $totalOrd > 0 ? 'فاکتورها و تاریخچه سفارش‌های قبلی مشتریان برای گزارش‌گیری و چاپ رسمی همچنان در سیستم باقی می‌مانند.' : 'این پنل هنوز هیچ سفارشی نداشته و حذف آن تاثیری روی فضاهای کاری ندارد.' }}"
                                                  data-confirm-kind="danger"
                                                  data-confirm-btn="تایید و حذف پنل">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="pa-btn pa-btn-danger pa-btn-sm">حذف</button>
                                            </form>
                                        @else
                                            <button type="button"
                                                    disabled
                                                    class="pa-btn pa-btn-locked pa-btn-sm"
                                                    title="{{ $activeSubs > 0 ? 'دارای ' . $activeSubs . ' اشتراک فعال منقضی‌نشده؛ ابتدا غیرفعال کنید و پس از پایان دوره حذف نمایید.' : 'دارای سفارش در انتظار پرداخت طی ۲۴ ساعت اخیر' }}">
                                                قفل حذف
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canManage ? 8 : 7 }}" class="pa-empty">
                                <div style="font-weight:700;color:#0f172a;margin-bottom:0.3rem;">هیچ پنلی یافت نشد</div>
                                <div style="font-size:0.78rem;margin-bottom:0.75rem;">برای شروع فروش اشتراک، اولین پنل تجاری خود را تعریف کنید.</div>
                                @if($canManage)
                                    <a href="{{ route('panels.create') }}" class="pa-btn pa-btn-primary">+ تعریف اولین پنل</a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($panels->hasPages())
            <div class="pa-pagination">
                {{ $panels->links() }}
            </div>
        @endif
    </div>

    <!-- جدول آخرین سفارش‌ها و تراکنش‌های اشتراک -->
    <div class="pa-card" style="margin-top: 16px;">
        <div class="pa-toolbar" style="justify-content: space-between; align-items: center;">
            <div>
                <h2 style="margin:0;font-size:16px;font-weight:800;color:#0f172a;">سفارش‌ها و تراکنش‌های اخیر فضاهای کاری</h2>
                <div style="font-size:13px;color:#64748b;margin-top:2px;">نمایش ۱۵ سفارش آخر ثبت‌شده با جزئیات خریدار، ظرفیت کل و وضعیت درگاه (تاریخ‌های شمسی)</div>
            </div>
            <span class="pa-pill pa-pill-neutral">{{ isset($recentOrders) ? $recentOrders->count() : 0 }} سفارش اخیر</span>
        </div>
        <div class="pa-table-wrap">
            <table class="pa-table">
                <thead>
                    <tr>
                        <th>شماره فاکتور</th>
                        <th>فضای کاری / خریدار</th>
                        <th>پنل و ظرفیت</th>
                        <th>مدت</th>
                        <th>مبلغ کل</th>
                        <th>درگاه / پیگیری</th>
                        <th>تاریخ ثبت (شمسی)</th>
                        <th>وضعیت</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse(($recentOrders ?? collect()) as $rOrder)
                        @php
                            $rTx = $rOrder->transactions->last();
                            $rCap = $rOrder->capacitySummary();
                            $rWsName = $workspaceTitles[$rOrder->workspace_id] ?? ('فضای #' . $rOrder->workspace_id);
                            $rBuyerName = $buyerNames[$rOrder->user_id] ?? ('کاربر #' . $rOrder->user_id);
                        @endphp
                        <tr>
                            <td><span class="pa-code">{{ $rOrder->invoice_number }}</span></td>
                            <td>
                                <div style="font-weight:700;color:#0f172a;">{{ $rWsName }}</div>
                                <div style="font-size:12.5px;color:#64748b;">{{ $rBuyerName }}</div>
                            </td>
                            <td>
                                <div style="font-weight:700;color:#0f172a;">{{ $rOrder->panel?->title ?? 'پنل حذف‌شده' }}</div>
                                <div style="font-size:12.5px;color:#1d4ed8;font-weight:600;">{{ $rCap['label'] }}</div>
                            </td>
                            <td>
                                <span>{{ $rOrder->effectiveMonthsCount() }} ماهه</span>
                                @if($rOrder->ends_at)
                                    <div style="font-size:12px;color:#64748b;">تا {{ $rOrder->jalaliEndsAt() }}</div>
                                @endif
                            </td>
                            <td>
                                <strong>{{ number_format((int) $rOrder->total_amount) }}</strong>
                                <span style="font-size:12.5px;color:#64748b;">{{ $currencyLabel }}</span>
                            </td>
                            <td>
                                <span class="pa-code">{{ $rOrder->gateway }}</span>
                                @if($rTx?->ref_id)
                                    <div class="pa-code" style="font-size:12px;color:#059669;">{{ $rTx->ref_id }}</div>
                                @endif
                            </td>
                            <td style="direction:ltr;text-align:right;color:#475569;">{{ $rOrder->jalaliCreatedAt(true) }}</td>
                            <td>
                                @if($rOrder->status === 'paid')
                                    <span class="pa-pill pa-pill-ok">پرداخت‌شده</span>
                                @elseif($rOrder->status === 'pending')
                                    <span class="pa-pill pa-pill-warn">در انتظار پرداخت</span>
                                @else
                                    <span class="pa-pill pa-pill-neutral" style="background:#fff1f2;color:#be123c;border-color:#fecdd3;">ناموفق</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="pa-empty">هنوز هیچ سفارش اشتراکی در سیستم ثبت نشده است.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- مودال اختصاصی تایید عملیات (غیرفعال‌سازی / حذف پنل) -->
    <div class="pa-modal-backdrop" id="paConfirmModal" role="dialog" aria-modal="true" aria-labelledby="paConfirmTitle">
        <div class="pa-modal">
            <div class="pa-modal-head">
                <h3 class="pa-modal-head-title" id="paConfirmTitle">
                    <span class="pa-modal-ico is-warn" id="paConfirmIcon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                    </span>
                    <span id="paConfirmHeading">تایید عملیات</span>
                </h3>
                <button type="button" class="pa-modal-close" id="paConfirmClose" aria-label="بستن">×</button>
            </div>
            <div class="pa-modal-body">
                <div class="pa-modal-panel-badge" id="paConfirmPanelWrap" style="display:none;">
                    <span>پنل:</span>
                    <strong id="paConfirmPanelName" style="color:#0f766e;"></strong>
                </div>
                <p class="pa-modal-msg" id="paConfirmText"></p>
                <div class="pa-modal-note" id="paConfirmNote" style="display:none;"></div>
            </div>
            <div class="pa-modal-foot">
                <button type="button" class="pa-btn pa-btn-outline pa-btn-sm" id="paConfirmCancel" style="padding:8px 16px;">انصراف</button>
                <button type="button" class="pa-btn pa-btn-sm pa-btn-warn" id="paConfirmSubmit" style="padding:8px 18px;">تایید و ادامه</button>
            </div>
        </div>
    </div>

    <script>
    (function () {
        const modal = document.getElementById('paConfirmModal');
        const headingEl = document.getElementById('paConfirmHeading');
        const iconEl = document.getElementById('paConfirmIcon');
        const panelWrap = document.getElementById('paConfirmPanelWrap');
        const panelNameEl = document.getElementById('paConfirmPanelName');
        const textEl = document.getElementById('paConfirmText');
        const noteEl = document.getElementById('paConfirmNote');
        const cancelBtn = document.getElementById('paConfirmCancel');
        const closeBtn = document.getElementById('paConfirmClose');
        const submitBtn = document.getElementById('paConfirmSubmit');

        let activeForm = null;

        function closeModal() {
            if (modal) modal.classList.remove('is-open');
            activeForm = null;
        }

        function openModal(form) {
            const msg = (form.getAttribute('data-confirm') || '').trim();
            if (!msg) return;

            activeForm = form;
            const kind = form.getAttribute('data-confirm-kind') || 'warn';
            const title = form.getAttribute('data-confirm-title') || 'تایید عملیات';
            const panelTitle = (form.getAttribute('data-confirm-panel') || '').trim();
            const note = (form.getAttribute('data-confirm-note') || '').trim();
            const btnLabel = form.getAttribute('data-confirm-btn') || 'تایید و ادامه';

            if (headingEl) headingEl.textContent = title;
            if (textEl) textEl.textContent = msg;

            if (panelWrap && panelNameEl) {
                if (panelTitle) {
                    panelNameEl.textContent = panelTitle;
                    panelWrap.style.display = 'inline-flex';
                } else {
                    panelWrap.style.display = 'none';
                }
            }

            if (noteEl) {
                if (note) {
                    noteEl.textContent = note;
                    noteEl.style.display = 'block';
                } else {
                    noteEl.style.display = 'none';
                }
            }

            if (iconEl) {
                iconEl.className = 'pa-modal-ico ' + (kind === 'danger' ? 'is-danger' : 'is-warn');
            }
            if (submitBtn) {
                submitBtn.textContent = btnLabel;
                submitBtn.className = 'pa-btn pa-btn-sm ' + (kind === 'danger' ? 'pa-btn-danger' : 'pa-btn-warn');
            }

            if (modal) modal.classList.add('is-open');
        }

        document.querySelectorAll('.js-pa-confirm-form').forEach(function (form) {
            form.addEventListener('submit', function (ev) {
                const msg = (form.getAttribute('data-confirm') || '').trim();
                if (!msg) return true;
                ev.preventDefault();
                openModal(form);
                return false;
            });
        });

        if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
        if (closeBtn) closeBtn.addEventListener('click', closeModal);
        if (modal) {
            modal.addEventListener('click', function (ev) {
                if (ev.target === modal) closeModal();
            });
        }
        document.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape' && modal && modal.classList.contains('is-open')) {
                closeModal();
            }
        });
        if (submitBtn) {
            submitBtn.addEventListener('click', function () {
                if (!activeForm) {
                    closeModal();
                    return;
                }
                const targetForm = activeForm;
                closeModal();
                HTMLFormElement.prototype.submit.call(targetForm);
            });
        }
    })();
    </script>
</div>
@endsection
