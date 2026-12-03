---
name: sazeh-pilot-core
description: راهنمای جامع معماری، جریان درخواست، نمونه کدهای عملی، دستورات Artisan، تست‌نویسی و مایگریشن روی «هسته پایلوت سازه» (Laravel 12 SaaS & Multi-Domain Plugin Core) برای ساخت افزونه‌ها و پروژه‌های جدید (املاک، فروشگاه، کلینیک، مارکت‌پلیس و...) بدون بازنویسی احراز هویت، مالی، دسترسی‌ها، منوساز، سئو و تقویم شمسی.
---

# مهارت توسعه روی هسته پایلوت سازه (Sazeh Pilot Core)

این سند نقشه کامل معماری، قراردادها، جریان اجرای درخواست، نمونه کدهای عملی، مرجع فرمان‌های Artisan، راهنمای تست `SQLite :memory:` و روند مایگریشن/ارتقای نسخه در هسته **سازه (`la-saas`)** است. هر پروژه یا افزونه دامنه‌ای که روی این هسته سوار می‌شود باید دقیقاً مطابق این چارچوب ساخته شود تا بدون تغییر در فایل‌های هسته (`packages/sazeh-core` یا `routes/web.php`) به کل امکانات احراز هویت، اشتراک، درگاه پرداخت، کیف پول، سئو، رسانه و تقویم شمسی متصل بماند.

---

## ۱. معماری ۳ لایه و خط قرمزها

- **بستر فنی**: Laravel 12، PHP 8.2+، MariaDB/MySQL (`InnoDB`, `utf8mb4_unicode_ci`) در محیط اجرا و `SQLite :memory:` در تست‌های خودکار.
- **لایه ۱ — هسته (`packages/sazeh-core`)**: موتور چندمستأجری (`CurrentContext`, `BelongsToWorkspace`)، احراز هویت، نقش‌ها و دسترسی‌ها (`Gatekeeper`)، منوساز (`MenuService`)، رجیستری ماژول‌ها (`ModuleRegistry`)، رجیستری افزونه‌های دامنه (`DomainPluginRegistry`)، موتور سئو (`SeoManager`, `SitemapRegistry`, `ApplySeoHeaders`)، کیف پول/معرف (`WalletReferralService`)، سهمیه‌بندی (`EntitlementService`) و تقویم شمسی (`Jalali`).
- **لایه ۲ — ماژول‌های پایه (`app/Modules/*`)**: ماژول‌های آماده شامل `platform-settings` (۱۴ گروه تنظیمات)، `Panels` (اشتراک، کوپن، پرداخت یکپارچه)، `Wallet`، `Media` (صف)، `Backup`، `PublicCustomer` (`/customer/*`)، `Notifications` (SMS و اعلان)، `Plugins` (مدیریت افزونه‌ها و `/`)، `Seo` (`/robots.txt`, `/sitemap.xml`)، `Contact` و `Auth`.
- **لایه ۳ — افزونه‌های دامنه (`app/Plugins/{StudlyName}`)**: محل قرارگیری هر محصول یا کسب‌وکار جدید (املاک، فروشگاه، نوبت‌دهی و...).

### خط قرمزهای تغییر نکردن هسته
1. مسیر `routes/web.php` و فایل‌های داخل `packages/sazeh-core/` برای منطق اختصاصی پروژه جدید **ویرایش نمی‌شوند**.
2. نیازی به ویرایش `bootstrap/providers.php` نیست؛ `PlatformConfigServiceProvider::discoverLocalPlugins()` تمام افزونه‌های داخل `app/Plugins/*` را به‌صورت خودکار شناسایی و ثبت می‌کند.
3. تمام داده‌های متعلق به مشتریان SaaS (خریداران اشتراک) باید ستون `workspace_id` و تفکیک فضای کاری داشته باشند.
4. هیچ افزونه‌ای نباید ورود/ثبت‌نام، کیف پول، کد تخفیف یا درگاه بانکی اختصاصی بنویسد.

---

## ۲. چهار حالت بهره‌برداری و سه لایه کاربری

هسته از طریق تنظیم `operating_mode.tenancy_mode` در یکی از ۴ حالت زیر کار می‌کند و افزونه در متد `supportedModes()` حالت‌های سازگار را برمی‌گرداند:

1. **`single_owner` (تک‌نفره)**: کل پلتفرم در اختیار مالک سایت؛ بدون فروش عمومی اشتراک.
2. **`single_team` (تک‌مجموعه / تیمی)**: یک فضای کاری مرکزی با کارمندان و نقش‌های داخلی بدون فروش عمومی اشتراک.
3. **`saas_multi_tenant` (پلتفرم اشتراکی SaaS)**: فروش پلن‌های اشتراک در `/panels`؛ هر خریدار فضای کاری ایزوله (`workspace_id`) دارد.
4. **`marketplace` (مارکت‌پلیس / تجمیع‌کننده)**: فروشندگان/مشاوران در فضای کاری دارای اشتراک فعالیت می‌کنند و مشتریان نهایی بدون خرید پنل از پورتال عمومی `/customer/*` استفاده می‌کنند.

