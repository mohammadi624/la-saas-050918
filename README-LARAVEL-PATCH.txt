بسته اصلاحی پروژه Laravel (D:\lara\la-saas)
=============================================
مسیر فایل‌های داخل این آرشیو دقیقاً مطابق پوشه‌های پروژه لاراول چیده شده است.
می‌توانید فایل‌های داخل ZIP را مستقیماً در ریشه D:\lara\la-saas جایگزین (Extract & Overwrite) کنید:

1) packages/sazeh-core/routes/web.php
   - حذف روت آزمایشی /platform-config از هسته تا تداخلی با ماژول platform-settings (admin.platform-config.index) نداشته باشد.

2) app/Modules/Panels/Services/SubscriptionCheckoutService.php
   - قفل اتمیک (lockForUpdate) روی تراکنش و سفارش در verifyAndActivate برای جلوگیری از برگشت وجه تکراری کیف پول در خطاهای هم‌زمان یا رفرش مجدد.

3) app/Modules/Panels/Http/Controllers/WorkspacePlanController.php
   - مسدودسازی نمایش و ارسال مجدد درگاه سندباکس برای تراکنش‌هایی که قبلاً تایید یا ناموفق شده‌اند.

4) app/Modules/Contact/Http/Controllers/ContactPageController.php
   - اعتبارسنجی پروتکل لینک‌ها (فقط http/https/mailto) برای جلوگیری از تزریق لینک‌های ناامن (XSS).

5) app/Modules/Wallet/Http/Controllers/WalletController.php
   - تبدیل خودکار ارقام فارسی و عربی (۰-۹) به لاتین در ثبت شماره شبا، شماره کارت و مبلغ تسویه.

دستور لازم پس از کپی فایل‌ها در D:\lara\la-saas:
    php artisan optimize:clear
    php artisan route:clear
