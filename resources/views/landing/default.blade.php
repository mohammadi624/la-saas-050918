{{--
  فایل بخش میانی پیش‌فرض صفحه معرفی (/)
  این فایل کاملاً قابل ویرایش است. همچنین می‌توانید فایل‌های .blade.php یا .html جدید
  در پوشه resources/views/landing/ قرار دهید و از مسیر «تنظیمات پلتفرم ← بخش ۱۶» انتخاب کنید.
--}}
<section id="intro" class="lp-section">
    <div class="lp-wrap">
        <div class="lp-hero-grid">
            <div class="lp-hero-copy">
                <p class="lp-kicker">
                    <span>{{ $heroKicker }}</span>
                    @if($firstPlugin !== null && ! empty($firstPlugin['version']))
                        <span class="lp-kicker-sep" aria-hidden="true">·</span>
                        <span class="lp-kicker-muted tabular-nums">نسخه {{ $firstPlugin['version'] }}</span>
                    @endif
                </p>

                <h1 class="lp-h1">{{ $heroTitle }}</h1>
                <p class="lp-lead">{{ $heroSubtitle }}</p>

                <div class="lp-actions">
                    <a href="{{ $ctaPrimaryUrl }}" class="lp-btn lp-btn-primary">
                        <span>{{ $ctaPrimaryLabel }}</span>
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m15 18-6-6 6-6"/>
                        </svg>
                    </a>
                    <a href="{{ $ctaSecondaryUrl }}" class="lp-btn lp-btn-ghost">
                        {{ $ctaSecondaryLabel }}
                    </a>
                </div>

                <div class="lp-hero-meta">
                    @if(count($activePlugins) > 0)
                        <span><strong class="tabular-nums">{{ count($activePlugins) }}</strong> افزونه فعال</span>
                        <span aria-hidden="true">·</span>
                    @endif
                    <span>پشتیبانی فارسی و راست‌به‌چپ</span>
                    <span aria-hidden="true">·</span>
                    <span>مدیریت امن نقش‌ها و اشتراک</span>
                </div>
            </div>

            <div class="lp-hero-visual">
                @if($heroImage !== '')
                    <img src="{{ $heroImage }}" alt="{{ $heroTitle }}" loading="eager">
                @else
                    <svg viewBox="0 0 600 420" width="100%" height="100%" role="img" aria-label="پیش‌نمایش محیط کاری {{ $siteName }}" style="display:block;width:100%;height:100%;background:#ffffff;">
                        <title>نمایی از محیط مدیریت {{ $siteName }}</title>
                        <defs>
                            <linearGradient id="lpMockBg" x1="0" y1="0" x2="1" y2="1">
                                <stop offset="0%" stop-color="#f8fafc"/>
                                <stop offset="100%" stop-color="#eef2f6"/>
                            </linearGradient>
                        </defs>
                        <rect width="600" height="420" fill="url(#lpMockBg)"/>
                        {{-- Browser Frame --}}
                        <rect x="34" y="34" width="532" height="352" rx="14" fill="#ffffff" stroke="#e2e8f0" stroke-width="1.5"/>
                        <path d="M34 48a14 14 0 0 1 14-14h504a14 14 0 0 1 14 14v24H34V48Z" fill="#f8fafc"/>
                        <line x1="34" y1="72" x2="566" y2="72" stroke="#e2e8f0" stroke-width="1"/>
                        <circle cx="536" cy="53" r="4.5" fill="#cbd5e1"/>
                        <circle cx="520" cy="53" r="4.5" fill="#cbd5e1"/>
                        <circle cx="504" cy="53" r="4.5" fill="#cbd5e1"/>
                        <rect x="190" y="45" width="220" height="16" rx="5" fill="#e2e8f0" opacity="0.7"/>
                        {{-- RTL Sidebar --}}
                        <rect x="442" y="72" width="124" height="314" fill="#0f172a"/>
                        <rect x="462" y="96" width="84" height="14" rx="4" fill="var(--pri)"/>
                        <rect x="470" y="130" width="76" height="9" rx="3" fill="#475569"/>
                        <rect x="462" y="154" width="84" height="28" rx="6" fill="#1e293b"/>
                        <rect x="482" y="164" width="52" height="8" rx="3" fill="#f8fafc"/>
                        <rect x="474" y="198" width="72" height="9" rx="3" fill="#475569"/>
                        <rect x="480" y="222" width="66" height="9" rx="3" fill="#475569"/>
                        <rect x="468" y="246" width="78" height="9" rx="3" fill="#475569"/>
                        <rect x="462" y="340" width="84" height="24" rx="6" fill="#1e293b"/>
                        {{-- Main Canvas Top KPIs --}}
                        <rect x="58" y="96" width="112" height="64" rx="10" fill="#f8fafc" stroke="#e2e8f0"/>
                        <rect x="122" y="112" width="34" height="7" rx="3" fill="#94a3b8"/>
                        <rect x="92" y="130" width="64" height="14" rx="4" fill="#0f172a"/>

                        <rect x="184" y="96" width="112" height="64" rx="10" fill="#f8fafc" stroke="#e2e8f0"/>
                        <rect x="240" y="112" width="42" height="7" rx="3" fill="#94a3b8"/>
                        <rect x="218" y="130" width="64" height="14" rx="4" fill="var(--pri)"/>

                        <rect x="310" y="96" width="112" height="64" rx="10" fill="#f8fafc" stroke="#e2e8f0"/>
                        <rect x="366" y="112" width="42" height="7" rx="3" fill="#94a3b8"/>
                        <rect x="342" y="130" width="66" height="14" rx="4" fill="#0f172a"/>
                        {{-- Data Panel & Chart --}}
                        <rect x="58" y="178" width="364" height="114" rx="10" fill="#ffffff" stroke="#e2e8f0"/>
                        <rect x="318" y="194" width="86" height="9" rx="3" fill="#334155"/>
                        <rect x="76" y="268" width="328" height="1" fill="#e2e8f0"/>
                        <rect x="92" y="238" width="24" height="30" rx="4" fill="#cbd5e1"/>
                        <rect x="134" y="226" width="24" height="42" rx="4" fill="#cbd5e1"/>
                        <rect x="176" y="214" width="24" height="54" rx="4" fill="var(--pri)" opacity="0.45"/>
                        <rect x="218" y="230" width="24" height="38" rx="4" fill="#cbd5e1"/>
                        <rect x="260" y="206" width="24" height="62" rx="4" fill="var(--pri)" opacity="0.75"/>
                        <rect x="302" y="218" width="24" height="50" rx="4" fill="#cbd5e1"/>
                        <rect x="344" y="198" width="24" height="70" rx="4" fill="var(--pri)"/>
                        {{-- Bottom Table Rows --}}
                        <rect x="58" y="308" width="364" height="58" rx="10" fill="#f8fafc" stroke="#e2e8f0"/>
                        <rect x="292" y="324" width="110" height="8" rx="3" fill="#334155"/>
                        <rect x="180" y="324" width="76" height="8" rx="3" fill="#94a3b8"/>
                        <rect x="78" y="322" width="52" height="12" rx="4" fill="var(--pri)" opacity="0.18"/>
                        <line x1="74" y1="342" x2="406" y2="342" stroke="#e2e8f0"/>
                        <rect x="312" y="350" width="90" height="8" rx="3" fill="#64748b"/>
                        <rect x="196" y="350" width="60" height="8" rx="3" fill="#cbd5e1"/>
                    </svg>
                @endif
            </div>
        </div>
    </div>