### سه لایه کاربری آماده
- **مالک و مدیران پلتفرم (`/admin/*`)**: کنترل با نقش سیستمی، `EnsureContext` و `Gatekeeper`.
- **خریداران اشتراک و تیم فضای کاری (`/{plugin-slug}/*`, `/panel`)**: ورود مشترک از `/login` (با OTP، رمز، کپچا، بازیابی رمز)، سوئیچ فضای کاری و محدودیت پلن.
- **مشتریان عمومی بدون فضای کاری (`/customer/*`)**: جدول `core_public_accounts`، میان‌افزارهای `sazeh.public_customer` (`EnsurePublicCustomer`) و `RedirectPureCustomerToPortal` (جلوگیری از ورود مشتری خام به پنل SaaS)، و مسیر `/customer/upgrade` برای ارتقا به خریدار پنل.

---

## ۳. چرخه Boot و نمودار جریان درخواست (Request Flow)

### ۳.۱. ترتیب دقیق لود سرویس‌ها و رجیستری‌ها هنگام Boot اپلیکیشن

```text
1. PlatformConfigServiceProvider::register()
   ├── اتصال سرویس‌های SmsManager / SmsGateway, SeoManager, SitemapRegistry, HomeResolverService
   ├── discoverLocalPlugins() ──> اسکن پوشه app/Plugins/{Studly}/
   │     ├── اگر {Studly}ServiceProvider.php بود ──> $app->register(...)
   │     └── در غیراین‌صورت {Studly}Plugin.php ──> ثبت در DomainPluginRegistry
   └── appendPilotModulesConfig() ──> افزودن ماژول‌های پایه به config('sazeh.modules')

2. SazehServiceProvider::register() & boot()
   ├── ساخت ModuleRegistry از config('sazeh.modules') + PagesModule
   ├── ثبت میان‌افزارها:
   │     ├── 'sazeh.context'    => EnsureContext
   │     ├── 'sazeh.page'       => AuthorizePage
   │     ├── 'sazeh.can'        => AuthorizePermission
   │     ├── 'sazeh.subscribed' => EnsureActiveSubscription
   │     └── گروه 'sazeh'       => [EnsureContext, AuthorizePage]
   ├── لود Views / Migrations / Routes / Commands تمام ماژول‌های ثبت‌شده
   └── متصل‌کردن Gate::before به ModuleRegistry::permissionCatalog() + Gatekeeper

3. PlatformConfigServiceProvider::boot()
   ├── لود میان‌افزارهای سئو و امنیت:
   │     ├── push ApplySeoHeaders به گروه web و HttpKernel
   │     ├── ثبت 'sazeh.public_customer' => EnsurePublicCustomer
   │     └── ثبت VerifyLoginCaptcha & VerifyRegistrationCode در web
   ├── همگام‌سازی تنظیمات زنده پلتفرم (فونت، رنگ، روش ورود، SMTP، پیامک) با config()
   └── ادغام تب تنظیمات افزونه‌های فعال در platform-config.groups (syncPluginsToPlatformConfig)
```

### ۳.۲. نمودار جریان درخواست‌های HTTP در سه مسیر اصلی

```text
[مسیر A: صفحه اصلی و صفحات عمومی افزونه] (/, /p/{slug}, /sitemap.xml, /robots.txt)
  Request ─> گروه web (Session/CSRF/Captcha)
          ─> کنترلر (HomeController از HomeResolverService یا RealEstateController@home)
          ─> بررسی فعال‌بودن افزونه: PluginManifestService::isActive('real_estate')
          ─> تنظیم متا و Canonical با SeoManager ─> رندر Blade با @include('sazeh::partials.seo')
          ─> Response عبور از ApplySeoHeaders:
               ├── اگر storage.allow_indexing = true  ─> بدون noindex (قابل ایندکس)
               └── اگر storage.allow_indexing = false ─> افزودن Header: X-Robots-Tag: noindex, nofollow

[مسیر B: پنل فضای کاری افزونه و پنل مدیریت] (/real-estate/* یا /admin/*)
  Request ─> گروه web ─> auth
          ─> گروه sazeh:
               1) EnsureContext (تشخیص فضای کاری یا پنل مالک، ساخت CurrentContext)
               2) AuthorizePage (تطبیق نام روت با صفحه مجاز در core_menu_items)
          ─> [اختیاری در مسیرهای دارای مجوز صریح]: sazeh.can:{permission} (AuthorizePermission)
          ─> [اختیاری در پنل افزونه]: sazeh.subscribed (EnsureActiveSubscription)
               ├── اگر وضعیت active یا grace      ─> ادامه به کنترلر
               ├── اگر وضعیت read_only و متد GET  ─> ادامه در حالت فقط‌خواندنی (sazeh_read_only=true)
               └── اگر expired یا POST در read_only ─> ریدایرکت به panels.subscribe.index (یا 402 JSON)
          ─> کنترلر: چک سهمیه با EntitlementService ─> منطق دامنه / UnifiedCheckoutService
          ─> Response عبور از ApplySeoHeaders ─> ارسال خودکار X-Robots-Tag: noindex, nofollow

[مسیر C: پورتال مشتریان عمومی در حالت مارکت‌پلیس] (/customer/*)
  Request ─> گروه web ─> sazeh.public_customer (EnsurePublicCustomer)
          ─> CustomerPortalController (داشبورد، کیف پول، پروفایل، ارتقا به پنل)
          ─> اگر مشتری بخواهد وارد مسیرهای فضای کاری شود: RedirectPureCustomerToPortal مانع می‌شود
          ─> ApplySeoHeaders ─> ارسال خودکار X-Robots-Tag: noindex, nofollow
```

---

## ۴. نمونه کدهای عملی استاندارد (آماده الگوگیری برای املاک و هر افزونه جدید)

