بسته جامع یکپارچه سامانه (کیف پول، معرف و تسویه حساب + سیاست‌های ثبت‌نام + فونت و رنگ + امنیت حساب)

راهنمای نصب:
1. این فایل زیپ را مستقیماً در ریشه پروژه (D:\lara\la-saas) استخراج و Replace کنید.
2. دستورات زیر را در ریشه پروژه اجرا کنید:
   php artisan view:clear
   php artisan optimize:clear
3. صفحه مرورگر را با Ctrl+F5 رفرش کنید.

امکانات و اصلاحات کامل این نسخه (تجمیعی با حفظ تمام فایل‌های قبلی):
۱. تکمیل چرخه کیف پول، کد معرف، حداقل خرید معرف، تسویه حساب و گزارش‌ها:
   - افزودن فیلد «کد معرف» (referral_code) به جدول سیاست‌ها و فیلدهای ثبت‌نام کاربران (registration_field_policies) به‌صورت خودکار (بدون بازنویسی تنظیمات قبلی مدیر) و هماهنگی با وضعیت فعال/غیرفعال بودن سیستم معرف در تنظیمات پلتفرم.
   - پشتیبانی کامل از لینک دعوت ?ref=CODE در صفحه ثبت‌نام (پر شدن خودکار، ذخیره در سشن، اعتبارسنجی وجود کد معرف معتبر و تخصیص کد معرف یکتا و حساب کیف پول به کاربر جدید).
   - افزودن فیلد «دوره انتظار آزادسازی پورسانت معرف پس از خرید (روز)» (referral_hold_days) در بخش ۱۴ و آزادسازی خودکار پورسانت‌های سررسیدشده.
   - افزودن فیلد «حداقل مبلغ خرید برای تعلق پورسانت معرف (تومان)» (referral_min_purchase_amount) در بخش «۱۴. کیف پول، معرف و تسویه» و اعمال آن در محاسبه پورسانت.
   - محاسبه و ثبت خودکار پورسانت معرف هنگام پرداخت و فعال‌سازی سفارش پنل در SubscriptionCheckoutService::activateWorkspacePlan() با رعایت محدوده شمول (اولین سفارش / همه سفارش‌ها / فقط خرید پنل)، نوع پورسانت (درصدی/ثابت)، زمان آزادسازی (آنی یا پس از تکمیل) و جلوگیری از ثبت تکراری.
   - پورتال کیف پول و کد معرف کاربر/خریدار/مالک (/wallet): کپی کد و لینک دعوت، نمایش موجودی قابل برداشت و معلق، قوانین فعال پورسانت، ذخیره شبا و اطلاعات بانکی، ثبت درخواست تسویه با کسر موجودی، جدول زیرمجموعه‌ها و خریدها، گردش کیف پول و وضعیت تسویه‌ها.
   - پنل مدیریت تسویه حساب و گزارش‌های جامع معرف (/admin/wallet-reports): داشبورد آماری، جستجو و فیلتر وضعیت، تایید پرداخت تسویه با ثبت کد پیگیری بانکی، رد درخواست با برگشت خودکار وجه به کیف پول، آزادسازی تکی یا گروهی پورسانت‌های معلق، گزارش رتبه‌بندی معرف‌ها، دفتر کل تراکنش‌ها و خروجی CSV سازگار با اکسل.
   - افزودن لینک مستقیم «کیف پول و معرف» و «گزارش معرف و تسویه» (همراه نشانگر تعداد درخواست‌های در انتظار) در منوی کناری داشبورد.

