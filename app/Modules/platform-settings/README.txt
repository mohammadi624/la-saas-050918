راهنمای نصب فایل‌های هماهنگ‌شده با دیتابیس la_saas3_db
====================================================

1. routes/admin.php
2. src/Http/Controllers/Admin/PlatformConfigController.php
3. resources/views/admin/platform-config/index.blade.php

پس از جایگزینی فایل‌ها اجرا کنید:
php artisan cache:clear && php artisan route:clear && php artisan view:clear