### ۴.۱. کلاس اصلی افزونه (`DomainPluginContract`)

فایل: `app/Plugins/RealEstate/RealEstatePlugin.php`

```php
<?php

namespace App\Plugins\RealEstate;

use Sazeh\Core\Contracts\DomainPluginContract;

final class RealEstatePlugin implements DomainPluginContract
{
    public function key(): string
    {
        return 'real_estate';
    }

    public function supportedModes(): array
    {
        return ['single_owner', 'single_team', 'saas_multi_tenant', 'marketplace'];
    }

    public function homeRoute(): ?string
    {
        return 'real_estate.home';
    }

    public function settingsSchema(): array
    {
        return [
            'label' => 'افزونه: املاک و مستغلات',
            'description' => 'تنظیمات اختصاصی سامانه املاک در /admin/platform-config',
            'fields' => [
                'enabled' => [
                    'label' => 'فعال‌بودن ویترین عمومی املاک',
                    'type' => 'toggle',
                    'default' => true,
                ],
                'default_quota' => [
                    'label' => 'سهمیه پایه آگهی ملک در پلن رایگان',
                    'type' => 'number',
                    'default' => 20,
                ],
                'featured_fee_minor' => [
                    'label' => 'تعرفه نردبان و ویژه کردن آگهی (تومان)',
                    'type' => 'number',
                    'default' => 50000,
                ],
            ],
        ];
    }

    public function publicActorRoles(): array
    {
        return [
            'buyer' => ['label' => 'خریدار / متقاضی ملک'],
            'owner' => ['label' => 'مالک آگهی‌دهنده'],
        ];
    }

    public function billableFeatures(): array
    {
        return [
            'real_estate_max_listings' => [
                'label' => 'سقف ثبت آگهی فعال ملک',
                'type' => 'numeric',
                'default' => 20,
            ],
            'real_estate_3d_tour' => [
                'label' => 'تور مجازی ۳۶۰ درجه ملک',
                'type' => 'boolean',
                'default' => false,
            ],
        ];
    }

    public function payableTypes(): array
    {
        return [
            'real_estate_featured' => ['label' => 'ارتقا و نردبان آگهی ملک'],
            'real_estate_visit_deposit' => ['label' => 'بیعانه رزرو بازدید / قرارداد'],
        ];
    }

    public function domainEvents(): array
    {
        return [
            'real_estate.listing.created',
            'real_estate.listing.featured_paid',
        ];
    }
}
```

### ۴.۲. سرویس‌پروایدر افزونه (`ServiceProvider` با لود خودکار مایگریشن، ویو، مسیر و نقشه سایت)

فایل: `app/Plugins/RealEstate/RealEstateServiceProvider.php`

```php
<?php

namespace App\Plugins\RealEstate;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Sazeh\Core\Plugins\DomainPluginRegistry;
use Sazeh\Core\Seo\SitemapRegistry;

class RealEstateServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(RealEstatePlugin::class);
    }

    public function boot(): void
    {
        if ($this->app->bound(DomainPluginRegistry::class)) {
            $this->app->make(DomainPluginRegistry::class)->register(RealEstatePlugin::class);
        }

        $migrationsDir = __DIR__ . '/database/migrations';
        if (is_dir($migrationsDir)) {
            $this->loadMigrationsFrom($migrationsDir);
        }

        $viewsDir = __DIR__ . '/views';
        if (is_dir($viewsDir)) {
            $this->loadViewsFrom($viewsDir, 'plugin_real_estate');
        }

        $routesFile = __DIR__ . '/routes.php';
        if (file_exists($routesFile) && ! Route::has('real_estate.home')) {
            $this->loadRoutesFrom($routesFile);
        }

        if ($this->app->bound(SitemapRegistry::class)) {
            $this->app->make(SitemapRegistry::class)->registerProvider('real_estate', static function (): array {
                if (! Route::has('real_estate.home')) {
                    return [];
                }
                return [
                    ['loc' => route('real_estate.home'), 'changefreq' => 'daily', 'priority' => '0.9'],
                    // آدرس‌های عمومی آگهی‌های تاییدشده را نیز می‌توانید اینجا اضافه کنید
                ];
            });
        }
    }
}
```

### ۴.۳. ماژول استاندارد برای ثبت منو و نقش بدون خطای «هیچ نقشی» (`Module`)

هر بخش مدیریتی یا فضای کاری که باید در `/admin/menus` با نقش قابل تیک‌زدن نمایش داده شود، باید یک کلاس `Module` ثبت‌شده در `config('sazeh.modules')` (یا `PlatformConfigServiceProvider::pilotModuleMap`) داشته باشد.

> **قانون طلایی**: اگر از مجوزهای موجود هسته (مثل `panels.manage` یا `platform-config.view`) استفاده می‌کنید، متد `permissions()` باید آرایه خالی `[]` برگرداند تا `ModuleRegistry::permissionCatalog()` خطای کلید تکراری ندهد. فقط مجوزهای کاملاً جدید را در `permissions()` معرفی کنید.

