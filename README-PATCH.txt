Sazeh SaaS Patch Archive (la-saas_050918)
=========================================

این بسته شامل فایل‌های اصلاح‌شده برای باگ‌های شناسایی‌شده در هسته (packages/sazeh-core)
و ماژول‌ها (app/Modules) است.

مسیرهای داخل آرشیو دقیقاً مطابق ساختار ریشه پروژه لاراول چیده شده‌اند:

[1] packages/sazeh-core/src/Tenancy/SubscriptionAccessService.php
    - اصلاح نام ستون plugin_key به‌جای key در جدول core_plugin_manifests (با Fallback امن برای ستون‌های قدیمی).
    - جلوگیری از اجرای دوباره callback در runWithAtomicQuota هنگام بروز خطاهای غیر از OverflowException.
    - اعمال صحیح overrideهای غیرفعال (enabled=0) در core_workspace_features پیش از رجوع به پلن پایه.

[2] packages/sazeh-core/src/Services/WalletReferralService.php
    - جلوگیری اتمیک از ثبت پورسانت تکراری معرف درون DB::transaction با lockForUpdate.

[3] packages/sazeh-core/src/Plugins/PluginManifestService.php
    - تطبیق طول composer_package با varchar(140) در دیتابیس.
    - ثبت ستون home_route در core_plugin_manifests هنگام همگام‌سازی.
    - پشتیبانی از کلید parent سفارشی در تعریف منوهای مانیفست (syncPluginMenus).

[4] packages/sazeh-core/src/Plugins/PluginDatabaseManager.php
    - پشتیبانی از پسوند .sqlite3 در resolveSafeSqlitePath و تطبیق مسیر case-insensitive در ویندوز.
    - برگرداندن کلید warnings در خروجی runMigrations.

[5] app/Modules/Panels/Services/SubscriptionCheckoutService.php
    - آزادسازی خودکار پورسانت معرف پس از تکمیل پرداخت پنل در حالت referral_hold_days = 0.
    - خواندن تعداد اعضای فعال فضای کاری از جدول واقعی core_memberships به‌جای جداول ناموجود.

[6] app/Modules/Panels/Services/UnifiedCheckoutService.php
    - آزادسازی خودکار پورسانت معرف پس از تکمیل تراکنش یکپارچه در حالت referral_hold_days = 0.

[7] app/Modules/Plugins/Services/LandingContentService.php
    - اصلاح کوئری پلن‌ها روی panel_definitions با ستون‌های واقعی sort، price_monthly و deleted_at.

[8] app/Modules/Backup/Services/BackupService.php
    - جلوگیری از خطای MySQL Strict هنگام بازیابی نقش‌های فضای کاری (استفاده از مقدار عددی scope_key).

[9] app/Modules/Media/Services/MediaService.php
[10] app/Modules/Media/Http/Controllers/MediaController.php
    - حذف svg از پسوندهای پیش‌فرض و پاک‌سازی تگ‌های اسکریپتی/رویدادها در صورت فعال‌سازی دستی SVG.
    - افزودن هدرهای امنیتی nosniff و CSP sandbox / attachment برای پیش‌نمایش فایل‌های خطرناک.

[11] app/Modules/Plugins/Console/MakePluginCommand.php
    - به‌روزرسانی stub کنترلر به UnifiedCheckoutService::initiatePayment (به‌جای GatewayManager::startPayable).
    - اصلاح کلید label به‌جای title در permissions() ماژول تولیدشده.

[12] app/Modules/Auth/Http/Middleware/VerifyRegistrationCode.php
[13] app/Modules/Auth/views/register.blade.php
    - تکمیل جریان انتخاب نوع حساب (صاحب کسب‌وکار / مشتری عمومی) در ثبت‌نام یکپارچه /register.
    - اتصال ثبت‌نام مشتری عمومی به PublicCustomerService و ثبت کد معرف برای هر دو نوع کاربر.

[14] app/Modules/platform-settings/resources/views/content.blade.php
    - اصلاح نام روت ذخیره‌سازی تنظیمات به admin.platform-config.settings.update.

پس از کپی فایل‌ها روی ریشه پروژه، دستور زیر را اجرا کنید:
    php artisan optimize:clear
    php artisan sazeh:verify
