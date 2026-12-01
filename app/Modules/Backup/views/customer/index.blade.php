@extends('sazeh::layouts.dashboard')

@section('title', 'پشتیبان‌گیری اطلاعات من')
@section('heading', 'پشتیبان‌گیری اختصاصی اطلاعات حساب و فضای کاری')

@section('content')
<style>
.bk-wrap{display:grid;gap:16px}
.bk-hero{
    background:linear-gradient(135deg,var(--side),var(--pri-dark) 60%,var(--pri));
    color:#fff;border-radius:16px;padding:20px 22px;
    display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:16px;
    box-shadow:0 12px 28px rgba(15,23,42,.12);
}
.bk-hero h2{margin:0 0 6px;font-size:var(--fs-h1);font-weight:800;color:#fff}
.bk-hero p{margin:0;font-size:var(--fs-sm);color:rgba(255,255,255,.88);line-height:1.7;max-width:680px}
.bk-env-pill{
    background:rgba(255,255,255,.14);border:1px solid rgba(255,255,255,.25);
    border-radius:11px;padding:10px 14px;font-size:var(--fs-sm);line-height:1.7;
}
.bk-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
.bk-kpi{
    background:#fff;border:1px solid var(--line);border-radius:14px;padding:14px 16px;
    box-shadow:var(--shadow-sm);display:grid;gap:5px;
}
.bk-kpi-lbl{font-size:var(--fs-sm);color:var(--muted);font-weight:700}
.bk-kpi-val{font-size:19px;font-weight:900;color:var(--ink);font-variant-numeric:tabular-nums}
.bk-card{
    background:#fff;border:1px solid var(--line);border-radius:14px;padding:18px;
    box-shadow:var(--shadow-sm);display:grid;gap:14px;
}
.bk-card-hd{padding-bottom:10px;border-bottom:1px solid #f1f5f9;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap}
.bk-card-hd h3{margin:0;font-size:var(--fs-h2);font-weight:800;color:var(--ink)}
.bk-formats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}
.bk-fmt{
    border:1.5px solid var(--line);border-radius:12px;padding:13px 14px;cursor:pointer;
    display:grid;gap:6px;background:#fcfdff;transition:border-color .15s,background .15s,box-shadow .15s;
}
.bk-fmt:hover{border-color:var(--pri)}
.bk-fmt.is-on{border-color:var(--pri);background:var(--pri2);box-shadow:0 0 0 2px var(--pri-ring)}
.bk-fmt input{display:none}
.bk-fmt-title{font-size:var(--fs-body);font-weight:800;color:var(--ink);display:flex;align-items:center;justify-content:space-between;gap:8px}
.bk-fmt-desc{font-size:var(--fs-sm);color:var(--muted);line-height:1.6}
.bk-btn-pri{
    border:0;border-radius:10px;padding:10px 18px;background:var(--pri);color:var(--pri-on);
    font-family:var(--font-ui);font-size:var(--fs-btn);font-weight:800;cursor:pointer;
    display:inline-flex;align-items:center;gap:8px;
}
.bk-btn-pri:hover{background:var(--pri-hover)}
.bk-list{margin:0;padding:0 18px 0 0;display:grid;gap:6px;font-size:var(--fs-sm);color:var(--ink);line-height:1.7}
@media (max-width:960px){.bk-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.bk-formats{grid-template-columns:1fr}}
@media (max-width:540px){.bk-kpis{grid-template-columns:1fr}}
</style>

<div class="bk-wrap">
    @if ($errors->any())
        <div class="alert no" role="alert">
            @foreach ($errors->all() as $err)
                <div>{{ $err }}</div>
            @endforeach
        </div>
    @endif

    <section class="bk-hero">
        <div>
            <h2>پشتیبان‌گیری اطلاعات حساب و فضای کاری من</h2>
            <p>
                در این بخش می‌توانید از تمامی اطلاعات متعلق به خودتان (پروفایل، فضاهای کاری، اعضا، سفارش‌ها، تراکنش‌های مالی،
                کیف پول، درخواست‌های تسویه و زیرمجموعه‌ها) بدون تداخل با سایر کاربران، بکاپ کامل دریافت کنید.
            </p>
        </div>
        <div class="bk-env-pill">
            <div>محیط اجرا: <strong>{{ $env['env_label'] }}</strong></div>
            <div>حالت پلتفرم: <strong>{{ $env['operating_mode_label'] }}</strong></div>
        </div>
    </section>

    <section class="bk-kpis">
        <div class="bk-kpi">
            <span class="bk-kpi-lbl">فضاهای کاری تحت مالکیت</span>
            <span class="bk-kpi-val">{{ number_format($summary['owned_workspaces']->count()) }}</span>
        </div>
        <div class="bk-kpi">
            <span class="bk-kpi-lbl">اعضا / همکاران</span>
            <span class="bk-kpi-val">{{ number_format($summary['members_count']) }}</span>
        </div>
        <div class="bk-kpi">
            <span class="bk-kpi-lbl">سفارش‌ها و پرداخت‌ها</span>
            <span class="bk-kpi-val">{{ number_format($summary['orders_count']) }}</span>
        </div>
        <div class="bk-kpi">
            <span class="bk-kpi-lbl">تراکنش کیف پول و تسویه‌ها</span>
            <span class="bk-kpi-val">{{ number_format($summary['wallet_tx_count'] + $summary['payouts_count']) }}</span>
        </div>
    </section>

    <section class="bk-card">
        <div class="bk-card-hd">
            <h3>تنظیمات و دانلود فایل پشتیبان</h3>
            <span class="b b-pri">ایزوله و اختصاصی برای حساب شما</span>
        </div>

        <form method="post" action="{{ route('sazeh.backup.download') }}" style="display:grid;gap:16px">
            @csrf

            @if ($summary['owned_workspaces']->count() > 1)
                <label class="f" style="max-width:420px">
                    <span>محدوده فضای کاری</span>
                    <select name="workspace_id">
                        <option value="">همه فضاهای کاری و اطلاعات حساب من</option>
                        @foreach ($summary['owned_workspaces'] as $wsItem)
                            <option value="{{ $wsItem->id }}">{{ $wsItem->name }} ({{ $wsItem->slug }})</option>
                        @endforeach
                    </select>
                </label>
            @elseif ($summary['owned_workspaces']->count() === 1)
                <input type="hidden" name="workspace_id" value="{{ $summary['owned_workspaces']->first()->id }}">
            @endif

            <div>
                <span class="small muted" style="display:block;font-weight:700;margin-bottom:8px">انتخاب فرمت خروجی پشتیبان:</span>
                <div class="bk-formats" id="bkCustFormats">
                    @if ($env['zip_available'])
                        <label class="bk-fmt is-on">
                            <input type="radio" name="format" value="zip" checked>
                            <span class="bk-fmt-title">
                                <span>آرشیو کامل ZIP</span>
                                <span class="b b-pri">پیشنهادی</span>
                            </span>
                            <span class="bk-fmt-desc">شامل فایل JSON + فایل SQL + جداول CSV آماده بازشدن در اکسل + فایل‌های فضای کاری شما.</span>
                        </label>
                    @endif

                    <label class="bk-fmt {{ !$env['zip_available'] ? 'is-on' : '' }}">
                        <input type="radio" name="format" value="json" @checked(!$env['zip_available'])>
                        <span class="bk-fmt-title">
                            <span>فایل ساخت‌یافته JSON</span>
                            <span class="b b-mut">.json</span>
                        </span>
                        <span class="bk-fmt-desc">ساختار استاندارد UTF-8 مناسب بایگانی، پردازش نرم‌افزاری و انتقال داده‌ها.</span>
                    </label>

                    <label class="bk-fmt">
                        <input type="radio" name="format" value="sql">
                        <span class="bk-fmt-title">
                            <span>اسکریپت دیتابیس SQL</span>
                            <span class="b b-mut">.sql</span>
                        </span>
                        <span class="bk-fmt-desc">دستورات آماده SQL فقط برای رکوردهای متعلق به حساب و فضای کاری شما.</span>
                    </label>
                </div>
            </div>

            <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap">
                <span class="small muted">حذف اطلاعات محرمانه رمز عبور و نشست‌ها برای امنیت بیشتر به‌صورت خودکار انجام می‌شود.</span>
                <button type="submit" class="bk-btn-pri">تولید و دانلود فایل پشتیبان</button>
            </div>
        </form>
    </section>

    <section class="bk-card">
        <div class="bk-card-hd">
            <h3>بازیابی ایمن بخش‌های غیرمالی از بکاپ من</h3>
            <span class="b b-ok">حفاظت‌شده (بدون تغییر بخش‌های مالی و اشتراک)</span>
        </div>

        <div class="alert info" style="margin:0">
            برای حفظ امنیت مالی و اشتراک‌ها، بازیابی خریدار فقط از فایل <strong>ZIP یا JSON</strong> اختصاصی انجام می‌شود و
            <strong>سفارش‌ها، پرداخت‌ها، وضعیت و پلن اشتراک، موجودی/تراکنش‌های کیف پول، تسویه حساب، کد معرف و دسترسی‌های سیستمی</strong>
            به‌هیچ‌وجه از فایل بکاپ تغییر داده نمی‌شوند. همچنین قبل از بازیابی، یک نسخه ایمنی خودکار ذخیره می‌گردد.
        </div>

        <form method="post" action="{{ route('sazeh.backup.restore') }}" enctype="multipart/form-data" style="display:grid;gap:14px" data-confirm="آیا از بازیابی بخش‌های غیرمالی انتخاب‌شده اطمینان دارید؟">
            @csrf

            <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px">
                <label class="f">
                    <span>فایل پشتیبان اختصاصی (.zip یا .json)</span>
                    <input type="file" name="backup_file" accept=".zip,.json" required>
                </label>

                @if ($summary['owned_workspaces']->count() > 1)
                    <label class="f">
                        <span>مقصد بازیابی (فضای کاری تحت مالکیت شما)</span>
                        <select name="workspace_id">
                            <option value="">تطبیق خودکار با فضای کاری داخل بکاپ</option>
                            @foreach ($summary['owned_workspaces'] as $wsItem)
                                <option value="{{ $wsItem->id }}">{{ $wsItem->name }} ({{ $wsItem->slug }})</option>
                            @endforeach
                        </select>
                    </label>
                @elseif ($summary['owned_workspaces']->count() === 1)
                    <input type="hidden" name="workspace_id" value="{{ $summary['owned_workspaces']->first()->id }}">
                @endif
            </div>

            <div style="display:grid;gap:8px">
                <span class="small muted" style="font-weight:700">بخش‌های غیرمالی قابل بازیابی:</span>
                <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px">
                    <label style="display:flex;align-items:center;gap:8px;font-size:var(--fs-sm);cursor:pointer">
                        <input type="checkbox" name="sec_workspace" value="1" checked>
                        <span>نام و تنظیمات غیرمالی فضای کاری</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;font-size:var(--fs-sm);cursor:pointer">
                        <input type="checkbox" name="sec_contact" value="1" checked>
                        <span>صفحه ارتباط با ما و راه‌های تماس فضا</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;font-size:var(--fs-sm);cursor:pointer">
                        <input type="checkbox" name="sec_roles_members" value="1" checked>
                        <span>نقش‌های اختصاصی و اعضای تیم فضای کاری</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;font-size:var(--fs-sm);cursor:pointer">
                        <input type="checkbox" name="sec_profile" value="1" checked>
                        <span>اطلاعات غیرمالی پروفایل من (نام، آدرس، تلفن)</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;font-size:var(--fs-sm);cursor:pointer">
                        <input type="checkbox" name="sec_files" value="1" checked>
                        <span>فایل‌های آپلودشده فضای کاری (در فایل ZIP)</span>
                    </label>
                </div>
            </div>

            <label style="display:flex;align-items:center;gap:8px;font-size:var(--fs-sm);color:var(--warn);font-weight:700;cursor:pointer">
                <input type="checkbox" name="confirm_restore" value="1" required>
                <span>تایید می‌کنم بخش‌های غیرمالی انتخاب‌شده جایگزین مقادیر فعلی فضای کاری من شود.</span>
            </label>

            <div style="display:flex;justify-content:flex-end">
                <button type="submit" class="bk-btn-pri">بازیابی بخش‌های غیرمالی من</button>
            </div>
        </form>
    </section>

    <section class="bk-card">
        <div class="bk-card-hd">
            <h3>چه داده‌هایی در بکاپ اختصاصی شما قرار می‌گیرد؟</h3>
        </div>
        <ul class="bk-list">
            <li>اطلاعات پروفایل کاربری، شماره شبا/حساب بانکی ذخیره‌شده و کد معرف اختصاصی شما</li>
            <li>مشخصات فضای کاری تحت مالکیت، نقش‌ها، اعضا و تنظیمات صفحه ارتباط با ما و پیکربندی فضا</li>
            <li>سابقه خریدها، فاکتورها و تراکنش‌های پرداخت اشتراک</li>
            <li>گردش حساب کیف پول، لیست زیرمجموعه‌های معرفی‌شده و وضعیت درخواست‌های تسویه حساب</li>
            <li>داده‌های اختصاصی افزونه‌های دامنه متصل به فضای کاری شما (در صورت وجود)</li>
        </ul>
    </section>
</div>

<script>
(function () {
    var box = document.getElementById('bkCustFormats');
    if (!box) return;
    box.querySelectorAll('.bk-fmt').forEach(function (card) {
        card.addEventListener('click', function () {
            box.querySelectorAll('.bk-fmt').forEach(function (c) { c.classList.remove('is-on'); });
            card.classList.add('is-on');
            var inp = card.querySelector('input[type="radio"]');
            if (inp) inp.checked = true;
        });
    });
})();
</script>
@endsection