```php
<?php

namespace App\Modules\RealEstate;

use Sazeh\Core\Modules\Module;

class RealEstateModule extends Module
{
    public function key(): string
    {
        return 'real-estate';
    }

    public function title(): string
    {
        return 'مدیریت املاک';
    }

    public function permissions(): array
    {
        // فقط مجوزهای جدید اختصاصی؛ در صورت استفاده از مجوزهای آماده هسته [] برگردانید
        return [
            'real_estate.manage' => [
                'title' => 'مدیریت آگهی‌ها و فایل‌های ملک',
                'panel' => 'workspace', // platform | workspace | any
            ],
        ];
    }

    public function pages(): array
    {
        return [
            [
                'route' => 'real_estate.workspace',
                'panel' => 'workspace',
                'title' => 'فایل‌های املاک',
                'permission' => 'real_estate.manage',
            ],
        ];
    }

    public function menu(): array
    {
        return [
            [
                'key' => 'w.real_estate',
                'panel' => 'workspace',
                'title' => 'املاک و فایل‌ها',
                'icon' => 'home',
                'route' => 'real_estate.workspace',
                'sort' => 35,
            ],
        ];
    }

    public function views(): ?string
    {
        return null; // ویوها توسط RealEstateServiceProvider لود می‌شوند
    }

    public function routes(): ?string
    {
        return null; // روت‌ها توسط RealEstateServiceProvider لود می‌شوند تا دوبار ثبت نشوند
    }
}
```

### ۴.۴. آیتم قابل پرداخت (`PayableContract`) + بررسی سهمیه (`EntitlementService`)

```php
<?php

namespace App\Plugins\RealEstate\Models;

use Illuminate\Support\Facades\DB;
use Sazeh\Core\Contracts\PayableContract;

final class FeaturedListingPayable implements PayableContract
{
    public function __construct(
        private readonly int $listingId,
        private readonly ?int $workspaceId,
        private readonly ?int $userId,
        private readonly int $amountMinor,
        private readonly ?string $referralCode = null,
    ) {}

    public function payableType(): string { return 'real_estate_featured'; }
    public function payableId(): int|string { return $this->listingId; }
    public function workspaceId(): ?int { return $this->workspaceId; }
    public function payerUserId(): ?int { return $this->userId; }
    public function grossAmountMinor(): int { return $this->amountMinor; }
    public function description(): string { return "نردبان آگهی ملک #{$this->listingId}"; }
    public function referralCode(): ?string { return $this->referralCode; }

    public function markAsPaid(string $gatewayDriver, string $referenceId, int $paidAmountMinor): void
    {
        DB::table('real_estate_listings')
            ->where('id', $this->listingId)
            ->update(['is_featured' => true, 'featured_paid_at' => now()]);
    }

    public function markAsFailed(string $reason): void
    {
        // ثبت لاگ یا پیام خطا روی سفارش
    }
}
```

بررسی سهمیه و شروع پرداخت داخل کنترلر:

```php
$ws = $ctx->workspace();
$currentCount = DB::table('real_estate_listings')->where('workspace_id', $ws->id)->count();

if (! $entitlements->withinQuota($ws, 'real_estate_max_listings', $currentCount, 1)) {
    return back()->with('error', 'سقف آگهی‌های پلن فعلی شما تکمیل شده است.');
}

// بررسی دسترسی به قابلیت بولی (مثلاً تور ۳۶۰)
if (! $entitlements->allows($ws, 'real_estate_3d_tour')) {
    // نمایش پیام ارتقای پلن
}

$init = $checkout->initiatePayment($payable, [
    'use_wallet' => $request->boolean('use_wallet'),
    'coupon_code' => (string) $request->input('coupon_code', ''),
]);
```

### ۴.۵. فرم تاریخ شمسی، تبدیل در کنترلر و نمایش شمسی در Blade

استفاده از `<input type="date">` یا `<input type="datetime-local">` **ممنوع** است:

```blade
{{-- در فایل Blade --}}
@include('sazeh::partials.jalali-picker')

<input type="text" name="published_until" data-jalali-picker="datetime"
       value="{{ old('published_until', \App\Modules\Panels\Models\PanelRules::toJalali($item->published_until, true)) }}"
       placeholder="مثال: 1405/09/15 14:30">
```

```php
// در کنترلر (تبدیل تاریخ شمسی ورودی با ارقام فارسی یا لاتین در Asia/Tehran)
use Sazeh\Core\Support\Jalali;
use Illuminate\Support\Carbon;

$gregorianDate = Jalali::parse('1405/09/15'); // اگر نامعتبر باشد (مثل 1405/12/30) مقدار null برمی‌گرداند
if ($gregorianDate === null) {
    return back()->withErrors(['published_until' => 'تاریخ شمسی واردشده معتبر نیست.']);
}
$utcTimestamp = Carbon::createFromFormat('Y-m-d H:i:s', $gregorianDate . ' 23:59:59', 'Asia/Tehran')
    ->setTimezone((string) config('app.timezone', 'UTC'));
```

---

## ۵. مرجع کامل دستورات Artisan هسته (`php artisan sazeh:*`)