۲. اصلاحات قبلی (کاملاً حفظ‌شده در همین بسته):
   - رفع قفل حداقل طول رمز عبور روی ۸ در RegisterController و تبعیت کامل از تنظیم «حداقل طول رمز عبور» (از ۴ تا ۶۴ کاراکتر).
   - پشتیبانی از مخفی بودن یا خالی بودن شماره موبایل در سیاست ثبت‌نام برای ResolveIdentity::handle().
   - حذف کلید غیرمتعارف studio_only از فیلدهای fs_h1..fs_sm در PlatformConfigServiceProvider.
   - فونت‌های فارسی (وزیرمتن، ساحل، شبنم) و تنظیم اندازه تک‌تک بخش‌ها به‌صورت پیکسلی + دکمه پیش‌فرض.
   - رنگ‌بندی جداگانه برای مالک سایت، خریدار اشتراک و کاربر.
   - صفحه امنیت حساب (/account/security) با نمایش/مخفی کردن رمز، پیشنهاد رمز قوی و سنجش قدرت رمز.

۳. سیستم جامع پشتیبان‌گیری و بازیابی (سازگار با لوکال و هاست):
   - بدون وابستگی به exec() یا mysqldump (پشتیبانی از MySQL، MariaDB، SQLite و PostgreSQL در هر هاست و سیستم لوکال).
   - تشخیص خودکار محیط اجرا (لوکال / هاست)، حالت بهره‌برداری پلتفرم (بخش ۱۳) و اعمال مهلت نگهداری (بخش ۱۱).
   - پنل پشتیبان‌گیری کامل مالک سایت (/admin/backups):
     * خروجی ZIP کامل (شامل database.sql + data.json + فایل‌های آپلودشده + گزینه سورس کد source_code/ بدون vendor و .env)، خروجی SQL خالص و خروجی JSON.
     * دانلود مستقیم یا ذخیره در آرشیو ایمن (storage/app/sazeh-backups) + پاکسازی فایل‌های منقضی‌شده.
     * بازیابی ایمن بکاپ (.zip, .sql, .json) همراه با تهیه خودکار بکاپ ایمنی قبل از جایگزینی داده‌ها.
     * امکان تهیه خروجی اختصاصی برای هر مشتری/فضای کاری توسط مدیر.
     * دستور Artisan برای زمان‌بندی در هاست و لوکال: php artisan sazeh:backup --format=zip --with-code --cleanup
   - پورتال پشتیبان‌گیری اختصاصی هر مشتری و خریدار (/backup):
     * دانلود ایزوله اطلاعات خود مشتری (پروفایل، فضای کاری تحت مالکیت، اعضا، سفارش‌ها، تراکنش‌ها، کیف پول، تسویه‌ها و زیرمجموعه‌ها) در قالب ZIP (شامل JSON + SQL + CSV اکسل)، JSON یا SQL.
     * بازیابی ایمن بخش‌های غیرمالی توسط خود خریدار (نام و تنظیمات فضا، صفحه ارتباط، نقش‌های غیرسیستمی و اعضا، پروفایل غیرمالی و فایل‌های فضای کاری) با قفل کامل روی سفارش‌ها، پرداخت‌ها، پلن اشتراک، کیف پول و رمز عبور.

