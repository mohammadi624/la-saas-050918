{{--
  فایل بخش میانی با تمرکز بر معرفی افزونه فعال
  قابل ویرایش مستقیم در resources/views/landing/plugin-focus.blade.php
--}}
<section id="intro" class="lp-section lp-section-alt">
    <div class="lp-wrap">
        <p class="lp-kicker">
            <span>{{ $heroKicker }}</span>
            <span class="lp-kicker-sep" aria-hidden="true">·</span>
            <span class="lp-kicker-muted">{{ $siteName }}</span>
        </p>
        <h1 class="lp-h1" style="max-width:22ch;">{{ $heroTitle }}</h1>
        <p class="lp-lead">{{ $heroSubtitle }}</p>

        <div class="lp-actions">
            <a href="{{ $ctaPrimaryUrl }}" class="lp-btn lp-btn-primary">{{ $ctaPrimaryLabel }}</a>
            <a href="{{ $isAuthenticated ? $dashboardUrl : $loginUrl }}" class="lp-btn lp-btn-ghost">
                {{ $isAuthenticated ? 'رفتن به پنل مدیریت' : $loginButtonLabel }}
            </a>
        </div>

        @if($heroImage !== '')
            <div style="margin-top:40px;border-radius:var(--radius);border:1px solid var(--line);overflow:hidden;background:var(--bg);">
                <img src="{{ $heroImage }}" alt="{{ $heroTitle }}" style="width:100%;max-height:480px;object-fit:cover;">
            </div>
        @endif
    </div>
</section>

<section id="features" class="lp-section">
    <div class="lp-wrap">
        @if(count($activePlugins) > 0)
            <h2 class="lp-h2">افزونه‌های نصب و فعال‌شده</h2>
            <div class="lp-plugin-rows" style="margin-bottom:44px;">
                @foreach($activePlugins as $pl)
                    <article class="lp-bento-card">
                        <div>
                            <span class="lp-bento-num" dir="ltr">{{ $pl['key'] }} @if($pl['version'] !== '') · v{{ $pl['version'] }} @endif</span>
                            <h3 class="lp-bento-title">{{ $pl['title'] }}</h3>
                            <p class="lp-bento-desc">{{ $pl['description'] !== '' ? $pl['description'] : 'افزونه متصل به هسته مرکزی و سامانه مدیریت دسترسی و اشتراک.' }}</p>
                        </div>
                        <div style="padding-top:8px;">
                            <a href="{{ $pl['home_url'] !== '' ? $pl['home_url'] : $loginUrl }}" class="lp-btn lp-btn-ghost" style="min-height:40px;padding:8px 16px;font-size:13.5px;">
                                {{ $pl['home_url'] !== '' ? 'باز کردن افزونه' : 'ورود برای استفاده' }}
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif

        <h2 class="lp-h2">ویژگی‌های اجرایی</h2>
        <div class="lp-bento">
            @foreach($features as $feat)
                <article class="lp-bento-card {{ ($feat['span'] ?? 1) === 2 ? 'lp-bento-span-2' : '' }}">
                    <div>
                        <span class="lp-bento-num">{{ $feat['num'] }}.</span>
                        <h3 class="lp-bento-title">{{ $feat['title'] }}</h3>
                        <p class="lp-bento-desc">{{ $feat['desc'] }}</p>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