| دستور | آرگومان‌ها و آپشن‌ها | کارکرد دقیق |
|---|---|---|
| `sazeh:install` | — | نصب اولیه هسته، آماده‌سازی نقش‌های پایه و جداول اولیه |
| `sazeh:sync` | — | همگام‌سازی خودکار مجوزها (`core_permissions`)، نقش‌های سیستمی (`core_roles`) و صفحات منو (`core_menu_items`) از روی `ModuleRegistry` |
| `sazeh:page` | `{name}` و آپشن پنل | ساخت سریع صفحه Blade فایلی در `resources/views/pages/{platform\|workspace}` |
| `sazeh:make-plugin` | `{name}` `{--title=}` `{--force}` | تولید اسکلت استاندارد افزونه دامنه در `app/Plugins/{Studly}` |
| `sazeh:verify` | — | ممیزی سلامت کل سیستم (مسیرهای مشتری، رسانه، `jobs`/`failed_jobs`، دیسک `public`، رجیستری‌ها، کوپن، پرداخت یکپارچه، `sazeh.subscribed`، `SmsManager`، `NotificationService`، `HomeResolverService`، `SeoManager`، نبود `public/robots.txt` استاتیک و نبود آیتم منسوخ در منو) |
| `sazeh:backup` | `{--format=zip\|sql\|json}` `{--no-files}` `{--with-code}` `{--cleanup}` | تهیه بکاپ کامل از دیتابیس، فایل‌های آپلودی و در صورت نیاز سورس‌کد (بدون `vendor` و `.env`) |
| `sazeh:commissions:release` | — | آزادسازی خودکار پورسانت‌های معلق معرف که دوره انتظار (`hold_days`) آن‌ها به سررسید رسیده است |
| `sazeh:subscriptions:notify-expiring` | `{--days=3}` | ارسال هشدار انقضای نزدیک اشتراک‌ها (بین ۱ تا ۳۰ روز مانده) از طریق `in_app` و `sms` با جلوگیری از ارسال تکراری در ۴۸ ساعت |

### خروجی دقیق دستور `php artisan sazeh:make-plugin RealEstate --title="املاک"`

اجرای این فرمان دقیقاً **۷ فایل استاندارد** در مسیر `app/Plugins/RealEstate/` می‌سازد:
1. `RealEstatePlugin.php` — پیاده‌سازی کامل `DomainPluginContract` (`key = real_estate`)
2. `RealEstateServiceProvider.php` — ثبت خودکار در `DomainPluginRegistry`، لود ویوها (`plugin_real_estate::*`)، لود روت‌ها و ثبت در `SitemapRegistry`
3. `Models/SamplePayableItem.php` — کلاس نمونه پیاده‌ساز `PayableContract`
4. `Http/Controllers/RealEstateController.php` — اکشن‌های `home()` (با `SeoManager`), `workspace()` (با `EntitlementService`), و `createSampleCheckout()` (با `UnifiedCheckoutService`)
5. `routes.php` — مسیر عمومی `/p/real-estate` (`real_estate.home`) و گروه فضای کاری `/real-estate/*` زیر میان‌افزارهای `['web', 'sazeh', 'sazeh.subscribed']`
6. `views/home.blade.php` — صفحه عمومی متصل به `@include('sazeh::partials.seo')`
7. `views/workspace.blade.php` — نمای پنل فضای کاری متصل به `@extends('sazeh::layouts.dashboard')` و فرم تست پرداخت

*(نکته: اگر افزونه شما جداول دیتابیس اختصاصی دارد، پوشه `database/migrations/` را داخل `app/Plugins/RealEstate/` بسازید و در `ServiceProvider::boot()` دستور `$this->loadMigrationsFrom(__DIR__ . '/database/migrations');` را اضافه کنید.)*

---

## ۶. راهنمای عملی تست‌نویسی در `SQLite :memory:`

تست‌های Feature پروژه در فایل `tests/Feature/SazehPilotCoreTest.php` روی دیتابیس `SQLite :memory:` اجرا می‌شوند. از آنجا که برخی جداول پایه ماژول‌ها به‌صورت `ensureSchema()` در زمان اجرا ساخته می‌شوند، در متد `setUp()` تست خود الگوی **`ensureInMemoryTestingSchema()`** را اجرا کنید تا در `:memory:` جداول مرجع (`users`, `core_workspaces`, `core_workspace_features`, `core_menu_items`, `platform_settings`, ...) آماده باشند و سپس مایگریشن یا `ensureSchema()` افزونه خودتان را صدا بزنید.

### الگوی کامل Feature Test برای افزونه جدید (املاک)

```php
<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Sazeh\Core\Billing\EntitlementService;
use Sazeh\Core\Plugins\DomainPluginRegistry;
use Sazeh\Core\Tenancy\Models\Workspace;
use Tests\TestCase;

class RealEstatePluginTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureBaseInMemorySchema();
    }

    private function ensureBaseInMemorySchema(): void
    {
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
            return;
        }
        // ایجاد جداول پایه در صورت نبود (مشابه SazehPilotCoreTest::ensureInMemoryTestingSchema)
        if (! Schema::hasTable('real_estate_listings')) {
            Schema::create('real_estate_listings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('workspace_id')->index();
                $table->string('title');
                $table->boolean('is_featured')->default(false);
                $table->timestamps();
            });
        }
    }

    public function test_plugin_is_registered_enforces_quota_and_respects_seo(): void
    {
        // ۱) تایید ثبت افزونه در DomainPluginRegistry
        $registry = app(DomainPluginRegistry::class);
        $this->assertTrue($registry->has('real_estate'));

        // ۲) بررسی سیاست سهمیه در EntitlementService
        $wsId = DB::table('core_workspaces')->insertGetId([
            'name' => 'آژانس نمونه', 'slug' => 'agency-1', 'status' => 'active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('core_workspace_features')->insert([
            'workspace_id' => $wsId,
            'feature' => 'real_estate_max_listings',
            'enabled' => true,
            'limit_value' => 2,
            'is_unlimited' => false,
        ]);

        $ws = Workspace::findOrFail($wsId);
        $entitlements = app(EntitlementService::class);
        $this->assertTrue($entitlements->withinQuota($ws, 'real_estate_max_listings', 1, 1));
        $this->assertFalse($entitlements->withinQuota($ws, 'real_estate_max_listings', 2, 1));

        // ۳) بررسی هدر noindex روی مسیر فضای کاری و باز بودن صفحه عمومی در حالت allow_indexing
        $this->get('/p/real-estate')->assertStatus(200);
        $this->get('/login')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_jalali_date_validation_rejects_invalid_leap_day(): void
    {
        $this->assertNotNull(\Sazeh\Core\Support\Jalali::parse('1405/09/11'));
        $this->assertNull(\Sazeh\Core\Support\Jalali::parse('1405/12/30')); // سال غیرکبیسه
    }
}
```