۴. تکمیل مسیر «کاربر/خریدار عمومی» جدا از «مالک پنل SaaS» (ماژول PublicCustomer):
   - تفکیک کامل هویت مشتری/خریدار عمومی از مالک پنل کسب‌وکار بدون ایجاد فضای کاری (core_workspaces) و بدون عضویت تیمی (core_memberships).
   - پورتال و احراز هویت اختصاصی مشتریان عمومی:
     * ورود اختصاصی مشتری (/customer/login) با هر دو روش رمز عبور و کد پیامکی (OTP) + کپچای هماهنگ‌شده در VerifyLoginCaptcha.
     * ثبت‌نام سریع مشتری عمومی (/customer/register) فقط با نام، موبایل و کد تایید پیامکی (بدون نیاز به نام شرکت یا ساخت پنل) + پشتیبانی از کد معرف (?ref=CODE).
     * داشبورد مشتری عمومی (/customer) همراه با هوک‌های توسعه برای افزونه‌های بعدی (PublicCustomerService::registerMenuItem و registerWidget).
     * پروفایل و نشانی پستی (/customer/profile)، کیف پول و معرف (/customer/wallet)، امنیت حساب (/customer/security) و مسیر ارتقای اختیاری به مالک پنل (/customer/upgrade).
   - همگام‌سازی ورود و ثبت‌نام یکپارچه:
     * انتخاب‌گر نوع حساب در /register (مشتری/خریدار عمومی یا صاحب پنل SaaS) با کنترل از بخش «۱۳. حالت بهره‌برداری پلتفرم» (default_registration_account_type).
     * رفع قفل ورود مشتریان خالص در LoginController::complete() و هدایت خودکار مشتریان عمومی از /wallet به /customer/wallet بدون ایجاد خطای Context.
     * پشتیبانی از کاربران دوتایی (دارای پنل + مشتری عمومی) برای جابجایی روان بین دو مسیر.
   - مرکز مدیریت مشتریان عمومی در پنل مالک سایت (/admin/public-customers) با جستجو، فیلتر وضعیت، مشاهده آمار کیف پول/تایید موبایل، تعلیق/فعال‌سازی و لینک مستقیم در منوی کناری داشبورد.
   - ثبت رسمی ماژول‌های کیف پول (WalletModule)، پشتیبان‌گیری (BackupModule) و مشتریان عمومی (PublicCustomerModule) در ModuleRegistry و همگام‌سازی خودکار با جدول منوهای هسته (core_menu_items) تا هر ۵ صفحه به‌طور کامل در «مدیریت منوها» (/admin/menus) قابل انتخاب، گروه‌بندی، فعال/غیرفعال‌سازی و تخصیص نقش باشند.

۵. اصلاحات جدید رابط مدیریت منوها و راهنمای HTML:
   - رفع مشکل از بین رفتن استایل صفحات هنگام کلیک روی منوها (ناوبری AJAX در layouts/dashboard.blade.php) با انتقال خودکار @stack('head') و @stack('styles') به <head> صفحه.
   - پاکسازی خودکار آیتم منسوخ‌شده site-settings.index («تنظیمات سایت») از core_menu_items در PlatformConfigServiceProvider هنگام جایگزینی با admin.platform-config.index.
   - قرارگیری نسخه محلی فایل راهنمای HTML در public/sazeh-customer-portal-guide.html (قابل مشاهده در آدرس /sazeh-customer-portal-guide.html).

