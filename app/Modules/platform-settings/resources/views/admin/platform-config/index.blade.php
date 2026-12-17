@extends('sazeh::layouts.dashboard')

@section('title', 'مدیریت پیکربندی پلتفرم')

@section('content')
<div class="pc-wrap" id="platform-config-app" dir="rtl">
    <style>
        .pc-wrap {
            --pc-primary: var(--pri, #2563eb);
            --pc-primary-hover: var(--pri-hover, #1d4ed8);
            --pc-primary-soft: var(--pri2, #eff6ff);
            --pc-surface: #ffffff;
            --pc-bg-subtle: #f8fafc;
            --pc-border: #e2e8f0;
            --pc-border-soft: #f1f5f9;
            --pc-text: #0f172a;
            --pc-text-muted: #64748b;
            --pc-success-bg: #ecfdf5;
            --pc-success-border: #a7f3d0;
            --pc-success-text: #065f46;
            --pc-danger-bg: #fef2f2;
            --pc-danger-border: #fecaca;
            --pc-danger-text: #991b1b;
            max-width: 1280px;
            margin: 0 auto;
            padding: 1rem 0.75rem 2.5rem;
            color: var(--pc-text);
            font-family: var(--font-ui, inherit);
            font-size: var(--fs-body, 14px);
        }
        .pc-wrap *, .pc-wrap *::before, .pc-wrap *::after {
            box-sizing: border-box;
        }

        /* هدر بالای صفحه */
        .pc-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            margin-bottom: 1rem;
        }
        .pc-title {
            margin: 0;
            font-size: var(--fs-h1, 19px);
            font-weight: 800;
            line-height: 1.45;
            color: var(--pc-text);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .pc-title-icon {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background: var(--pc-primary-soft);
            color: var(--pc-primary);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .pc-subtitle {
            margin: 0.2rem 0 0;
            font-size: var(--fs-sm, 12.5px);
            color: var(--pc-text-muted);
        }

        /* دکمه‌ها */
        .pc-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            padding: 0.5rem 0.95rem;
            font-size: var(--fs-btn, 13.5px);
            font-weight: 600;
            font-family: inherit;
            border-radius: 0.55rem;
            border: 1px solid transparent;
            cursor: pointer;
            text-decoration: none;
            white-space: nowrap;
            transition: background-color 150ms ease, border-color 150ms ease, color 150ms ease;
        }
        .pc-btn-primary {
            background: var(--pc-primary);
            color: var(--pri-on, #ffffff);
        }
        .pc-btn-primary:hover { background: var(--pc-primary-hover); }
        .pc-btn-outline {
            background: var(--pc-surface);
            color: #334155;
            border-color: var(--pc-border);
        }
        .pc-btn-outline:hover {
            background: var(--pc-bg-subtle);
            border-color: #cbd5e1;
            color: var(--pc-text);
        }
        .pc-btn-warn {
            background: #fffbeb;
            color: #b45309;
            border-color: #fde68a;
        }
        .pc-btn-warn:hover { background: #fef3c7; }

        /* پیام‌ها */
        .pc-alert {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 0.7rem 1rem;
            border-radius: 0.65rem;
            border: 1px solid;
            margin-bottom: 1rem;
            font-size: var(--fs-submenu, 13px);
        }
        .pc-alert-success {
            background: var(--pc-success-bg);
            border-color: var(--pc-success-border);
            color: var(--pc-success-text);
        }
        .pc-alert-danger {
            background: var(--pc-danger-bg);
            border-color: var(--pc-danger-border);
            color: var(--pc-danger-text);
        }
        .pc-alert-close {
            background: transparent;
            border: none;
            color: inherit;
            font-size: 1.1rem;
            line-height: 1;
            cursor: pointer;
            opacity: 0.7;
        }
        .pc-alert-close:hover { opacity: 1; }

        /* نوار تب‌ها */
        .pc-tabs-box {
            background: var(--pc-surface);
            border: 1px solid var(--pc-border);
            border-radius: 0.85rem;
            padding: 0.45rem;
            margin-bottom: 1rem;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        }
        .pc-tabs-list {
            display: flex;
            flex-wrap: wrap;
            gap: 0.35rem;
            list-style: none;
            margin: 0;
            padding: 0;
        }
        .pc-tab-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.45rem 0.8rem;
            border-radius: 0.55rem;
            border: 1px solid transparent;
            background: transparent;
            color: #475569;
            font-family: inherit;
            font-size: var(--fs-submenu, 13px);
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
            transition: background-color 150ms ease, color 150ms ease, border-color 150ms ease;
        }
        .pc-tab-btn:hover {
            background: #f1f5f9;
            color: var(--pc-text);
        }
        .pc-tab-btn.is-active {
            background: var(--pc-primary);
            color: var(--pri-on, #ffffff);
            box-shadow: 0 2px 8px var(--pri-shadow, rgba(37, 99, 235, 0.24));
        }
        .pc-tab-btn.is-utility {
            background: #f8fafc;
            border-color: #e2e8f0;
        }
        .pc-tab-btn.is-utility.is-active {
            background: #0f172a;
            border-color: #0f172a;
            color: #ffffff;
        }
        .pc-dirty-dot {
            display: none;
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #f59e0b;
        }
        .pc-tab-btn.is-dirty .pc-dirty-dot { display: inline-block; }
        .pc-tab-btn.is-active .pc-dirty-dot { background: #fde68a; }

        /* پنل تب */
        .pc-panel { display: none; }
        .pc-panel.is-active {
            display: block;
            animation: pcPanelFade 160ms cubic-bezier(0.16, 1, 0.3, 1);
        }
        @keyframes pcPanelFade {
            from { opacity: 0; transform: translateY(3px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* کارت اصلی */
        .pc-card {
            background: var(--pc-surface);
            border: 1px solid var(--pc-border);
            border-radius: 0.9rem;
            box-shadow: 0 1px 4px rgba(15, 23, 42, 0.04);
            overflow: hidden;
        }
        .pc-card-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 0.9rem 1.25rem;
            border-bottom: 1px solid var(--pc-border-soft);
            background: var(--pc-surface);
        }
        .pc-card-title {
            margin: 0;
            font-size: var(--fs-h2, 16px);
            font-weight: 800;
            color: var(--pc-text);
        }
        .pc-card-desc {
            margin: 0.2rem 0 0;
            font-size: var(--fs-sm, 12.5px);
            color: var(--pc-text-muted);
        }
        .pc-card-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.45rem;
        }
        .pc-card-body {
            padding: 1rem 1.25rem;
        }
        .pc-card-footer {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.65rem;
            padding: 0.75rem 1.25rem;
            background: var(--pc-bg-subtle);
            border-top: 1px solid var(--pc-border-soft);
        }

        /* چیدمان ۲ تا ۳ ستونه فشرده برای تنظیمات گروه‌ها */
        .pc-fields-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.85rem 1.1rem;
        }
        @media (min-width: 1120px) {
            .pc-fields-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }
        @media (max-width: 720px) {
            .pc-fields-grid {
                grid-template-columns: 1fr;
            }
        }
        .pc-field-item {
            padding: 0.7rem 0.85rem;
            border: 1px solid var(--pc-border-soft);
            border-radius: 0.65rem;
            background: #fcfdff;
            display: flex;
            flex-direction: column;
            gap: 0.4rem;
        }
        .pc-field-item.is-wide {
            grid-column: 1 / -1;
        }
        .pc-field-top {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 0.5rem;
        }
        .pc-field-label {
            font-size: var(--fs-label, 13px);
            font-weight: 700;
            color: #1e293b;
        }
        .pc-field-key {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 12px;
            color: var(--pc-text-muted);
            direction: ltr;
            white-space: nowrap;
        }
        .pc-field-help {
            font-size: var(--fs-sm, 12.5px);
            color: var(--pc-text-muted);
            line-height: 1.65;
        }

        /* چیدمان ۳ ستونه فشرده برای سیاست‌های ثبت‌نام */
        .pc-policy-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 0.75rem;
            padding: 1rem 1.25rem;
        }
        @media (max-width: 1024px) {
            .pc-policy-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        @media (max-width: 640px) {
            .pc-policy-grid {
                grid-template-columns: 1fr;
            }
        }
        .pc-policy-item {
            border: 1px solid var(--pc-border);
            border-radius: 0.65rem;
            padding: 0.7rem 0.85rem;
            background: #ffffff;
            display: flex;
            flex-direction: column;
            gap: 0.55rem;
            transition: border-color 150ms ease, background-color 150ms ease;
        }
        .pc-policy-item:hover {
            border-color: #cbd5e1;
            background: #fafcff;
        }
        .pc-policy-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
        }
        .pc-policy-title {
            font-size: var(--fs-h3, 14.5px);
            font-weight: 700;
            color: var(--pc-text);
        }
        .pc-policy-controls {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .pc-policy-order-wrap {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            font-size: var(--fs-sm, 12.5px);
            color: var(--pc-text-muted);
            white-space: nowrap;
        }

        /* کنترل‌های فرم */
        .pc-input, .pc-select, .pc-textarea {
            width: 100%;
            padding: 0.5rem 0.75rem;
            font-family: var(--font-ui, inherit);
            font-size: var(--fs-input, 14px);
            line-height: 1.6;
            color: var(--pc-text);
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 0.5rem;
            outline: none;
            transition: border-color 150ms ease, box-shadow 150ms ease;
        }
        .pc-input:focus, .pc-select:focus, .pc-textarea:focus {
            border-color: var(--pc-primary);
            box-shadow: 0 0 0 2px var(--pri-ring, rgba(37, 99, 235, 0.14));
        }
        .pc-input-ltr {
            direction: ltr;
            text-align: left;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: var(--fs-input, 14px);
        }
        .pc-password-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }
        .pc-password-wrap .pc-input { padding-left: 2.3rem; }
        .pc-password-toggle {
            position: absolute;
            left: 0.4rem;
            background: transparent;
            border: none;
            color: #64748b;
            cursor: pointer;
            padding: 0.25rem;
            display: inline-flex;
            align-items: center;
            border-radius: 0.35rem;
        }
        .pc-password-toggle:hover {
            color: var(--pc-text);
            background: #f1f5f9;
        }
        .pc-image-field {
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
        }
        .pc-image-thumb {
            width: 56px;
            height: 56px;
            border-radius: 0.5rem;
            border: 1px solid var(--pc-border);
            background: #ffffff;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            color: #94a3b8;
        }
        .pc-image-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .pc-image-meta {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
            gap: 0.45rem;
        }
        .pc-image-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.45rem;
        }
        .pc-file-label {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.35rem 0.65rem;
            border-radius: 0.45rem;
            border: 1px solid var(--pc-border);
            background: #ffffff;
            color: var(--pc-text);
            font-size: var(--fs-sm, 12.5px);
            font-weight: 600;
            cursor: pointer;
        }
        .pc-file-label:hover { background: #f8fafc; }
        .pc-file-label input[type="file"] { display: none; }
        .pc-clear-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            padding: 0.35rem 0.65rem;
            border-radius: 0.45rem;
            border: 1px solid #fecdd3;
            background: #fff1f2;
            color: #be123c;
            font-size: var(--fs-sm, 12.5px);
            font-weight: 600;
            cursor: pointer;
        }
        .pc-clear-btn:hover { background: #ffe4e6; }

        /* سوئیچ */
        .pc-switch-label {
            display: inline-flex;
            align-items: center;
            gap: 0.6rem;
            cursor: pointer;
            padding: 0.2rem 0;
            user-select: none;
        }
        .pc-switch-input {
            position: absolute;
            opacity: 0;
            width: 0;
            height: 0;
        }
        .pc-switch-track {
            position: relative;
            width: 40px;
            height: 22px;
            border-radius: 999px;
            background: #cbd5e1;
            transition: background-color 160ms ease;
            flex-shrink: 0;
        }
        .pc-switch-thumb {
            position: absolute;
            top: 3px;
            right: 3px;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            background: #ffffff;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.2);
            transition: transform 160ms ease;
        }
        .pc-switch-input:checked + .pc-switch-track { background: var(--pc-primary); }
        .pc-switch-input:checked + .pc-switch-track .pc-switch-thumb { transform: translateX(-18px); }
        .pc-switch-text {
            font-size: var(--fs-label, 13px);
            font-weight: 600;
            color: #475569;
        }

        /* جدول تاریخچه */
        .pc-table-wrap { width: 100%; overflow-x: auto; }
        .pc-table {
            width: 100%;
            border-collapse: collapse;
            text-align: right;
            font-size: var(--fs-body, 14px);
        }
        .pc-table th {
            background: var(--pc-bg-subtle);
            color: #475569;
            font-weight: 700;
            font-size: var(--fs-sm, 12.5px);
            padding: 0.65rem 1rem;
            border-bottom: 1px solid var(--pc-border);
            white-space: nowrap;
        }
        .pc-table td {
            padding: 0.65rem 1rem;
            border-bottom: 1px solid var(--pc-border-soft);
            vertical-align: middle;
        }
        .pc-table tbody tr:hover { background: #f8fafc; }
        .pc-empty {
            text-align: center;
            padding: 2.5rem 1rem;
            color: var(--pc-text-muted);
            font-size: var(--fs-body, 14px);
        }
        .pc-tabular { font-variant-numeric: tabular-nums; }
        .pc-diff-old { color: #94a3b8; text-decoration: line-through; }
        .pc-diff-new { color: #059669; font-weight: 600; }
        .pc-reason-input { max-width: 340px; }
        .pc-search-input { width: 230px; max-width: 100%; }
        .pc-auth-preview {
            margin-top: 1rem;
            padding: 0.9rem 1rem;
            border: 1px solid #cbd5e1;
            border-radius: 0.75rem;
            background: #f8fafc;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
        }
        .pc-auth-badges {
            display: flex;
            flex-wrap: wrap;
            gap: 0.45rem;
        }
        .pc-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.25rem 0.65rem;
            border-radius: 0.45rem;
            font-size: 0.76rem;
            font-weight: 600;
            border: 1px solid transparent;
        }
        .pc-badge-ok { background: #ecfdf5; border-color: #a7f3d0; color: #065f46; }
        .pc-badge-ban { background: #fef2f2; border-color: #fecaca; color: #991b1b; }
        .pc-badge-info { background: #eff6ff; border-color: #bfdbfe; color: #1d4ed8; }
        .pc-kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 0.85rem;
            margin-bottom: 1rem;
        }
        @media (max-width: 1024px) { .pc-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 600px) { .pc-kpi-grid { grid-template-columns: 1fr; } }
        .pc-kpi-card {
            background: #ffffff;
            border: 1px solid var(--pc-border);
            border-radius: 0.75rem;
            padding: 0.9rem 1rem;
        }
        .pc-kpi-label { font-size: 0.76rem; color: var(--pc-text-muted); }
        .pc-kpi-val { font-size: 1.4rem; font-weight: 700; color: var(--pc-text); margin: 0.3rem 0 0.15rem; font-variant-numeric: tabular-nums; }
        .pc-kpi-sub { font-size: 0.73rem; color: #059669; }
        .pc-layers-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 0.85rem;
            margin-bottom: 1rem;
        }
        @media (max-width: 900px) { .pc-layers-grid { grid-template-columns: 1fr; } }
        .pc-layer-box {
            border: 1px solid var(--pc-border);
            border-right-width: 4px;
            border-radius: 0.75rem;
            padding: 0.9rem 1rem;
            background: #f8fafc;
        }
        .pc-audit-row {
            border: 1px solid var(--pc-border);
            border-radius: 0.65rem;
            padding: 0.8rem 1rem;
            background: #fcfdff;
            margin-bottom: 0.65rem;
        }
        .pc-gw-wrap {
            margin-top: 1.15rem;
        }
        .pc-gw-lock-note {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.3rem 0.65rem;
            border-radius: 0.45rem;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            color: #475569;
            font-size: 0.74rem;
            font-weight: 600;
        }
        .pc-gw-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 0.75rem 0.9rem;
            border-radius: 0.75rem;
            background: #f8fafc;
            border: 1px solid var(--pc-border);
            margin-bottom: 0.9rem;
        }
        .pc-gw-summary {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.5rem;
        }
        .pc-gw-stat {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.25rem 0.65rem;
            border-radius: 0.45rem;
            background: #ffffff;
            border: 1px solid var(--pc-border);
            font-size: 0.75rem;
            color: #334155;
            font-weight: 600;
        }
        .pc-gw-stat strong {
            color: var(--pc-primary);
            font-weight: 700;
        }
        .pc-gw-filters {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.35rem;
        }
        .pc-gw-filter-btn {
            padding: 0.32rem 0.7rem;
            font-size: 0.75rem;
            font-weight: 600;
            font-family: inherit;
            border-radius: 0.45rem;
            border: 1px solid var(--pc-border);
            background: #ffffff;
            color: #475569;
            cursor: pointer;
            transition: all 140ms ease;
        }
        .pc-gw-filter-btn:hover {
            border-color: #cbd5e1;
            color: var(--pc-text);
        }
        .pc-gw-filter-btn.is-active {
            background: #0f172a;
            border-color: #0f172a;
            color: #ffffff;
        }
        .pc-gw-list {
            display: flex;
            flex-direction: column;
            gap: 0.85rem;
        }
        .pc-gw-card {
            border: 1px solid var(--pc-border);
            border-radius: 0.75rem;
            padding: 0.9rem 1rem;
            background: #fcfdff;
            transition: border-color 150ms ease, background-color 150ms ease, box-shadow 150ms ease;
        }
        .pc-gw-card.is-active {
            border-color: #93c5fd;
            background: #f8fbff;
            box-shadow: 0 2px 10px rgba(37, 99, 235, 0.06);
        }
        .pc-gw-head {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            padding-bottom: 0.7rem;
            border-bottom: 1px solid var(--pc-border-soft);
            margin-bottom: 0.75rem;
        }
        .pc-gw-title-wrap {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.5rem;
        }
        .pc-gw-mono {
            width: 30px;
            height: 30px;
            border-radius: 0.5rem;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1d4ed8;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 0.72rem;
            font-weight: 800;
            text-transform: uppercase;
            flex-shrink: 0;
        }
        .pc-gw-title {
            font-size: var(--fs-h3, 14.5px);
            font-weight: 700;
            color: var(--pc-text);
        }
        .pc-gw-driver {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 0.72rem;
            padding: 0.15rem 0.5rem;
            border-radius: 0.35rem;
            background: #f1f5f9;
            color: #334155;
            direction: ltr;
        }
        .pc-gw-status-pill {
            display: inline-flex;
            align-items: center;
            padding: 0.16rem 0.55rem;
            border-radius: 0.4rem;
            font-size: 0.71rem;
            font-weight: 600;
            border: 1px solid transparent;
        }
        .pc-gw-status-pill.is-ready {
            background: #ecfdf5;
            border-color: #a7f3d0;
            color: #065f46;
        }
        .pc-gw-status-pill.is-missing {
            background: #fffbeb;
            border-color: #fde68a;
            color: #92400e;
        }
        .pc-gw-controls {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.85rem;
        }
        .pc-gw-radio {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            font-size: 0.78rem;
            font-weight: 600;
            color: #1e293b;
            cursor: pointer;
            padding: 0.25rem 0.6rem;
            border-radius: 0.45rem;
            border: 1px solid #e2e8f0;
            background: #ffffff;
        }
        .pc-gw-fields {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 0.7rem;
        }
        .pc-gw-field label {
            display: block;
            font-size: 0.76rem;
            font-weight: 600;
            color: #475569;
            margin-bottom: 0.28rem;
        }

        .pc-color-field {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .pc-color-picker {
            width: 44px;
            height: 38px;
            padding: 2px;
            border: 1px solid #cbd5e1;
            border-radius: 0.5rem;
            background: #ffffff;
            cursor: pointer;
            flex-shrink: 0;
        }
        .pc-color-swatch-dot {
            width: 14px;
            height: 14px;
            border-radius: 999px;
            border: 1px solid rgba(15, 23, 42, 0.18);
            flex-shrink: 0;
        }
        .pc-theme-studio {
            margin-top: 1.25rem;
            padding: 1rem;
            border: 1px solid #e2e8f0;
            border-radius: 0.85rem;
            background: #f8fafc;
        }
        .pc-theme-studio-head {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            margin-bottom: 0.85rem;
        }
        .pc-theme-studio-title {
            font-size: var(--fs-h3, 14.5px);
            font-weight: 800;
            color: #0f172a;
        }
        .pc-theme-studio-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 0.9rem;
        }
        .pc-role-theme-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 0.75rem;
            padding: 0.85rem;
        }
        .pc-role-theme-hd {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            margin-bottom: 0.65rem;
        }
        .pc-role-theme-hd strong {
            font-size: var(--fs-label, 13px);
            color: #0f172a;
        }
        .pc-role-theme-hd span {
            font-size: var(--fs-sm, 12.5px);
            color: #64748b;
            font-weight: 600;
        }
        .pc-presets-row {
            display: flex;
            flex-wrap: wrap;
            gap: 0.4rem;
            margin-bottom: 0.75rem;
        }
        .pc-preset-chip {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.28rem 0.55rem;
            border: 1px solid #cbd5e1;
            border-radius: 0.5rem;
            background: #ffffff;
            font-size: 0.72rem;
            font-weight: 700;
            color: #334155;
            cursor: pointer;
            font-family: inherit;
            transition: border-color 140ms ease, transform 120ms ease;
        }
        .pc-preset-chip:hover {
            border-color: #64748b;
            transform: translateY(-1px);
        }
        .pc-preset-dots {
            display: inline-flex;
            align-items: center;
        }
        .pc-preset-dots i {
            display: inline-block;
            width: 11px;
            height: 11px;
            border-radius: 999px;
            border: 1px solid rgba(255,255,255,0.85);
        }
        .pc-preset-dots i + i {
            margin-right: -4px;
        }
        .pc-mini-dash {
            display: grid;
            grid-template-columns: 74px 1fr;
            border: 1px solid #e2e8f0;
            border-radius: 0.6rem;
            overflow: hidden;
            height: 86px;
            background: #f3f6fb;
        }
        .pc-mini-side {
            padding: 0.45rem;
            display: flex;
            flex-direction: column;
            gap: 0.3rem;
            color: #e2e8f0;
        }
        .pc-mini-pill {
            height: 16px;
            border-radius: 4px;
            display: flex;
            align-items: center;
            padding: 0 5px;
            font-size: 0.62rem;
            font-weight: 700;
            color: #ffffff;
        }
        .pc-mini-line {
            height: 8px;
            border-radius: 3px;
            background: rgba(255,255,255,0.16);
        }
        .pc-mini-main {
            padding: 0.5rem 0.65rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            background: #ffffff;
        }
        .pc-mini-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.22rem 0.55rem;
            border-radius: 0.4rem;
            font-size: 0.68rem;
            font-weight: 700;
            color: #ffffff;
            width: fit-content;
        }
        .pc-font-picker-box {
            margin-bottom: 1rem;
            padding: 0.95rem 1rem;
            border: 1px solid #cbd5e1;
            border-radius: 0.75rem;
            background: #ffffff;
        }
        .pc-font-picker-hd {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            margin-bottom: 0.7rem;
        }
        .pc-font-picker-hd strong {
            font-size: var(--fs-h3, 14.5px);
            font-weight: 800;
            color: #0f172a;
        }
        .pc-font-picker-hd span {
            font-size: var(--fs-sm, 12.5px);
            color: #64748b;
        }
        .pc-font-cards {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 0.75rem;
        }
        @media (max-width: 820px) {
            .pc-font-cards { grid-template-columns: 1fr; }
        }
        .pc-font-card {
            text-align: right;
            border: 1.5px solid #cbd5e1;
            border-radius: 0.7rem;
            background: #f8fafc;
            padding: 0.75rem 0.9rem;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
            transition: border-color 150ms ease, background-color 150ms ease, box-shadow 150ms ease;
        }
        .pc-font-card:hover {
            border-color: var(--pc-primary);
            background: #ffffff;
        }
        .pc-font-card.is-selected {
            border-color: var(--pc-primary);
            background: var(--pc-primary-soft);
            box-shadow: 0 0 0 3px var(--pri-ring, rgba(49, 87, 200, 0.14));
        }
        .pc-font-card-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
        }
        .pc-font-card-title {
            font-size: 14.5px;
            font-weight: 800;
            color: #0f172a;
        }
        .pc-font-card-badge {
            font-size: 12px;
            font-weight: 700;
            padding: 0.15rem 0.55rem;
            border-radius: 999px;
            background: #e2e8f0;
            color: #334155;
        }
        .pc-font-card.is-selected .pc-font-card-badge {
            background: var(--pc-primary);
            color: var(--pri-on, #ffffff);
        }
        .pc-font-sample {
            font-size: 13.5px;
            color: #334155;
            line-height: 1.65;
        }
        .pc-font-reset-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.32rem 0.75rem;
            border-radius: 0.5rem;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            color: #334155;
            font-family: inherit;
            font-size: var(--fs-sm, 12.5px);
            font-weight: 700;
            cursor: pointer;
            transition: background-color 140ms ease, border-color 140ms ease, color 140ms ease;
        }
        .pc-font-reset-btn:hover {
            background: #fef2f2;
            border-color: #fecaca;
            color: #b91c1c;
        }
        .pc-fs-section {
            margin-top: 0.85rem;
            padding-top: 0.8rem;
            border-top: 1px dashed #cbd5e1;
        }
        .pc-fs-section-hd {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            margin-bottom: 0.65rem;
        }
        .pc-fs-section-hd strong {
            font-size: var(--fs-label, 13px);
            font-weight: 800;
            color: #0f172a;
        }
        .pc-fs-section-hd span {
            font-size: var(--fs-sm, 12.5px);
            color: #64748b;
        }
        .pc-fs-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(255px, 1fr));
            gap: 0.65rem;
        }
        .pc-fs-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            padding: 0.5rem 0.7rem;
            border: 1px solid #e2e8f0;
            border-radius: 0.6rem;
            background: #f8fafc;
        }
        .pc-fs-lbl {
            display: flex;
            flex-direction: column;
            min-width: 0;
        }
        .pc-fs-lbl strong {
            font-size: 13px;
            font-weight: 700;
            color: #0f172a;
        }
        .pc-fs-lbl small {
            font-size: 11.5px;
            color: #64748b;
        }
        .pc-fs-stepper {
            display: inline-flex;
            align-items: center;
            gap: 3px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 0.5rem;
            padding: 2px;
            flex-shrink: 0;
        }
        .pc-fs-step-btn {
            width: 26px;
            height: 26px;
            border: none;
            border-radius: 0.35rem;
            background: #f1f5f9;
            color: #0f172a;
            font-weight: 800;
            font-size: 15px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .pc-fs-step-btn:hover {
            background: var(--pc-primary);
            color: var(--pri-on, #ffffff);
        }
        .pc-fs-stepper input.pc-fs-num {
            width: 56px;
            min-width: 56px;
            height: 28px;
            line-height: 28px;
            padding: 0 4px !important;
            border: 0 !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            background: transparent !important;
            text-align: center;
            font-size: 13.5px;
            font-weight: 800;
            color: #0f172a !important;
            font-variant-numeric: tabular-nums;
            direction: ltr;
            outline: none;
            -moz-appearance: textfield;
            -webkit-appearance: none;
            appearance: textfield;
        }
        .pc-fs-stepper input.pc-fs-num::-webkit-outer-spin-button,
        .pc-fs-stepper input.pc-fs-num::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        .pc-fs-unit {
            font-size: 11.5px;
            font-weight: 700;
            color: #64748b;
            padding: 0 2px 0 4px;
            user-select: none;
            direction: ltr;
        }
    </style>

    @php
        $registrationFieldLabels = [
            'mobile' => 'شماره موبایل',
            'phone' => 'تلفن ثابت',
            'email' => 'نشانی ایمیل',
            'first_name' => 'نام',
            'last_name' => 'نام خانوادگی',
            'full_name' => 'نام و نام خانوادگی',
            'name' => 'نام کامل',
            'username' => 'نام کاربری',
            'password' => 'رمز عبور',
            'password_confirmation' => 'تکرار رمز عبور',
            'national_code' => 'کد ملی',
            'national_id' => 'کد / شناسه ملی',
            'company' => 'نام شرکت',
            'company_name' => 'نام شرکت / سازمان',
            'organization' => 'نام سازمان',
            'referral_code' => 'کد معرف',
            'invite_code' => 'کد دعوت',
            'avatar' => 'تصویر پروفایل',
            'address' => 'نشانی',
            'city' => 'شهر',
            'province' => 'استان',
            'postal_code' => 'کد پستی',
            'birth_date' => 'تاریخ تولد',
            'gender' => 'جنسیت',
            'website' => 'وب‌سایت',
            'bio' => 'درباره من',
            'terms' => 'پذیرش قوانین و مقررات',
            'privacy' => 'پذیرش حریم خصوصی',
            'captcha' => 'کد امنیتی (کپچا)',
            'two_factor' => 'احراز هویت دو مرحله‌ای',
        ];
    @endphp

    <!-- هدر صفحه -->
    <div class="pc-header">
        <div>
            <h1 class="pc-title">
                <span class="pc-title-icon" aria-hidden="true">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                </span>
                <span>مدیریت پیکربندی پلتفرم</span>
            </h1>
            <p class="pc-subtitle">با کلیک روی هر تب، تنظیمات همان بخش باز شده و مستقیماً قابل ویرایش و ذخیره است.</p>
        </div>
        <div>
            <a href="{{ url('admin/platform-config/export') }}" class="pc-btn pc-btn-outline" data-ajax-ignore="true">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                <span>خروجی تنظیمات (JSON)</span>
            </a>
        </div>
    </div>

    <!-- پیام‌های سیستم -->
    @if (session('status') || session('success'))
        <div class="pc-alert pc-alert-success" role="alert">
            <div>{{ session('status') ?? session('success') }}</div>
            <button type="button" class="pc-alert-close" onclick="this.parentElement.remove()" aria-label="بستن">&times;</button>
        </div>
    @endif

    @if ($errors->any())
        <div class="pc-alert pc-alert-danger" role="alert">
            <div>
                <strong>خطا در اعتبارسنجی اطلاعات:</strong>
                <ul style="margin: 0.35rem 0 0; padding-right: 1.2rem;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            <button type="button" class="pc-alert-close" onclick="this.parentElement.remove()" aria-label="بستن">&times;</button>
        </div>
    @endif

    <!-- نوار تب‌ها -->
    <div class="pc-tabs-box">
        <div class="pc-tabs-list" id="pcTabList" role="tablist">
            @foreach($groups as $groupKey => $group)
                <button type="button"
                        role="tab"
                        class="pc-tab-btn @if($loop->first) is-active @endif"
                        id="pc-tab-btn-group-{{ $groupKey }}"
                        data-pc-tab="group-{{ $groupKey }}"
                        aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                        aria-controls="pc-panel-group-{{ $groupKey }}">
                    <span>{{ $group['label'] ?? $groupKey }}</span>
                    <span class="pc-dirty-dot" title="دارای تغییرات ذخیره‌نشده"></span>
                </button>
            @endforeach

            <button type="button"
                    role="tab"
                    class="pc-tab-btn is-utility"
                    id="pc-tab-btn-panel-purchase"
                    data-pc-tab="panel-purchase"
                    aria-selected="false"
                    aria-controls="pc-panel-panel-purchase">
                <span>شرایط خرید پنل</span>
                <span class="pc-dirty-dot" title="دارای تغییرات ذخیره‌نشده"></span>
            </button>

            <button type="button"
                    role="tab"
                    class="pc-tab-btn is-utility"
                    id="pc-tab-btn-policy"
                    data-pc-tab="policy"
                    aria-selected="false"
                    aria-controls="pc-panel-policy">
                <span>سیاست‌های ثبت‌نام</span>
                <span class="pc-dirty-dot" title="دارای تغییرات ذخیره‌نشده"></span>
            </button>

            <button type="button"
                    role="tab"
                    class="pc-tab-btn is-utility"
                    id="pc-tab-btn-audit"
                    data-pc-tab="audit"
                    aria-selected="false"
                    aria-controls="pc-panel-audit">
                <span>تاریخچه تغییرات</span>
            </button>

            <button type="button"
                    role="tab"
                    class="pc-tab-btn is-utility"
                    id="pc-tab-btn-overview"
                    data-pc-tab="overview"
                    aria-selected="false"
                    aria-controls="pc-panel-overview">
                <span>نمای کلی و ممیزی پروژه</span>
            </button>
        </div>
    </div>

    <!-- محتوای تب‌ها -->
    <div id="pcTabPanels">
        @foreach($groups as $groupKey => $group)
            @php
                $groupValues = $values[$groupKey] ?? [];
            @endphp
            <div class="pc-panel @if($loop->first) is-active @endif"
                 id="pc-panel-group-{{ $groupKey }}"
                 data-pc-panel="group-{{ $groupKey }}"
                 role="tabpanel"
                 aria-labelledby="pc-tab-btn-group-{{ $groupKey }}">

                <form action="{{ route('admin.platform-config.settings.update', $groupKey) }}"
                      method="POST"
                      enctype="multipart/form-data"
                      class="pc-card js-pc-dirty-form"
                      data-pc-tab-target="group-{{ $groupKey }}">
                    @csrf
                    @method('PUT')

                    <div class="pc-card-header">
                        <div>
                            <h2 class="pc-card-title">{{ $group['label'] ?? $groupKey }}</h2>
                            @if(!empty($group['description']))
                                <p class="pc-card-desc">{{ $group['description'] }}</p>
                            @endif
                        </div>
                        <div class="pc-card-actions">
                            @if($groupKey === 'wallet_referral' && \Illuminate\Support\Facades\Route::has('admin.wallet-reports.index'))
                                <a href="{{ route('admin.wallet-reports.index') }}" class="pc-btn pc-btn-primary" style="text-decoration:none;background:#0f766e;">
                                    گزارش معرف‌ها و تسویه حساب
                                </a>
                            @endif
                            @if(in_array($groupKey, ['maintenance', 'operating_mode'], true) && \Illuminate\Support\Facades\Route::has('admin.backups.index'))
                                <a href="{{ route('admin.backups.index') }}" class="pc-btn pc-btn-primary" style="text-decoration:none;background:#0f766e;">
                                    مرکز پشتیبان‌گیری کامل
                                </a>
                            @endif
                            @if($groupKey === 'landing')
                                <a href="{{ \Illuminate\Support\Facades\Route::has('sazeh.landing.preview') ? route('sazeh.landing.preview') : url('/') }}"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="pc-btn pc-btn-primary"
                                   style="text-decoration:none;background:#0369a1;">
                                    مشاهده صفحه معرفی
                                </a>
                            @endif
                            <button type="button"
                                    class="pc-btn pc-btn-warn"
                                    data-confirm="آیا از بازنشانی تنظیمات این بخش به حالت پیش‌فرض مطمئن هستید؟" data-submit-form="pc-reset-{{ $groupKey }}">
                                بازنشانی پیش‌فرض
                            </button>
                            <button type="submit" class="pc-btn pc-btn-primary">
                                ذخیره تغییرات
                            </button>
                        </div>
                    </div>

                    <div class="pc-card-body">
                        @if($groupKey === 'landing')
                            <div style="margin-bottom:16px;padding:12px 16px;border-radius:10px;border:1px solid #cbd5e1;background:#f8fafc;font-size:12.5px;line-height:1.85;color:#334155;">
                                <strong>راهنمای تغییر فایل بخش میانی:</strong>
                                هدر صفحه (آیکن آدمک ورود) و فوتر (اطلاعات تماس مالک و پیام‌رسان‌های بله، تلگرام، ایتا، روبیکا و...) همیشه ثابت و متصل به تنظیمات زیر هستند.
                                برای تغییر بخش میانی، می‌توانید یکی از فایل‌های آماده پوشه <code dir="ltr">resources/views/landing/</code> را انتخاب یا مستقیم ویرایش کنید، فایل <code dir="ltr">.blade.php</code> / <code dir="ltr">.html</code> جدیدی در همان پوشه بگذارید، یا از فیلد آپلود زیر یک فایل <code dir="ltr">.html</code> بارگذاری کنید.
                                نشانی پیش‌نمایش مستقیم: <a href="{{ url('/intro') }}" target="_blank" rel="noopener noreferrer" dir="ltr" style="color:#0369a1;font-weight:700;">/intro</a>
                            </div>
                        @endif
                        @if(!empty($group['fields']))
                            <div class="pc-fields-grid">
                                @foreach($group['fields'] as $fieldKey => $meta)
                                    @if(!empty($meta['studio_only']) || str_starts_with((string) $fieldKey, 'fs_'))
                                        @continue
                                    @endif
                                    @php
                                        $val = $groupValues[$fieldKey] ?? $meta['default'] ?? '';
                                        $type = $meta['type'] ?? 'text';
                                        $inputId = 'pc_setting_' . $groupKey . '_' . $fieldKey;
                                        $isNumeric = in_array($type, ['number', 'float', 'integer'], true);
                                        $isSwitch = in_array($type, ['boolean', 'toggle'], true);
                                        $isWide = $type === 'textarea';
                                    @endphp
                                    <div class="pc-field-item {{ $isWide ? 'is-wide' : '' }}">
                                        <div class="pc-field-top">
                                            <label class="pc-field-label" for="{{ $inputId }}">
                                                {{ $meta['label'] ?? $fieldKey }}
                                            </label>
                                            <span class="pc-field-key">{{ $fieldKey }}</span>
                                        </div>

                                        @if($isSwitch)
                                            <label class="pc-switch-label" for="{{ $inputId }}">
                                                <input type="hidden" name="settings[{{ $fieldKey }}]" value="0">
                                                <input type="checkbox"
                                                       class="pc-switch-input js-pc-switch"
                                                       name="settings[{{ $fieldKey }}]"
                                                       value="1"
                                                       id="{{ $inputId }}"
                                                       {{ $val ? 'checked' : '' }}>
                                                <span class="pc-switch-track"><span class="pc-switch-thumb"></span></span>
                                                <span class="pc-switch-text">{{ $val ? 'فعال' : 'غیرفعال' }}</span>
                                            </label>
                                        @elseif($type === 'select')
                                            <select name="settings[{{ $fieldKey }}]" id="{{ $inputId }}" class="pc-select">
                                                @foreach(($meta['options'] ?? []) as $optVal => $optLabel)
                                                    <option value="{{ $optVal }}" @selected($val == $optVal)>{{ $optLabel }}</option>
                                                @endforeach
                                            </select>
                                        @elseif($type === 'textarea')
                                            <textarea name="settings[{{ $fieldKey }}]"
                                                      id="{{ $inputId }}"
                                                      rows="{{ !empty($meta['code']) ? 7 : 2 }}"
                                                      @if(!empty($meta['code'])) dir="ltr" style="font-family:ui-monospace,Consolas,monospace;font-size:12.5px;" @endif
                                                      class="pc-textarea">{{ is_array($val) ? json_encode($val, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) : $val }}</textarea>
                                        @elseif($type === 'html_file')
                                            <div style="display:flex;flex-wrap:wrap;align-items:center;gap:10px;">
                                                <label class="pc-file-label" style="cursor:pointer;">
                                                    <span>انتخاب فایل HTML (.html / .htm)</span>
                                                    <input type="file"
                                                           name="uploads[{{ $fieldKey }}]"
                                                           id="{{ $inputId }}"
                                                           accept=".html,.htm,text/html">
                                                </label>
                                                @if(is_string($val) && trim($val) !== '')
                                                    <span style="font-size:12px;color:#475569;" dir="ltr">آخرین فایل آپلودشده: <code>{{ $val }}</code></span>
                                                @endif
                                            </div>
                                        @elseif($type === 'password')
                                            <div class="pc-password-wrap">
                                                <input type="password"
                                                       name="settings[{{ $fieldKey }}]"
                                                       id="{{ $inputId }}"
                                                       value=""
                                                       placeholder="برای تغییر مقدار جدید وارد کنید"
                                                       class="pc-input pc-input-ltr">
                                                <button type="button"
                                                        class="pc-password-toggle js-pc-eye"
                                                        data-target="{{ $inputId }}"
                                                        aria-label="نمایش یا مخفی‌سازی">
                                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                                </button>
                                            </div>
                                        @elseif($type === 'image')
                                            @php
                                                $imgVal = is_string($val) ? trim($val) : '';
                                            @endphp
                                            <div class="pc-image-field">
                                                <div class="pc-image-thumb">
                                                    <img id="{{ $inputId }}_preview"
                                                         src="{{ $imgVal }}"
                                                         alt="{{ $meta['label'] ?? $fieldKey }}"
                                                         style="{{ $imgVal !== '' ? '' : 'display:none;' }}">
                                                    <svg id="{{ $inputId }}_empty"
                                                         style="{{ $imgVal !== '' ? 'display:none;' : '' }}"
                                                         width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                                        <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                                                        <circle cx="8.5" cy="8.5" r="1.5"/>
                                                        <polyline points="21 15 16 10 5 21"/>
                                                    </svg>
                                                </div>
                                                <div class="pc-image-meta">
                                                    <input type="text"
                                                           name="settings[{{ $fieldKey }}]"
                                                           id="{{ $inputId }}"
                                                           value="{{ $imgVal }}"
                                                           placeholder="https://... یا انتخاب فایل تصویر"
                                                           data-pc-image-input="{{ $inputId }}"
                                                           class="pc-input pc-input-ltr">
                                                    <div class="pc-image-actions">
                                                        <label class="pc-file-label">
                                                            <span>آپلود تصویر</span>
                                                            <input type="file"
                                                                   name="uploads[{{ $fieldKey }}]"
                                                                   accept="image/*"
                                                                   class="js-pc-image-file"
                                                                   data-target-input="{{ $inputId }}">
                                                        </label>
                                                        <button type="button"
                                                                class="pc-clear-btn js-pc-image-clear"
                                                                data-target-input="{{ $inputId }}"
                                                                style="{{ $imgVal !== '' ? '' : 'display:none;' }}">
                                                            حذف تصویر
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        @elseif($type === 'color')
                                            @php
                                                $colorStr = is_string($val) ? trim($val) : '';
                                                if (!preg_match('/^#[0-9a-fA-F]{6}$/', $colorStr)) {
                                                    $colorStr = (string) ($meta['default'] ?? '#3157c8');
                                                }
                                            @endphp
                                            <div class="pc-color-field">
                                                <input type="color"
                                                       id="{{ $inputId }}_picker"
                                                       value="{{ $colorStr }}"
                                                       data-color-text="{{ $inputId }}"
                                                       aria-label="{{ $meta['label'] ?? $fieldKey }}"
                                                       class="pc-color-picker js-pc-color-picker">
                                                <input type="text"
                                                       name="settings[{{ $fieldKey }}]"
                                                       id="{{ $inputId }}"
                                                       value="{{ $colorStr }}"
                                                       data-color-picker="{{ $inputId }}_picker"
                                                       maxlength="7"
                                                       placeholder="#3157c8"
                                                       class="pc-input pc-input-ltr pc-tabular js-pc-color-text">
                                            </div>
                                        @else
                                            @php
                                                $displayVal = is_array($val)
                                                    ? json_encode($val, JSON_UNESCAPED_UNICODE)
                                                    : ($type === 'integer' && is_numeric($val) ? (int) $val : $val);
                                            @endphp
                                            <input type="{{ $isNumeric ? 'number' : ($type === 'email' ? 'email' : 'text') }}"
                                                   @if($type === 'float') step="any" @endif
                                                   name="settings[{{ $fieldKey }}]"
                                                   id="{{ $inputId }}"
                                                   value="{{ $displayVal }}"
                                                   class="pc-input {{ ($isNumeric || $type === 'email' || $type === 'url') ? 'pc-input-ltr pc-tabular' : '' }}">
                                        @endif

                                        @if(!empty($meta['description']))
                                            <div class="pc-field-help">{{ $meta['description'] }}</div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>

                            @if($groupKey === 'general')
                                @php
                                    $pvUiFont = strtolower(trim((string) ($groupValues['ui_font_family'] ?? config('sazeh.ui_font', 'vazirmatn')), " \t\n\r\0\x0B\"\x27"));
                                    if (!in_array($pvUiFont, ['vazirmatn', 'sahel', 'shabnam'], true)) {
                                        $pvUiFont = 'vazirmatn';
                                    }
                                    $pvOwnerPri = $groupValues['owner_primary_color'] ?? '#3157c8';
                                    $pvOwnerSide = $groupValues['owner_sidebar_color'] ?? '#141d3b';
                                    $pvBuyerPri = $groupValues['buyer_primary_color'] ?? '#0f766e';
                                    $pvBuyerSide = $groupValues['buyer_sidebar_color'] ?? '#0c2b2a';
                                    $pvUserPri = $groupValues['user_primary_color'] ?? '#6d28d9';
                                    $pvUserSide = $groupValues['user_sidebar_color'] ?? '#1e1b4b';
                                @endphp
                                <div class="pc-theme-studio" id="pcThemeStudio">
                                    @php
                                        $pcFsItems = [
                                            ['key' => 'h1', 'title' => 'عنوان اصلی صفحات (H1)', 'def' => 19, 'min' => 14, 'max' => 28],
                                            ['key' => 'h2', 'title' => 'عنوان بخش‌ها و کارت‌ها (H2)', 'def' => 16, 'min' => 13, 'max' => 24],
                                            ['key' => 'h3', 'title' => 'زیرعنوان‌ها (H3)', 'def' => 14.5, 'min' => 12, 'max' => 20],
                                            ['key' => 'menu', 'title' => 'منوهای اصلی سایدبار', 'def' => 13.5, 'min' => 11, 'max' => 18],
                                            ['key' => 'submenu', 'title' => 'زیرمنوها و نوار بالا', 'def' => 13, 'min' => 11, 'max' => 17],
                                            ['key' => 'input', 'title' => 'فیلدهای ورودی و سلکت', 'def' => 14, 'min' => 11, 'max' => 18],
                                            ['key' => 'body', 'title' => 'متن پایه و جداول', 'def' => 14, 'min' => 11, 'max' => 18],
                                            ['key' => 'label', 'title' => 'برچسب فیلدها', 'def' => 13, 'min' => 11, 'max' => 17],
                                            ['key' => 'btn', 'title' => 'متن دکمه‌ها', 'def' => 13.5, 'min' => 11, 'max' => 18],
                                            ['key' => 'sm', 'title' => 'متن راهنما و بج‌ها', 'def' => 12.5, 'min' => 10.5, 'max' => 16],
                                        ];
                                    @endphp
                                    <div class="pc-font-picker-box" id="pcFontStudio">
                                        <div class="pc-font-picker-hd">
                                            <div>
                                                <strong>فونت کاربری و اندازه نوشته‌های کل پروژه</strong>
                                                <span style="display:block;margin-top:2px;">پیش‌نمایش زنده همان لحظه اعمال می‌شود و با «ذخیره تغییرات» برای همه کاربران ثبت می‌گردد.</span>
                                            </div>
                                            <button type="button" class="pc-font-reset-btn" id="pcFontSizesResetBtn">
                                                ↺ بازگشت فونت و اندازه‌ها به پیش‌فرض
                                            </button>
                                        </div>
                                        <div class="pc-font-cards">
                                            <button type="button"
                                                    class="pc-font-card js-pc-font-card {{ $pvUiFont === 'vazirmatn' ? 'is-selected' : '' }}"
                                                    data-font-key="vazirmatn"
                                                    data-font-stack="'Vazirmatn', Tahoma, system-ui, sans-serif"
                                                    style="font-family: 'Vazirmatn', Tahoma, sans-serif;">
                                                <div class="pc-font-card-top">
                                                    <span class="pc-font-card-title">وزیرمتن (Vazirmatn)</span>
                                                    <span class="pc-font-card-badge">{{ $pvUiFont === 'vazirmatn' ? 'فعال' : 'انتخاب' }}</span>
                                                </div>
                                                <div class="pc-font-sample">نمونه خوانایی: داشبورد مدیریت، منوها و ورودی‌ها · ۰۱۲۳۴۵۶۷۸۹</div>
                                            </button>
                                            <button type="button"
                                                    class="pc-font-card js-pc-font-card {{ $pvUiFont === 'sahel' ? 'is-selected' : '' }}"
                                                    data-font-key="sahel"
                                                    data-font-stack="'Sahel', 'Vazirmatn', Tahoma, system-ui, sans-serif"
                                                    style="font-family: 'Sahel', 'Vazirmatn', Tahoma, sans-serif;">
                                                <div class="pc-font-card-top">
                                                    <span class="pc-font-card-title">ساحل (Sahel)</span>
                                                    <span class="pc-font-card-badge">{{ $pvUiFont === 'sahel' ? 'فعال' : 'انتخاب' }}</span>
                                                </div>
                                                <div class="pc-font-sample">نمونه خوانایی: داشبورد مدیریت، منوها و ورودی‌ها · ۰۱۲۳۴۵۶۷۸۹</div>
                                            </button>
                                            <button type="button"
                                                    class="pc-font-card js-pc-font-card {{ $pvUiFont === 'shabnam' ? 'is-selected' : '' }}"
                                                    data-font-key="shabnam"
                                                    data-font-stack="'Shabnam', 'Vazirmatn', Tahoma, system-ui, sans-serif"
                                                    style="font-family: 'Shabnam', 'Vazirmatn', Tahoma, sans-serif;">
                                                <div class="pc-font-card-top">
                                                    <span class="pc-font-card-title">شبنم (Shabnam)</span>
                                                    <span class="pc-font-card-badge">{{ $pvUiFont === 'shabnam' ? 'فعال' : 'انتخاب' }}</span>
                                                </div>
                                                <div class="pc-font-sample">نمونه خوانایی: داشبورد مدیریت، منوها و ورودی‌ها · ۰۱۲۳۴۵۶۷۸۹</div>
                                            </button>
                                        </div>
                                        <div class="pc-fs-section">
                                            <div class="pc-fs-section-hd">
                                                <strong>تنظیم اندازه فونت هر قسمت (پیکسل)</strong>
                                                <span>تغییر مستقیم با دکمه‌های + و − یا واردکردن عدد</span>
                                            </div>
                                            <div class="pc-fs-grid">
                                                @foreach($pcFsItems as $fsIt)
                                                    @php
                                                        $fsFieldKey = 'fs_' . $fsIt['key'];
                                                        $fsValRaw = $groupValues[$fsFieldKey] ?? $fsIt['def'];
                                                        $fsValNum = is_numeric($fsValRaw) ? round((float) $fsValRaw, 1) : $fsIt['def'];
                                                    @endphp
                                                    <div class="pc-fs-item" data-fs-studio-key="{{ $fsIt['key'] }}" data-fs-def="{{ $fsIt['def'] }}" data-fs-min="{{ $fsIt['min'] }}" data-fs-max="{{ $fsIt['max'] }}">
                                                        <div class="pc-fs-lbl">
                                                            <strong>{{ $fsIt['title'] }}</strong>
                                                            <small>پیش‌فرض: {{ $fsIt['def'] }}px</small>
                                                        </div>
                                                        <div class="pc-fs-stepper">
                                                            <button type="button" class="pc-fs-step-btn js-pc-fs-step" data-dir="-0.5" aria-label="کاهش">−</button>
                                                            <input type="number"
                                                                   step="0.5"
                                                                   min="{{ $fsIt['min'] }}"
                                                                   max="{{ $fsIt['max'] }}"
                                                                   name="settings[{{ $fsFieldKey }}]"
                                                                   id="pc_setting_general_{{ $fsFieldKey }}"
                                                                   value="{{ $fsValNum }}"
                                                                   class="pc-fs-num js-pc-fs-input">
                                                            <span class="pc-fs-unit">px</span>
                                                            <button type="button" class="pc-fs-step-btn js-pc-fs-step" data-dir="0.5" aria-label="افزایش">+</button>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>

                                    <div class="pc-theme-studio-head">
                                        <div class="pc-theme-studio-title">پالت‌های آماده و پیش‌نمایش زنده رنگ‌بندی جداگانه مالک، خریدار و کاربر</div>
                                        <span style="font-size:0.74rem;color:#64748b;">با انتخاب پالت یا رنگ دلخواه و زدن «ذخیره تغییرات»، کل پنل و صفحات آن نقش تغییر رنگ می‌دهد.</span>
                                    </div>
                                    <div class="pc-theme-studio-grid">
                                        <div class="pc-role-theme-card">
                                            <div class="pc-role-theme-hd">
                                                <strong>بخش مالک سایت (/admin)</strong>
                                                <span>پنل مدیریت، تعریف پنل و صفحات مالک</span>
                                            </div>
                                            <div class="pc-presets-row">
                                                <button type="button" class="pc-preset-chip js-role-preset" data-role="owner" data-pri="#3157c8" data-side="#141d3b">
                                                    <span class="pc-preset-dots"><i style="background:#3157c8"></i><i style="background:#141d3b"></i></span>
                                                    کبالت رسمی
                                                </button>
                                                <button type="button" class="pc-preset-chip js-role-preset" data-role="owner" data-pri="#4338ca" data-side="#1e1b4b">
                                                    <span class="pc-preset-dots"><i style="background:#4338ca"></i><i style="background:#1e1b4b"></i></span>
                                                    نیلی سلطنتی
                                                </button>
                                                <button type="button" class="pc-preset-chip js-role-preset" data-role="owner" data-pri="#0284c7" data-side="#0c2438">
                                                    <span class="pc-preset-dots"><i style="background:#0284c7"></i><i style="background:#0c2438"></i></span>
                                                    اقیانوسی
                                                </button>
                                                <button type="button" class="pc-preset-chip js-role-preset" data-role="owner" data-pri="#be123c" data-side="#2c0b16">
                                                    <span class="pc-preset-dots"><i style="background:#be123c"></i><i style="background:#2c0b16"></i></span>
                                                    زرشکی مدرن
                                                </button>
                                                <button type="button" class="pc-preset-chip js-role-preset" data-role="owner" data-pri="#0f172a" data-side="#020617">
                                                    <span class="pc-preset-dots"><i style="background:#0f172a"></i><i style="background:#020617"></i></span>
                                                    ذغالی مینیمال
                                                </button>
                                            </div>
                                            <div class="pc-mini-dash">
                                                <div class="pc-mini-side" id="pcPrevOwnerSide" style="background:{{ $pvOwnerSide }}">
                                                    <div class="pc-mini-pill" id="pcPrevOwnerPill" style="background:{{ $pvOwnerPri }}">داشبورد</div>
                                                    <div class="pc-mini-line"></div>
                                                    <div class="pc-mini-line" style="width:72%"></div>
                                                </div>
                                                <div class="pc-mini-main">
                                                    <div style="font-size:0.74rem;font-weight:700;color:#0f172a;">پنل مالک سایت</div>
                                                    <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;">
                                                        <span class="pc-mini-btn" id="pcPrevOwnerBtn" style="background:{{ $pvOwnerPri }}">دکمه اصلی مالک</span>
                                                        <span style="font-size:0.68rem;color:#64748b;" dir="ltr" id="pcPrevOwnerCode">{{ $pvOwnerPri }}</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="pc-role-theme-card">
                                            <div class="pc-role-theme-hd">
                                                <strong>بخش خریدار اشتراک (/panel)</strong>
                                                <span>پنل کاربری، خرید/تمدید پنل و صفحات خریدار</span>
                                            </div>
                                            <div class="pc-presets-row">
                                                <button type="button" class="pc-preset-chip js-role-preset" data-role="buyer" data-pri="#0f766e" data-side="#0c2b2a">
                                                    <span class="pc-preset-dots"><i style="background:#0f766e"></i><i style="background:#0c2b2a"></i></span>
                                                    زمردی پلتفرم
                                                </button>
                                                <button type="button" class="pc-preset-chip js-role-preset" data-role="buyer" data-pri="#7c3aed" data-side="#241447">
                                                    <span class="pc-preset-dots"><i style="background:#7c3aed"></i><i style="background:#241447"></i></span>
                                                    بنفش مدرن
                                                </button>
                                                <button type="button" class="pc-preset-chip js-role-preset" data-role="buyer" data-pri="#0369a1" data-side="#0b253a">
                                                    <span class="pc-preset-dots"><i style="background:#0369a1"></i><i style="background:#0b253a"></i></span>
                                                    آبی فیروزه‌ای
                                                </button>
                                                <button type="button" class="pc-preset-chip js-role-preset" data-role="buyer" data-pri="#15803d" data-side="#0b2817">
                                                    <span class="pc-preset-dots"><i style="background:#15803d"></i><i style="background:#0b2817"></i></span>
                                                    سبز جنگلی
                                                </button>
                                                <button type="button" class="pc-preset-chip js-role-preset" data-role="buyer" data-pri="#c2410c" data-side="#2b1308">
                                                    <span class="pc-preset-dots"><i style="background:#c2410c"></i><i style="background:#2b1308"></i></span>
                                                    مرجانی گرم
                                                </button>
                                            </div>
                                            <div class="pc-mini-dash">
                                                <div class="pc-mini-side" id="pcPrevBuyerSide" style="background:{{ $pvBuyerSide }}">
                                                    <div class="pc-mini-pill" id="pcPrevBuyerPill" style="background:{{ $pvBuyerPri }}">خرید پنل</div>
                                                    <div class="pc-mini-line"></div>
                                                    <div class="pc-mini-line" style="width:72%"></div>
                                                </div>
                                                <div class="pc-mini-main">
                                                    <div style="font-size:0.74rem;font-weight:700;color:#0f172a;">پنل خریدار اشتراک</div>
                                                    <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;">
                                                        <span class="pc-mini-btn" id="pcPrevBuyerBtn" style="background:{{ $pvBuyerPri }}">دکمه اصلی خریدار</span>
                                                        <span style="font-size:0.68rem;color:#64748b;" dir="ltr" id="pcPrevBuyerCode">{{ $pvBuyerPri }}</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="pc-role-theme-card">
                                            <div class="pc-role-theme-hd">
                                                <strong>بخش کاربر (اعضا و زیرمجموعه‌ها)</strong>
                                                <span>کاربران عضو فضای کاری و تیم پلتفرم</span>
                                            </div>
                                            <div class="pc-presets-row">
                                                <button type="button" class="pc-preset-chip js-role-preset" data-role="user" data-pri="#6d28d9" data-side="#1e1b4b">
                                                    <span class="pc-preset-dots"><i style="background:#6d28d9"></i><i style="background:#1e1b4b"></i></span>
                                                    بنفش یاقوتی
                                                </button>
                                                <button type="button" class="pc-preset-chip js-role-preset" data-role="user" data-pri="#0284c7" data-side="#0c2438">
                                                    <span class="pc-preset-dots"><i style="background:#0284c7"></i><i style="background:#0c2438"></i></span>
                                                    آبی فیروزه‌ای
                                                </button>
                                                <button type="button" class="pc-preset-chip js-role-preset" data-role="user" data-pri="#059669" data-side="#062e24">
                                                    <span class="pc-preset-dots"><i style="background:#059669"></i><i style="background:#062e24"></i></span>
                                                    سبز نعنایی
                                                </button>
                                                <button type="button" class="pc-preset-chip js-role-preset" data-role="user" data-pri="#d97706" data-side="#2b1808">
                                                    <span class="pc-preset-dots"><i style="background:#d97706"></i><i style="background:#2b1808"></i></span>
                                                    کهربایی گرم
                                                </button>
                                                <button type="button" class="pc-preset-chip js-role-preset" data-role="user" data-pri="#334155" data-side="#0f172a">
                                                    <span class="pc-preset-dots"><i style="background:#334155"></i><i style="background:#0f172a"></i></span>
                                                    خاکستری کلاسیک
                                                </button>
                                            </div>
                                            <div class="pc-mini-dash">
                                                <div class="pc-mini-side" id="pcPrevUserSide" style="background:{{ $pvUserSide }}">
                                                    <div class="pc-mini-pill" id="pcPrevUserPill" style="background:{{ $pvUserPri }}">امنیت حساب</div>
                                                    <div class="pc-mini-line"></div>
                                                    <div class="pc-mini-line" style="width:72%"></div>
                                                </div>
                                                <div class="pc-mini-main">
                                                    <div style="font-size:0.74rem;font-weight:700;color:#0f172a;">پنل کاربر</div>
                                                    <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;">
                                                        <span class="pc-mini-btn" id="pcPrevUserBtn" style="background:{{ $pvUserPri }}">دکمه اصلی کاربر</span>
                                                        <span style="font-size:0.68rem;color:#64748b;" dir="ltr" id="pcPrevUserCode">{{ $pvUserPri }}</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            @if($groupKey === 'auth')
                                @php
                                    $isPubReg = filter_var($groupValues['public_registration'] ?? true, FILTER_VALIDATE_BOOLEAN);
                                    $curLoginMethod = strtolower((string)($groupValues['login_method'] ?? 'mobile_otp'));
                                    $isOtpOn = str_contains($curLoginMethod, 'otp') || in_array($curLoginMethod, ['both', 'all'], true);
                                @endphp
                                <div class="pc-auth-preview" id="pcAuthLivePreview">
                                    <div>
                                        <div style="font-size:0.84rem;font-weight:700;color:#0f172a;">وضعیت زنده صفحه ورود (/login) و مسیر /register</div>
                                        <div style="font-size:0.75rem;color:#64748b;margin-top:0.15rem;">
                                            هم‌راستا با میدل‌ویر <code dir="ltr">EnsureRegistrationOpen</code> و تنظیم <code dir="ltr">config('sazeh.registration.mode')</code>
                                        </div>
                                    </div>
                                    <div class="pc-auth-badges">
                                        <span id="pcPreviewRegLinkBadge" class="pc-badge {{ $isPubReg ? 'pc-badge-ok' : 'pc-badge-ban' }}">
                                            {{ $isPubReg ? 'لینک ثبت‌نام در /login نمایش داده می‌شود' : 'لینک ثبت‌نام در /login مخفی است' }}
                                        </span>
                                        <span id="pcPreviewDirectRegBadge" class="pc-badge {{ $isPubReg ? 'pc-badge-ok' : 'pc-badge-ban' }}">
                                            {{ $isPubReg ? 'GET/POST /register: باز (200)' : 'GET/POST /register: مسدود (403)' }}
                                        </span>
                                        <span id="pcPreviewOtpBadge" class="pc-badge {{ $isOtpOn ? 'pc-badge-info' : 'pc-badge-ban' }}">
                                            {{ $isOtpOn ? 'تب ورود با کد پیامکی: فعال' : 'تب ورود با کد پیامکی: غیرفعال' }}
                                        </span>
                                    </div>
                                </div>
                            @endif
                        @else
                            <div class="pc-empty">هیچ فیلدی برای این گروه پیکربندی نشده است.</div>
                        @endif
                    </div>

                    <div class="pc-card-footer">
                        <input type="text"
                               name="reason"
                               class="pc-input pc-reason-input"
                               placeholder="دلیل تغییر (اختیاری جهت ثبت در تاریخچه)...">
                        <button type="submit" class="pc-btn pc-btn-primary">
                            ذخیره تغییرات {{ $group['label'] ?? $groupKey }}
                        </button>
                    </div>
                </form>

                <form id="pc-reset-{{ $groupKey }}"
                      action="{{ route('admin.platform-config.settings.reset', $groupKey) }}"
                      method="POST"
                      style="display:none;">
                    @csrf
                </form>

                @if($groupKey === 'finance' || $groupKey === 'billing')
                    @php
                        $hasGatewaysTable = false;
                        $gatewayRows = collect();
                        try {
                            $hasGatewaysTable = \Illuminate\Support\Facades\Schema::hasTable('payment_gateways');
                            if ($hasGatewaysTable) {
                                $gatewayRows = \Illuminate\Support\Facades\DB::table('payment_gateways')
                                    ->orderBy('sort_order')
                                    ->get();
                            }
                        } catch (\Throwable) {
                            $gatewayRows = collect();
                        }
                        $gatewayUpdateUrl = \Illuminate\Support\Facades\Route::has('admin.platform-config.gateways.update')
                            ? route('admin.platform-config.gateways.update')
                            : url('admin/platform-config/gateways');
                        $panelsIndexUrl = \Illuminate\Support\Facades\Route::has('panels.index')
                            ? route('panels.index')
                            : url('admin/panels');
                        $gwTotalCount = $gatewayRows->count();
                        $gwActiveCount = $gatewayRows->where('is_active', 1)->count();
                        $gwDefaultRow = $gatewayRows->firstWhere('is_default', 1);
                    @endphp

                    <form action="{{ $gatewayUpdateUrl }}"
                          method="POST"
                          class="pc-card pc-gw-wrap js-pc-dirty-form"
                          data-pc-tab-target="group-{{ $groupKey }}">
                        @csrf
                        @method('PUT')

                        <div class="pc-card-header">
                            <div>
                                <h3 class="pc-card-title">فهرست درگاه‌های پرداخت متصل به دیتابیس (افزونه Panels)</h3>
                                <p class="pc-card-desc">نام و درایور تمام ۱۱ درگاه ثابت است؛ فقط کدهای اتصال (Merchant / Terminal / Username / API Key) و وضعیت هر درگاه قابل ویرایش است.</p>
                            </div>
                            <div class="pc-card-actions">
                                <a href="{{ $panelsIndexUrl }}" class="pc-btn pc-btn-outline">تعریف و مدیریت پنل‌ها</a>
                                <span class="pc-gw-lock-note">لیست درگاه‌ها قفل است (فقط ویرایش کدها)</span>
                                <button type="submit" class="pc-btn pc-btn-primary">
                                    ذخیره کدهای درگاه‌ها
                                </button>
                            </div>
                        </div>

                        <div class="pc-card-body">
                            @if(!$hasGatewaysTable || $gatewayRows->isEmpty())
                                <div class="pc-empty">
                                    جدول <code dir="ltr">payment_gateways</code> هنوز ساخته یا مقداردهی نشده است. دستور <code dir="ltr">php artisan migrate</code> را اجرا کنید.
                                </div>
                            @else
                                <div class="pc-gw-toolbar">
                                    <div class="pc-gw-summary">
                                        <span class="pc-gw-stat">کل درگاه‌ها: <strong>{{ $gwTotalCount }}</strong></span>
                                        <span class="pc-gw-stat">درگاه‌های فعال: <strong>{{ $gwActiveCount }}</strong></span>
                                        <span class="pc-gw-stat">پیش‌فرض: <strong>{{ $gwDefaultRow?->title ?? 'تعیین‌نشده' }}</strong></span>
                                    </div>
                                    <div class="pc-gw-filters">
                                        <button type="button" class="pc-gw-filter-btn is-active js-pc-gw-filter" data-gw-filter="all">همه ({{ $gwTotalCount }})</button>
                                        <button type="button" class="pc-gw-filter-btn js-pc-gw-filter" data-gw-filter="active">فعال‌ها ({{ $gwActiveCount }})</button>
                                        <button type="button" class="pc-gw-filter-btn js-pc-gw-filter" data-gw-filter="configured">کد تنظیم‌شده</button>
                                    </div>
                                </div>

                                <div class="pc-gw-list" id="pcGwList">
                                    @foreach($gatewayRows as $gw)
                                        @php
                                            $gwDriver = (string) $gw->driver;
                                            $isSandboxGw = $gwDriver === 'sandbox';
                                            $hasApiKey = !empty($gw->api_key);
                                            $hasMerchant = !empty($gw->merchant_id);
                                            $isConfigured = $isSandboxGw || $hasMerchant || $hasApiKey;
                                            $apiInputId = 'pc_gw_api_' . $gwDriver;
                                            $monoText = strtoupper(substr($gwDriver, 0, 2));
                                        @endphp
                                        <div class="pc-gw-card {{ $gw->is_active ? 'is-active' : '' }}"
                                             data-gw-active="{{ $gw->is_active ? '1' : '0' }}"
                                             data-gw-configured="{{ $isConfigured ? '1' : '0' }}">
                                            <div class="pc-gw-head">
                                                <div class="pc-gw-title-wrap">
                                                    <span class="pc-gw-mono">{{ $monoText }}</span>
                                                    <span class="pc-gw-title">{{ $gw->title }}</span>
                                                    <span class="pc-gw-driver">{{ $gwDriver }}</span>
                                                    @if($gw->is_default)
                                                        <span class="pc-badge pc-badge-info">پیش‌فرض</span>
                                                    @endif
                                                    <span class="pc-gw-status-pill {{ $isConfigured ? 'is-ready' : 'is-missing' }}">
                                                        {{ $isConfigured ? 'آماده اتصال' : 'کد وارد نشده' }}
                                                    </span>
                                                </div>

                                                <div class="pc-gw-controls">
                                                    <label class="pc-gw-radio">
                                                        <input type="radio"
                                                               name="default_driver"
                                                               value="{{ $gwDriver }}"
                                                               @checked((bool) $gw->is_default)>
                                                        <span>درگاه پیش‌فرض</span>
                                                    </label>

                                                    @if(!$isSandboxGw)
                                                        <label class="pc-switch-label" for="pc_gw_sandbox_{{ $gwDriver }}">
                                                            <input type="hidden" name="gateways[{{ $gwDriver }}][is_sandbox]" value="0">
                                                            <input type="checkbox"
                                                                   class="pc-switch-input js-pc-switch"
                                                                   data-on="تست (Sandbox)"
                                                                   data-off="واقعی"
                                                                   id="pc_gw_sandbox_{{ $gwDriver }}"
                                                                   name="gateways[{{ $gwDriver }}][is_sandbox]"
                                                                   value="1"
                                                                   @checked((bool) $gw->is_sandbox)>
                                                            <span class="pc-switch-track"><span class="pc-switch-thumb"></span></span>
                                                            <span class="pc-switch-text">{{ $gw->is_sandbox ? 'تست (Sandbox)' : 'واقعی' }}</span>
                                                        </label>
                                                    @else
                                                        <input type="hidden" name="gateways[{{ $gwDriver }}][is_sandbox]" value="1">
                                                    @endif

                                                    <label class="pc-switch-label" for="pc_gw_active_{{ $gwDriver }}">
                                                        <input type="hidden" name="gateways[{{ $gwDriver }}][is_active]" value="0">
                                                        <input type="checkbox"
                                                               class="pc-switch-input js-pc-switch js-pc-gw-active-toggle"
                                                               data-on="فعال"
                                                               data-off="غیرفعال"
                                                               id="pc_gw_active_{{ $gwDriver }}"
                                                               name="gateways[{{ $gwDriver }}][is_active]"
                                                               value="1"
                                                               @checked((bool) $gw->is_active)>
                                                        <span class="pc-switch-track"><span class="pc-switch-thumb"></span></span>
                                                        <span class="pc-switch-text">{{ $gw->is_active ? 'فعال' : 'غیرفعال' }}</span>
                                                    </label>

                                                    <button type="button"
                                                            class="pc-btn pc-btn-outline js-pc-gw-test"
                                                            data-gw-driver="{{ $gwDriver }}"
                                                            style="padding:0.25rem 0.65rem;font-size:0.74rem;border-color:#cbd5e1;">
                                                        تست اتصال
                                                    </button>
                                                </div>
                                            </div>

                                            <div class="js-pc-gw-test-msg" id="pc_gw_test_{{ $gwDriver }}" style="display:none;margin-bottom:0.65rem;padding:0.45rem 0.7rem;border-radius:0.5rem;font-size:0.76rem;font-weight:600;border:1px solid transparent;"></div>

                                            <div class="pc-gw-fields">
                                                <div class="pc-gw-field">
                                                    <label for="pc_gw_merchant_{{ $gwDriver }}">کد پذیرنده (Merchant ID)</label>
                                                    <input type="text"
                                                           id="pc_gw_merchant_{{ $gwDriver }}"
                                                           name="gateways[{{ $gwDriver }}][merchant_id]"
                                                           value="{{ $gw->merchant_id ?? '' }}"
                                                           placeholder="{{ $isSandboxGw ? 'SANDBOX-LOCAL' : 'کد پذیرنده را وارد کنید' }}"
                                                           class="pc-input pc-input-ltr">
                                                </div>

                                                @if(!empty($gw->supports_terminal))
                                                    <div class="pc-gw-field">
                                                        <label for="pc_gw_terminal_{{ $gwDriver }}">شماره پایانه (Terminal ID)</label>
                                                        <input type="text"
                                                               id="pc_gw_terminal_{{ $gwDriver }}"
                                                               name="gateways[{{ $gwDriver }}][terminal_id]"
                                                               value="{{ $gw->terminal_id ?? '' }}"
                                                               placeholder="شماره ترمینال بانکی"
                                                               class="pc-input pc-input-ltr">
                                                    </div>
                                                @endif

                                                @if(!empty($gw->supports_username))
                                                    <div class="pc-gw-field">
                                                        <label for="pc_gw_user_{{ $gwDriver }}">نام کاربری (Username)</label>
                                                        <input type="text"
                                                               id="pc_gw_user_{{ $gwDriver }}"
                                                               name="gateways[{{ $gwDriver }}][username]"
                                                               value="{{ $gw->username ?? '' }}"
                                                               placeholder="نام کاربری درگاه"
                                                               class="pc-input pc-input-ltr">
                                                    </div>
                                                @endif

                                                @if(!empty($gw->supports_api_key))
                                                    <div class="pc-gw-field">
                                                        <label for="{{ $apiInputId }}">کلید امنیتی / رمز (API Key)</label>
                                                        <div class="pc-password-wrap">
                                                            <input type="password"
                                                                   id="{{ $apiInputId }}"
                                                                   name="gateways[{{ $gwDriver }}][api_key]"
                                                                   value=""
                                                                   placeholder="{{ $hasApiKey ? 'تنظیم شده (برای تغییر مقدار جدید بزنید)' : 'کلید API یا رمز درگاه را وارد کنید' }}"
                                                                   class="pc-input pc-input-ltr">
                                                            <button type="button"
                                                                    class="pc-password-toggle js-pc-eye"
                                                                    data-target="{{ $apiInputId }}"
                                                                    aria-label="نمایش یا مخفی‌سازی">
                                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                                            </button>
                                                        </div>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        @if($hasGatewaysTable && $gatewayRows->isNotEmpty())
                            <div class="pc-card-footer">
                                <input type="text"
                                       name="reason"
                                       class="pc-input pc-reason-input"
                                       placeholder="دلیل تغییر کد درگاه‌ها (اختیاری)...">
                                <button type="submit" class="pc-btn pc-btn-primary">
                                    ذخیره کدها و وضعیت درگاه‌ها
                                </button>
                            </div>
                        @endif
                    </form>
                @endif
            </div>
        @endforeach

        <!-- تب شرایط خرید پنل (احراز مشخصات خریدار، OTP و قوانین خرید) -->
        <div class="pc-panel"
             id="pc-panel-panel-purchase"
             data-pc-panel="panel-purchase"
             role="tabpanel"
             aria-labelledby="pc-tab-btn-panel-purchase">
            @php
                $pp = $panelPurchase ?? [];
                try {
                    if (empty($pp) && \Illuminate\Support\Facades\Schema::hasTable('platform_settings')) {
                        $rowsPp = \Illuminate\Support\Facades\DB::table('platform_settings')
                            ->where('scope', 'platform')
                            ->whereNull('scope_id')
                            ->where('group_name', 'panel_purchase')
                            ->pluck('setting_value', 'setting_key');
                        foreach ($rowsPp as $kPp => $vPp) {
                            $pp[$kPp] = $vPp;
                        }
                    }
                } catch (\Throwable) {}

                $ppBool = fn (string $k, bool $def): bool => array_key_exists($k, $pp)
                    ? filter_var($pp[$k], FILTER_VALIDATE_BOOLEAN)
                    : $def;

                $ppReqProfile = $ppBool('require_complete_profile', true);
                $ppReqMobile = $ppBool('require_mobile', true);
                $ppReqNational = $ppBool('require_national_code', false);
                $ppReqOtp = $ppBool('require_purchase_otp', true);
                $ppOtpChannel = (string) ($pp['otp_channel'] ?? 'auto');
                $ppOtpTtl = (int) ($pp['otp_ttl_seconds'] ?? 120);
                $ppOtpAttempts = (int) ($pp['otp_max_attempts'] ?? 5);
                $ppReqTerms = $ppBool('require_terms_acceptance', true);
                $ppMidcycleAddon = $ppBool('allow_midcycle_addon_upgrade', true);
                $ppTermsTitle = (string) ($pp['purchase_terms_title'] ?? 'شرایط و قوانین خرید و تمدید اشتراک پنل');
                $ppTermsText = (string) ($pp['purchase_terms_text'] ?? "۱. مسئولیت صحت مشخصات فردی ثبت‌شده (نام، نام خانوادگی و شماره تماس) بر عهده خریدار است.
۲. اشتراک و ظرفیت کاربران (پایه + کاربر اضافی) بلافاصله پس از تایید تراکنش بانکی فعال می‌شود.
۳. در صورت تمدید پیش از پایان دوره، مدت جدید به انتهای اعتبار فعلی اضافه خواهد شد.");

                $ppUpdateUrl = \Illuminate\Support\Facades\Route::has('admin.platform-config.panel-purchase.update')
                    ? route('admin.platform-config.panel-purchase.update')
                    : url('admin/platform-config/panel-purchase');
            @endphp

            <form action="{{ $ppUpdateUrl }}"
                  method="POST"
                  class="pc-card js-pc-dirty-form"
                  data-pc-tab-target="panel-purchase">
                @csrf
                @method('PUT')

                <div class="pc-card-header">
                    <div>
                        <h2 class="pc-card-title">شرایط خرید پنل، احراز مشخصات خریدار و تایید OTP</h2>
                        <p class="pc-card-desc">کنترل الزام تکمیل نام و نام خانوادگی، تایید کد یک‌بارمصرف هنگام خرید و قوانین اشتراک در صفحه خریدار</p>
                    </div>
                    <div class="pc-card-actions">
                        <a href="{{ url('admin/panels') }}" class="pc-btn pc-btn-outline">مدیریت پنل‌ها</a>
                        <button type="submit" class="pc-btn pc-btn-primary">ذخیره شرایط خرید پنل</button>
                    </div>
                </div>

                <div class="pc-card-body">
                    <div class="pc-auth-preview" style="margin-top:0;margin-bottom:1rem;background:#f8fafc;">
                        <div>
                            <div style="font-size:0.86rem;font-weight:700;color:#0f172a;">خلاصه سیاست‌های فعال در صفحه خرید (/panel/panels)</div>
                            <div style="font-size:0.75rem;color:#64748b;margin-top:0.15rem;">تغییرات بلافاصله قبل از اتصال خریدار به درگاه بانکی کنترل و اعمال می‌شوند.</div>
                        </div>
                        <div class="pc-auth-badges">
                            <span class="pc-badge {{ $ppReqProfile ? 'pc-badge-ok' : 'pc-badge-ban' }}">
                                {{ $ppReqProfile ? 'تکمیل نام و نام خانوادگی: اجباری' : 'تکمیل مشخصات: اختیاری' }}
                            </span>
                            <span class="pc-badge {{ $ppReqOtp ? 'pc-badge-info' : 'pc-badge-ban' }}">
                                {{ $ppReqOtp ? 'تایید کد یک‌بارمصرف (OTP): فعال' : 'تایید OTP خرید: غیرفعال' }}
                            </span>
                            <span class="pc-badge {{ $ppReqTerms ? 'pc-badge-ok' : 'pc-badge-ban' }}">
                                {{ $ppReqTerms ? 'پذیرش شرایط خرید: الزامی' : 'پذیرش شرایط: اختیاری' }}
                            </span>
                        </div>
                    </div>

                    <div class="pc-fields-grid">
                        <div class="pc-field-item">
                            <div class="pc-field-top">
                                <label class="pc-field-label" for="pc_pp_req_profile">الزام تکمیل نام و نام خانوادگی خریدار</label>
                                <span class="pc-field-key">require_complete_profile</span>
                            </div>
                            <label class="pc-switch-label" for="pc_pp_req_profile">
                                <input type="hidden" name="panel_purchase[require_complete_profile]" value="0">
                                <input type="checkbox" class="pc-switch-input js-pc-switch" id="pc_pp_req_profile" name="panel_purchase[require_complete_profile]" value="1" @checked($ppReqProfile)>
                                <span class="pc-switch-track"><span class="pc-switch-thumb"></span></span>
                                <span class="pc-switch-text">{{ $ppReqProfile ? 'فعال' : 'غیرفعال' }}</span>
                            </label>
                            <div class="pc-field-help">در صورت ناقص بودن نام و نام خانوادگی، خریدار پیش از پرداخت به فرم تکمیل سریع هدایت می‌شود.</div>
                        </div>

                        <div class="pc-field-item">
                            <div class="pc-field-top">
                                <label class="pc-field-label" for="pc_pp_req_mobile">الزام داشتن شماره موبایل معتبر</label>
                                <span class="pc-field-key">require_mobile</span>
                            </div>
                            <label class="pc-switch-label" for="pc_pp_req_mobile">
                                <input type="hidden" name="panel_purchase[require_mobile]" value="0">
                                <input type="checkbox" class="pc-switch-input js-pc-switch" id="pc_pp_req_mobile" name="panel_purchase[require_mobile]" value="1" @checked($ppReqMobile)>
                                <span class="pc-switch-track"><span class="pc-switch-thumb"></span></span>
                                <span class="pc-switch-text">{{ $ppReqMobile ? 'فعال' : 'غیرفعال' }}</span>
                            </label>
                            <div class="pc-field-help">موبایل برای صدور فاکتور رسمی و ارسال کد تایید خرید الزامی خواهد بود.</div>
                        </div>

                        <div class="pc-field-item">
                            <div class="pc-field-top">
                                <label class="pc-field-label" for="pc_pp_req_national">الزام ثبت کد ملی / شناسه ملی</label>
                                <span class="pc-field-key">require_national_code</span>
                            </div>
                            <label class="pc-switch-label" for="pc_pp_req_national">
                                <input type="hidden" name="panel_purchase[require_national_code]" value="0">
                                <input type="checkbox" class="pc-switch-input js-pc-switch" id="pc_pp_req_national" name="panel_purchase[require_national_code]" value="1" @checked($ppReqNational)>
                                <span class="pc-switch-track"><span class="pc-switch-thumb"></span></span>
                                <span class="pc-switch-text">{{ $ppReqNational ? 'فعال' : 'غیرفعال' }}</span>
                            </label>
                            <div class="pc-field-help">در صورت فعال‌سازی، ثبت کد ملی ۱۰ رقمی در مشخصات خریدار اجباری می‌شود.</div>
                        </div>

                        <div class="pc-field-item">
                            <div class="pc-field-top">
                                <label class="pc-field-label" for="pc_pp_req_otp">الزام تایید کد یک‌بارمصرف (OTP) هنگام خرید</label>
                                <span class="pc-field-key">require_purchase_otp</span>
                            </div>
                            <label class="pc-switch-label" for="pc_pp_req_otp">
                                <input type="hidden" name="panel_purchase[require_purchase_otp]" value="0">
                                <input type="checkbox" class="pc-switch-input js-pc-switch" id="pc_pp_req_otp" name="panel_purchase[require_purchase_otp]" value="1" @checked($ppReqOtp)>
                                <span class="pc-switch-track"><span class="pc-switch-thumb"></span></span>
                                <span class="pc-switch-text">{{ $ppReqOtp ? 'فعال' : 'غیرفعال' }}</span>
                            </label>
                            <div class="pc-field-help">قبل از ارسال به درگاه پرداخت، کد ۶ رقمی یک‌بارمصرف برای خریدار ارسال و تایید می‌شود.</div>
                        </div>

                        <div class="pc-field-item">
                            <div class="pc-field-top">
                                <label class="pc-field-label" for="pc_pp_otp_channel">کانال ارسال کد تایید خرید</label>
                                <span class="pc-field-key">otp_channel</span>
                            </div>
                            <select name="panel_purchase[otp_channel]" id="pc_pp_otp_channel" class="pc-select">
                                <option value="auto" @selected($ppOtpChannel === 'auto')>خودکار (پیامک / ایمیل + تست لوکال)</option>
                                <option value="sms" @selected($ppOtpChannel === 'sms')>پیامک (SMS)</option>
                                <option value="email" @selected($ppOtpChannel === 'email')>ایمیل</option>
                            </select>
                            <div class="pc-field-help">در محیط تست محلی کد تایید به‌صورت امن داخل پنجره تایید نمایش داده می‌شود.</div>
                        </div>

                        <div class="pc-field-item">
                            <div class="pc-field-top">
                                <label class="pc-field-label" for="pc_pp_otp_ttl">اعتبار کد OTP (ثانیه) و سقف تلاش</label>
                                <span class="pc-field-key">otp_ttl_seconds / max_attempts</span>
                            </div>
                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.5rem;">
                                <input type="number" min="30" max="600" id="pc_pp_otp_ttl" name="panel_purchase[otp_ttl_seconds]" value="{{ $ppOtpTtl }}" class="pc-input pc-input-ltr pc-tabular" title="مدت اعتبار (ثانیه)">
                                <input type="number" min="1" max="10" name="panel_purchase[otp_max_attempts]" value="{{ $ppOtpAttempts }}" class="pc-input pc-input-ltr pc-tabular" title="سقف تلاش">
                            </div>
                            <div class="pc-field-help">پیش‌فرض: ۱۲۰ ثانیه اعتبار و حداکثر ۵ تلاش اشتباه.</div>
                        </div>

                        <div class="pc-field-item">
                            <div class="pc-field-top">
                                <label class="pc-field-label" for="pc_pp_req_terms">الزام تیک پذیرش شرایط خرید</label>
                                <span class="pc-field-key">require_terms_acceptance</span>
                            </div>
                            <label class="pc-switch-label" for="pc_pp_req_terms">
                                <input type="hidden" name="panel_purchase[require_terms_acceptance]" value="0">
                                <input type="checkbox" class="pc-switch-input js-pc-switch" id="pc_pp_req_terms" name="panel_purchase[require_terms_acceptance]" value="1" @checked($ppReqTerms)>
                                <span class="pc-switch-track"><span class="pc-switch-thumb"></span></span>
                                <span class="pc-switch-text">{{ $ppReqTerms ? 'فعال' : 'غیرفعال' }}</span>
                            </label>
                        </div>

                        <div class="pc-field-item">
                            <div class="pc-field-top">
                                <label class="pc-field-label" for="pc_pp_midcycle">خرید کاربر اضافی در میانه دوره</label>
                                <span class="pc-field-key">allow_midcycle_addon_upgrade</span>
                            </div>
                            <label class="pc-switch-label" for="pc_pp_midcycle">
                                <input type="hidden" name="panel_purchase[allow_midcycle_addon_upgrade]" value="0">
                                <input type="checkbox" class="pc-switch-input js-pc-switch" id="pc_pp_midcycle" name="panel_purchase[allow_midcycle_addon_upgrade]" value="1" @checked($ppMidcycleAddon)>
                                <span class="pc-switch-track"><span class="pc-switch-thumb"></span></span>
                                <span class="pc-switch-text">{{ $ppMidcycleAddon ? 'فعال' : 'غیرفعال' }}</span>
                            </label>
                        </div>

                        <div class="pc-field-item">
                            <div class="pc-field-top">
                                <label class="pc-field-label" for="pc_pp_terms_title">عنوان قوانین خرید</label>
                                <span class="pc-field-key">purchase_terms_title</span>
                            </div>
                            <input type="text" id="pc_pp_terms_title" name="panel_purchase[purchase_terms_title]" value="{{ $ppTermsTitle }}" class="pc-input">
                        </div>

                        <div class="pc-field-item is-wide">
                            <div class="pc-field-top">
                                <label class="pc-field-label" for="pc_pp_terms_text">متن شرایط و قوانین خرید پنل (نمایش برای خریدار)</label>
                                <span class="pc-field-key">purchase_terms_text</span>
                            </div>
                            <textarea id="pc_pp_terms_text" name="panel_purchase[purchase_terms_text]" rows="4" class="pc-textarea">{{ $ppTermsText }}</textarea>
                            <div class="pc-field-help">این متن در مودال قوانین خرید و تایید نهایی خریدار در صفحه <code>/panel/panels</code> نمایش داده می‌شود.</div>
                        </div>
                    </div>
                </div>

                <div class="pc-card-footer">
                    <input type="text" name="reason" class="pc-input pc-reason-input" placeholder="دلیل تغییر شرایط خرید پنل (اختیاری)...">
                    <button type="submit" class="pc-btn pc-btn-primary">ذخیره شرایط خرید پنل</button>
                </div>
            </form>
        </div>

        <!-- تب سیاست‌های ثبت‌نام (۳ فیلد در هر ردیف + نام فارسی فیلدها) -->
        <div class="pc-panel"
             id="pc-panel-policy"
             data-pc-panel="policy"
             role="tabpanel"
             aria-labelledby="pc-tab-btn-policy">
            @php
                $policyUpdateUrl = \Illuminate\Support\Facades\Route::has('admin.platform-config.registration-fields.update')
                    ? route('admin.platform-config.registration-fields.update')
                    : route('admin.platform-config.settings.update', 'registration');
            @endphp
            <form action="{{ $policyUpdateUrl }}"
                  method="POST"
                  class="pc-card js-pc-dirty-form"
                  data-pc-tab-target="policy">
                @csrf
                @method('PUT')

                <div class="pc-card-header">
                    <div>
                        <h2 class="pc-card-title">سیاست‌ها و فیلدهای ثبت‌نام کاربران</h2>
                        <p class="pc-card-desc">وضعیت اجباری، اختیاری یا مخفی بودن، ترتیب نمایش هر فیلد و حداقل طول رمز عبور را مستقیماً ویرایش و ذخیره کنید.</p>
                    </div>
                    <button type="submit" class="pc-btn pc-btn-primary">ذخیره سیاست‌های ثبت‌نام</button>
                </div>

                @php
                    $policyPasswordMin = max(4, min(64, (int) ($values['security']['password_min'] ?? 10)));
                @endphp
                <div style="margin: 1rem 1.25rem 0; padding: 0.9rem 1.1rem; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 0.65rem; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.85rem;">
                    <div>
                        <label for="pc_policy_password_min" class="pc-policy-title" style="display: block;">حداقل طول رمز عبور (تعداد نویسه)</label>
                        <div class="pc-field-help" style="margin-top: 0.15rem;">در فرم ثبت‌نام (<code>/register</code>) و بازیابی رمز عبور نمایش داده و اعمال می‌شود (همگام با بخش ۳. امنیت و نشست‌ها).</div>
                    </div>
                    <div style="display: inline-flex; align-items: center; gap: 0.5rem;">
                        <input type="number"
                               id="pc_policy_password_min"
                               name="password_min"
                               value="{{ $policyPasswordMin }}"
                               min="4"
                               max="64"
                               class="pc-input pc-input-ltr pc-tabular"
                               style="width: 82px; text-align: center; font-weight: 700;">
                        <span style="font-size: 0.8rem; font-weight: 600; color: #475569;">نویسه</span>
                    </div>
                </div>

                @if(!empty($registrationFields) && count($registrationFields) > 0)
                    <div class="pc-policy-grid">
                        @foreach($registrationFields as $field)
                            @php
                                $fieldKey = $field->field_key ?? $field->field_name ?? '';
                                $fieldTitle = $field->field_label
                                    ?? $field->label
                                    ?? $field->title
                                    ?? ($registrationFieldLabels[$fieldKey] ?? $fieldKey);
                                $rawState = $field->state ?? 'optional';
                                $fieldState = $rawState instanceof \BackedEnum ? $rawState->value : (string)$rawState;
                            @endphp
                            <div class="pc-policy-item">
                                <div class="pc-policy-head">
                                    <span class="pc-policy-title">{{ $fieldTitle }}</span>
                                    <code class="pc-field-key">{{ $fieldKey }}</code>
                                </div>
                                <div class="pc-policy-controls">
                                    <select name="fields[{{ $fieldKey }}][state]" class="pc-select" aria-label="وضعیت {{ $fieldTitle }}">
                                        <option value="required" @selected($fieldState === 'required')>اجباری</option>
                                        <option value="optional" @selected($fieldState === 'optional')>اختیاری</option>
                                        <option value="hidden" @selected($fieldState === 'hidden')>مخفی</option>
                                    </select>
                                    <label class="pc-policy-order-wrap">
                                        <span>ترتیب:</span>
                                        <input type="number"
                                               name="fields[{{ $fieldKey }}][sort_order]"
                                               value="{{ $field->sort_order ?? 0 }}"
                                               min="0"
                                               class="pc-input pc-input-ltr pc-tabular"
                                               style="width: 60px; text-align: center;">
                                    </label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="pc-empty">هیچ سیاست ثبت‌نامی تعریف نشده است.</div>
                @endif

                @if(!empty($registrationFields) && count($registrationFields) > 0)
                    <div class="pc-card-footer" style="justify-content: flex-end;">
                        <button type="submit" class="pc-btn pc-btn-primary">ذخیره سیاست‌های ثبت‌نام</button>
                    </div>
                @endif
            </form>
        </div>

        <!-- تب تاریخچه تغییرات -->
        <div class="pc-panel"
             id="pc-panel-audit"
             data-pc-panel="audit"
             role="tabpanel"
             aria-labelledby="pc-tab-btn-audit">
            <div class="pc-card">
                <div class="pc-card-header">
                    <div>
                        <h2 class="pc-card-title">تاریخچه و لاگ تغییرات سیستم</h2>
                        <p class="pc-card-desc">مرور سوابق ویرایش پارامترها، کاربر انجام‌دهنده و مقادیر قبل و بعد</p>
                    </div>
                    <div>
                        <input type="search"
                               id="pcAuditSearch"
                               class="pc-input pc-search-input"
                               placeholder="جست‌وجو در کلید، کاربر یا مقدار...">
                    </div>
                </div>

                <div class="pc-table-wrap">
                    <table class="pc-table" id="pcAuditTable">
                        <thead>
                            <tr>
                                <th>زمان ثبت</th>
                                <th>کاربر</th>
                                <th>کلید پارامتر</th>
                                <th>مقدار قبلی</th>
                                <th>مقدار جدید</th>
                                <th>دلیل تغییر</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($auditLogs ?? [] as $log)
                                @php
                                    $oldValDisplay = $log->old_value_masked ?? $log->old_value ?? '—';
                                    $newValDisplay = $log->new_value_masked ?? $log->new_value ?? '—';
                                    $actorDisplay = $log->actor_id ?? $log->user_id ?? 'سیستم';
                                    $logJalali = '—';
                                    if ($log->created_at) {
                                        if (class_exists(\App\Modules\Panels\Models\PanelRules::class)) {
                                            $logJalali = \App\Modules\Panels\Models\PanelRules::toJalali($log->created_at, true);
                                        } else {
                                            $dt = $log->created_at->copy()->timezone('Asia/Tehran');
                                            [$gy, $gm, $gd] = [(int) $dt->format('Y'), (int) $dt->format('n'), (int) $dt->format('j')];
                                            $gdm = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
                                            $gy2 = $gm > 2 ? $gy + 1 : $gy;
                                            $days = 355666 + (365 * $gy) + intdiv($gy2 + 3, 4) - intdiv($gy2 + 99, 100) + intdiv($gy2 + 399, 400) + $gd + ($gdm[$gm - 1] ?? 0);
                                            $jy = -1595 + (33 * intdiv($days, 12053));
                                            $days %= 12053;
                                            $jy += 4 * intdiv($days, 1461);
                                            $days %= 1461;
                                            if ($days > 365) { $jy += intdiv($days - 1, 365); $days = ($days - 1) % 365; }
                                            $jm = $days < 186 ? 1 + intdiv($days, 31) : 7 + intdiv($days - 186, 30);
                                            $jd = $days < 186 ? 1 + ($days % 31) : 1 + (($days - 186) % 30);
                                            $logJalali = sprintf('%04d/%02d/%02d %s', $jy, $jm, $jd, $dt->format('H:i'));
                                        }
                                    }
                                @endphp
                                <tr>
                                    <td class="pc-tabular" style="color: #64748b; white-space: nowrap; direction: ltr; text-align: right;">
                                        {{ $logJalali }}
                                    </td>
                                    <td>{{ $actorDisplay }}</td>
                                    <td><code class="pc-field-key">{{ $log->group_name ?? $log->group_key }}.{{ $log->setting_key }}</code></td>
                                    <td><span class="pc-diff-old">{{ Str::limit((string) $oldValDisplay, 28) }}</span></td>
                                    <td><span class="pc-diff-new">{{ Str::limit((string) $newValDisplay, 28) }}</span></td>
                                    <td>{{ $log->reason ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="pc-empty">هیچ لاگ یا تاریخچه تغییری ثبت نشده است.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- تب نمای کلی و ممیزی پروژه (خواندن وضعیت زنده از دیتابیس و هسته) -->
        <div class="pc-panel"
             id="pc-panel-overview"
             data-pc-panel="overview"
             role="tabpanel"
             aria-labelledby="pc-tab-btn-overview">
            @php
                $safeCount = function (string $table): int {
                    try {
                        return \Illuminate\Support\Facades\Schema::hasTable($table)
                            ? \Illuminate\Support\Facades\DB::table($table)->count()
                            : 0;
                    } catch (\Throwable) {
                        return 0;
                    }
                };
                $hasCol = function (string $table, string $col): bool {
                    try {
                        return \Illuminate\Support\Facades\Schema::hasTable($table)
                            && \Illuminate\Support\Facades\Schema::hasColumn($table, $col);
                    } catch (\Throwable) {
                        return false;
                    }
                };

                $wsCount = $safeCount('core_workspaces');
                $permCount = $safeCount('core_permissions');
                $roleCount = $safeCount('core_roles');
                $corePlansCount = $safeCount('core_plans');
                $psPlansCount = $safeCount('ps_plans');
                $panelDefCount = $safeCount('panel_definitions');
                $hasContract = interface_exists(\Sazeh\Core\Contracts\PlatformSettingsContract::class);
                $hasAdapter = class_exists(\Saas\PlatformConfig\Adapters\PlatformSettingsAdapter::class);
                $hasRegisterGuard = class_exists(\Sazeh\Core\Http\Middleware\EnsureRegistrationOpen::class);
                $plansUnified = $hasCol('ps_plans', 'core_plan_id') && $hasCol('panel_definitions', 'core_plan_id');
                $regModeNow = config('sazeh.registration.mode', 'closed');
            @endphp

            <div class="pc-kpi-grid">
                <div class="pc-kpi-card">
                    <div class="pc-kpi-label">فضاهای کاری ثبت‌شده</div>
                    <div class="pc-kpi-val">{{ $wsCount }}</div>
                    <div class="pc-kpi-sub">{{ $roleCount }} نقش · {{ $permCount }} مجوز RBAC</div>
                </div>
                <div class="pc-kpi-card">
                    <div class="pc-kpi-label">گروه‌های تنظیمات پلتفرم</div>
                    <div class="pc-kpi-val">{{ count($groups ?? []) }}</div>
                    <div class="pc-kpi-sub">{{ count($registrationFields ?? []) }} فیلد سیاست ثبت‌نام</div>
                </div>
                <div class="pc-kpi-card">
                    <div class="pc-kpi-label">وضعیت یکتاسازی پلن‌ها</div>
                    <div class="pc-kpi-val">{{ $corePlansCount }}</div>
                    <div class="pc-kpi-sub">
                        ps_plans: {{ $psPlansCount }} · panels: {{ $panelDefCount }}
                    </div>
                </div>
                <div class="pc-kpi-card">
                    <div class="pc-kpi-label">وضعیت ثبت‌نام عمومی (/register)</div>
                    <div class="pc-kpi-val" style="font-size:1.05rem;">
                        {{ $regModeNow === 'public' ? 'آزاد (public)' : 'بسته (closed)' }}
                    </div>
                    <div class="pc-kpi-sub">
                        {{ $hasRegisterGuard ? 'گارد EnsureRegistrationOpen فعال است' : 'EnsureRegistrationOpen نصب نشده' }}
                    </div>
                </div>
            </div>

            <div class="pc-card" style="margin-bottom: 1rem;">
                <div class="pc-card-header">
                    <div>
                        <h2 class="pc-card-title">گزارش زنده ممیزی معماری سه‌لایه (Sazeh Platform)</h2>
                        <p class="pc-card-desc">بررسی خودکار فایل‌های هسته، مهاجرت پلن‌ها و کنترل دسترسی مستقیم روی این سرور</p>
                    </div>
                </div>
                <div class="pc-card-body">
                    <div class="pc-layers-grid">
                        <div class="pc-layer-box" style="border-right-color: #2563eb;">
                            <div style="font-weight:700;font-size:0.9rem;margin-bottom:0.35rem;">۱. Sazeh Core</div>
                            <div style="font-size:0.78rem;color:#475569;line-height:1.6;">
                                هویت، RBAC، Workspace و AuthorizePage.
                                <br>قرارداد تنظیمات:
                                <strong style="color:{{ ($hasContract && $hasAdapter) ? '#059669' : '#b45309' }}">
                                    {{ ($hasContract && $hasAdapter) ? 'متصل به PlatformSettingsContract' : 'نیازمند کپی فایل Contract/Adapter' }}
                                </strong>
                            </div>
                        </div>
                        <div class="pc-layer-box" style="border-right-color: #059669;">
                            <div style="font-weight:700;font-size:0.9rem;margin-bottom:0.35rem;">۲. SaaS Platform</div>
                            <div style="font-size:0.78rem;color:#475569;line-height:1.6;">
                                پلن‌ها، اشتراک، سایت‌ها و فاکتور.
                                <br>کلید مرجع <code dir="ltr">core_plan_id</code>:
                                <strong style="color:{{ $plansUnified ? '#059669' : '#b45309' }}">
                                    {{ $plansUnified ? 'یکپارچه شده' : 'نیازمند اجرای migrate' }}
                                </strong>
                            </div>
                        </div>
                        <div class="pc-layer-box" style="border-right-color: #d97706;">
                            <div style="font-weight:700;font-size:0.9rem;margin-bottom:0.35rem;">۳. Security & Plugins</div>
                            <div style="font-size:0.78rem;color:#475569;line-height:1.6;">
                                گارد <code dir="ltr">EnsureRegistrationOpen</code>:
                                <strong style="color:{{ $hasRegisterGuard ? '#059669' : '#b45309' }}">
                                    {{ $hasRegisterGuard ? 'شناسایی شد (آماده HTTP 403)' : 'کلاس میدل‌ویر یافت نشد' }}
                                </strong>
                            </div>
                        </div>
                    </div>

                    <div class="pc-audit-row">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:0.5rem;">
                            <strong style="font-size:0.84rem;">گام ۱ · معکوس‌سازی وابستگی Core و Platform Settings</strong>
                            <span class="pc-badge {{ ($hasContract && $hasAdapter) ? 'pc-badge-ok' : 'pc-badge-ban' }}">
                                {{ ($hasContract && $hasAdapter) ? 'نصب‌شده' : 'ناقص' }}
                            </span>
                        </div>
                        <p style="margin:0.35rem 0 0;font-size:0.77rem;color:#475569;">
                            کلاس <code dir="ltr">PlatformSettingsContract</code> در هسته و <code dir="ltr">PlatformSettingsAdapter</code> در ماژول تنظیمات.
                        </p>
                    </div>

                    <div class="pc-audit-row">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:0.5rem;">
                            <strong style="font-size:0.84rem;">گام ۲ · یکتاسازی ۳ جدول پلن (core_plans / ps_plans / panel_definitions)</strong>
                            <span class="pc-badge {{ $plansUnified ? 'pc-badge-ok' : 'pc-badge-ban' }}">
                                {{ $plansUnified ? 'اجراشده در دیتابیس' : 'اجرا نشده' }}
                            </span>
                        </div>
                        <p style="margin:0.35rem 0 0;font-size:0.77rem;color:#475569;">
                            تعداد رکوردهای <code dir="ltr">core_plans</code>: {{ $corePlansCount }} | <code dir="ltr">ps_plans</code>: {{ $psPlansCount }} | <code dir="ltr">panel_definitions</code>: {{ $panelDefCount }}
                        </p>
                    </div>

                    <div class="pc-audit-row" style="margin-bottom:0;">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:0.5rem;">
                            <strong style="font-size:0.84rem;">گام ۳ · مسدودسازی مستقیم GET و POST /register با EnsureRegistrationOpen</strong>
                            <span class="pc-badge {{ $hasRegisterGuard ? 'pc-badge-ok' : 'pc-badge-ban' }}">
                                {{ $hasRegisterGuard ? 'آماده اعمال روی روت' : 'فایل یافت نشد' }}
                            </span>
                        </div>
                        <p style="margin:0.35rem 0 0;font-size:0.77rem;color:#475569;">
                            هنگام <code dir="ltr">closed</code> تمام درخواست‌های مستقیم <code dir="ltr">GET/POST /register</code> با کد <code dir="ltr">403</code> متوقف می‌شوند.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    (function () {
        const STORAGE_KEY = 'platform_config_active_tab';
        const SERVER_INITIAL_TAB = @json($initialTab ?? null);
        const tabButtons = document.querySelectorAll('#pcTabList [data-pc-tab]');
        const tabPanels = document.querySelectorAll('#pcTabPanels [data-pc-panel]');

        function activateTab(tabKey, saveState) {
            let found = false;
            tabButtons.forEach(function (btn) {
                const match = btn.getAttribute('data-pc-tab') === tabKey;
                btn.classList.toggle('is-active', match);
                btn.setAttribute('aria-selected', match ? 'true' : 'false');
                if (match) found = true;
            });

            if (!found && tabButtons.length > 0) {
                const firstKey = tabButtons[0].getAttribute('data-pc-tab');
                return activateTab(firstKey, false);
            }

            tabPanels.forEach(function (panel) {
                const match = panel.getAttribute('data-pc-panel') === tabKey;
                panel.classList.toggle('is-active', match);
            });

            if (saveState) {
                try {
                    localStorage.setItem(STORAGE_KEY, tabKey);
                    history.replaceState(null, '', '#' + tabKey);
                } catch (e) {}
            }
        }

        tabButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                activateTab(btn.getAttribute('data-pc-tab'), true);
            });
        });

        let initialKey = SERVER_INITIAL_TAB || null;
        if (!initialKey && window.location.hash) {
            initialKey = window.location.hash.replace('#', '');
        } else if (!initialKey) {
            try { initialKey = localStorage.getItem(STORAGE_KEY); } catch (e) {}
        }
        if (initialKey) {
            activateTab(initialKey, false);
        }

        document.querySelectorAll('.js-pc-dirty-form').forEach(function (form) {
            const tabKey = form.getAttribute('data-pc-tab-target');
            const tabBtn = document.querySelector('#pcTabList [data-pc-tab="' + tabKey + '"]');
            if (!tabBtn) return;
            form.addEventListener('input', function () { tabBtn.classList.add('is-dirty'); });
            form.addEventListener('change', function () { tabBtn.classList.add('is-dirty'); });
        });

        document.querySelectorAll('.js-pc-switch').forEach(function (checkbox) {
            checkbox.addEventListener('change', function () {
                const textEl = checkbox.parentElement.querySelector('.pc-switch-text');
                const onText = checkbox.getAttribute('data-on') || 'فعال';
                const offText = checkbox.getAttribute('data-off') || 'غیرفعال';
                if (textEl) textEl.textContent = checkbox.checked ? onText : offText;
                if (checkbox.classList.contains('js-pc-gw-active-toggle')) {
                    const card = checkbox.closest('.pc-gw-card');
                    if (card) {
                        card.classList.toggle('is-active', checkbox.checked);
                        card.setAttribute('data-gw-active', checkbox.checked ? '1' : '0');
                    }
                }
            });
        });

        document.querySelectorAll('.js-pc-gw-filter').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.querySelectorAll('.js-pc-gw-filter').forEach(function (b) { b.classList.remove('is-active'); });
                btn.classList.add('is-active');
                const mode = btn.getAttribute('data-gw-filter');
                document.querySelectorAll('#pcGwList .pc-gw-card').forEach(function (card) {
                    const isActive = card.getAttribute('data-gw-active') === '1';
                    const isConfigured = card.getAttribute('data-gw-configured') === '1';
                    let show = true;
                    if (mode === 'active') show = isActive;
                    if (mode === 'configured') show = isConfigured;
                    card.style.display = show ? '' : 'none';
                });
            });
        });

        document.querySelectorAll('.js-pc-eye').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const input = document.getElementById(btn.getAttribute('data-target'));
                if (!input) return;
                input.type = input.type === 'password' ? 'text' : 'password';
            });
        });

        const auditSearch = document.getElementById('pcAuditSearch');
        const auditTable = document.getElementById('pcAuditTable');
        if (auditSearch && auditTable) {
            auditSearch.addEventListener('input', function () {
                const q = auditSearch.value.trim().toLowerCase();
                auditTable.querySelectorAll('tbody tr').forEach(function (row) {
                    if (row.querySelector('.pc-empty')) return;
                    row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
                });
            });
        }

        const pubRegInput = document.getElementById('pc_setting_auth_public_registration');
        const loginMethodSelect = document.getElementById('pc_setting_auth_login_method');
        const regLinkBadge = document.getElementById('pcPreviewRegLinkBadge');
        const directRegBadge = document.getElementById('pcPreviewDirectRegBadge');
        const otpBadge = document.getElementById('pcPreviewOtpBadge');

        function refreshAuthPreview() {
            if (pubRegInput && regLinkBadge && directRegBadge) {
                const on = !!pubRegInput.checked;
                regLinkBadge.className = 'pc-badge ' + (on ? 'pc-badge-ok' : 'pc-badge-ban');
                regLinkBadge.textContent = on ? 'لینک ثبت‌نام در /login نمایش داده می‌شود' : 'لینک ثبت‌نام در /login مخفی است';
                directRegBadge.className = 'pc-badge ' + (on ? 'pc-badge-ok' : 'pc-badge-ban');
                directRegBadge.textContent = on ? 'GET/POST /register: باز (200)' : 'GET/POST /register: مسدود (403)';
            }
            if (loginMethodSelect && otpBadge) {
                const val = String(loginMethodSelect.value || '').toLowerCase();
                const otpOn = val.includes('otp') || val === 'both' || val === 'all';
                otpBadge.className = 'pc-badge ' + (otpOn ? 'pc-badge-info' : 'pc-badge-ban');
                otpBadge.textContent = otpOn ? 'تب ورود با کد پیامکی: فعال' : 'تب ورود با کد پیامکی: غیرفعال';
            }
        }
        if (pubRegInput) pubRegInput.addEventListener('change', refreshAuthPreview);
        if (loginMethodSelect) loginMethodSelect.addEventListener('change', refreshAuthPreview);

        const gwTestUrl = @json(\Illuminate\Support\Facades\Route::has('admin.platform-config.gateways.test') ? route('admin.platform-config.gateways.test') : url('admin/platform-config/gateways/test'));
        const csrfTokenMeta = document.querySelector('meta[name="csrf-token"]');
        const csrfToken = csrfTokenMeta ? csrfTokenMeta.getAttribute('content') : @json(csrf_token());

        document.querySelectorAll('.js-pc-gw-test').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const driver = btn.getAttribute('data-gw-driver');
                const msgBox = document.getElementById('pc_gw_test_' + driver);
                if (!driver || !msgBox) return;

                btn.disabled = true;
                const origText = btn.textContent;
                btn.textContent = 'در حال بررسی...';
                msgBox.style.display = 'block';
                msgBox.style.background = '#f8fafc';
                msgBox.style.borderColor = '#e2e8f0';
                msgBox.style.color = '#475569';
                msgBox.textContent = 'در حال تست اتصال و بررسی کدهای درگاه...';

                fetch(gwTestUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({ driver: driver })
                })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    const ok = !!(res && res.ok);
                    msgBox.style.background = ok ? '#ecfdf5' : '#fef2f2';
                    msgBox.style.borderColor = ok ? '#a7f3d0' : '#fecaca';
                    msgBox.style.color = ok ? '#065f46' : '#991b1b';
                    msgBox.textContent = (res && res.message) ? res.message : (ok ? 'اتصال با موفقیت برقرار شد.' : 'خطا در تست اتصال درگاه.');
                })
                .catch(function () {
                    msgBox.style.background = '#fef2f2';
                    msgBox.style.borderColor = '#fecaca';
                    msgBox.style.color = '#991b1b';
                    msgBox.textContent = 'خطا در برقراری ارتباط با سرور برای تست درگاه.';
                })
                .finally(function () {
                    btn.disabled = false;
                    btn.textContent = origText;
                });
            });
        });

        function syncImagePreview(inputEl, srcOverride) {
            if (!inputEl) return;
            const id = inputEl.id;
            const previewImg = document.getElementById(id + '_preview');
            const emptySvg = document.getElementById(id + '_empty');
            const clearBtn = document.querySelector('.js-pc-image-clear[data-target-input="' + id + '"]');
            const src = typeof srcOverride === 'string' ? srcOverride : (inputEl.value || '').trim();

            if (previewImg) {
                if (src !== '') {
                    previewImg.src = src;
                    previewImg.style.display = 'block';
                } else {
                    previewImg.removeAttribute('src');
                    previewImg.style.display = 'none';
                }
            }
            if (emptySvg) {
                emptySvg.style.display = src !== '' ? 'none' : 'block';
            }
            if (clearBtn) {
                clearBtn.style.display = src !== '' ? 'inline-flex' : 'none';
            }
            if (id === 'pc_setting_auth_login_right_image_url' && src !== '') {
                const rightVisualSelect = document.getElementById('pc_setting_auth_login_right_visual');
                if (rightVisualSelect && rightVisualSelect.value !== 'custom') {
                    rightVisualSelect.value = 'custom';
                }
            }
        }

        document.querySelectorAll('.js-pc-image-file').forEach(function (fileInput) {
            fileInput.addEventListener('change', function () {
                const file = fileInput.files && fileInput.files[0];
                const targetId = fileInput.getAttribute('data-target-input');
                const textInput = targetId ? document.getElementById(targetId) : null;
                if (!file || !textInput) return;

                const reader = new FileReader();
                reader.onload = function () {
                    if (typeof reader.result === 'string') {
                        syncImagePreview(textInput, reader.result);
                    }
                };
                reader.readAsDataURL(file);
            });
        });

        document.querySelectorAll('[data-pc-image-input]').forEach(function (textInput) {
            textInput.addEventListener('input', function () {
                syncImagePreview(textInput);
            });
        });

        document.querySelectorAll('.js-pc-image-clear').forEach(function (clearBtn) {
            clearBtn.addEventListener('click', function () {
                const targetId = clearBtn.getAttribute('data-target-input');
                const textInput = targetId ? document.getElementById(targetId) : null;
                const fileInput = document.querySelector('.js-pc-image-file[data-target-input="' + targetId + '"]');
                if (fileInput) fileInput.value = '';
                if (textInput) {
                    textInput.value = '';
                    syncImagePreview(textInput, '');
                }
            });
        });

        function updateRoleColorPreviews() {
            const ownerPriEl = document.getElementById('pc_setting_general_owner_primary_color');
            const ownerSideEl = document.getElementById('pc_setting_general_owner_sidebar_color');
            const buyerPriEl = document.getElementById('pc_setting_general_buyer_primary_color');
            const buyerSideEl = document.getElementById('pc_setting_general_buyer_sidebar_color');
            const userPriEl = document.getElementById('pc_setting_general_user_primary_color');
            const userSideEl = document.getElementById('pc_setting_general_user_sidebar_color');

            const isValidHex = (v) => /^#[0-9a-fA-F]{6}$/.test((v || '').trim());

            if (ownerPriEl && isValidHex(ownerPriEl.value)) {
                const c = ownerPriEl.value.trim();
                const pill = document.getElementById('pcPrevOwnerPill');
                const btn = document.getElementById('pcPrevOwnerBtn');
                const code = document.getElementById('pcPrevOwnerCode');
                if (pill) pill.style.background = c;
                if (btn) btn.style.background = c;
                if (code) code.textContent = c;
            }
            if (ownerSideEl && isValidHex(ownerSideEl.value)) {
                const s = ownerSideEl.value.trim();
                const side = document.getElementById('pcPrevOwnerSide');
                if (side) side.style.background = s;
            }
            if (buyerPriEl && isValidHex(buyerPriEl.value)) {
                const c = buyerPriEl.value.trim();
                const pill = document.getElementById('pcPrevBuyerPill');
                const btn = document.getElementById('pcPrevBuyerBtn');
                const code = document.getElementById('pcPrevBuyerCode');
                if (pill) pill.style.background = c;
                if (btn) btn.style.background = c;
                if (code) code.textContent = c;
            }
            if (buyerSideEl && isValidHex(buyerSideEl.value)) {
                const s = buyerSideEl.value.trim();
                const side = document.getElementById('pcPrevBuyerSide');
                if (side) side.style.background = s;
            }
            if (userPriEl && isValidHex(userPriEl.value)) {
                const c = userPriEl.value.trim();
                const pill = document.getElementById('pcPrevUserPill');
                const btn = document.getElementById('pcPrevUserBtn');
                const code = document.getElementById('pcPrevUserCode');
                if (pill) pill.style.background = c;
                if (btn) btn.style.background = c;
                if (code) code.textContent = c;
            }
            if (userSideEl && isValidHex(userSideEl.value)) {
                const s = userSideEl.value.trim();
                const side = document.getElementById('pcPrevUserSide');
                if (side) side.style.background = s;
            }
        }

        document.querySelectorAll('.js-pc-color-picker').forEach(function (picker) {
            picker.addEventListener('input', function () {
                const textId = picker.getAttribute('data-color-text');
                const textEl = textId ? document.getElementById(textId) : null;
                if (textEl) {
                    textEl.value = picker.value.toLowerCase();
                    textEl.dispatchEvent(new Event('change', { bubbles: true }));
                }
                updateRoleColorPreviews();
            });
        });

        document.querySelectorAll('.js-pc-color-text').forEach(function (textEl) {
            textEl.addEventListener('input', function () {
                const val = (textEl.value || '').trim();
                const pickerId = textEl.getAttribute('data-color-picker');
                const pickerEl = pickerId ? document.getElementById(pickerId) : null;
                if (pickerEl && /^#[0-9a-fA-F]{6}$/.test(val)) {
                    pickerEl.value = val;
                }
                updateRoleColorPreviews();
            });
        });

        document.querySelectorAll('.js-role-preset').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const role = btn.getAttribute('data-role');
                const pri = btn.getAttribute('data-pri');
                const side = btn.getAttribute('data-side');
                const priId = role === 'buyer'
                    ? 'pc_setting_general_buyer_primary_color'
                    : (role === 'user' ? 'pc_setting_general_user_primary_color' : 'pc_setting_general_owner_primary_color');
                const sideId = role === 'buyer'
                    ? 'pc_setting_general_buyer_sidebar_color'
                    : (role === 'user' ? 'pc_setting_general_user_sidebar_color' : 'pc_setting_general_owner_sidebar_color');

                const priTxt = document.getElementById(priId);
                const priPick = document.getElementById(priId + '_picker');
                const sideTxt = document.getElementById(sideId);
                const sidePick = document.getElementById(sideId + '_picker');

                if (priTxt && pri) {
                    priTxt.value = pri;
                    priTxt.dispatchEvent(new Event('change', { bubbles: true }));
                }
                if (priPick && pri) priPick.value = pri;
                if (sideTxt && side) {
                    sideTxt.value = side;
                    sideTxt.dispatchEvent(new Event('change', { bubbles: true }));
                }
                if (sidePick && side) sidePick.value = side;
                updateRoleColorPreviews();
            });
        });

        const fontSelectEl = document.getElementById('pc_setting_general_ui_font_family');
        const fontCards = document.querySelectorAll('.js-pc-font-card');
        const fontStackMap = {
            vazirmatn: "'Vazirmatn', Tahoma, system-ui, sans-serif",
            sahel: "'Sahel', 'Vazirmatn', Tahoma, system-ui, sans-serif",
            shabnam: "'Shabnam', 'Vazirmatn', Tahoma, system-ui, sans-serif",
        };
        function applyUiFontPreview(key) {
            const k = fontStackMap[key] ? key : 'vazirmatn';
            document.documentElement.style.setProperty('--font-ui', fontStackMap[k]);
            document.body.setAttribute('data-ui-font', k);
            fontCards.forEach(function (card) {
                const match = card.getAttribute('data-font-key') === k;
                card.classList.toggle('is-selected', match);
                const badge = card.querySelector('.pc-font-card-badge');
                if (badge) badge.textContent = match ? 'فعال' : 'انتخاب';
            });
        }
        fontCards.forEach(function (card) {
            card.addEventListener('click', function () {
                const key = card.getAttribute('data-font-key') || 'vazirmatn';
                if (fontSelectEl && fontSelectEl.value !== key) {
                    fontSelectEl.value = key;
                    fontSelectEl.dispatchEvent(new Event('change', { bubbles: true }));
                }
                applyUiFontPreview(key);
            });
        });
        if (fontSelectEl) {
            fontSelectEl.addEventListener('change', function () {
                applyUiFontPreview(fontSelectEl.value);
            });
        }

        function applyFsItemPreview(itemEl) {
            if (!itemEl) return;
            const sk = itemEl.getAttribute('data-fs-studio-key');
            const minV = parseFloat(itemEl.getAttribute('data-fs-min') || '10.5');
            const maxV = parseFloat(itemEl.getAttribute('data-fs-max') || '28');
            const inp = itemEl.querySelector('.js-pc-fs-input');
            if (!sk || !inp) return;
            let val = parseFloat(inp.value);
            if (isNaN(val)) return;
            val = Math.round(Math.max(minV, Math.min(maxV, val)) * 10) / 10;
            document.documentElement.style.setProperty('--fs-' + sk, val + 'px');
        }

        document.querySelectorAll('.js-pc-fs-step').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const itemEl = btn.closest('[data-fs-studio-key]');
                if (!itemEl) return;
                const inp = itemEl.querySelector('.js-pc-fs-input');
                if (!inp) return;
                const minV = parseFloat(itemEl.getAttribute('data-fs-min') || '10.5');
                const maxV = parseFloat(itemEl.getAttribute('data-fs-max') || '28');
                const defV = parseFloat(itemEl.getAttribute('data-fs-def') || '14');
                const cur = isNaN(parseFloat(inp.value)) ? defV : parseFloat(inp.value);
                const dir = parseFloat(btn.getAttribute('data-dir') || '0');
                const next = Math.round(Math.max(minV, Math.min(maxV, cur + dir)) * 10) / 10;
                inp.value = next;
                inp.dispatchEvent(new Event('change', { bubbles: true }));
                applyFsItemPreview(itemEl);
            });
        });

        document.querySelectorAll('.js-pc-fs-input').forEach(function (inp) {
            inp.addEventListener('input', function () {
                applyFsItemPreview(inp.closest('[data-fs-studio-key]'));
            });
            inp.addEventListener('change', function () {
                applyFsItemPreview(inp.closest('[data-fs-studio-key]'));
            });
        });

        const fontResetBtn = document.getElementById('pcFontSizesResetBtn');
        if (fontResetBtn) {
            fontResetBtn.addEventListener('click', function () {
                if (fontSelectEl) {
                    fontSelectEl.value = 'vazirmatn';
                    fontSelectEl.dispatchEvent(new Event('change', { bubbles: true }));
                }
                applyUiFontPreview('vazirmatn');
                document.querySelectorAll('[data-fs-studio-key]').forEach(function (itemEl) {
                    const defV = itemEl.getAttribute('data-fs-def');
                    const inp = itemEl.querySelector('.js-pc-fs-input');
                    if (inp && defV !== null) {
                        inp.value = defV;
                        inp.dispatchEvent(new Event('change', { bubbles: true }));
                        applyFsItemPreview(itemEl);
                    }
                });
            });
        }

        updateRoleColorPreviews();
    })();
    </script>
</div>
@endsection
