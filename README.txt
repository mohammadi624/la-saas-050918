بسته تجمیعی اصلاحات پلتفرم سازه (Sazeh SaaS)
===============================================

مسیر استخراج:
این فایل ZIP را مستقیماً در ریشه پروژه لاراول خود (D:\lara\la-saas) اکسترکت و Replace کنید.

اصلاحات و قابلیت‌های اصلی این نسخه:
-----------------------------------------------
۰. صفحه معرفی عمومی قبل از ورود (/) با هدر آدمک ورود، فایل میانی قابل تعویض و فوتر قابل ویرایش (نسخه 20261208-0715):
   - نوار بالای صفحه با لوگو/نام برند، منوی تک‌خطی و دکمه آیکن آدمک برای ورود مستقیم به /login (یا ورود به پنل در صورت لاگین بودن)
   - بخش میانی قابل تعویض و ویرایش از «تنظیمات پلتفرم ← بخش ۱۶: صفحه معرفی اول سایت» یا پوشه resources/views/landing/:
     * default.blade.php (پیش‌فرض دو ستونه با معرفی خودکار افزونه فعال و پلن‌ها)
     * minimal.blade.php (مینیمال تک‌ستونه)
     * plugin-focus.blade.php (تمرکز بر افزونه فعال)
     * custom.html (نمونه فایل HTML آماده برای ویرایش)
     * امکان آپلود امن فایل .html/.htm مستقیم از پنل (ذخیره در storage/app/landing/ با پاکسازی XSS و بدون امکان اجرای PHP)
   - فوتر اختصاصی ارتباط با مالک سایت و پیام‌رسان‌ها (بله، تلگرام، ایتا، روبیکا، واتساپ، اینستاگرام و لینک سفارشی با پشتیبانی از @username و همگام‌سازی خودکار با ماژول تماس با ما)
   - مسیر پیش‌نمایش دائمی /intro و لینک بازگشت به صفحه معرفی در پایین صفحه /login

۱. اتصال کامل GatewayManager به PayableContract (یکپارچه‌سازی پرداخت افزونه‌ها و سفارش‌های پنل):
   - افزودن متدهای resolveForPayable / startPayable / verifyPayable / refundPayable / registerPayableResolver / previewCouponForPayable روی App\Modules\Panels\Services\GatewayManager
   - پیاده‌سازی Sazeh\Core\Contracts\PayableContract روی App\Modules\Panels\Models\PanelOrder و فعال‌سازی idempotent از طریق SubscriptionCheckoutService::activatePaidOrderViaContract بدون دوباره‌کاری کد تخفیف یا پورسانت
   - پشتیبانی کامل از تمام درگاه‌های هسته و دیتابیسی (Sandbox، زرین‌پال، سداد، به‌پرداخت ملت POST Redirect، زیبال، آیدی‌پی با X-SANDBOX، سپ، نکست‌پی، پی‌پینگ، پارسیان، پاسارگاد)
   - پشتیبانی POST و GET بدون خطای CSRF در مسیر بازگشت یکپارچه (/panels/unified/callback) و افزودن مسیر panels.unified.mellat-redirect
   - اتصال خودکار PaymentGatewayContract و resolver اختصاصی panel_order در PlatformConfigServiceProvider

