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
            'label' => 'افزونه: سامانه املاک هوشمند',
            'description' => 'تنظیمات اختصاصی افزونه سامانه املاک هوشمند',
            'fields' => [
                'enabled' => [
                    'label' => 'فعال‌بودن بخش عمومی افزونه',
                    'type' => 'toggle',
                    'default' => true,
                ],
                'default_quota' => [
                    'label' => 'سهمیه پایه پیش‌فرض',
                    'type' => 'number',
                    'default' => 20,
                ],
                'featured_fee_minor' => [
                    'label' => 'تعرفه ویژه/ارتقای نمونه (تومان)',
                    'type' => 'number',
                    'default' => 50000,
                ],
            ],
        ];
    }

    public function publicActorRoles(): array
    {
        return [
            'customer' => ['label' => 'مشتری عمومی سامانه املاک هوشمند'],
        ];
    }

    public function billableFeatures(): array
    {
        return [
            'real_estate_max_items' => [
                'label' => 'سقف ثبت آیتم در سامانه املاک هوشمند',
                'type' => 'numeric',
                'default' => 20,
            ],
        ];
    }

    public function payableTypes(): array
    {
        return [
            'real_estate_item' => [
                'label' => 'پرداخت نمونه سامانه املاک هوشمند',
            ],
        ];
    }

    public function domainEvents(): array
    {
        return [
            'real_estate.item.created',
            'real_estate.item.paid',
        ];
    }
}