</section>

@if(count($activePlugins) > 0)
<section class="lp-section-tight lp-section-alt" aria-labelledby="active-plugins-heading">
    <div class="lp-wrap">
        <p class="lp-kicker">ماژول‌های فعال سامانه</p>
        <h2 id="active-plugins-heading" class="lp-h2">افزونه‌های آماده بهره‌برداری</h2>
        <div class="lp-plugin-rows">
            @foreach($activePlugins as $pl)
                <article class="lp-plugin-row">
                    <div style="display:flex;align-items:baseline;justify-content:space-between;gap:12px;">
                        <h3 style="margin:0;font-size:17px;font-weight:800;color:var(--ink);">{{ $pl['title'] }}</h3>
                        @if($pl['version'] !== '')
                            <span class="tabular-nums" style="font-size:12px;color:var(--muted);">نسخه {{ $pl['version'] }}</span>
                        @endif
                    </div>
                    @if($pl['description'] !== '')
                        <p style="margin:0;font-size:14px;color:var(--ink-2);line-height:1.8;">{{ $pl['description'] }}</p>
                    @endif
                    <div style="margin-top:6px;">
                        <a href="{{ $pl['home_url'] !== '' ? $pl['home_url'] : $loginUrl }}"
                           style="font-size:13.5px;font-weight:700;color:var(--pri);text-decoration:none;">
                            {{ $pl['home_url'] !== '' ? 'مشاهده صفحه افزونه ←' : 'ورود و استفاده ←' }}
                        </a>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif

