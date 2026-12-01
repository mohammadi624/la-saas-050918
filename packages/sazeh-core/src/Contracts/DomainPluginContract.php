<?php

namespace Sazeh\Core\Contracts;

/**
 * قرارداد استاندارد افزونه دامنه (Domain Plugin Contract)
 * هر سایت جدید (املاک، فروشگاه، سرویس خودرو، تبلیغات و...) تنها با پیاده‌سازی این قرارداد به هسته متصل می‌شود.
 */
interface DomainPluginContract
{
    /** کلید یکتای افزونه و مشخصات نسخه */
    public function key(): string;

    /** حالت‌های بهره‌برداری پشتیبانی‌شده توسط افزونه */
    public function supportedModes(): array; // ['single_owner', 'single_team', 'saas_multi_tenant', 'marketplace']

    /** نام Route صفحه اصلی سایت عمومی در صورت انتخاب شدن به عنوان Home Provider */
    public function homeRoute(): ?string;

    /** تعریف اسکیمای تب تنظیمات اختصاصی در platform-settings */
    public function settingsSchema(): array;

    /** نقش‌های عمومی/مشتریان که بدون خرید پنل در سایت ثبت‌نام می‌کنند */
    public function publicActorRoles(): array;

    /** قابلیت‌های قابل فروش در ماژول Panels (برای حالت SaaS) */
    public function billableFeatures(): array;

    /** انواع موضوعات قابل پرداخت برای اتصال مستقیم به PayableContract و درگاه‌ها */
    public function payableTypes(): array;

    /** رویدادهای دامنه جهت گوش‌دادن سرویس‌های پیامک، فاکتور و پورسانت معرف */
    public function domainEvents(): array;
}
