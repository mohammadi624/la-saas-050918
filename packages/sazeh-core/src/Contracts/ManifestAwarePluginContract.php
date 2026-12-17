<?php

namespace Sazeh\Core\Contracts;

/**
 * قرارداد تکمیلی مانیفست استاندارد افزونه‌ها:
 *  - مشخصات هویت و دسته‌بندی (id, name, description, icon, category, composer_package)
 *  - دیتابیس مجزا یا پیش‌فرض (connection)
 *  - نسخه و پیش‌نیازها (version, min_core_version, dependencies)
 *  - جداول، مایگریشن‌ها، مجوزها و منوهای زیرگروه پلاگین‌ها (tables, migrations, permissions, menus)
 *
 * افزونه‌های قدیمی همچنان می‌توانند فقط DomainPluginContract را پیاده‌سازی کنند.
 */
interface ManifestAwarePluginContract extends DomainPluginContract
{
    public function version(): string;

    public function minCoreVersion(): string;

    /**
     * کلید افزونه‌های دامنه پیش‌نیاز (نام ماژول‌های هسته نباید اینجا باشد)؛ مثال: ['crm'] یا []
     *
     * @return array<int|string, string>
     */
    public function dependencies(): array;

    /**
     * مانیفست استاندارد افزونه برای همگام‌سازی کامل با هسته.
     *
     * @return array<string, mixed>
     */
    public function manifest(): array;
}