<section id="features" class="lp-section">
    <div class="lp-wrap">
        <p class="lp-kicker">امکانات کلیدی</p>
        <h2 class="lp-h2">ساختار یکپارچه برای مدیریت روزمره و رشد پایدار</h2>
        <p class="lp-lead" style="margin-bottom:0;">
            تمامی ابزارهای ضروری از ورود امن و سطح دسترسی تا مدیریت فضاهای کاری و تسویه آنلاین به‌صورت هماهنگ در اختیار شماست.
        </p>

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

        <div class="lp-steps">
            <div class="lp-step">
                <span class="lp-bento-num">گام ۱</span>
                <h3>ثبت‌نام یا ورود با موبایل</h3>
                <p>با رمز عبور یا کد تایید پیامکی در چند ثانیه وارد حساب خود شوید.</p>
            </div>
            <div class="lp-step">
                <span class="lp-bento-num">گام ۲</span>
                <h3>انتخاب پلن و تنظیم تیم</h3>
                <p>فضای کاری اختصاصی خود را بسازید و نقش اعضای تیم را تعیین کنید.</p>
            </div>
            <div class="lp-step">
                <span class="lp-bento-num">گام ۳</span>
                <h3>شروع بهره‌برداری مستقیم</h3>
                <p>بدون پیچیدگی فنی به تمام بخش‌های افزونه و گزارش‌ها دسترسی داشته باشید.</p>
            </div>
        </div>
    </div>
</section>

@if($showPlans)
<section id="plans" class="lp-section lp-section-alt">
    <div class="lp-wrap">
        <p class="lp-kicker">تعرفه و اشتراک</p>
        <h2 class="lp-h2">پلن‌های فعال سامانه</h2>
        <div class="lp-plans-grid">
            @foreach($plans as $plan)
                <article class="lp-plan-card">
                    <h3 style="margin:0;font-size:18px;font-weight:800;">{{ $plan['title'] }}</h3>
                    <div class="lp-plan-price">
                        @if($plan['price'] > 0)
                            {{ number_format($plan['price']) }}
                            <span class="lp-plan-unit">تومان / ماهانه</span>
                        @else
                            رایگان / توافقی
                        @endif
                    </div>
                    @if($plan['description'] !== '')
                        <p style="margin:0;font-size:13.5px;color:var(--ink-2);line-height:1.8;">{{ $plan['description'] }}</p>
                    @endif
                    <div style="font-size:13px;color:var(--muted);padding-top:8px;border-top:1px solid var(--surface-alt);display:flex;flex-wrap:wrap;gap:8px;">
                        @if($plan['max_users'] > 0)
                            <span class="tabular-nums">{{ $plan['max_users'] }} کاربر</span>
                        @endif
                        @if($plan['max_users'] > 0 && $plan['storage_mb'] > 0)
                            <span aria-hidden="true">·</span>
                        @endif
                        @if($plan['storage_mb'] > 0)
                            <span class="tabular-nums">{{ number_format($plan['storage_mb']) }} مگابایت فضا</span>
                        @endif
                    </div>
                    <div style="margin-top:auto;padding-top:10px;">
                        <a href="{{ $subscribeUrl ?: $loginUrl }}" class="lp-btn lp-btn-ghost" style="width:100%;">
                            انتخاب و مشاهده جزئیات
                        </a>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif

<section class="lp-section-tight">
    <div class="lp-wrap">
        <div class="lp-cta-band">
            <div>
                <h2 class="lp-h2" style="margin-bottom:6px;">آماده ورود به {{ $siteName }} هستید؟</h2>
                <p style="margin:0;font-size:14.5px;color:var(--muted);">
                    هم‌اکنون وارد حساب کاربری شوید یا در صورت نیاز از طریق فوتر با مالک سایت در ارتباط باشید.
                </p>
            </div>
            <div class="lp-actions">
                <a href="{{ $isAuthenticated ? $dashboardUrl : $loginUrl }}" class="lp-btn lp-btn-primary">
                    {{ $isAuthenticated ? 'ورود به پنل کاربری' : $loginButtonLabel }}
                </a>
                @if(! $isAuthenticated && $registerUrl !== '')
                    <a href="{{ $registerUrl }}" class="lp-btn lp-btn-ghost">ایجاد حساب جدید</a>
                @endif
            </div>
        </div>
    </div>
</section>
