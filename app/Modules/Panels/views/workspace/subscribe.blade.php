@extends('sazeh::layouts.dashboard')

@section('title', 'داشبورد اشتراک و خرید پنل')

@section('content')
<div class="pp-wrap" dir="rtl">
    <style>
        .pp-wrap {
            width: 100%;
            max-width: 100%;
            margin: -1.35rem 0 0;
            padding: 0 0 24px;
            color: #0f172a;
            font-family: var(--font-ui, inherit);
            font-size: var(--fs-body, 14px);
            line-height: 1.75;
        }
        @media (max-width: 768px) { .pp-wrap { margin-top: 0; } }
        .pp-wrap *, .pp-wrap *::before, .pp-wrap *::after { box-sizing: border-box; }

        .pp-alert {
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 14.5px;
            font-weight: 600;
            margin-bottom: 12px;
            border: 1px solid #fecdd3;
            background: #fff1f2;
            color: #9f1239;
        }

        /* نوار خلاصه داشبورد اشتراک فضای کاری */
        .pp-dash-head {
            background: linear-gradient(135deg, var(--side, #0c2b2a) 0%, var(--side-2, #0f172a) 100%);
            color: #ffffff;
            border-radius: 14px;
            padding: 16px 20px;
            margin-bottom: 12px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
        }
        .pp-dash-eyebrow {
            font-size: 13.5px;
            color: #94a3b8;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            margin-bottom: 4px;
        }
        .pp-dash-title {
            margin: 0;
            font-size: var(--fs-h1, 19px);
            font-weight: 800;
            color: #ffffff;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }
        .pp-dash-meta {
            margin-top: 6px;
            font-size: 13.5px;
            color: #cbd5e1;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 6px 10px;
        }
        .pp-dash-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }

        /* ردیف ۳ کارت آمار فشرده داشبورد */
        .pp-kpi-row {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 14px;
        }
        @media (max-width: 860px) { .pp-kpi-row { grid-template-columns: 1fr; } }
        .pp-kpi-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 12px 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .pp-kpi-label { font-size: 13.5px; color: #64748b; font-weight: 600; }
        .pp-kpi-value {
            font-size: 18px;
            font-weight: 800;
            color: #0f172a;
            margin-top: 2px;
            font-variant-numeric: tabular-nums;
        }
        .pp-kpi-hint { font-size: 13px; color: #059669; margin-top: 2px; font-weight: 600; }
        .pp-kpi-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: var(--pri2, #f0fdfa);
            color: var(--pri, #0f766e);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        /* نوار عنوان لیست پلن‌ها و انتخاب سریع مدت اشتراک */
        .pp-controls-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 14px;
        }
        .pp-section-title { margin: 0; font-size: var(--fs-h2, 16px); font-weight: 800; color: #0f172a; }
        .pp-section-sub { margin: 3px 0 0; font-size: var(--fs-sm, 12.5px); color: #64748b; }

        .pp-cycle-switch {
            display: inline-flex;
            flex-wrap: wrap;
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 3px;
            gap: 3px;
        }
        .pp-cycle-btn {
            border: none;
            background: transparent;
            color: #475569;
            font-family: var(--font-ui, inherit);
            font-size: var(--fs-submenu, 13px);
            font-weight: 700;
            padding: 7px 14px;
            border-radius: 7px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            white-space: nowrap;
            transition: background-color 140ms ease, color 140ms ease;
        }
        .pp-cycle-btn.is-active {
            background: #ffffff;
            color: #0f172a;
            box-shadow: 0 1px 4px rgba(15, 23, 42, 0.1);
        }

        /* شبکه کارت‌های پنل با خوانایی بالا و بدون فاصله اضافه */
        .pp-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
            gap: 16px;
            align-items: start;
            margin-bottom: 20px;
        }
        @media (max-width: 480px) { .pp-grid { grid-template-columns: 1fr; } }
        .pp-plan-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 18px 20px;
            display: flex;
            flex-direction: column;
            gap: 10px;
            transition: border-color 150ms ease, box-shadow 150ms ease;
        }
        .pp-plan-card:hover {
            border-color: #cbd5e1;
            box-shadow: 0 8px 22px rgba(15, 23, 42, 0.06);
        }
        .pp-plan-card.is-current {
            border: 2px solid var(--pri, #0f766e);
            background: linear-gradient(180deg, #f0fdf8 0%, #ffffff 80px);
        }

        .pp-plan-head {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 8px;
        }
        .pp-plan-name { margin: 0; font-size: var(--fs-h2, 16px); font-weight: 800; color: #0f172a; }
        .pp-plan-kicker {
            font-size: 13.5px;
            color: #64748b;
            display: flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
        }
        .pp-current-flag { color: #047857; font-weight: 800; }
        .pp-code {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 13.5px;
            color: #475569;
            direction: ltr;
            display: inline-block;
        }
        .pp-plan-desc {
            font-size: 14px;
            color: #64748b;
            margin: 0;
            line-height: 1.55;
        }

        .pp-price-panel {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 12px 14px;
        }
        .pp-price-main {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 8px;
            flex-wrap: wrap;
        }
        .pp-price-num {
            font-size: 24px;
            font-weight: 900;
            color: #0f172a;
            font-variant-numeric: tabular-nums;
        }
        .pp-price-unit { font-size: 14.5px; font-weight: 700; color: #64748b; }
        .pp-discount-note {
            font-size: 13px;
            font-weight: 800;
            color: #047857;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            padding: 2px 8px;
            border-radius: 6px;
            white-space: nowrap;
        }
        .pp-price-sub {
            margin-top: 7px;
            padding-top: 7px;
            border-top: 1px dashed #cbd5e1;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 14px;
            color: #475569;
            font-variant-numeric: tabular-nums;
        }

        .pp-capacity {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 6px 0;
            border-bottom: 1px solid #f1f5f9;
            font-size: 14.5px;
            color: #475569;
        }
        .pp-capacity strong { color: #0f172a; font-variant-numeric: tabular-nums; }

        .pp-features {
            list-style: none;
            padding: 0;
            margin: 0;
            display: flex;
            flex-direction: column;
            gap: 6px;
            font-size: 14.5px;
            color: #334155;
        }
        .pp-features li { display: flex; align-items: center; gap: 7px; line-height: 1.5; }
        .pp-feat-icon { color: #059669; flex-shrink: 0; }

        /* انتخاب تعداد ماه اشتراک */
        .pp-months-box {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 10px 12px;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .pp-months-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }
        .pp-months-lbl { font-size: 14px; font-weight: 800; color: #0f172a; }
        .pp-months-chips {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
        }
        .pp-m-chip {
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #334155;
            font-family: inherit;
            font-size: 13px;
            font-weight: 700;
            padding: 4px 9px;
            border-radius: 7px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            transition: all 140ms ease;
        }
        .pp-m-chip:hover { border-color: var(--pri, #0f766e); color: var(--pri, #0f766e); }
        .pp-m-chip.is-active {
            background: var(--pri, #0f766e);
            border-color: var(--pri, #0f766e);
            color: var(--pri-on, #ffffff);
        }
        .pp-m-chip-pct {
            font-size: 11.5px;
            font-weight: 800;
            color: #059669;
        }
        .pp-m-chip.is-active .pp-m-chip-pct { color: #a7f3d0; }

        /* امکانات قیمت‌گذاری‌شده */
        .pp-form {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin: 0;
        }
        .pp-addons-box {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .pp-addons-title {
            font-size: 14px;
            font-weight: 800;
            color: #334155;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .pp-addon-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 8px 11px;
            border: 1px solid #e2e8f0;
            border-radius: 9px;
            background: #f8fafc;
            transition: border-color 140ms ease, background-color 140ms ease;
        }
        .pp-addon-item.is-selected {
            border-color: var(--pri, #0f766e);
            background: #f0fdfa;
        }
        .pp-addon-info { min-width: 0; flex: 1; }
        .pp-addon-name { font-size: 14.5px; font-weight: 700; color: #0f172a; line-height: 1.4; }
        .pp-addon-unit-price {
            font-size: 13.5px;
            font-weight: 700;
            color: #047857;
            font-variant-numeric: tabular-nums;
        }
        .pp-stepper {
            display: inline-flex;
            align-items: center;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            overflow: hidden;
            flex-shrink: 0;
        }
        .pp-step-btn {
            width: 32px;
            height: 32px;
            border: none;
            background: #f8fafc;
            color: #0f172a;
            font-weight: 800;
            font-size: 17px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .pp-step-btn:hover { background: #e2e8f0; }
        .pp-stepper input.pp-step-val {
            width: 44px;
            min-width: 44px;
            height: 32px;
            line-height: 32px;
            padding: 0 2px !important;
            text-align: center;
            font-size: 14.5px;
            font-weight: 800;
            border: 0 !important;
            box-shadow: none !important;
            background: transparent !important;
            color: #0f172a !important;
            font-variant-numeric: tabular-nums;
            direction: ltr;
            outline: none;
            -moz-appearance: textfield;
            -webkit-appearance: none;
            appearance: textfield;
        }
        .pp-stepper input.pp-step-val::-webkit-outer-spin-button,
        .pp-stepper input.pp-step-val::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        .pp-addon-check {
            width: 20px;
            height: 20px;
            accent-color: var(--pri, #0f766e);
            cursor: pointer;
            flex-shrink: 0;
        }

        .pp-form-row { display: grid; grid-template-columns: 1fr; gap: 8px; margin-top: 2px; }
        .pp-input, .pp-select {
            width: 100%;
            height: 42px;
            padding: 0 12px;
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            font-size: var(--fs-input, 14px);
            background: #ffffff;
            color: #0f172a;
            font-family: var(--font-ui, inherit);
            outline: none;
        }
        .pp-input:focus, .pp-select:focus { border-color: var(--pri, #0f766e); box-shadow: 0 0 0 2px var(--pri-ring, rgba(15, 118, 110, 0.16)); }

        .pp-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            height: 44px;
            padding: 0 18px;
            border-radius: 10px;
            font-size: var(--fs-btn, 13.5px);
            font-weight: 800;
            font-family: var(--font-ui, inherit);
            cursor: pointer;
            border: 1px solid transparent;
            transition: background-color 140ms ease, border-color 140ms ease, color 140ms ease;
            text-decoration: none;
            white-space: nowrap;
        }
        .pp-btn-primary { background: var(--pri, #0f766e); color: var(--pri-on, #ffffff); }
        .pp-btn-primary:hover { background: var(--pri-hover, #0d9488); }
        .pp-btn-emerald { background: var(--pri, #0f766e); color: var(--pri-on, #ffffff); }
        .pp-btn-emerald:hover { background: var(--pri-hover, #0d9488); }
        .pp-btn-outline { background: var(--pri2, #ecfdf5); color: var(--pri-dark, #047857); border-color: var(--pri-soft-border, #a7f3d0); }
        .pp-btn-outline:hover { filter: brightness(0.96); }
        .pp-btn-full { width: 100%; }

        /* جدول سابقه سفارش‌ها */
        .pp-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            overflow: hidden;
        }
        .pp-card-head {
            padding: 13px 18px;
            border-bottom: 1px solid #e2e8f0;
            background: #f8fafc;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
        }
        .pp-card-title { font-size: var(--fs-h2, 16px); font-weight: 800; color: #0f172a; margin: 0; }
        .pp-table-wrap { width: 100%; overflow-x: auto; }
        .pp-table { width: 100%; border-collapse: collapse; font-size: var(--fs-body, 14px); text-align: right; }
        .pp-table th {
            background: #f8fafc;
            color: #475569;
            font-weight: 700;
            font-size: var(--fs-sm, 12.5px);
            padding: 11px 14px;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
        }
        .pp-table td {
            padding: 11px 14px;
            border-bottom: 1px solid #f1f5f9;
            color: #1e293b;
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
        }
        .pp-table tbody tr:hover { background: #f8fafc; }
        .pp-table tr:last-child td { border-bottom: none; }
        .pp-st-ok { color: #047857; font-weight: 700; }
        .pp-st-warn { color: #b45309; font-weight: 700; }
        .pp-st-err { color: #be123c; font-weight: 700; }

        /* نوار آمادگی خریدار (تکمیل مشخصات + شرایط خرید + کد یک‌بارمصرف) */
        .pp-readiness {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 12px 16px;
            margin-bottom: 14px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .pp-readiness.is-warn {
            background: #fffbeb;
            border-color: #fcd34d;
        }
        .pp-readiness-items {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px 18px;
        }
        .pp-r-item {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            font-size: 13.5px;
            font-weight: 600;
            color: #334155;
        }
        .pp-r-dot {
            width: 9px;
            height: 9px;
            border-radius: 999px;
            flex-shrink: 0;
        }
        .pp-r-dot.ok { background: #10b981; }
        .pp-r-dot.warn { background: #f59e0b; }
        .pp-r-link {
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            color: #0f172a;
            font-family: inherit;
            font-size: 12.5px;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 7px;
            cursor: pointer;
            transition: background-color 140ms ease, border-color 140ms ease;
        }
        .pp-r-link:hover { background: #e2e8f0; border-color: #94a3b8; }
        .pp-r-link.is-primary {
            background: var(--pri, #0f766e);
            border-color: var(--pri, #0f766e);
            color: var(--pri-on, #ffffff);
        }
        .pp-r-link.is-primary:hover { background: var(--pri-hover, #0d9488); }

        /* کد تخفیف تعاملی + تایید قوانین */
        .pp-promo-group {
            display: flex;
            align-items: stretch;
            gap: 6px;
        }
        .pp-promo-group .pp-input { flex: 1; min-width: 0; }
        .pp-promo-apply {
            height: 42px;
            padding: 0 14px;
            border-radius: 9px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            color: #0f172a;
            font-family: inherit;
            font-size: 13.5px;
            font-weight: 800;
            cursor: pointer;
            white-space: nowrap;
            transition: background-color 140ms ease, border-color 140ms ease;
        }
        .pp-promo-apply:hover { background: #e2e8f0; border-color: #94a3b8; }
        .pp-promo-msg {
            font-size: 12.5px;
            font-weight: 700;
            margin-top: 4px;
            display: none;
        }
        .pp-promo-msg.is-ok { display: block; color: #047857; }
        .pp-promo-msg.is-err { display: block; color: #be123c; }

        .pp-terms-row {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 8px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 9px;
            padding: 8px 10px;
            font-size: 13px;
            color: #334155;
        }
        .pp-terms-lbl {
            display: flex;
            align-items: flex-start;
            gap: 7px;
            cursor: pointer;
            line-height: 1.5;
            font-weight: 600;
        }
        .pp-terms-lbl input {
            width: 17px;
            height: 17px;
            margin-top: 2px;
            accent-color: var(--pri, #0f766e);
            flex-shrink: 0;
        }
        .pp-terms-view-btn {
            border: none;
            background: transparent;
            color: #0f766e;
            font-family: inherit;
            font-size: 12.5px;
            font-weight: 800;
            cursor: pointer;
            text-decoration: underline;
            white-space: nowrap;
            padding: 0;
        }

        .pp-action-group {
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .pp-btn-xs {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
            height: 30px;
            padding: 0 10px;
            border-radius: 7px;
            font-size: 12.5px;
            font-weight: 700;
            font-family: inherit;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #0f172a;
            text-decoration: none;
            cursor: pointer;
            white-space: nowrap;
        }
        .pp-btn-xs:hover { background: #f1f5f9; }
        .pp-btn-xs-retry {
            background: #ecfdf5;
            border-color: #6ee7b7;
            color: #047857;
        }
        .pp-btn-xs-retry:hover { background: #d1fae5; }

        /* مودال احراز مشخصات، قوانین و کد یک‌بارمصرف */
        .pp-modal-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.58);
            backdrop-filter: blur(3px);
            z-index: 9990;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }
        .pp-modal-backdrop.is-open { display: flex; }
        .pp-modal {
            width: 100%;
            max-width: 520px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            box-shadow: 0 24px 60px rgba(15, 23, 42, 0.25);
            overflow: hidden;
            animation: ppPop 160ms ease-out;
        }
        @keyframes ppPop {
            from { opacity: 0; transform: translateY(8px) scale(0.98); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        .pp-modal-head {
            padding: 15px 20px;
            background: linear-gradient(135deg, var(--side, #0c2b2a) 0%, var(--side-2, #0f172a) 100%);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .pp-modal-title { margin: 0; font-size: var(--fs-h2, 16px); font-weight: 800; color: #ffffff; }
        .pp-modal-close {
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
        .pp-modal-body {
            padding: 18px 20px;
            display: flex;
            flex-direction: column;
            gap: 12px;
            max-height: 75vh;
            overflow-y: auto;
        }
        .pp-field-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }
        @media (max-width: 520px) { .pp-field-grid { grid-template-columns: 1fr; } }
        .pp-field { display: flex; flex-direction: column; gap: 4px; }
        .pp-field label { font-size: 13px; font-weight: 700; color: #334155; }
        .pp-modal-msg {
            padding: 9px 12px;
            border-radius: 9px;
            font-size: 13.5px;
            font-weight: 600;
            display: none;
        }
        .pp-modal-msg.is-err { display: block; background: #fff1f2; border: 1px solid #fecdd3; color: #9f1239; }
        .pp-modal-msg.is-ok { display: block; background: #ecfdf5; border: 1px solid #a7f3d0; color: #047857; }
        .pp-terms-box {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 12px 14px;
            font-size: 13.5px;
            line-height: 1.75;
            color: #334155;
            white-space: pre-line;
            max-height: 165px;
            overflow-y: auto;
        }
        .pp-otp-row {
            display: flex;
            align-items: stretch;
            gap: 8px;
        }
        .pp-otp-input {
            flex: 1;
            height: 44px;
            border: 1.5px solid #cbd5e1;
            border-radius: 10px;
            padding: 0 12px;
            font-size: 19px;
            font-weight: 800;
            letter-spacing: 0.28em;
            text-align: center;
            direction: ltr;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            color: #0f172a;
        }
        .pp-otp-input:focus { outline: none; border-color: var(--pri, #0f766e); box-shadow: 0 0 0 2px var(--pri-ring, rgba(15, 118, 110, 0.16)); }
        .pp-demo-code {
            display: none;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 8px 12px;
            border-radius: 9px;
            background: #f0fdf4;
            border: 1px dashed #34d399;
            font-size: 13px;
            color: #065f46;
            font-weight: 700;
        }
        .pp-demo-code.is-visible { display: flex; }
        .pp-modal-foot {
            padding: 12px 20px;
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 8px;
        }
    </style>

    @if ($errors->any())
        <div class="pp-alert" role="alert">
            @foreach ($errors->all() as $err)
                <div>{{ $err }}</div>
            @endforeach
        </div>
    @endif

    @php
        $currencyLabel = match ($currency) {
            'IRR' => 'ریال',
            'USD' => 'دلار',
            default => 'تومان',
        };
        $activePanel = $panels->firstWhere('core_plan_id', $currentPlanId);
        if (! $activePanel && $activeOrder?->panel) {
            $activePanel = $activeOrder->panel;
        }
        $daysLeft = $activeOrder?->ends_at ? max(0, (int) now()->diffInDays($activeOrder->ends_at, false)) : null;
        $vatPct = (float) ($vatRate ?? 10);
        $isTaxInclusive = ($taxMode ?? 'exclusive') === 'inclusive';
        $paidOrdersTotal = $orders->where('status', 'paid')->count();
        $quickRenewMonths = $activeOrder ? $activeOrder->effectiveMonthsCount() : 1;
        $cap = $capacitySummary ?? \App\Modules\Panels\Models\PanelRules::capacityBreakdown($activePanel, []);
        $activeOrderAddons = $activeOrder
            ? (is_array($activeOrder->selected_addons) ? $activeOrder->selected_addons : (is_array($activeOrder->meta['selected_addons'] ?? null) ? $activeOrder->meta['selected_addons'] : []))
            : [];
        $activeAddonQtyMap = [];
        foreach ($activeOrderAddons as $aoa) {
            if (is_array($aoa) && ! empty($aoa['key'])) {
                $activeAddonQtyMap[(string) $aoa['key']] = max(0, (int) ($aoa['qty'] ?? 0));
            }
        }
        $cond = $purchaseConditions ?? [
            'require_complete_profile' => true,
            'require_mobile' => true,
            'require_national_code' => false,
            'require_purchase_otp' => true,
            'otp_channel' => 'auto',
            'otp_ttl_seconds' => 120,
            'otp_max_attempts' => 5,
            'require_terms_acceptance' => true,
            'purchase_terms_title' => 'قوانین و شرایط خرید اشتراک پنل',
            'purchase_terms_text' => '',
        ];
        $pStat = $profileStatus ?? ['complete' => true, 'missing' => [], 'values' => []];
        $pValues = $pStat['values'] ?? [];
        $isProfileComplete = (bool) ($pStat['complete'] ?? true);
        $otpRequired = ! empty($cond['require_purchase_otp']);
        $termsRequired = ! empty($cond['require_terms_acceptance']);
    @endphp

    <!-- نوار وضعیت داشبورد اشتراک -->
    <div class="pp-dash-head">
        <div>
            <div class="pp-dash-eyebrow">
                <span>فضای کاری: <strong style="color:#f8fafc;">{{ $workspace?->name ?? 'فضای جاری' }}</strong></span>
                <span aria-hidden="true">·</span>
                <span>{{ $panels->count() }} پنل فعال آماده انتخاب</span>
            </div>
            <h2 class="pp-dash-title">
                @if($activePanel)
                    <span>پنل فعال: <span style="color:#34d399;">{{ $activePanel->title }}</span></span>
                    <span style="font-size:14.5px;color:#cbd5e1;font-weight:600;">
                        ({{ $cap['label'] }}{{ ($cap['extra_users'] ?? 0) > 0 ? ' · ' . $cap['detail'] : '' }})
                    </span>
                @else
                    <span>داشبورد انتخاب و خرید پنل اشتراک</span>
                @endif
            </h2>
            <div class="pp-dash-meta">
                <span>درگاه فعال: <strong style="color:#ffffff;">{{ $gatewayTitle }}</strong></span>
                <span aria-hidden="true">·</span>
                <span>مالیات: <strong style="color:#ffffff;">{{ $vatPct }}٪</strong> ({{ $isTaxInclusive ? 'در قیمت' : 'افزوده' }})</span>
                @if($activeOrder?->ends_at)
                    <span aria-hidden="true">·</span>
                    <span>اعتبار تا <strong style="color:#34d399;">{{ $activeOrder->jalaliEndsAt() }}</strong> ({{ $daysLeft }} روز باقیمانده)</span>
                @endif
            </div>
        </div>

        @if($activePanel && $activePanel->is_active && ! $activePanel->trashed())
            <div class="pp-dash-actions">
                <form method="POST"
                      action="{{ route('panels.subscribe.checkout', $activePanel) }}"
                      class="js-pp-checkout-form"
                      data-plan-title="{{ $activePanel->title }}"
                      data-is-quick="1"
                      style="margin:0;">
                    @csrf
                    <input type="hidden" name="months_count" value="{{ $quickRenewMonths }}">
                    <input type="hidden" name="billing_cycle" value="{{ $quickRenewMonths >= 12 ? 'yearly' : 'monthly' }}">
                    <input type="hidden" name="gateway_driver" value="{{ $gatewayDriver }}">
                    <input type="hidden" name="accepted_terms" value="{{ $termsRequired ? '0' : '1' }}" class="js-pp-terms-hidden">
                    <input type="hidden" name="purchase_otp_token" value="" class="js-pp-otp-token">
                    @foreach($activeAddonQtyMap as $ak => $aq)
                        @if($aq > 0)
                            <input type="hidden" name="addons[{{ $ak }}]" value="{{ $aq }}">
                        @endif
                    @endforeach
                    <button type="submit" class="pp-btn pp-btn-emerald">
                        تمدید سریع {{ $activePanel->title }} ({{ $quickRenewMonths }} ماهه)
                    </button>
                </form>
            </div>
        @elseif($activePanel && (! $activePanel->is_active || $activePanel->trashed()))
            <div class="pp-dash-actions">
                <span style="display:inline-flex;align-items:center;padding:8px 14px;border-radius:10px;background:rgba(245,158,11,0.16);border:1px solid rgba(251,191,36,0.42);color:#fde68a;font-size:13px;font-weight:700;line-height:1.6;">
                    فروش جدید این پنل متوقف شده؛ اشتراک فعلی شما برقرار است و با خرید پنل جدید تمام اطلاعات و کاربران فضای شما حفظ می‌شوند.
                </span>
            </div>
        @endif
    </div>

    <!-- ردیف کارت‌های شاخص داشبورد -->
    <div class="pp-kpi-row">
        <div class="pp-kpi-card">
            <div>
                <div class="pp-kpi-label">وضعیت سرویس فعلی</div>
                <div class="pp-kpi-value">{{ $activePanel?->title ?? 'بدون اشتراک فعال' }}</div>
                <div class="pp-kpi-hint">
                    @if($activeOrder?->ends_at)
                        {{ $daysLeft }} روز تا پایان دوره (تا {{ $activeOrder->jalaliEndsAt() }})
                    @else
                        آماده خرید و فعال‌سازی آنی
                    @endif
                </div>
            </div>
            <span class="pp-kpi-icon" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>
            </span>
        </div>

        <div class="pp-kpi-card">
            <div>
                <div class="pp-kpi-label">ظرفیت کل کاربران مجاز (پایه + اضافی)</div>
                <div class="pp-kpi-value" style="color:#1d4ed8;">{{ $cap['label'] }}</div>
                <div class="pp-kpi-hint" style="color:#475569;">
                    @if(($cap['extra_users'] ?? 0) > 0)
                        <span style="color:#047857;font-weight:700;">{{ $cap['detail'] }}</span>
                    @elseif($cap['unlimited'])
                        <span>دعوت نامحدود اعضای تیم</span>
                    @else
                        <span>{{ $cap['detail'] }} · قابل افزایش با کاربر اضافی</span>
                    @endif
                    @if(($cap['used_users'] ?? null) !== null)
                        <span> · مصرف فعلی: {{ number_format((int) $cap['used_users']) }} عضو</span>
                    @endif
                </div>
            </div>
            <span class="pp-kpi-icon" style="color:#2563eb;" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </span>
        </div>

        <div class="pp-kpi-card">
            <div>
                <div class="pp-kpi-label">تراکنش‌های موفق فضا</div>
                <div class="pp-kpi-value">{{ number_format($paidOrdersTotal) }} فاکتور</div>
                <div class="pp-kpi-hint" style="color:#475569;">درگاه: {{ $gatewayTitle }}</div>
            </div>
            <span class="pp-kpi-icon" style="color:#059669;" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
            </span>
        </div>
    </div>

    <!-- نوار وضعیت آمادگی خریدار و شرایط خرید پلتفرم -->
    <div class="pp-readiness {{ $isProfileComplete ? '' : 'is-warn' }}" id="ppReadinessBar">
        <div class="pp-readiness-items">
            <div class="pp-r-item">
                <span class="pp-r-dot {{ $isProfileComplete ? 'ok' : 'warn' }}" id="ppReadinessProfileDot"></span>
                <span id="ppReadinessProfileTxt">
                    @if($isProfileComplete)
                        مشخصات فردی تکمیل است ({{ $pValues['full_name'] ?? 'خریدار' }})
                    @else
                        مشخصات فردی ناقص است: {{ implode('، ', $pStat['missing'] ?? []) }}
                    @endif
                </span>
            </div>
            @if($termsRequired)
                <div class="pp-r-item">
                    <span class="pp-r-dot ok"></span>
                    <span>تایید قوانین و شرایط خرید پنل</span>
                </div>
            @endif
            @if($otpRequired)
                <div class="pp-r-item">
                    <span class="pp-r-dot ok"></span>
                    <span>تایید امنیتی با کد یک‌بارمصرف (OTP) قبل از درگاه</span>
                </div>
            @endif
        </div>
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            @if($termsRequired)
                <button type="button" class="pp-r-link js-pp-open-terms">مطالعه شرایط خرید</button>
            @endif
            <button type="button"
                    class="pp-r-link {{ $isProfileComplete ? '' : 'is-primary' }}"
                    id="ppOpenProfileBtn">
                {{ $isProfileComplete ? 'ویرایش مشخصات فردی' : 'تکمیل مشخصات فردی' }}
            </button>
        </div>
    </div>

    <!-- نوار انتخاب سریع تعداد ماه -->
    <div class="pp-controls-bar">
        <div>
            <h3 class="pp-section-title">لیست پنل‌های اشتراک و قابلیت‌های انتخابی</h3>
            <p class="pp-section-sub">واحد قیمت: {{ $currencyLabel }} · با انتخاب تعداد ماه و قابلیت‌های دلخواه، تخفیف پلکانی، ظرفیت کل کاربران و مبلغ نهایی به‌صورت لحظه‌ای محاسبه می‌شود.</p>
        </div>

        <div class="pp-cycle-switch" role="group" aria-label="انتخاب سریع مدت اشتراک">
            <button type="button" class="pp-cycle-btn is-active" data-global-months="1">۱ ماهه</button>
            <button type="button" class="pp-cycle-btn" data-global-months="2">۲ ماهه</button>
            <button type="button" class="pp-cycle-btn" data-global-months="3">۳ ماهه</button>
            <button type="button" class="pp-cycle-btn" data-global-months="6">۶ ماهه</button>
            <button type="button" class="pp-cycle-btn" data-global-months="12">۱۲ ماهه</button>
        </div>
    </div>

    <!-- شبکه کارت‌های پنل -->
    <div class="pp-grid">
        @forelse($panels as $panel)
            @php
                $isCurrent = $currentPlanId > 0 && (int) $panel->core_plan_id === (int) $currentPlanId;
                $mBase = (int) $panel->price_monthly;
                $maxMonths = $panel->maxSelectableMonths();
                $discountSchedule = $panel->monthDiscountSchedule();
                $maxPct = max($discountSchedule ?: [0]);
                $mVat = $isTaxInclusive ? 0 : (int) round(($mBase * $vatPct) / 100);
                $addonsList = $panel->normalizedAddons();
                $chipMonths = array_values(array_filter([1, 2, 3, 6, 12], fn ($cm) => $cm <= $maxMonths));
                $baseCtaText = $isCurrent ? 'تمدید همین پنل' : ($currentPlanId > 0 ? 'تغییر / ارتقا به این پنل' : 'خرید و پرداخت آنلاین');
                $baseUsersAttr = $panel->users_unlimited ? -1 : max(1, (int) $panel->max_users);
                $rawBaseUsers = max(0, (int) $panel->max_users);
            @endphp
            <div class="pp-plan-card {{ $isCurrent ? 'is-current' : '' }}"
                 data-panel-id="{{ $panel->getKey() }}"
                 data-panel-title="{{ $panel->title }}"
                 data-m-base="{{ $mBase }}"
                 data-max-months="{{ $maxMonths }}"
                 data-discounts='@json($discountSchedule)'
                 data-base-users="{{ $baseUsersAttr }}"
                 data-base-users-raw="{{ $rawBaseUsers }}"
                 data-vat-rate="{{ $vatPct }}"
                 data-tax-inclusive="{{ $isTaxInclusive ? '1' : '0' }}"
                 data-currency="{{ $currencyLabel }}"
                 data-cta-base="{{ $baseCtaText }}">

                <div class="pp-plan-head">
                    <h4 class="pp-plan-name">{{ $panel->title }}</h4>
                                @php
                                    $buyPlugins = !empty($panel->core_plan_id)
                                        ? \App\Modules\Panels\Services\PlanSynchronizer::readPanelPlugins((int) $panel->core_plan_id)['plugins']
                                        : [];
                                    $buyPluginCatalog = $buyPlugins !== []
                                        ? \App\Modules\Panels\Services\PlanSynchronizer::availableDomainPlugins()
                                        : [];
                                @endphp
                                @if(!empty($buyPlugins))
                                    <div style="display:flex;gap:5px;flex-wrap:wrap;margin:4px 0 6px;">
                                        @foreach($buyPlugins as $bpKey)
                                            <span style="display:inline-flex;align-items:center;padding:2px 8px;border-radius:6px;background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;font-size:11px;font-weight:700;">
                                                شامل {{ $buyPluginCatalog[$bpKey]['label'] ?? $bpKey }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                    <div class="pp-plan-kicker">
                        <span class="pp-code">{{ $panel->code }}</span>
                        @if($isCurrent)
                            <span>·</span>
                            <span class="pp-current-flag">پنل فعلی</span>
                        @endif
                    </div>
                </div>

                @if($panel->description)
                    <p class="pp-plan-desc">{{ $panel->description }}</p>
                @endif

                <div class="pp-price-panel">
                    <div class="pp-price-main">
                        <div>
                            <span class="pp-price-num js-pp-price">{{ number_format($mBase) }}</span>
                            <span class="pp-price-unit">{{ $currencyLabel }} <span class="js-pp-period">/ ۱ ماه</span></span>
                        </div>
                        <span class="pp-discount-note js-pp-discount-badge" style="{{ $maxPct > 0 ? '' : 'display:none;' }}">
                            تا {{ $maxPct }}٪ تخفیف چندماهه
                        </span>
                    </div>
                    <div class="pp-price-sub">
                        <span>تعرفه پایه هر ماه:</span>
                        <strong style="color:#334155;">{{ number_format($mBase) }} {{ $currencyLabel }}</strong>
                    </div>
                    <div class="pp-price-sub js-pp-addons-summary" style="display:none;">
                        <span>جمع امکانات (<span class="js-pp-months-txt">۱</span> ماه):</span>
                        <strong class="js-pp-addons-total" style="color:#059669;">+۰ {{ $currencyLabel }}</strong>
                    </div>
                    <div class="pp-price-sub js-pp-month-disc-row" style="display:none;">
                        <span style="color:#059669;font-weight:700;">تخفیف چندماهه (<span class="js-pp-month-disc-pct">۰٪</span>):</span>
                        <strong class="js-pp-month-disc-amt" style="color:#059669;">−۰ {{ $currencyLabel }}</strong>
                    </div>
                    <div class="pp-price-sub js-pp-promo-disc-row" style="display:none;">
                        <span style="color:#0f766e;font-weight:700;">کد تخفیف اعمال‌شده:</span>
                        <strong class="js-pp-promo-disc-amt" style="color:#0f766e;">−۰ {{ $currencyLabel }}</strong>
                    </div>
                    <div class="pp-price-sub">
                        <span style="font-weight:700;color:#0f172a;">مبلغ قابل پرداخت با {{ $vatPct }}٪ مالیات:</span>
                        <strong class="js-pp-payable" style="color:var(--pri, #0f766e);font-size:16px;">{{ number_format($mBase + $mVat) }} {{ $currencyLabel }}</strong>
                    </div>
                </div>

                <div class="pp-capacity">
                    <div>
                        <span>ظرفیت کاربران مجاز</span>
                        <div class="js-pp-capacity-detail" style="font-size:12.5px;color:#047857;font-weight:700;display:none;"></div>
                    </div>
                    <strong class="js-pp-capacity-val">{{ $panel->usersLabel() }}</strong>
                </div>
                @php
                    $cardStorageMb = $panel->storage_mb ?? null;
                    if ($cardStorageMb === null && \Illuminate\Support\Facades\Schema::hasColumn('panel_definitions', 'storage_mb')) {
                        $cardStorageMb = \Illuminate\Support\Facades\DB::table('panel_definitions')->where('id', $panel->getKey())->value('storage_mb');
                    }
                    $defaultMediaMb = class_exists(\App\Modules\Media\Services\MediaService::class)
                        ? (int) (app(\App\Modules\Media\Services\MediaService::class)->getConfig()['media_default_quota_mb'] ?? 250)
                        : 250;
                    $cardEffectiveBaseMb = $cardStorageMb !== null ? (int) $cardStorageMb : $defaultMediaMb;
                    $cardStorageLabel = class_exists(\App\Modules\Media\Services\MediaService::class)
                        ? \App\Modules\Media\Services\MediaService::formatStorageMbLabel($cardEffectiveBaseMb)
                        : ($cardEffectiveBaseMb === 0 ? 'فضای نامحدود' : ($cardEffectiveBaseMb . ' MB'));
                @endphp
                <div class="pp-capacity" style="margin-top:6px;">
                    <div>
                        <span>سهمیه فضای فایل و تصویر</span>
                    </div>
                    <strong>{{ $cardStorageLabel }}</strong>
                </div>

                @if(is_array($panel->features) && count($panel->features) > 0)
                    <ul class="pp-features">
                        @foreach($panel->features as $feat)
                            <li>
                                <svg class="pp-feat-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                                <span>{{ $feat }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <form method="POST"
                      action="{{ route('panels.subscribe.checkout', $panel) }}"
                      class="pp-form js-pp-checkout-form"
                      data-plan-title="{{ $panel->title }}">
                    @csrf
                    <input type="hidden" name="billing_cycle" value="monthly" class="js-pp-billing-cycle">
                    <input type="hidden" name="purchase_otp_token" value="" class="js-pp-otp-token">

                    <!-- انتخاب تعداد ماه اشتراک توسط خریدار -->
                    <div class="pp-months-box">
                        <div class="pp-months-top">
                            <span class="pp-months-lbl">مدت اشتراک (تعداد ماه)</span>
                            <div class="pp-stepper">
                                <button type="button" class="pp-step-btn js-pp-months-minus" aria-label="کاهش ماه">−</button>
                                <input type="number"
                                       min="1"
                                       max="{{ $maxMonths }}"
                                       value="1"
                                       name="months_count"
                                       class="pp-step-val js-pp-months-input"
                                       aria-label="تعداد ماه اشتراک">
                                <button type="button" class="pp-step-btn js-pp-months-plus" aria-label="افزایش ماه">+</button>
                            </div>
                        </div>

                        @if(count($chipMonths) > 1)
                            <div class="pp-months-chips">
                                @foreach($chipMonths as $cm)
                                    @php $chipDisc = (int) ($discountSchedule[$cm] ?? 0); @endphp
                                    <button type="button"
                                            class="pp-m-chip {{ $cm === 1 ? 'is-active' : '' }} js-pp-month-chip"
                                            data-months="{{ $cm }}">
                                        <span>{{ $cm }} ماه</span>
                                        @if($chipDisc > 0)
                                            <span class="pp-m-chip-pct">{{ $chipDisc }}٪</span>
                                        @endif
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    @if(count($addonsList) > 0)
                        <div class="pp-addons-box">
                            <div class="pp-addons-title">
                                <span>امکانات قابل انتخاب</span>
                                <span style="font-size:13px;color:var(--pri, #0f766e);">{{ count($addonsList) }} مورد</span>
                            </div>

                            @foreach($addonsList as $addon)
                                @php
                                    $isQtyAddon = ($addon['pricing_type'] ?? 'toggle') === 'quantity';
                                    $addonPm = (int) ($addon['price_monthly'] ?? 0);
                                    $addonMax = (int) ($addon['max_qty'] ?? 1);
                                    $isExtraUsersAddon = \App\Modules\Panels\Models\PanelRules::isExtraUsersAddon($addon);
                                    $initialAddonQty = $isCurrent
                                        ? min($addonMax, max(0, (int) ($activeAddonQtyMap[(string) $addon['key']] ?? 0)))
                                        : 0;
                                @endphp
                                <div class="pp-addon-item js-pp-addon"
                                     data-addon-pm="{{ $addonPm }}"
                                     data-addon-type="{{ $addon['pricing_type'] }}"
                                     data-addon-unit="{{ $addon['unit_label'] }}"
                                     data-addon-max="{{ $addonMax }}"
                                     data-is-extra-users="{{ $isExtraUsersAddon ? '1' : '0' }}">
                                    <div class="pp-addon-info">
                                        <div class="pp-addon-name">{{ $addon['title'] }}</div>
                                        <div class="pp-addon-unit-price">
                                            +<span class="js-pp-addon-unit-price">{{ number_format($addonPm) }}</span> {{ $currencyLabel }}
                                            @if($isQtyAddon)
                                                <span>/ {{ $addon['unit_label'] }} · ماهانه</span>
                                            @else
                                                <span>/ ماهانه</span>
                                            @endif
                                        </div>
                                    </div>

                                    @if($isQtyAddon)
                                        <div class="pp-stepper">
                                            <button type="button" class="pp-step-btn js-pp-step-minus" aria-label="کاهش">−</button>
                                            <input type="number"
                                                   min="0"
                                                   max="{{ $addonMax }}"
                                                   value="{{ $initialAddonQty }}"
                                                   name="addons[{{ $addon['key'] }}]"
                                                   class="pp-step-val js-pp-addon-qty"
                                                   aria-label="{{ $addon['title'] }}">
                                            <button type="button" class="pp-step-btn js-pp-step-plus" aria-label="افزایش">+</button>
                                        </div>
                                    @else
                                        <input type="hidden" name="addons[{{ $addon['key'] }}]" value="{{ $initialAddonQty > 0 ? 1 : 0 }}" class="js-pp-addon-hidden">
                                        <input type="checkbox" value="1" @checked($initialAddonQty > 0) class="pp-addon-check js-pp-addon-check" aria-label="{{ $addon['title'] }}">
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="pp-form-row">
                        <div class="pp-promo-group">
                            <input type="text" name="promo_code" class="pp-input js-pp-promo-input" placeholder="کد تخفیف (اختیاری)">
                            <button type="button" class="pp-promo-apply js-pp-promo-btn">اعمال کد</button>
                        </div>
                        <div class="pp-promo-msg js-pp-promo-msg"></div>
                    </div>

                    @if($activeGateways->count() > 1)
                        <select name="gateway_driver" class="pp-select">
                            @foreach($activeGateways as $gw)
                                <option value="{{ $gw->driver }}" @selected($gw->is_default)>
                                    درگاه: {{ $gw->title }}
                                </option>
                            @endforeach
                        </select>
                    @else
                        <input type="hidden" name="gateway_driver" value="{{ $gatewayDriver }}">
                    @endif

                    @if(($walletBalance ?? 0) > 0)
                        <div class="pp-terms-row" style="background:#eff6ff;border-color:#bfdbfe;color:#1e3a8a;">
                            <label class="pp-terms-lbl" style="color:#1e3a8a;">
                                <input type="checkbox" name="use_wallet" value="1">
                                <span>استفاده از موجودی کیف پول ({{ number_format((int) $walletBalance) }} {{ $currencyLabel }})</span>
                            </label>
                        </div>
                    @endif

                    @if($termsRequired)
                        <div class="pp-terms-row">
                            <label class="pp-terms-lbl">
                                <input type="checkbox" name="accepted_terms" value="1" class="js-pp-terms-check">
                                <span>شرایط و قوانین خرید پنل را می‌پذیرم</span>
                            </label>
                            <button type="button" class="pp-terms-view-btn js-pp-open-terms">مشاهده متن</button>
                        </div>
                    @else
                        <input type="hidden" name="accepted_terms" value="1">
                    @endif

                    <button type="submit" class="pp-btn {{ $isCurrent ? 'pp-btn-outline' : 'pp-btn-primary' }} pp-btn-full js-pp-submit-btn">
                        {{ $baseCtaText }} (۱ ماهه)
                    </button>
                </form>
            </div>
        @empty
            <div class="pp-card" style="padding:2rem;text-align:center;color:#64748b;grid-column:1/-1;font-size:15px;">
                هنوز هیچ پنل فعالی توسط مدیر پلتفرم تعریف نشده است.
            </div>
        @endforelse
    </div>

    <!-- جدول سابقه سفارش‌ها (کلیه تاریخ‌ها شمسی) -->
    <div class="pp-card">
        <div class="pp-card-head">
            <h3 class="pp-card-title">سابقه سفارش‌ها و تراکنش‌های پرداخت</h3>
            <span style="font-size:13.5px;color:#64748b;">{{ $orders->count() }} تراکنش اخیر</span>
        </div>
        <div class="pp-table-wrap">
            <table class="pp-table">
                <thead>
                    <tr>
                        <th>شماره فاکتور</th>
                        <th>پنل و امکانات</th>
                        <th>نوع / مدت</th>
                        <th>مبلغ کل</th>
                        <th>درگاه</th>
                        <th>کد پیگیری</th>
                        <th>تاریخ ثبت (شمسی)</th>
                        <th>وضعیت</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                        @php
                            $tx = $order->transactions->last();
                            $orderAddons = $order->selected_addons ?: ($order->meta['selected_addons'] ?? []);
                            $orderMonths = $order->effectiveMonthsCount();
                            $orderMonthDisc = $order->effectiveMonthDiscountPct();
                            $orderCap = $order->capacitySummary();
                        @endphp
                        <tr>
                            <td><span class="pp-code">{{ $order->invoice_number }}</span></td>
                            <td>
                                <strong>{{ $order->panel?->title ?? '-' }}</strong>
                                @if(($orderCap['extra_users'] ?? 0) > 0)
                                    <div style="font-size:12.5px;color:#1d4ed8;font-weight:700;margin-top:2px;">
                                        ظرفیت کل: {{ $orderCap['label'] }} ({{ $orderCap['detail'] }})
                                    </div>
                                @endif
                                @if(is_array($orderAddons) && count($orderAddons) > 0)
                                    <div style="font-size:13px;color:#0f766e;margin-top:2px;">
                                        @foreach($orderAddons as $idx => $oa)
                                            <span>{{ $idx > 0 ? ' · ' : '' }}{{ $oa['title'] ?? '' }} × {{ $oa['qty'] ?? 1 }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td>
                                <span>{{ $order->order_type === 'renew' ? 'تمدید' : ($order->order_type === 'upgrade' ? 'تغییر پلن' : 'خرید') }}</span>
                                <span>· {{ $orderMonths }} ماهه</span>
                                @if($orderMonthDisc > 0)
                                    <span style="color:#059669;font-size:12.5px;font-weight:700;">({{ $orderMonthDisc }}٪ تخفیف)</span>
                                @endif
                                @if($order->ends_at)
                                    <div style="font-size:12.5px;color:#64748b;margin-top:2px;">اعتبار تا {{ $order->jalaliEndsAt() }}</div>
                                @endif
                            </td>
                            <td>
                                <strong>{{ number_format($order->total_amount) }}</strong> {{ $currencyLabel }}
                                @if($order->vat_amount > 0)
                                    <span style="font-size:13px;color:#64748b;">(مالیات {{ number_format($order->vat_amount) }})</span>
                                @endif
                            </td>
                            <td><span class="pp-code">{{ $order->gateway }}</span></td>
                            <td><span class="pp-code">{{ $tx?->ref_id ?? '—' }}</span></td>
                            <td style="color:#475569;direction:ltr;text-align:right;">{{ $order->jalaliCreatedAt(true) }}</td>
                            <td>
                                @if($order->status === 'paid')
                                    <span class="pp-st-ok">پرداخت‌شده</span>
                                @elseif($order->status === 'pending')
                                    <span class="pp-st-warn">در انتظار پرداخت</span>
                                @else
                                    <span class="pp-st-err">ناموفق</span>
                                @endif
                            </td>
                            <td>
                                <div class="pp-action-group">
                                    <a href="{{ route('panels.orders.invoice', $order) }}" class="pp-btn-xs">فاکتور</a>
                                    @if($order->status !== 'paid' && $order->panel && $order->panel->is_active && ! $order->panel->trashed())
                                        <form method="POST" action="{{ route('panels.orders.retry', $order) }}" style="margin:0;">
                                            @csrf
                                            <button type="submit" class="pp-btn-xs pp-btn-xs-retry">پرداخت مجدد</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" style="text-align:center;padding:24px;color:#64748b;">هنوز سفارشی ثبت نشده است.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- مودال احراز مشخصات فردی، پذیرش شرایط خرید و تایید کد یک‌بارمصرف (OTP) -->
    <div class="pp-modal-backdrop" id="ppVerifyModal" role="dialog" aria-modal="true" aria-labelledby="ppVerifyModalTitle">
        <div class="pp-modal">
            <div class="pp-modal-head">
                <h4 class="pp-modal-title" id="ppVerifyModalTitle">تایید شرایط خرید و احراز هویت</h4>
                <button type="button" class="pp-modal-close" id="ppCloseVerifyModal" aria-label="بستن">×</button>
            </div>
            <div class="pp-modal-body">
                <div class="pp-modal-msg" id="ppModalMsg"></div>

                <!-- گام ۱: تکمیل یا ویرایش مشخصات فردی خریدار -->
                <div id="ppStepProfile" style="display:none;flex-direction:column;gap:10px;">
                    <div style="font-size:13.5px;color:#475569;line-height:1.65;">
                        پیش از صدور فاکتور و انتقال به درگاه پرداخت، مشخصات فردی خریدار باید کامل و صحیح ثبت شده باشد.
                    </div>
                    <div class="pp-field-grid">
                        <div class="pp-field">
                            <label for="ppProfFirstName">نام *</label>
                            <input type="text" id="ppProfFirstName" class="pp-input" value="{{ $pValues['first_name'] ?? '' }}" placeholder="مثلاً: بهرام">
                        </div>
                        <div class="pp-field">
                            <label for="ppProfLastName">نام خانوادگی *</label>
                            <input type="text" id="ppProfLastName" class="pp-input" value="{{ $pValues['last_name'] ?? '' }}" placeholder="مثلاً: محمدی">
                        </div>
                        <div class="pp-field">
                            <label for="ppProfMobile">شماره موبایل {{ ! empty($cond['require_mobile']) ? '*' : '(اختیاری)' }}</label>
                            <input type="text" id="ppProfMobile" class="pp-input" dir="ltr" value="{{ $pValues['mobile'] ?? '' }}" placeholder="09123456789">
                        </div>
                        <div class="pp-field">
                            <label for="ppProfNationalCode">کد ملی {{ ! empty($cond['require_national_code']) ? '*' : '(اختیاری)' }}</label>
                            <input type="text" id="ppProfNationalCode" class="pp-input" dir="ltr" value="{{ $pValues['national_code'] ?? '' }}" placeholder="10 رقم">
                        </div>
                    </div>
                </div>

                <!-- گام ۲: پذیرش شرایط خرید + دریافت و تایید کد یک‌بارمصرف -->
                <div id="ppStepOtpTerms" style="display:none;flex-direction:column;gap:12px;">
                    <div id="ppModalPlanSummary" style="font-size:13.5px;font-weight:700;color:var(--pri-dark, #0f766e);background:var(--pri2, #f0fdfa);border:1px solid var(--pri-soft-border, #99f6e4);border-radius:9px;padding:8px 12px;display:none;"></div>

                    @if($termsRequired)
                        <div style="display:flex;flex-direction:column;gap:8px;">
                            <div style="font-size:13.5px;font-weight:800;color:#0f172a;">{{ $cond['purchase_terms_title'] ?? 'قوانین و شرایط خرید اشتراک پنل' }}</div>
                            <div class="pp-terms-box">{{ $cond['purchase_terms_text'] ?? '' }}</div>
                            <label class="pp-terms-lbl" style="background:#f8fafc;border:1px solid #cbd5e1;border-radius:9px;padding:9px 11px;">
                                <input type="checkbox" id="ppModalTermsCheck">
                                <span>شرایط و قوانین خرید اشتراک پنل را به‌طور کامل مطالعه کرده و می‌پذیرم.</span>
                            </label>
                        </div>
                    @endif

                    @if($otpRequired)
                        <div style="border-top:1px dashed #cbd5e1;padding-top:10px;display:flex;flex-direction:column;gap:9px;">
                            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                                <span style="font-size:13.5px;font-weight:800;color:#0f172a;">تایید کد یک‌بارمصرف (OTP)</span>
                                <span id="ppOtpCountdown" style="font-size:12.5px;color:#64748b;font-weight:700;"></span>
                            </div>
                            <div class="pp-demo-code" id="ppDemoCodeBox">
                                <span>کد آزمایشی صادرشده (محیط تست): <strong id="ppDemoCodeVal" style="letter-spacing:0.15em;font-family:monospace;"></strong></span>
                                <button type="button" class="pp-r-link" id="ppFillDemoCode">درج خودکار</button>
                            </div>
                            <div class="pp-otp-row">
                                <input type="text"
                                       id="ppOtpCodeInput"
                                       class="pp-otp-input"
                                       maxlength="8"
                                       inputmode="numeric"
                                       placeholder="------"
                                       autocomplete="one-time-code">
                                <button type="button" class="pp-btn pp-btn-outline" id="ppSendOtpBtn" style="height:44px;white-space:nowrap;">
                                    دریافت کد
                                </button>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
            <div class="pp-modal-foot">
                <button type="button" class="pp-r-link" id="ppCancelVerifyModal" style="height:40px;padding:0 16px;">انصراف</button>
                <button type="button" class="pp-btn pp-btn-primary" id="ppSaveProfileBtn" style="display:none;height:40px;">ذخیره مشخصات و ادامه</button>
                <button type="button" class="pp-btn pp-btn-primary" id="ppConfirmOtpBtn" style="display:none;height:40px;">تایید نهایی و انتقال به درگاه</button>
            </div>
        </div>
    </div>

    <!-- مودال نمایش متن کامل قوانین و شرایط خرید -->
    <div class="pp-modal-backdrop" id="ppTermsModal" role="dialog" aria-modal="true" aria-labelledby="ppTermsModalTitle">
        <div class="pp-modal">
            <div class="pp-modal-head">
                <h4 class="pp-modal-title" id="ppTermsModalTitle">{{ $cond['purchase_terms_title'] ?? 'قوانین و شرایط خرید اشتراک پنل' }}</h4>
                <button type="button" class="pp-modal-close" id="ppCloseTermsModal" aria-label="بستن">×</button>
            </div>
            <div class="pp-modal-body">
                <div class="pp-terms-box" style="max-height:55vh;">{{ $cond['purchase_terms_text'] ?? 'شرایط خرید پنل اشتراک در تنظیمات پلتفرم ثبت شده است.' }}</div>
            </div>
            <div class="pp-modal-foot">
                <button type="button" class="pp-btn pp-btn-primary" id="ppAcceptTermsModalBtn" style="height:40px;">مطالعه کردم</button>
            </div>
        </div>
    </div>

    <script>
    (function () {
        const csrfToken = '{{ csrf_token() }}';
        const routes = {
            completeProfile: '{{ route('panels.profile.complete') }}',
            sendOtp: '{{ route('panels.otp.send') }}',
            verifyOtp: '{{ route('panels.otp.verify') }}',
            promoPreview: '{{ route('panels.promo.preview') }}'
        };
        const condState = {
            requireCompleteProfile: {{ ! empty($cond['require_complete_profile']) ? 'true' : 'false' }},
            requireMobile: {{ ! empty($cond['require_mobile']) ? 'true' : 'false' }},
            requireNationalCode: {{ ! empty($cond['require_national_code']) ? 'true' : 'false' }},
            requirePurchaseOtp: {{ $otpRequired ? 'true' : 'false' }},
            requireTerms: {{ $termsRequired ? 'true' : 'false' }}
        };
        let profileComplete = {{ $isProfileComplete ? 'true' : 'false' }};

        const globalBtns = document.querySelectorAll('[data-global-months]');
        const cards = document.querySelectorAll('.pp-plan-card[data-m-base]');

        function fmt(n) {
            return (Number(n) || 0).toLocaleString('en-US');
        }

        function resolveMonthDiscount(card, months) {
            if (months <= 1) return 0;
            try {
                const map = JSON.parse(card.getAttribute('data-discounts') || '{}');
                const val = map[months] !== undefined ? map[months] : map[String(months)];
                if (val !== undefined) {
                    return Math.max(0, Math.min(90, parseInt(val, 10) || 0));
                }
            } catch (e) {}
            return 0;
        }

        function recalcCard(card, forcedMonths) {
            const maxMonths = Math.max(1, parseInt(card.getAttribute('data-max-months') || '12', 10) || 12);
            const monthsInput = card.querySelector('.js-pp-months-input');
            let months = forcedMonths !== undefined
                ? parseInt(forcedMonths, 10)
                : parseInt((monthsInput && monthsInput.value) || '1', 10);
            if (!months || months < 1) months = 1;
            if (months > maxMonths) months = maxMonths;

            if (monthsInput) monthsInput.value = String(months);
            const cycleInput = card.querySelector('.js-pp-billing-cycle');
            if (cycleInput) cycleInput.value = months >= 12 ? 'yearly' : 'monthly';

            card.querySelectorAll('.js-pp-month-chip').forEach(function (chip) {
                const cm = parseInt(chip.getAttribute('data-months') || '1', 10);
                chip.classList.toggle('is-active', cm === months);
            });

            const currency = card.getAttribute('data-currency') || 'تومان';
            const monthlyBase = parseInt(card.getAttribute('data-m-base') || '0', 10) || 0;
            const vatRate = parseFloat(card.getAttribute('data-vat-rate') || '0') || 0;
            const taxInclusive = card.getAttribute('data-tax-inclusive') === '1';
            const planTotal = monthlyBase * months;

            let addonsMonthlySum = 0;
            let extraUsersQty = 0;
            card.querySelectorAll('.js-pp-addon').forEach(function (row) {
                const unitPrice = parseInt(row.getAttribute('data-addon-pm') || '0', 10) || 0;
                const unitEl = row.querySelector('.js-pp-addon-unit-price');
                if (unitEl) unitEl.textContent = fmt(unitPrice);

                const type = row.getAttribute('data-addon-type');
                let qty = 0;
                if (type === 'quantity') {
                    const max = parseInt(row.getAttribute('data-addon-max') || '50', 10) || 50;
                    const qtyInput = row.querySelector('.js-pp-addon-qty');
                    qty = Math.min(max, Math.max(0, parseInt(qtyInput.value || '0', 10) || 0));
                    qtyInput.value = String(qty);
                } else {
                    const cb = row.querySelector('.js-pp-addon-check');
                    const hidden = row.querySelector('.js-pp-addon-hidden');
                    qty = cb && cb.checked ? 1 : 0;
                    if (hidden) hidden.value = String(qty);
                }

                row.classList.toggle('is-selected', qty > 0);
                addonsMonthlySum += qty * unitPrice;
                if (row.getAttribute('data-is-extra-users') === '1') {
                    extraUsersQty += qty;
                }
            });

            // به‌روزرسانی لحظه‌ای مجموع ظرفیت کاربران (سقف پایه + کاربر اضافی انتخاب‌شده)
            const baseUsersAttr = parseInt(card.getAttribute('data-base-users') || '1', 10);
            const rawBaseUsers = parseInt(card.getAttribute('data-base-users-raw') || '0', 10) || 0;
            const capValEl = card.querySelector('.js-pp-capacity-val');
            const capDetailEl = card.querySelector('.js-pp-capacity-detail');
            if (capValEl) {
                if (baseUsersAttr < 0) {
                    capValEl.textContent = 'نامحدود';
                    if (capDetailEl) capDetailEl.style.display = 'none';
                } else {
                    const effBase = Math.max(1, baseUsersAttr);
                    const totalUsers = effBase + extraUsersQty;
                    if (extraUsersQty > 0) {
                        capValEl.textContent = totalUsers + ' کاربر';
                        capValEl.style.color = '#047857';
                        if (capDetailEl) {
                            capDetailEl.textContent = effBase + ' پایه + ' + extraUsersQty + ' اضافی';
                            capDetailEl.style.display = 'block';
                        }
                    } else {
                        capValEl.textContent = rawBaseUsers === 0 ? 'تک‌کاربره' : rawBaseUsers + ' کاربر';
                        capValEl.style.color = '#0f172a';
                        if (capDetailEl) capDetailEl.style.display = 'none';
                    }
                }
            }

            const addonsTotal = addonsMonthlySum * months;
            const grossTotal = planTotal + addonsTotal;
            const discPct = resolveMonthDiscount(card, months);
            const discAmount = discPct > 0 ? Math.round((grossTotal * discPct) / 100) : 0;
            const promoDisc = Math.max(0, parseInt(card.getAttribute('data-promo-disc') || '0', 10) || 0);
            const netAfterDisc = Math.max(0, grossTotal - discAmount - promoDisc);
            const vat = taxInclusive ? 0 : Math.round((netAfterDisc * vatRate) / 100);
            const grandTotal = netAfterDisc + vat;

            const priceEl = card.querySelector('.js-pp-price');
            const periodEl = card.querySelector('.js-pp-period');
            const payableEl = card.querySelector('.js-pp-payable');
            const addonsWrap = card.querySelector('.js-pp-addons-summary');
            const addonsTotalEl = card.querySelector('.js-pp-addons-total');
            const monthsTxtEl = card.querySelector('.js-pp-months-txt');
            const discRow = card.querySelector('.js-pp-month-disc-row');
            const discPctEl = card.querySelector('.js-pp-month-disc-pct');
            const discAmtEl = card.querySelector('.js-pp-month-disc-amt');
            const promoRow = card.querySelector('.js-pp-promo-disc-row');
            const promoAmtEl = card.querySelector('.js-pp-promo-disc-amt');
            const discBadge = card.querySelector('.js-pp-discount-badge');
            const submitBtn = card.querySelector('.js-pp-submit-btn');

            if (priceEl) priceEl.textContent = fmt(netAfterDisc);
            if (periodEl) periodEl.textContent = '/ ' + months + ' ماه';
            if (monthsTxtEl) monthsTxtEl.textContent = String(months);
            if (addonsWrap && addonsTotalEl) {
                addonsWrap.style.display = addonsTotal > 0 ? 'flex' : 'none';
                addonsTotalEl.textContent = '+' + fmt(addonsTotal) + ' ' + currency;
            }
            if (discRow && discPctEl && discAmtEl) {
                if (discAmount > 0 && discPct > 0) {
                    discRow.style.display = 'flex';
                    discPctEl.textContent = discPct + '٪';
                    discAmtEl.textContent = '−' + fmt(discAmount) + ' ' + currency;
                } else {
                    discRow.style.display = 'none';
                }
            }
            if (promoRow && promoAmtEl) {
                if (promoDisc > 0) {
                    promoRow.style.display = 'flex';
                    promoAmtEl.textContent = '−' + fmt(promoDisc) + ' ' + currency;
                } else {
                    promoRow.style.display = 'none';
                }
            }
            if (discBadge) {
                if (discPct > 0) {
                    discBadge.textContent = discPct + '٪ تخفیف ' + months + ' ماهه';
                    discBadge.style.display = 'inline-block';
                } else {
                    const maxSched = resolveMonthDiscount(card, Math.min(12, maxMonths));
                    if (maxSched > 0) {
                        discBadge.textContent = 'تا ' + maxSched + '٪ تخفیف چندماهه';
                        discBadge.style.display = 'inline-block';
                    } else {
                        discBadge.style.display = 'none';
                    }
                }
            }
            if (payableEl) payableEl.textContent = fmt(grandTotal) + ' ' + currency;
            if (submitBtn) {
                const ctaBase = card.getAttribute('data-cta-base') || 'خرید و پرداخت آنلاین';
                submitBtn.textContent = ctaBase + ' (' + months + ' ماهه)';
            }
        }

        function collectCardAddons(card) {
            const addons = {};
            card.querySelectorAll('input[name^="addons["]').forEach(function (inp) {
                const m = inp.name.match(/^addons\[(.+)\]$/);
                if (!m) return;
                addons[m[1]] = parseInt(inp.value || '0', 10) || 0;
            });
            return addons;
        }

        function applyPromoForCard(card) {
            const input = card.querySelector('.js-pp-promo-input');
            const msgEl = card.querySelector('.js-pp-promo-msg');
            const btn = card.querySelector('.js-pp-promo-btn');
            const panelId = parseInt(card.getAttribute('data-panel-id') || '0', 10);
            const monthsInput = card.querySelector('.js-pp-months-input');
            const months = parseInt((monthsInput && monthsInput.value) || '1', 10) || 1;
            const code = input ? input.value.trim() : '';

            if (!panelId) return;
            if (btn) btn.disabled = true;

            fetch(routes.promoPreview, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    panel_id: panelId,
                    months_count: months,
                    promo_code: code,
                    addons: collectCardAddons(card)
                })
            })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                const promoAmt = parseInt(res.promo_discount_amount || '0', 10) || 0;
                card.setAttribute('data-promo-disc', String(promoAmt));
                if (msgEl) {
                    msgEl.textContent = res.message || '';
                    msgEl.className = 'pp-promo-msg ' + (promoAmt > 0 ? 'is-ok' : (code === '' ? '' : 'is-err'));
                }
                recalcCard(card);
            })
            .catch(function () {
                if (msgEl) {
                    msgEl.textContent = 'خطا در بررسی کد تخفیف.';
                    msgEl.className = 'pp-promo-msg is-err';
                }
            })
            .finally(function () {
                if (btn) btn.disabled = false;
            });
        }

        globalBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                const m = parseInt(btn.getAttribute('data-global-months') || '1', 10) || 1;
                globalBtns.forEach(function (b) { b.classList.toggle('is-active', b === btn); });
                cards.forEach(function (card) { recalcCard(card, m); });
            });
        });

        cards.forEach(function (card) {
            const monthsInput = card.querySelector('.js-pp-months-input');
            const mMinus = card.querySelector('.js-pp-months-minus');
            const mPlus = card.querySelector('.js-pp-months-plus');
            const maxMonths = Math.max(1, parseInt(card.getAttribute('data-max-months') || '12', 10) || 12);

            if (mMinus && monthsInput) {
                mMinus.addEventListener('click', function () {
                    const cur = parseInt(monthsInput.value || '1', 10) || 1;
                    recalcCard(card, Math.max(1, cur - 1));
                });
            }
            if (mPlus && monthsInput) {
                mPlus.addEventListener('click', function () {
                    const cur = parseInt(monthsInput.value || '1', 10) || 1;
                    recalcCard(card, Math.min(maxMonths, cur + 1));
                });
            }
            if (monthsInput) {
                monthsInput.addEventListener('input', function () { recalcCard(card); });
                monthsInput.addEventListener('change', function () { recalcCard(card); });
            }

            card.querySelectorAll('.js-pp-month-chip').forEach(function (chip) {
                chip.addEventListener('click', function () {
                    const cm = parseInt(chip.getAttribute('data-months') || '1', 10) || 1;
                    recalcCard(card, cm);
                });
            });

            card.querySelectorAll('.js-pp-addon').forEach(function (row) {
                const cb = row.querySelector('.js-pp-addon-check');
                if (cb) {
                    cb.addEventListener('change', function () { recalcCard(card); });
                    row.addEventListener('click', function (ev) {
                        if (ev.target === cb) return;
                        cb.checked = !cb.checked;
                        recalcCard(card);
                    });
                    row.style.cursor = 'pointer';
                }

                const minus = row.querySelector('.js-pp-step-minus');
                const plus = row.querySelector('.js-pp-step-plus');
                const qtyInput = row.querySelector('.js-pp-addon-qty');
                const max = parseInt(row.getAttribute('data-addon-max') || '50', 10) || 50;

                if (minus && qtyInput) {
                    minus.addEventListener('click', function () {
                        qtyInput.value = String(Math.max(0, (parseInt(qtyInput.value || '0', 10) || 0) - 1));
                        recalcCard(card);
                    });
                }
                if (plus && qtyInput) {
                    plus.addEventListener('click', function () {
                        qtyInput.value = String(Math.min(max, (parseInt(qtyInput.value || '0', 10) || 0) + 1));
                        recalcCard(card);
                    });
                }
                if (qtyInput) {
                    qtyInput.addEventListener('input', function () { recalcCard(card); });
                    qtyInput.addEventListener('change', function () { recalcCard(card); });
                }
            });

            const promoBtn = card.querySelector('.js-pp-promo-btn');
            const promoInp = card.querySelector('.js-pp-promo-input');
            if (promoBtn) {
                promoBtn.addEventListener('click', function () { applyPromoForCard(card); });
            }
            if (promoInp) {
                promoInp.addEventListener('keydown', function (ev) {
                    if (ev.key === 'Enter') {
                        ev.preventDefault();
                        applyPromoForCard(card);
                    }
                });
            }

            recalcCard(card, 1);
        });

        // کنترل مودال مشخصات فردی + قوانین خرید + کد یک‌بارمصرف (OTP)
        const verifyModal = document.getElementById('ppVerifyModal');
        const termsModal = document.getElementById('ppTermsModal');
        const modalMsg = document.getElementById('ppModalMsg');
        const modalTitle = document.getElementById('ppVerifyModalTitle');
        const stepProfile = document.getElementById('ppStepProfile');
        const stepOtpTerms = document.getElementById('ppStepOtpTerms');
        const saveProfileBtn = document.getElementById('ppSaveProfileBtn');
        const confirmOtpBtn = document.getElementById('ppConfirmOtpBtn');
        const planSummaryEl = document.getElementById('ppModalPlanSummary');
        const sendOtpBtn = document.getElementById('ppSendOtpBtn');
        const otpInput = document.getElementById('ppOtpCodeInput');
        const demoBox = document.getElementById('ppDemoCodeBox');
        const demoVal = document.getElementById('ppDemoCodeVal');
        const fillDemoBtn = document.getElementById('ppFillDemoCode');
        const countdownEl = document.getElementById('ppOtpCountdown');
        const modalTermsCheck = document.getElementById('ppModalTermsCheck');

        let pendingForm = null;
        let profileOnlyMode = false;
        let otpCooldownTimer = null;

        function setModalMsg(text, type) {
            if (!modalMsg) return;
            if (!text) {
                modalMsg.className = 'pp-modal-msg';
                modalMsg.textContent = '';
                return;
            }
            modalMsg.textContent = text;
            modalMsg.className = 'pp-modal-msg ' + (type === 'ok' ? 'is-ok' : 'is-err');
        }

        function closeVerifyModal() {
            if (verifyModal) verifyModal.classList.remove('is-open');
            setModalMsg('');
        }

        function showStep(mode) {
            if (stepProfile) stepProfile.style.display = mode === 'profile' ? 'flex' : 'none';
            if (stepOtpTerms) stepOtpTerms.style.display = mode === 'otp' ? 'flex' : 'none';
            if (saveProfileBtn) saveProfileBtn.style.display = mode === 'profile' ? 'inline-flex' : 'none';
            if (confirmOtpBtn) confirmOtpBtn.style.display = mode === 'otp' ? 'inline-flex' : 'none';
            if (modalTitle) {
                modalTitle.textContent = mode === 'profile'
                    ? 'تکمیل مشخصات فردی خریدار'
                    : (condState.requirePurchaseOtp ? 'تایید شرایط و کد یک‌بارمصرف خرید' : 'مطالعه و پذیرش شرایط خرید');
            }
        }

        function requestOtpSend() {
            if (!condState.requirePurchaseOtp || !sendOtpBtn) return;
            sendOtpBtn.disabled = true;
            setModalMsg('');

            fetch(routes.sendOtp, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({})
            })
            .then(function (r) { return r.json().then(function (d) { return { status: r.status, data: d }; }); })
            .then(function (res) {
                const d = res.data || {};
                if (d.code === 'incomplete_profile') {
                    profileComplete = false;
                    showStep('profile');
                    setModalMsg(d.message || 'ابتدا مشخصات فردی را کامل کنید.', 'err');
                    return;
                }
                if (!d.ok) {
                    setModalMsg(d.message || 'خطا در ارسال کد یک‌بارمصرف.', 'err');
                    sendOtpBtn.disabled = false;
                    return;
                }

                setModalMsg(d.message || 'کد یک‌بارمصرف ارسال شد.', 'ok');
                if (d.demo_code && demoBox && demoVal) {
                    demoVal.textContent = d.demo_code;
                    demoBox.classList.add('is-visible');
                }
                if (otpInput) otpInput.focus();

                let rem = 20;
                if (otpCooldownTimer) clearInterval(otpCooldownTimer);
                if (countdownEl) countdownEl.textContent = 'ارسال مجدد تا ' + rem + ' ثانیه';
                otpCooldownTimer = setInterval(function () {
                    rem -= 1;
                    if (rem <= 0) {
                        clearInterval(otpCooldownTimer);
                        otpCooldownTimer = null;
                        if (countdownEl) countdownEl.textContent = '';
                        sendOtpBtn.disabled = false;
                    } else if (countdownEl) {
                        countdownEl.textContent = 'ارسال مجدد تا ' + rem + ' ثانیه';
                    }
                }, 1000);
            })
            .catch(function () {
                sendOtpBtn.disabled = false;
                setModalMsg('خطا در ارتباط با سرور هنگام ارسال کد.', 'err');
            });
        }

        function openVerifyFlow(form, forceProfileEdit) {
            pendingForm = form;
            profileOnlyMode = !!forceProfileEdit && !form;
            setModalMsg('');

            if (planSummaryEl) {
                if (form) {
                    const pTitle = form.getAttribute('data-plan-title') || 'پنل اشتراک';
                    const mEl = form.querySelector('[name="months_count"]');
                    const mCnt = mEl ? mEl.value : '1';
                    planSummaryEl.textContent = 'سفارش انتخابی: ' + pTitle + ' (' + mCnt + ' ماهه)';
                    planSummaryEl.style.display = 'block';
                } else {
                    planSummaryEl.style.display = 'none';
                }
            }

            if (modalTermsCheck && form) {
                const formCb = form.querySelector('.js-pp-terms-check');
                modalTermsCheck.checked = !!(formCb && formCb.checked);
            }

            if (verifyModal) verifyModal.classList.add('is-open');

            if (forceProfileEdit || !profileComplete) {
                showStep('profile');
                return;
            }

            showStep('otp');
            if (condState.requirePurchaseOtp && (!otpInput || otpInput.value.trim() === '')) {
                requestOtpSend();
            }
        }

        function submitPendingFormNow() {
            if (!pendingForm) return;
            const formToRun = pendingForm;
            pendingForm = null;
            closeVerifyModal();
            HTMLFormElement.prototype.submit.call(formToRun);
        }

        document.querySelectorAll('.js-pp-checkout-form').forEach(function (form) {
            form.addEventListener('submit', function (ev) {
                const termsCb = form.querySelector('.js-pp-terms-check');
                const termsHidden = form.querySelector('.js-pp-terms-hidden');
                const otpHidden = form.querySelector('.js-pp-otp-token');

                const hasTerms = !condState.requireTerms
                    || (termsCb ? termsCb.checked : (termsHidden && termsHidden.value === '1'));
                const hasOtp = !condState.requirePurchaseOtp || (otpHidden && otpHidden.value.trim() !== '');

                if (profileComplete && hasTerms && hasOtp) {
                    return true;
                }

                ev.preventDefault();
                openVerifyFlow(form, false);
                return false;
            });
        });

        const openProfBtn = document.getElementById('ppOpenProfileBtn');
        if (openProfBtn) {
            openProfBtn.addEventListener('click', function () {
                openVerifyFlow(null, true);
            });
        }

        document.querySelectorAll('.js-pp-open-terms').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (termsModal) termsModal.classList.add('is-open');
            });
        });
        const closeTermsBtn = document.getElementById('ppCloseTermsModal');
        const acceptTermsModalBtn = document.getElementById('ppAcceptTermsModalBtn');
        if (closeTermsBtn) closeTermsBtn.addEventListener('click', function () { if (termsModal) termsModal.classList.remove('is-open'); });
        if (acceptTermsModalBtn) acceptTermsModalBtn.addEventListener('click', function () { if (termsModal) termsModal.classList.remove('is-open'); });
        if (termsModal) {
            termsModal.addEventListener('click', function (ev) {
                if (ev.target === termsModal) termsModal.classList.remove('is-open');
            });
        }

        const closeVerifyBtn = document.getElementById('ppCloseVerifyModal');
        const cancelVerifyBtn = document.getElementById('ppCancelVerifyModal');
        if (closeVerifyBtn) closeVerifyBtn.addEventListener('click', closeVerifyModal);
        if (cancelVerifyBtn) cancelVerifyBtn.addEventListener('click', closeVerifyModal);
        if (verifyModal) {
            verifyModal.addEventListener('click', function (ev) {
                if (ev.target === verifyModal) closeVerifyModal();
            });
        }

        if (fillDemoBtn && demoVal && otpInput) {
            fillDemoBtn.addEventListener('click', function () {
                otpInput.value = (demoVal.textContent || '').trim();
                otpInput.focus();
            });
        }

        if (sendOtpBtn) {
            sendOtpBtn.addEventListener('click', requestOtpSend);
        }

        if (saveProfileBtn) {
            saveProfileBtn.addEventListener('click', function () {
                const fn = (document.getElementById('ppProfFirstName') || {}).value || '';
                const ln = (document.getElementById('ppProfLastName') || {}).value || '';
                const mob = (document.getElementById('ppProfMobile') || {}).value || '';
                const nc = (document.getElementById('ppProfNationalCode') || {}).value || '';

                if (fn.trim().length < 2 || ln.trim().length < 2) {
                    setModalMsg('لطفاً نام و نام خانوادگی معتبر وارد کنید.', 'err');
                    return;
                }

                saveProfileBtn.disabled = true;
                setModalMsg('');

                fetch(routes.completeProfile, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        first_name: fn.trim(),
                        last_name: ln.trim(),
                        mobile: mob.trim(),
                        national_code: nc.trim()
                    })
                })
                .then(function (r) { return r.json().then(function (d) { return { status: r.status, data: d }; }); })
                .then(function (res) {
                    const d = res.data || {};
                    if (!d.ok) {
                        setModalMsg(d.message || 'خطا در ذخیره مشخصات فردی.', 'err');
                        return;
                    }

                    profileComplete = true;
                    const bar = document.getElementById('ppReadinessBar');
                    const dot = document.getElementById('ppReadinessProfileDot');
                    const txt = document.getElementById('ppReadinessProfileTxt');
                    const btn = document.getElementById('ppOpenProfileBtn');
                    if (bar) bar.classList.remove('is-warn');
                    if (dot) { dot.classList.remove('warn'); dot.classList.add('ok'); }
                    if (txt) txt.textContent = 'مشخصات فردی تکمیل است (' + fn.trim() + ' ' + ln.trim() + ')';
                    if (btn) { btn.classList.remove('is-primary'); btn.textContent = 'ویرایش مشخصات فردی'; }

                    if (profileOnlyMode || !pendingForm) {
                        setModalMsg(d.message || 'مشخصات با موفقیت ذخیره شد.', 'ok');
                        setTimeout(closeVerifyModal, 850);
                        return;
                    }

                    if (!condState.requireTerms && !condState.requirePurchaseOtp) {
                        submitPendingFormNow();
                        return;
                    }

                    showStep('otp');
                    if (condState.requirePurchaseOtp) {
                        requestOtpSend();
                    }
                })
                .catch(function () {
                    setModalMsg('خطا در ارتباط با سرور هنگام ثبت مشخصات.', 'err');
                })
                .finally(function () {
                    saveProfileBtn.disabled = false;
                });
            });
        }

        if (confirmOtpBtn) {
            confirmOtpBtn.addEventListener('click', function () {
                if (!pendingForm) {
                    closeVerifyModal();
                    return;
                }

                if (condState.requireTerms && modalTermsCheck && !modalTermsCheck.checked) {
                    setModalMsg('ابتدا باید قوانین و شرایط خرید پنل را مطالعه و تایید کنید.', 'err');
                    return;
                }

                const formTermsCb = pendingForm.querySelector('.js-pp-terms-check');
                const formTermsHidden = pendingForm.querySelector('.js-pp-terms-hidden');
                if (formTermsCb) formTermsCb.checked = true;
                if (formTermsHidden) formTermsHidden.value = '1';

                if (!condState.requirePurchaseOtp) {
                    submitPendingFormNow();
                    return;
                }

                const codeVal = otpInput ? otpInput.value.trim() : '';
                if (!codeVal) {
                    setModalMsg('لطفاً کد یک‌بارمصرف ارسال‌شده را وارد کنید.', 'err');
                    return;
                }

                confirmOtpBtn.disabled = true;
                setModalMsg('');

                fetch(routes.verifyOtp, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({ code: codeVal })
                })
                .then(function (r) { return r.json().then(function (d) { return { status: r.status, data: d }; }); })
                .then(function (res) {
                    const d = res.data || {};
                    if (!d.ok || !d.token) {
                        setModalMsg(d.message || 'کد واردشده نامعتبر است.', 'err');
                        return;
                    }

                    const otpHidden = pendingForm.querySelector('.js-pp-otp-token');
                    if (otpHidden) otpHidden.value = d.token;
                    submitPendingFormNow();
                })
                .catch(function () {
                    setModalMsg('خطا در تایید کد یک‌بارمصرف.', 'err');
                })
                .finally(function () {
                    confirmOtpBtn.disabled = false;
                });
            });
        }
    })();
    </script>
</div>
@endsection