> **نکته تست مسیرهای POST در PHPUnit**: اگر در تست خود کنترلر از `back()->with(...)` استفاده می‌کند، به‌جای فراخوانی مستقیم متد کنترلر از `$this->withoutMiddleware()->post(route('...'), [...])` استفاده کنید تا سشن لاراول برای Flash Message در دسترس باشد، و در بلوک `finally` رکوردهای ساخته‌شده روی دیتابیس واقعی (در صورت اجرای تست غیرایزوله) را پاکسازی کنید.

---

## ۷. وضعیت مایگریشن‌ها و روند آپ‌گرید نسخه‌ای

ساختار دیتابیس در سازه (`la_saas3_db` با ۳۷ جدول پایه) در سه سطح مدیریت می‌شود:

1. **مایگریشن‌های هسته و تنظیمات**:
   - `packages/sazeh-core/database/migrations` (جداول `core_workspaces`, `core_roles`, `core_permissions`, `core_menu_items`, `core_workspace_features` و...)
   - `app/Modules/platform-settings/database/migrations` (`platform_settings`, `registration_field_policies`, `platform_audit_logs`)
   - با فرمان استاندارد `php artisan migrate` اجرا می‌شوند.
2. **جداول خودترمیم سرویس‌های پایه (`ensureSchema()`)**:
   - سرویس‌های `CouponService`, `MediaService`, `NotificationService`, `PublicCustomerService`, `PluginManifestService` دارای متد `ensureSchema()` هستند که هنگام نصب یا ارتقا بدون پاک‌کردن داده‌ها وجود جدول (`Schema::hasTable`) و ستون‌های جدید (`Schema::hasColumn`) را کنترل و اضافه می‌کنند.
3. **مایگریشن‌های دامنه‌ای افزونه‌ها (`app/Plugins/{Studly}/database/migrations`)**:
   - هر جدول جدید افزونه باید نام‌گذاری پیشونددار (مثل `re_listings`, `re_visit_requests`)، ستون اجباری `workspace_id` (`unsignedBigInteger()->index()`)، `timestamps()` و ترجیحاً `softDeletes()` داشته باشد.
   - برای تغییر ساختار در نسخه‌های بعدی افزونه، **هرگز فایل مایگریشن قدیمی منتشرشده را ویرایش نکنید**؛ یک فایل مایگریشن افزایشی جدید (با بررسی `Schema::hasColumn` در صورت نیاز به سازگاری) بسازید.

### روند استاندارد ارتقای نسخه (Upgrade Workflow)

هنگام دریافت نسخه جدید هسته یا انتشار نسخه جدید افزونه روی سرور یا محیط توسعه، ترتیب زیر را رعایت کنید:

```bash
php artisan sazeh:backup --format=zip
git pull origin main
composer dump-autoload
php artisan migrate --force
php artisan sazeh:sync
php artisan optimize:clear
php artisan sazeh:verify
php artisan test
```

---

## ۸. چک‌لیست کنترل نهایی قبل از تحویل هر افزونه

1. افزونه با `sazeh:make-plugin` ساخته شده و `DomainPluginContract` (شامل `supportedModes`, `homeRoute`, `settingsSchema`, `billableFeatures`, `payableTypes`) کامل پیاده‌سازی شده است.
2. صفحات منودار در یک کلاس `Module` با مجوز غیرتکراری ثبت شده و پس از `php artisan sazeh:sync` در `/admin/menus` بدون برچسب «هیچ نقشی» نمایش داده می‌شوند.
3. تمام موجودیت‌های متعلق به مشتریان SaaS دارای `workspace_id` هستند و سهمیه‌شان با `EntitlementService::withinQuota()` کنترل می‌شود.
4. تمام پرداخت‌ها از `PayableContract` + `UnifiedCheckoutService` عبور می‌کنند تا کوپن، کیف پول و کمیسیون معرف خودکار کار کنند.
5. صفحات عمومی به `sazeh::partials.seo` و `SitemapRegistry` متصل‌اند، فایل استاتیک `public/robots.txt` وجود ندارد، و صفحات داشبورد هدر `X-Robots-Tag: noindex, nofollow` دارند.
6. تمام ورودی‌ها و خروجی‌های تاریخ از `sazeh::partials.jalali-picker`، `Jalali::parse()` و `PanelRules::toJalali()` استفاده می‌کنند.
7. تست‌های `SQLite :memory:` و فرمان `php artisan sazeh:verify` بدون خطا پاس شده‌اند.

---

## ۹. استانداردهای تکمیلی و نقشه راه قابلیت‌های حیاتی

علاوه بر هسته پایه، رعایت ماتریس قابلیت‌های زیر در تمام توسعه‌های فعلی و آتی الزامی است:

