{{--
  فایل بخش میانی مینیمال (تک‌ستونه)
  قابل ویرایش مستقیم در resources/views/landing/minimal.blade.php
--}}
<section id="intro" class="lp-section" style="padding-block:88px 64px;">
    <div class="lp-wrap" style="max-width:840px;text-align:center;">
        <p class="lp-kicker" style="justify-content:center;">{{ $heroKicker }}</p>
        <h1 class="lp-h1" style="margin-inline:auto;">{{ $heroTitle }}</h1>
        <p class="lp-lead" style="margin-inline:auto;">{{ $heroSubtitle }}</p>
        <div class="lp-actions" style="justify-content:center;">
            <a href="{{ $ctaPrimaryUrl }}" class="lp-btn lp-btn-primary">{{ $ctaPrimaryLabel }}</a>
            <a href="{{ $ctaSecondaryUrl }}" class="lp-btn lp-btn-ghost">{{ $ctaSecondaryLabel }}</a>
        </div>

        @if($heroImage !== '')
            <div style="margin-top:44px;border-radius:var(--radius);border:1px solid var(--line);overflow:hidden;background:var(--surface);">
                <img src="{{ $heroImage }}" alt="{{ $heroTitle }}" style="width:100%;max-height:460px;object-fit:cover;">
            </div>
        @endif
    </div>
</section>

<section id="features" class="lp-section-tight lp-section-alt">
    <div class="lp-wrap" style="max-width:860px;">
        <h2 class="lp-h2" style="margin-bottom:24px;">قابلیت‌های اصلی</h2>
        <div>
            @foreach($features as $feat)
                <div style="display:grid;grid-template-columns:56px minmax(0,1fr);gap:16px;padding-block:22px;border-top:1px solid var(--line);align-items:baseline;">
                    <span class="lp-bento-num" style="font-size:14px;">{{ $feat['num'] }}.</span>
                    <div>
                        <h3 style="margin:0 0 6px;font-size:17px;font-weight:800;color:var(--ink);">{{ $feat['title'] }}</h3>
                        <p style="margin:0;font-size:14.5px;color:var(--ink-2);line-height:1.85;">{{ $feat['desc'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