۶. زیباسازی سراسری تمامی پیام‌ها، هشدارها و پنجره‌های تایید:
   - جایگزینی کامل پنجره‌های پیش‌فرض مرورگر (confirm / alert مثل «localhost:8000 says» هنگام حذف در منوها یا بکاپ) با مودال اختصاصی راست‌به‌چپ (#sazehConfirmModal) و اعلان‌های شناور (#sazehToastStack) در dashboard.blade.php و پورتال مشتری عمومی.
   - بازطراحی پیام‌های خطا/موفقیت/هشدار (.alert و partials/flash.blade.php) با آیکن برداری، دکمه بستن و همگام‌سازی با Toast.

۷. سرویس مرکزی مدیریت فایل و تصویر + سهمیه هر فضای کاری + Queue + تست‌های خودکار پایه:
   - ماژول جدید MediaModule (/media و /admin/media) با ثبت رسمی در مدیریت منوها (/admin/menus).
   - جدول core_media_files با تفکیک کامل هر فضای کاری، سهمیه اختصاصی (core_workspace_features / پلن / افزونه extra-storage / پیش‌فرض بخش ۱۵ تنظیمات پلتفرم)، بررسی خودکار پر شدن سهمیه، گالری تصاویر، ساخت خودکار Thumbnail با GD، آپلود Drag & Drop، کپی لینک و API آماده برای افزونه‌های بعدی (MediaService::upload, listForWorkspace, urlFor و /media/picker-json).
   - راه‌اندازی زیرساخت Queue: ایجاد خودکار جداول jobs / job_batches / failed_jobs در صورت نبودن، Job پردازش تصویر (ProcessMediaUploadJob)، Job بکاپ زمان‌بندی‌شده (RunScheduledBackupJob)، دکمه اجرای دستی صف و مدیریت failed_jobs در /admin/media.
   - تست‌های خودکار غیرمخرب (tests/Feature/SazehPilotCoreTest.php) و دستور بررسی سلامت: php artisan sazeh:verify و php artisan test


۸. اتصال کامل سهمیه فضای ذخیره‌سازی به فرم «تعریف پنل» (/admin/panels):
   - افزودن فیلد عددی «سهمیه فضای ذخیره‌سازی پایه (مگابایت)» و گزینه «فضای ذخیره نامحدود» همراه پیش‌تنظیم‌های سریع (۲۵۰MB، ۱GB، ۵GB، ۱۰GB) در فرم تعریف/ویرایش پنل و پیش‌نمایش زنده کارت.
   - همگام‌سازی خودکار با ستون storage_mb در panel_definitions، core_plans و ps_plans و اعمال فوری روی فضاهای کاری و صفحه خرید اشتراک (همراه جمع دقیق افزونه extra-storage مثل بسته‌های ۱۰ گیگابایتی).

۹. اصلاحات امنیتی، سهمیه پنل و گیت (به‌روزرسانی جدید):
   - تکمیل کامل پشتیبانی فیلد «سهمیه فضای ذخیره‌سازی پایه» (storage_mb و storage_unlimited) در ۴ فایل اصلی ماژول Panels:
     * app/Modules/Panels/Models/Panel.php
     * app/Modules/Panels/PanelRequest.php (اعتبارسنجی + تبدیل خودکار ارقام فارسی/عربی به انگلیسی)
     * app/Modules/Panels/PanelController.php (مقدار پیش‌فرض ۲۵۰MB، اطمینان از ستون schema پیش از ذخیره و گارد HasColumn)
     * app/Modules/Panels/Services/PlanSynchronizer.php (همگام‌سازی کامل با core_plans، core_plan_features و ps_plans)
   - رفع ایراد هوک PlatformConfigServiceProvider (استفاده صحیح از ستون key در core_plans، تبدیل ارقام فارسی و ثبت Log).
   - رفع باگ دسترسی فایل‌های رسانه در MediaController.php (جلوگیری از دسترسی کاربران Workspace به فایل‌های سطح پلتفرم با workspace_id = null).
   - همسان‌سازی درصد پیش‌فرض پورسانت معرف در CustomerPortalController.php با تنظیمات هسته (۵٪).
   - ایمن‌سازی استخراج فایل ZIP در BackupService.php در برابر حملات Zip Slip (مسیرهای ../) و اصلاح نرمال‌سازی مسیرهای ویندوز.
   - ثبت هشدارهای خطا در Log به‌جای نادیده‌گرفتن بی‌صدا در MediaService.php و SubscriptionCheckoutService.php.
   - تکمیل فایل .gitignore برای جلوگیری از ورود بکاپ‌ها، فایل‌های SQL، آرشیوها و فایل‌های موقت به مخزن Git.


===============================================================================
بخش ۱۰ (ارتقای زیرساخت هسته پیش از ساخت افزونه‌های املاک و فروشگاه):
===============================================================================
۱. رجیستری افزونه‌های دامنه و پرداخت یکپارچه (PayableContract):
   - packages/sazeh-core/src/Plugins/DomainPluginRegistry.php: ثبت مرکزی افزونه‌های پیاده‌ساز DomainPluginContract، فیلتر حالت بهره‌برداری، تجمیع قابلیت‌های قابل فروش (billableFeatures)، اسکیمای تنظیمات، رویدادها و انتخاب Home Provider.
   - app/Modules/Panels/Services/UnifiedCheckoutService.php + UnifiedCheckoutController.php: پرداخت یکپارچه هر موجودیت PayableContract از طریق درگاه بانکی، کیف پول و کد تخفیف + جدول خودکار core_payable_transactions + ثبت پورسانت معرف و استرداد خودکار به کیف پول.

۲. موتور کامل کد تخفیف، پرداخت ترکیبی با کیف پول و آزادسازی ساعتی پورسانت:
   - app/Modules/Panels/Services/CouponService.php + پنل مدیریت /admin/coupons (CouponController): تعریف کوپن‌های درصدی/ثابت با تاریخ شروع و انقضا، حداقل خرید، سقف مبلغ تخفیف، سقف کل، سقف هر کاربر و محدوده کاربرد (همه / پنل‌ها / افزونه‌ها) + ثبت و ابطال مصرف در استرداد.
   - packages/sazeh-core/src/Services/WalletReferralService.php: افزودن getAvailableBalanceForUser، creditForUser، debitForUser و refundToUserWallet (و رفع ناسازگاری GREATEST برای تست SQLite).
   - SubscriptionCheckoutService & WorkspacePlanController & subscribe.blade.php: امکان انتخاب «استفاده از موجودی کیف پول» هنگام خرید یا تمدید پنل و بازگشت خودکار مبلغ در صورت خطای درگاه.
   - app/Modules/Wallet/Console/ReleaseMaturedCommissionsCommand.php: دستور php artisan sazeh:commissions:release با زمان‌بندی خودکار ساعتی در Schedule.

۳. کنترل واقعی سهمیه‌های عددی و وضعیت چرخه اشتراک فضا:
   - packages/sazeh-core/src/Billing/EntitlementService.php: ادغام خودکار core_workspace_features روی core_plan_features (از جمله max_users / members و storage_mb)، متدهای quota()، withinQuota() و subscriptionStatus() (active -> grace -> read_only -> expired).
   - packages/sazeh-core/src/Http/Middleware/EnsureActiveSubscription.php (Alias: sazeh.subscribed): اعمال خودکار محدودیت read_only روی متدهای نوشتنی و هدایت اشتراک منقضی به صفحه خرید/تمدید.

دستورات تایید در ریشه پروژه (D:\lara\la-saas):
   php artisan view:clear
   php artisan optimize:clear
   php artisan sazeh:verify
   php artisan sazeh:commissions:release
   php artisan test --filter=SazehPilotCoreTest

===============================================================================
بخش ۱۲ (زیرساخت کامل سئو: SeoManager، متاتگ‌ها، Sitemap پویا، Robots و اسکیما):
===============================================================================
۱. سرویس متمرکز سئو و تگ‌های شبکه‌های اجتماعی (SeoManager):
   - packages/sazeh-core/src/Seo/SeoManager.php و packages/sazeh-core/resources/views/partials/seo.blade.php:
     تولید خودکار title، meta description (متصل به default_meta در تنظیمات پلتفرم)، keywords، canonical،
     robots، favicon، OpenGraph (og:title, og:description, og:image, og:url, og:locale=fa_IR)،
     Twitter Card و اسکیمای JSON-LD (Organization + WebSite + اسکیمای اختصاصی هر صفحه).

۲. حفاظت خودکار پنل‌ها و صفحات خصوصی (noindex / X-Robots-Tag):
   - میان‌افزار ApplySeoHeaders روی گروه web و متاتگ noindex, nofollow روی layoutهای داشبورد،
     پورتال مشتری عمومی، ورود و ثبت‌نام.

۳. نقشه سایت و robots.txt پویا متصل به تنظیمات پلتفرم:
   - packages/sazeh-core/src/Seo/SitemapRegistry.php و app/Modules/Seo/Http/Controllers/SeoController.php:
     ساخت خودکار /sitemap.xml و /robots.txt متصل به گزینه‌های allow_indexing و auto_sitemap
     در بخش «۹. ذخیره‌سازی و SEO» (همراه با فیلدهای جدید seo_keywords و seo_default_image).
   - رندر مستقیم صفحه اول افزونه فعال روی ریشه (/) با وضعیت ۲۰۰ و canonical یکتا بدون ریدایرکت ۳۰۲.
   - نکته ویندوز: اگر فایل استاتیک public/robots.txt از نصب اولیه لاراول باقی مانده، برای فعال‌شدن
     نسخه داینامیک آن را حذف کنید: del public\robots.txt

دستورات تکمیلی تایید:
   php artisan route:clear
   php artisan view:clear
   php artisan optimize:clear
   php artisan sazeh:verify
   php artisan test --filter=SazehPilotCoreTest

===============================================================================
بخش ۱۳ (ارتقای معماری هسته: ۱۰ قابلیت اولویت‌دار + ۵ اصلاح کلیدی + ۸ تست کیفیت):
===============================================================================
۱. جداسازی اجباری چندمستأجری:
   - packages/sazeh-core/src/Tenancy/Concerns/BelongsToWorkspace.php:
     Global Query Scope خودکار روی workspace_id + گارد ایجاد/ویرایش/حذف (403) +
     متدهای scopeForWorkspace، belongsToWorkspaceId و assertOwnedByCurrentWorkspace.

۲. مانیفست استاندارد افزونه‌ها و کنترل وابستگی (غیرمخرب):
   - packages/sazeh-core/src/Contracts/ManifestAwarePluginContract.php
   - packages/sazeh-core/src/Plugins/PluginManifestService.php (نسخه هسته 1.2.0):
     ستون‌های min_core_version، dependencies، tables، permissions، menus +
     checkDependencies() و dependentsOf() در AdminPluginsController (جلوگیری از
     فعال‌سازی با پیش‌نیاز ناقص یا غیرفعال‌سازی افزونه دارای وابسته فعال).
   - sazeh:make-plugin: ارتقا به ManifestAwarePluginContract + ساخت پوشه database/migrations
     و فایل Migration نمونه با workspace_id + اصلاح namespace صحیح CurrentContext.

۳. سیستم مستقل مدیریت لایسنس محصولات:
   - app/Modules/Licensing/ (LicensingModule، LicenseManagerService، AdminLicenseController، routes، view):
     جداول core_licenses و core_license_installations، صدور لایسنس سالانه، قفل دستگاه،
     مهلت استفاده آفلاین، تمدید، تعلیق، انتقال بین دستگاه‌ها و امضای دیجیتال HMAC-SHA256.
   - صفحه مدیریت: /admin/license (ثبت‌شده در منو و رجیستری ماژول‌ها).

۴. گذرگاه رویدادها (Event Bus) مقاوم در برابر اجرای مجدد + Feature Flags + API v1:
   - packages/sazeh-core/src/Events/EventBusService.php (جدول core_event_deliveries و consumeOnce).
   - UnifiedCheckoutService & PlatformConfigServiceProvider متصل به EventBusService.
   - packages/sazeh-core/src/Support/FeatureFlagService.php (پرچم قابلیت پلتفرم/فضا).
   - app/Modules/Api/ (ApiV1Controller & routes):
     * GET  /api/v1/health
     * POST /api/v1/license/verify
     * GET  /api/v1/plugins
   - زمان‌بندی خودکار بکاپ روزانه (sazeh:backup --format=zip --cleanup ساعت 03:00).

۵. ۸ تست کیفیت معماری در tests/Feature/SazehPilotCoreTest.php:
   test_arch_1 تا test_arch_8 (ایزوله‌سازی مستأجر و IDOR، مجوزها و API، حفظ داده در غیرفعال‌سازی،
   وابستگی و نسخه هسته، Idempotency، چرخه انقضا، لایسنس آفلاین/امضا/انتقال و سازگاری ارتقا).

دستورات نهایی اجرا و تایید روی D:\lara\la-saas:
   php artisan view:clear
   php artisan optimize:clear
   php artisan sazeh:sync
   php artisan sazeh:verify
   php artisan test --filter=SazehPilotCoreTest