| قابلیت | هدف اجرایی | اولویت | وضعیت در معماری |
|---|---|---|---|
| **Tenant Security** | جداسازی اجباری داده‌ها در سطح Query، نوشتن و مجوزها | حیاتی | الزامی در همه مدل‌های فضای کاری |
| **Plugin Lifecycle** | چرخه کامل نصب، فعال‌سازی، غیرفعال‌سازی (بدون حذف داده) و ارتقا | حیاتی | `PluginManifestService` + استاندارد Manifest |
| **Plugin Dependencies** | اعلام و بررسی پیش‌نیازها و حداقل نسخه Core پیش از فعال‌سازی | بالا | قرارداد `manifest()` / وابستگی افزونه |
| **License Manager** | مدیریت لایسنس مستقل محصولات نصب لوکال و دستگاهی | بالا | ماژول مستقل از اشتراک SaaS |
| **Audit Trail** | ثبت مداوم فعالیت کاربران و مدیران | بالا | `platform_audit_logs` + `core_security_logs` |
| **Feature Flags** | فعال/غیرفعال‌سازی تدریجی و هدفمند قابلیت‌ها | بالا | تنظیمات پلتفرم + `EntitlementService` |
| **API Versioning** | نسخه‌بندی منظم مسیرهای API (`/api/v1/...`) | متوسط | پیشوند نسخه در تمام اندپوینت‌های JSON |
| **Event Bus** | ارتباط کاملاً غیرمستقیم و مقاوم بین افزونه‌ها | بالا | رویدادهای دامنه‌ای + پردازش Idempotent |
| **Health Monitoring** | پایش سلامت سرویس‌ها، صف، دیسک و سئو | بالا | `php artisan sazeh:verify` |
| **Automated Backup** | پشتیبان‌گیری خودکار و بازیابی امن | بالا | `/admin/backups` + `php artisan sazeh:backup` |

---

## ۱۰. پنج اصلاح معماری الزامی (Strict Architectural Rules)

### الف) امنیت چندمستأجری (`BelongsToWorkspace` در سطح Query، نوشتن و URL)

هر مدل متعلق به فضای کاری نباید فقط ستون `workspace_id` داشته باشد؛ بلکه باید از قرارداد **`BelongsToWorkspace`** در سه لایه زیر تبعیت کند تا تغییر ID در URL هرگز باعث دسترسی غیرمجاز نشود:

1. **لایه خواندن (Global Query Scope)**: اعمال خودکار شرط `where('workspace_id', $ctx->workspaceId())` هنگام حضور در کانتکست فضای کاری (`!$ctx->isPlatform()`).
2. **لایه نوشتن (Model Events — `creating` / `updating` / `deleting`)**: تزریق خودکار `workspace_id` هنگام ایجاد و جلوگیری (Abort `403`) از تغییر یا حذف رکوردهایی که `workspace_id` آن‌ها با فضای کاری فعلی هم‌خوانی ندارد.
3. **لایه مجوز و Route Model Binding**: بررسی تعلق رکورد به فضای کاری جاری + بررسی مجوز نقش کاربر پیش از اجرای کنترلر.

```php
<?php

namespace Sazeh\Core\Tenancy\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Sazeh\Core\Tenancy\CurrentContext;

trait BelongsToWorkspace
{
    public static function bootBelongsToWorkspace(): void
    {
        static::addGlobalScope('workspace', function (Builder $builder): void {
            $ctx = app(CurrentContext::class);
            if ($ctx->has() && ! $ctx->isPlatform() && $ctx->workspaceId()) {
                $builder->where($builder->getModel()->getTable() . '.workspace_id', $ctx->workspaceId());
            }
        });

        static::creating(function (Model $model): void {
            $ctx = app(CurrentContext::class);
            if ($ctx->has() && ! $ctx->isPlatform() && empty($model->workspace_id)) {
                $model->setAttribute('workspace_id', $ctx->workspaceId());
            }
        });

        foreach (['updating', 'deleting'] as $event) {
            static::{$event}(function (Model $model): void {
                $ctx = app(CurrentContext::class);
                if ($ctx->has() && ! $ctx->isPlatform() && (int) $model->getAttribute('workspace_id') !== (int) $ctx->workspaceId()) {
                    abort(403, 'دسترسی به رکورد فضای کاری دیگر مجاز نیست.');
                }
            });
        }
    }
}
```

### ب) مدیریت حرفه‌ای افزونه‌ها (Standard Manifest & Dependencies)

هر افزونه علاوه بر متدهای پایه `DomainPluginContract` باید اطلاعات استاندارد زیر را در Manifest خود (`core_plugin_manifests` و متدهای قرارداد) شفاف اعلام کند:
- شناسه (`key`) و نام فارسی افزونه
- نسخه افزونه (`version` مثل `1.2.0`) و **حداقل نسخه Core سازگار (`min_core_version`)**
- وابستگی‌ها (`dependencies` — مثلاً `['real_estate' => '^1.0']`)؛ سیستم نباید اجازه دهد افزونه پیش از نصب و فعال‌بودن پیش‌نیازها فعال شود
- جداول و مسیر Migrationها (`database/migrations`)
- مجوزها (`permissions`) و منوها (`menu` / `pages` در کلاس `Module`)
- تنظیمات (`settingsSchema`)، قابلیت‌های قابل فروش (`billableFeatures`) و انواع پرداخت (`payableTypes`)
- وضعیت نصب (`is_installed`) و فعال‌سازی (`is_active`)

