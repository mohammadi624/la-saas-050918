<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ app(\Sazeh\Core\Seo\SeoManager::class)->resolvedTitle($siteName) }}</title>
    <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags($heroSubtitle), 158) }}">
    <meta name="theme-color" content="{{ $primaryColor }}">
    @if(view()->exists('sazeh::partials.seo'))
        @include('sazeh::partials.seo')
    @endif
    @if(str_starts_with($fontUrl, 'https://cdn.jsdelivr.net/'))
        <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    @endif
    <link rel="stylesheet" href="{{ $fontUrl }}">
    <style>
        :root {
            --pri: {{ $primaryColor }};
            --pri-soft: color-mix(in srgb, var(--pri) 9%, #ffffff);
            --pri-ring: color-mix(in srgb, var(--pri) 22%, transparent);
            --pri-hover: color-mix(in srgb, var(--pri) 86%, #000000);
            --bg: #f8fafc;
            --surface: #ffffff;
            --surface-alt: #f1f5f9;
            --ink: #0f172a;
            --ink-2: #334155;
            --muted: #64748b;
            --line: #e2e8f0;
            --line-strong: #cbd5e1;
            --footer-bg: #0f172a;
            --footer-surface: #1e293b;
            --footer-ink: #f8fafc;
            --footer-muted: #cbd5e1;
            --footer-line: rgba(148, 163, 184, 0.18);
            --radius: 16px;
            --radius-sm: 10px;
            --container: 1180px;
            --font: {!! $fontFamily !!};
        }

        *, *::before, *::after { box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            margin: 0;
            font-family: var(--font);
            background: var(--bg);
            color: var(--ink);
            font-size: 15.5px;
            line-height: 1.8;
            -webkit-font-smoothing: antialiased;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        img { max-width: 100%; height: auto; display: block; }
        a { color: inherit; }
        :focus-visible {
            outline: 2px solid var(--pri);
            outline-offset: 2px;
            box-shadow: 0 0 0 4px var(--pri-ring);
        }

        .skip-link {
            position: absolute;
            top: -100px;
            inset-inline-start: 16px;
            background: var(--ink);
            color: #fff;
            padding: 10px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            z-index: 200;
        }
        .skip-link:focus { top: 12px; }

        .lp-wrap {
            width: 100%;
            max-width: var(--container);
            margin-inline: auto;
            padding-inline: 24px;
        }

        /* ── Top Bar (3-zone contract, <= 68px) ── */
        .lp-header {
            position: sticky;
            top: 0;
            z-index: 60;
            height: 68px;
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--line);
            display: flex;
            align-items: center;
        }
        .lp-header-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 32px;
        }
        .lp-brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            font-size: 17px;
            font-weight: 800;
            letter-spacing: -0.01em;
            color: var(--ink);
            white-space: nowrap;
            flex-shrink: 0;
        }
        .lp-brand-mark {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            background: var(--pri);
            color: #fff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 15px;
            font-weight: 900;
            overflow: hidden;
            flex-shrink: 0;
        }
        .lp-brand-mark img { width: 100%; height: 100%; object-fit: cover; }

        .lp-nav {
            display: flex;
            align-items: center;
            gap: 28px;
        }
        .lp-nav a {
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            color: var(--ink-2);
            white-space: nowrap;
            flex-shrink: 0;
            padding-block: 4px;
            border-bottom: 2px solid transparent;
            transition: color 160ms ease, border-color 160ms ease;
        }
        .lp-nav a:hover {
            color: var(--pri);
            border-bottom-color: var(--pri);
        }

        .lp-header-action {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-shrink: 0;
        }
        .lp-avatar-login {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            min-height: 42px;
            padding: 5px 14px 5px 6px;
            border-radius: 12px;
            border: 1px solid var(--line-strong);
            background: var(--surface);
            color: var(--ink);
            text-decoration: none;
            font-size: 13.5px;
            font-weight: 700;
            white-space: nowrap;
            flex-shrink: 0;
            transition: border-color 160ms ease, background-color 160ms ease, transform 160ms cubic-bezier(0.16, 1, 0.3, 1);
        }
        .lp-avatar-login:hover {
            border-color: var(--pri);
            background: var(--pri-soft);
            color: var(--pri);
            transform: translateY(-1px);
        }
        .lp-avatar-circle {
            width: 30px;
            height: 30px;
            border-radius: 999px;
            background: var(--pri);
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .lp-avatar-label {
            max-width: 140px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .lp-menu-toggle {
            display: none;
            width: 42px;
            height: 42px;
            border-radius: 10px;
            border: 1px solid var(--line);
            background: var(--surface);
            color: var(--ink);
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }
        .lp-mobile-drawer {
            display: none;
            background: var(--surface);
            border-bottom: 1px solid var(--line);
            padding: 12px 20px 18px;
        }
        .lp-mobile-drawer.is-open { display: block; }
        .lp-mobile-drawer a {
            display: block;
            padding: 11px 4px;
            text-decoration: none;
            font-size: 14.5px;
            font-weight: 600;
            color: var(--ink-2);
            border-bottom: 1px solid var(--surface-alt);
        }
        .lp-mobile-drawer a:last-child { border-bottom: 0; }

        /* ── Main Swappable Area ── */
        .lp-main { flex: 1 0 auto; }

        /* Shared Design Primitives available to default/minimal/plugin-focus & custom.html */
        .lp-section { padding-block: 72px; }
        .lp-section-tight { padding-block: 52px; }
        .lp-section-alt { background: var(--surface); border-top: 1px solid var(--line); border-bottom: 1px solid var(--line); }
        .lp-kicker {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            font-weight: 700;
            color: var(--pri);
            margin: 0 0 14px;
        }
        .lp-kicker-sep { color: var(--line-strong); font-weight: 400; }
        .lp-kicker-muted { color: var(--muted); font-weight: 600; }
        .lp-h1 {
            margin: 0 0 18px;
            font-size: clamp(1.95rem, 3.6vw, 3.05rem);
            font-weight: 900;
            line-height: 1.28;
            letter-spacing: -0.02em;
            color: var(--ink);
            text-wrap: balance;
        }
        .lp-h2 {
            margin: 0 0 12px;
            font-size: clamp(1.35rem, 2.2vw, 1.9rem);
            font-weight: 800;
            line-height: 1.38;
            color: var(--ink);
            text-wrap: balance;
        }
        .lp-lead {
            margin: 0 0 28px;
            font-size: 16px;
            line-height: 1.9;
            color: var(--ink-2);
            max-width: 60ch;
        }
        .lp-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
        }
        .lp-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 46px;
            padding: 11px 24px;
            border-radius: var(--radius-sm);
            font-family: inherit;
            font-size: 14.5px;
            font-weight: 700;
            text-decoration: none;
            white-space: nowrap;
            border: 1px solid transparent;
            cursor: pointer;
            transition: background-color 160ms ease, border-color 160ms ease, color 160ms ease, transform 160ms cubic-bezier(0.16, 1, 0.3, 1);
        }
        .lp-btn:hover { transform: translateY(-1px); }
        .lp-btn-primary {
            background: var(--pri);
            color: #ffffff;
        }
        .lp-btn-primary:hover { background: var(--pri-hover); }
        .lp-btn-ghost {
            background: var(--surface);
            color: var(--ink);
            border-color: var(--line-strong);
        }
        .lp-btn-ghost:hover { border-color: var(--pri); color: var(--pri); }

        .lp-hero-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.08fr) minmax(0, 0.92fr);
            gap: 48px;
            align-items: stretch;
        }
        .lp-hero-copy {
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .lp-hero-meta {
            margin-top: 28px;
            padding-top: 20px;
            border-top: 1px solid var(--line);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px 16px;
            font-size: 13px;
            color: var(--muted);
        }
        .lp-hero-visual {
            border-radius: var(--radius);
            border: 1px solid var(--line);
            background: var(--surface);
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 340px;
        }
        .lp-hero-visual img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* Asymmetric Bento Capabilities */
        .lp-bento {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
            margin-top: 32px;
        }
        .lp-bento-card {
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: var(--radius);
            padding: 28px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 12px;
            transition: border-color 160ms ease;
        }
        .lp-bento-card:hover { border-color: var(--line-strong); }
        .lp-bento-span-2 { grid-column: span 2; }
        .lp-bento-num {
            font-size: 12.5px;
            font-weight: 800;
            color: var(--pri);
            font-variant-numeric: tabular-nums;
        }
        .lp-bento-title {
            margin: 4px 0 8px;
            font-size: 18px;
            font-weight: 800;
            color: var(--ink);
        }
        .lp-bento-desc {
            margin: 0;
            font-size: 14.5px;
            line-height: 1.85;
            color: var(--ink-2);
        }

        /* Plans strip */
        .lp-plans-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 18px;
            margin-top: 28px;
        }
        .lp-plan-card {
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: var(--radius);
            padding: 26px;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .lp-plan-price {
            font-size: 24px;
            font-weight: 900;
            color: var(--ink);
            font-variant-numeric: tabular-nums;
        }
        .lp-plan-unit {
            font-size: 12.5px;
            font-weight: 600;
            color: var(--muted);
        }

        /* Numbered Steps */
        .lp-steps {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 24px;
            margin-top: 28px;
            border-top: 1px solid var(--line);
            padding-top: 28px;
        }
        .lp-step h3 {
            margin: 6px 0 6px;
            font-size: 16px;
            font-weight: 800;
            color: var(--ink);
        }
        .lp-step p {
            margin: 0;
            font-size: 14px;
            color: var(--muted);
            line-height: 1.8;
        }

        /* Bottom Callout Band */
        .lp-cta-band {
            border-radius: var(--radius);
            border: 1px solid var(--line);
            background: var(--surface);
            padding: 36px 40px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
        }

        /* Active Plugins List */
        .lp-plugin-rows {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(290px, 1fr));
            gap: 16px;
            margin-top: 24px;
        }
        .lp-plugin-row {
            background: var(--bg);
            border: 1px solid var(--line);
            border-radius: var(--radius-sm);
            padding: 22px 24px;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .tabular-nums { font-variant-numeric: tabular-nums; }

        /* ── Footer (Contact Site Owner + Messengers) ── */
        .lp-footer {
            background: var(--footer-bg);
            color: var(--footer-ink);
            padding-block: 56px 28px;
            margin-top: auto;
        }
        .lp-footer-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.3fr) minmax(0, 0.8fr) minmax(0, 1.15fr) minmax(0, 1.15fr);
            gap: 36px;
            padding-bottom: 40px;
            border-bottom: 1px solid var(--footer-line);
        }
        .lp-footer-brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-size: 17px;
            font-weight: 800;
            color: var(--footer-ink);
            text-decoration: none;
            margin-bottom: 12px;
        }
        .lp-footer-about {
            margin: 0;
            font-size: 13.5px;
            line-height: 1.9;
            color: var(--footer-muted);
            max-width: 36ch;
        }
        .lp-footer-title {
            margin: 0 0 14px;
            font-size: 14px;
            font-weight: 800;
            color: #ffffff;
        }
        .lp-footer-links {
            list-style: none;
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            gap: 10px;
            font-size: 13.5px;
            color: var(--footer-muted);
        }
        .lp-footer-links a {
            text-decoration: none;
            color: var(--footer-muted);
            transition: color 150ms ease;
        }
        .lp-footer-links a:hover { color: #ffffff; text-decoration: underline; text-underline-offset: 4px; }

        .lp-contact-list {
            list-style: none;
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            gap: 10px;
            font-size: 13.5px;
            color: var(--footer-muted);
        }
        .lp-contact-list li {
            display: flex;
            align-items: flex-start;
            gap: 9px;
            line-height: 1.7;
        }
        .lp-contact-icon {
            width: 18px;
            height: 18px;
            margin-top: 3px;
            color: #94a3b8;
            flex-shrink: 0;
        }
        .lp-contact-list a {
            color: var(--footer-ink);
            text-decoration: none;
        }
        .lp-contact-list a:hover { text-decoration: underline; text-underline-offset: 4px; }

        .lp-social-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(136px, 1fr));
            gap: 10px;
        }
        .lp-social-item {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            padding: 9px 12px;
            border-radius: 10px;
            background: var(--footer-surface);
            border: 1px solid var(--footer-line);
            color: var(--footer-ink);
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            transition: border-color 150ms ease, transform 150ms ease;
            min-width: 0;
        }
        .lp-social-item:hover {
            border-color: var(--social-accent, #94a3b8);
            transform: translateY(-1px);
        }
        .lp-social-icon {
            width: 22px;
            height: 22px;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: var(--social-accent, #cbd5e1);
            flex-shrink: 0;
        }
        .lp-social-text {
            display: flex;
            flex-direction: column;
            min-width: 0;
            line-height: 1.35;
        }
        .lp-social-handle {
            font-size: 11px;
            color: #94a3b8;
            direction: ltr;
            text-align: right;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .lp-footer-bottom {
            padding-top: 22px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            font-size: 12.5px;
            color: #94a3b8;
        }
        .lp-footer-empty {
            margin: 0;
            font-size: 13px;
            color: #94a3b8;
            line-height: 1.8;
        }

        @media (max-width: 980px) {
            .lp-hero-grid { grid-template-columns: 1fr; gap: 32px; }
            .lp-bento { grid-template-columns: 1fr; }
            .lp-bento-span-2 { grid-column: span 1; }
            .lp-steps { grid-template-columns: 1fr; }
            .lp-footer-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 720px) {
            .lp-header { height: 60px; }
            .lp-wrap { padding-inline: 16px; }
            .lp-nav { display: none; }
            .lp-menu-toggle { display: inline-flex; }
            .lp-avatar-login { padding: 5px; border-radius: 999px; min-height: 44px; min-width: 44px; justify-content: center; }
            .lp-avatar-label { display: none; }
            .lp-section { padding-block: 44px; }
            .lp-cta-band { padding: 24px; }
            .lp-footer-grid { grid-template-columns: 1fr; gap: 28px; }
        }
        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto; }
            *, *::before, *::after { transition: none !important; animation: none !important; }
        }
        @media print {
            .lp-header, .lp-mobile-drawer { position: static; }
            .lp-menu-toggle { display: none !important; }
        }
    </style>
</head>
<body>
    <a href="#main-content" class="skip-link">رفتن به محتوای اصلی</a>

    <header class="lp-header">
        <div class="lp-wrap lp-header-inner">
            <a href="{{ url('/') }}" class="lp-brand">
                <span class="lp-brand-mark" aria-hidden="true">
                    @if($logoUrl !== '')
                        <img src="{{ $logoUrl }}" alt="{{ $siteName }}">
                    @else
                        {{ mb_substr($siteName, 0, 1) }}
                    @endif
                </span>
                <span>{{ $siteName }}</span>
            </a>

            <nav class="lp-nav" aria-label="منوی اصلی">
                <a href="#intro">معرفی</a>
                <a href="#features">قابلیت‌ها</a>
                @if($showPlans)
                    <a href="#plans">پلن‌ها</a>
                @elseif($subscribeUrl !== '')
                    <a href="{{ $subscribeUrl }}">پلن‌ها</a>
                @endif
                <a href="#contact-footer">ارتباط با ما</a>
            </nav>

            <div class="lp-header-action">
                <a href="{{ $isAuthenticated ? $dashboardUrl : $loginUrl }}"
                   class="lp-avatar-login"
                   title="{{ $isAuthenticated ? 'ورود به پنل کاربری' : $loginButtonLabel }}"
                   aria-label="{{ $isAuthenticated ? 'ورود به پنل کاربری' : $loginButtonLabel }}">
                    <span class="lp-avatar-circle" aria-hidden="true">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 21a8 8 0 0 0-16 0"/>
                            <circle cx="12" cy="7" r="4"/>
                        </svg>
                    </span>
                    <span class="lp-avatar-label">
                        {{ $isAuthenticated ? ($userDisplayName !== '' ? $userDisplayName : 'پنل کاربری') : $loginButtonLabel }}
                    </span>
                </a>

                <button type="button"
                        class="lp-menu-toggle"
                        id="lpMenuToggle"
                        aria-expanded="false"
                        aria-controls="lpMobileDrawer"
                        aria-label="باز و بسته کردن منو">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <line x1="3" y1="6" x2="21" y2="6"/>
                        <line x1="3" y1="12" x2="21" y2="12"/>
                        <line x1="3" y1="18" x2="21" y2="18"/>
                    </svg>
                </button>
            </div>
        </div>
    </header>

    <nav class="lp-mobile-drawer" id="lpMobileDrawer" aria-label="منوی موبایل">
        <a href="#intro">معرفی</a>
        <a href="#features">قابلیت‌ها</a>
        @if($showPlans)
            <a href="#plans">پلن‌ها</a>
        @elseif($subscribeUrl !== '')
            <a href="{{ $subscribeUrl }}">پلن‌ها</a>
        @endif
        <a href="#contact-footer">ارتباط با ما</a>
        <a href="{{ $isAuthenticated ? $dashboardUrl : $loginUrl }}">
            {{ $isAuthenticated ? 'ورود به پنل کاربری' : $loginButtonLabel }}
        </a>
        @if(! $isAuthenticated && $customerLoginUrl !== '')
            <a href="{{ $customerLoginUrl }}">ورود مشتریان عمومی</a>
        @endif
    </nav>

    <main id="main-content" class="lp-main">
        @if(($body['mode'] ?? '') === 'blade' && ! empty($body['view']) && view()->exists($body['view']))
            @include($body['view'])
        @elseif(($body['mode'] ?? '') === 'html' && trim((string) ($body['html'] ?? '')) !== '')
            <div class="lp-custom-body">
                {!! $body['html'] !!}
            </div>
        @else
            <section id="intro" class="lp-section">
                <div class="lp-wrap">
                    <p class="lp-kicker">{{ $heroKicker }}</p>
                    <h1 class="lp-h1">{{ $heroTitle }}</h1>
                    <p class="lp-lead">{{ $heroSubtitle }}</p>
                    <div class="lp-actions">
                        <a href="{{ $ctaPrimaryUrl }}" class="lp-btn lp-btn-primary">{{ $ctaPrimaryLabel }}</a>
                        <a href="{{ $loginUrl }}" class="lp-btn lp-btn-ghost">{{ $loginButtonLabel }}</a>
                    </div>
                </div>
            </section>
        @endif
    </main>

    <footer id="contact-footer" class="lp-footer">
        <div class="lp-wrap">
            <div class="lp-footer-grid">
                <div>
                    <a href="{{ url('/') }}" class="lp-footer-brand">
                        <span class="lp-brand-mark" aria-hidden="true">
                            @if($logoUrl !== '')
                                <img src="{{ $logoUrl }}" alt="{{ $siteName }}">
                            @else
                                {{ mb_substr($siteName, 0, 1) }}
                            @endif
                        </span>
                        <span>{{ $siteName }}</span>
                    </a>
                    <p class="lp-footer-about">{{ $footerAbout }}</p>
                </div>

                <div>
                    <h2 class="lp-footer-title">دسترسی سریع</h2>
                    <ul class="lp-footer-links">
                        <li><a href="#intro">معرفی سامانه</a></li>
                        <li><a href="#features">قابلیت‌ها</a></li>
                        <li><a href="{{ $isAuthenticated ? $dashboardUrl : $loginUrl }}">{{ $isAuthenticated ? 'ورود به پنل' : 'ورود به حساب کاربری' }}</a></li>
                        @if(! $isAuthenticated && $registerUrl !== '')
                            <li><a href="{{ $registerUrl }}">ثبت‌نام جدید</a></li>
                        @endif
                        @if(! $isAuthenticated && $customerLoginUrl !== '')
                            <li><a href="{{ $customerLoginUrl }}">پورتال مشتریان عمومی</a></li>
                        @endif
                        @if($subscribeUrl !== '')
                            <li><a href="{{ $subscribeUrl }}">مشاهده و خرید پلن‌ها</a></li>
                        @endif
                        @if($contactPageUrl !== '')
                            <li><a href="{{ $contactPageUrl }}">صفحه کامل تماس با ما</a></li>
                        @endif
                    </ul>
                </div>

                <div>
                    <h2 class="lp-footer-title">ارتباط با مالک سایت</h2>
                    @php
                        $hasContactInfo = $contact['phone'] !== '' || $contact['mobile'] !== '' || $contact['email'] !== '' || $contact['address'] !== '' || $contact['working_hours'] !== '';
                    @endphp
                    @if($hasContactInfo)
                        <ul class="lp-contact-list">
                            @if($contact['owner_name'] !== '' && $contact['owner_name'] !== $siteName)
                                <li>
                                    <svg class="lp-contact-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M20 21a8 8 0 0 0-16 0"/><circle cx="12" cy="7" r="4"/></svg>
                                    <span>{{ $contact['owner_name'] }}</span>
                                </li>
                            @endif
                            @if($contact['phone'] !== '')
                                <li>
                                    <svg class="lp-contact-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                                    @if($contact['phone_href'] !== '')
                                        <a href="{{ $contact['phone_href'] }}" dir="ltr" class="tabular-nums">{{ $contact['phone'] }}</a>
                                    @else
                                        <span dir="ltr" class="tabular-nums">{{ $contact['phone'] }}</span>
                                    @endif
                                </li>
                            @endif
                            @if($contact['mobile'] !== '')
                                <li>
                                    <svg class="lp-contact-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="5" y="2" width="14" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>
                                    @if($contact['mobile_href'] !== '')
                                        <a href="{{ $contact['mobile_href'] }}" dir="ltr" class="tabular-nums">{{ $contact['mobile'] }}</a>
                                    @else
                                        <span dir="ltr" class="tabular-nums">{{ $contact['mobile'] }}</span>
                                    @endif
                                </li>
                            @endif
                            @if($contact['email'] !== '')
                                <li>
                                    <svg class="lp-contact-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                                    @if($contact['email_href'] !== '')
                                        <a href="{{ $contact['email_href'] }}" dir="ltr">{{ $contact['email'] }}</a>
                                    @else
                                        <span dir="ltr">{{ $contact['email'] }}</span>
                                    @endif
                                </li>
                            @endif
                            @if($contact['working_hours'] !== '')
                                <li>
                                    <svg class="lp-contact-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                    <span>{{ $contact['working_hours'] }}</span>
                                </li>
                            @endif
                            @if($contact['address'] !== '')
                                <li>
                                    <svg class="lp-contact-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                                    <span>{{ $contact['address'] }}</span>
                                </li>
                            @endif
                        </ul>
                    @else
                        <p class="lp-footer-empty">
                            اطلاعات تماس مالک سایت از بخش «تنظیمات پلتفرم ← صفحه معرفی اول سایت» قابل تکمیل و ویرایش است.
                        </p>
                    @endif
                </div>

                <div>
                    <h2 class="lp-footer-title">پیام‌رسان‌ها و شبکه‌های اجتماعی</h2>
                    @if($socials !== [])
                        <div class="lp-social-grid">
                            @foreach($socials as $soc)
                                <a href="{{ $soc['url'] }}"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="lp-social-item"
                                   style="--social-accent: {{ $soc['color'] }};">
                                    <span class="lp-social-icon" aria-hidden="true">
                                        @if($soc['platform'] === 'telegram')
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>
                                        @elseif($soc['platform'] === 'bale')
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/><path d="m9 12 2 2 4-4"/></svg>
                                        @elseif($soc['platform'] === 'instagram')
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="20" x="2" y="2" rx="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" x2="17.51" y1="6.5" y2="6.5"/></svg>
                                        @elseif($soc['platform'] === 'whatsapp')
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
                                        @elseif($soc['platform'] === 'eitaa' || $soc['platform'] === 'rubika')
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/><path d="M8 12h.01"/><path d="M12 12h.01"/><path d="M16 12h.01"/></svg>
                                        @else
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                                        @endif
                                    </span>
                                    <span class="lp-social-text">
                                        <span>{{ $soc['label'] }}</span>
                                        <span class="lp-social-handle">{{ $soc['handle'] }}</span>
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    @else
                        <p class="lp-footer-empty">
                            لینک بله، تلگرام، ایتا، روبیکا، واتساپ و اینستاگرام را از تنظیمات پلتفرم (بخش ۱۶) یا ماژول «تماس با ما» ثبت کنید.
                        </p>
                    @endif
                </div>
            </div>

            <div class="lp-footer-bottom">
                <span>{{ $footerCopyright }}</span>
                <span>{{ $siteName }}</span>
            </div>
        </div>
    </footer>

    <script>
        (function () {
            var btn = document.getElementById('lpMenuToggle');
            var drawer = document.getElementById('lpMobileDrawer');
            if (!btn || !drawer) return;
            btn.addEventListener('click', function () {
                var open = drawer.classList.toggle('is-open');
                btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
            drawer.querySelectorAll('a').forEach(function (link) {
                link.addEventListener('click', function () {
                    drawer.classList.remove('is-open');
                    btn.setAttribute('aria-expanded', 'false');
                });
            });
        })();
    </script>
</body>
</html>
