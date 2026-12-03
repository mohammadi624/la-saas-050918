<?php

namespace Sazeh\Core\Contracts;

/**
 * قرارداد تکمیلی مانیفست استاندارد افزونه‌ها (نسخه، حداقل نسخه هسته، وابستگی‌ها، جداول، مجوزها و منوها).
 * افزونه‌های قدیمی همچنان می‌توانند فقط DomainPluginContract را پیاده‌سازی کنند.
 */
interface ManifestAwarePluginContract extends DomainPluginContract
{
    public function version(): string;

    public function minCoreVersion(): string;

    /**
     * کلید افزونه‌های پیش‌نیاز؛ مثال: ['crm'] یا ['crm' => '>=1.0.0']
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