> **خط قرمز نگهداری داده**: غیرفعال‌کردن افزونه (`is_active = false` در `/admin/plugins`) فقط دسترسی مسیرها، تنظیمات و صفحه اصلی افزونه را می‌بندد و **هرگز نباید جدول‌ها یا داده‌های ثبت‌شده افزونه را حذف (`DROP`) کند**.

### ج) سیستم لایسنس مستقل (`License Manager` — جدا از اشتراک SaaS)

به دلیل پشتیبانی هم‌زمان پروژه از فروش **SaaS آنلاین** و **نصب لوکال/اختصاصی روی سرور مشتری**، سیستم لایسنس نرم‌افزار باید کاملاً مستقل از سیستم اشتراک فضای کاری (`EntitlementService` / `panel_orders`) طراحی شود:
- اشتراک SaaS حق استفاده از فضای کاری درون پلتفرم چندمستأجری است؛ **لایسنس (`License Manager`) مجوز اجرای خود نرم‌افزار یا افزونه روی یک نصب/سرور مشخص است.**
- قابلیت‌های الزامی License Manager:
  1. لایسنس دوره‌ای / سالانه با تاریخ شروع و انقضای شفاف
  2. فعال‌سازی و قفل روی شناسه دستگاه/دامنه مشخص (`device_fingerprint` / `domain`) و محدودیت تعداد نصب
  3. اعتبارسنجی دوره‌ای آنلاین با سرور لایسنس
  4. **دوره تنفس آفلاین (Offline Grace Period)** هنگام قطعی موقت اینترنت بدون ازکارافتادن فوری سیستم مشتری
  5. عملیات تمدید، تعلیق و انتقال لایسنس به دستگاه/دامنه جدید
  6. **امضای دیجیتال پاسخ سرور (Digital Signature — HMAC / Ed25519)** و ذخیره امن کش محلی برای جلوگیری از دستکاری فایل لایسنس

### د) سیستم رویدادهای مستقل و مقاوم (`Idempotent Event Bus`)

افزونه‌ها **هرگز نباید مستقیم به جداول یا منطق داخلی یکدیگر Query بزنند**؛ ارتباط بین افزونه‌ها و هسته باید فقط از طریق Event Bus با نام‌های استاندارد انجام شود:
- رویدادهای هسته استاندارد: `subscription.activated`، `workspace.created`، `payment.succeeded` (`sazeh.payable.paid`)، `payment.refunded` (`sazeh.payable.refunded`)، `plugin.activated`، `plugin.deactivated`
- **مقاومت در برابر اجرای دوباره (Idempotency)**: در رویدادهای مالی و حساس (مثل شارژ کیف پول، ثبت کمیسیون معرف، ارتقای آگهی یا ارسال پیامک انقضا)، هر رخداد باید دارای `event_uuid` / `idempotency_key` یکتا باشد و پیش از پردازش در جدول پیگیری ثبت شود تا اجرای تکراری Job یا Webhook هرگز تراکنش یا امتیاز را دو بار اعمال نکند.

### هـ) ۸ تست معماری و کنترل کیفیت الزامی

علاوه بر تست بازشدن صفحات و تست‌های واحد پایه، پیاده‌سازی این ۸ تست معماری در `tests/Feature/` الزامی است:
1. **Tenant Isolation Test**: تایید ایزوله‌بودن کامل بین دو فضای کاری: مشتری A نتواند داده‌های مشتری B را بخواند (`GET`)، ویرایش کند (`PUT/PATCH`)، حذف کند (`DELETE`) و با تغییر ID در URL به رکورد او دسترسی بگیرد (دریافت `403` یا `404`).
2. **Permission Test**: تایید مسدودشدن مسیر با `403` برای نقشی که مجوز صفحه یا اکشن را ندارد و تایید دسترسی پس از تیک‌زدن مجوز.
3. **Plugin Activation Test**: تایید لود مسیرها/تنظیمات پس از فعال‌سازی، خطای `404` هنگام غیرفعال‌بودن، و **حفظ کامل داده‌های دیتابیس پس از غیرفعال‌سازی**.
4. **Plugin Dependency Test**: جلوگیری از فعال‌سازی افزونه در صورت نبود وابستگی یا ناسازگاری `min_core_version`.
5. **Payment Idempotency Test**: ارسال دو باره Webhook / Callback پرداخت یکسان برای یک سفارش و تایید اینکه مبلغ فقط **یک بار** اعمال شده، کوپن یک بار مصرف شده و کمیسیون معرف تکراری ثبت نشده است.
6. **Subscription Expiration Test**: بررسی گذار دقیق وضعیت اشتراک از `active` به `grace`، سپس `read_only` (مسدودیت `POST/PUT/DELETE` و آزادی `GET`) و در نهایت `expired` (هدایت به صفحه تمدید با آزادی مسیرهای تمدید/کیف پول).
7. **License Offline Test**: تایید ادامه کار نرم‌افزار در بازه Offline Grace هنگام قطعی اینترنت، تایید اعتبارسنجی امضای دیجیتال پاسخ، و مسدودشدن پس از اتمام مهلت آفلاین یا دستکاری امضا.
8. **Upgrade Compatibility Test**: اجرای متوالی مایگریشن‌ها، `sazeh:sync` و `sazeh:verify` روی دیتابیس دارای داده قبلی و تایید عدم بروز خطا یا حذف داده.