۲. رفع باگ‌های کشف‌شده در ممیزی کامل پروژه:
   - اصلاح فراخوانی متد بکاپ زمان‌بندی‌شده در RunScheduledBackupJob از createFullArchive به createFullBackup
   - اصلاح تبدیل SeatPolicy به ?int در MakePluginCommand و استفاده مستقیم از GatewayManager::startPayable
   - هم‌ترازسازی نام مسیرهای panels.subscribe.index و auth.terms در HomeController، HomeResolverService، landing.blade.php و SitemapRegistry
   - جایگزینی confirm() مرورگر در لیست کدهای تخفیف (coupons/index.blade.php) با data-confirm (#sazehConfirmModal)
   - همگام‌سازی خودکار سهمیه فضای ذخیره‌سازی (storage_mb) و افزونه extra-storage هنگام syncPanel در PlanSynchronizer و خواندن ستون selected_addons

۲.۵. بکاپ و بازیابی خودکار دیتابیس‌های اختصاصی پلاگین‌ها (BackupService / /admin/backups / sazeh:backup):
   - شناسایی خودکار همه دیتابیس‌های اختصاصی فعال (plugin_<key>) بدون افشای رمز عبور یا نام کاربری
   - خروجی خودکار در بکاپ کامل ZIP (مسیر plugin-databases/<key>/database.sql، data.json و در SQLite فایل .sqlite) و JSON
   - پشتیبانی خودکار در بکاپ تفکیکی مشتری بر اساس ستون workspace_id (جداول هر پلاگین داخل plugin-databases/<key>/)
   - گزینه --no-plugin-dbs در دستور php artisan sazeh:backup (به‌صورت پیش‌فرض شامل دیتابیس پلاگین‌هاست)
   - بازیابی مستقل دیتابیس تکی هر پلاگین بدون تغییر دیتابیس هسته (POST /admin/backups/restore-plugin) از .sql / .json / .zip همراه با بکاپ ایمنی SQL

۲.۶. پایش سلامت پلاگین‌ها، اسکلت استاندارد و صفحه شروع اختصاصی هر نقش:
   - ارتقای دستور php artisan sazeh:verify با گزینه --plugin=<key> برای تشخیص خودکار خطاهای ثبت پلاگین، namespace نادرست، متدهای جاافتاده، permission خالی، اتصال دیتابیس اختصاصی و کلید خارجی بین‌دیتابیسی
   - ارتقای دستور php artisan sazeh:make-plugin (--prefix=) با تولید خودکار Module، کلاس کمکی Support/<Name>Db.php، لایه منوی دو‌سطحی views/layouts/<slug>.blade.php و محافظ loadMigrationsFrom()
   - افزودن سرویس RoleStartPageService (بدون نیاز به مایگریشن) و کارت «صفحه شروع اختصاصی هر نقش پس از ورود» در /admin/plugins (و مسیر POST /panel/role-start-pages برای مدیر هر فضای کاری)

   - افزودن دستور php artisan sazeh:plugins:reset (--dry-run / --drop-shared-tables) برای حذف کامل همه پلاگین‌ها و ساخت پلتفرم خالی آماده پروژه‌های بعدی (با بکاپ ایمنی خودکار و حفظ کامل داده‌های هسته)

۳. حفظ کامل اصلاحات قبلی:
   - OtpService::lastIssuedCode() و احراز هویت دوعاملی مالک پلتفرم + ورود ترکیبی (OTP + Password + Captcha لاتین)
   - پورتال مشتری عمومی (/customer/*) و مسیر ارتقا (/customer/upgrade)
   - تنظیمات رنگ سه پنل، ۳ فونت فارسی (وزیرمتن، ساحل، شبنم) و اندازه متغیر نوشته‌ها
   - ماژول‌های Media، Backup، Wallet و تست‌های خودکار در tests/Feature/SazehPilotCoreTest.php
   - بهینه‌سازی سرعت هسته: کش خودکار بین‌درخواستی برای boot تنظیمات/منوها/دیتابیس پلاگین‌ها/صفحه شروع نقش‌ها و کوئری‌های داشبورد (با پاک‌سازی خودکار هنگام ذخیره تنظیمات و غیرفعال در تست‌های PHPUnit)
   - بارگذاری فقط تک‌فونت فارسی فعال (با اولویت فایل محلی public/fonts/<font>/font-face.css و fallback به CDN همراه با preconnect و لود تنبل فونت شخصی کاربر)
   - سرویس مرکزی جدید Sazeh\Core\Tenancy\SubscriptionAccessService: مرجع واحد تشخیص اشتراک (هر دو حالت SaaS و نصب مستقل)، ماتریس دقیق دسترسی هنگام انقضا (بستن ثبت/ویرایش/حذف و خروجی Excel/CSV) و کنترل اتمیک سهمیه (runWithAtomicQuota) با قفل و تراکنش برای جلوگیری از عبور هم‌زمان از سقف
   - ایمن‌سازی مایگریشن دیتابیس اختصاصی در PluginDatabaseManager::runMigrations (اجرای اتصال صریح بدون تغییر سراسری database.default برای سازگاری با Octane) + تولید خودکار مایگریشن با اتصال صریح در sazeh:make-plugin و هشدار در sazeh:verify
   - اصلاح باگ‌های سازنده اسکفولد پلاگین (sazeh:make-plugin): رفع صفحه سفید workspace با اتصال صحیح به layout داخلی پلاگین، همگام‌سازی --prefix با manifest()['tables'] برای بکاپ سالم، تکمیل کلیدهای مجوز (.view و .manage) در manifest() و استفاده مستقیم از SubscriptionAccessService با بنر تمدید هنگام انقضا
   - تکمیل ممیزی خودکار sazeh:verify --plugin: هشدار برای کلید خارجی ضمنی بین‌دیتابیسی (foreignId()->constrained())، ثبت دوگانه صفحات در manifest()['pages'] و کوئری مستقیم به جداول اشتراک هسته به‌جای SubscriptionAccessService
   - قرارگیری نسخه نهایی راهنمای استاندارد ۲.۰ پلاگین در public/sazeh-plugin-blueprint-guide.html (قابل مشاهده در http://localhost:8000/sazeh-plugin-blueprint-guide.html)
   - به‌روزرسانی خودکار فایل مهارت پروژه در .agent/skills/sazeh-pilot-core/SKILL.md

دستورات پس از جایگزینی فایل‌ها:
-----------------------------------------------
php artisan view:clear
php artisan optimize:clear
php artisan sazeh:verify
php artisan test --filter=SazehPilotCoreTest
