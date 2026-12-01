<?php

namespace Sazeh\Core\Support;

use Sazeh\Core\Contracts\PlatformSettingsContract;

/**
 * تعیین‌کننده حالت بهره‌برداری پلتفرم (بدون تغییر کد افزونه‌ها)
 */
final class OperatingModeResolver
{
    public const MODE_SINGLE_OWNER = 'single_owner';
    public const MODE_SINGLE_TEAM = 'single_team';
    public const MODE_SAAS_MULTI_TENANT = 'saas_multi_tenant';
    public const MODE_MARKETPLACE = 'marketplace';

    public function __construct(
        private readonly PlatformSettingsContract $settings,
    ) {
    }

    public function mode(): string
    {
        $mode = (string) $this->settings->get('operating_mode', 'tenancy_mode', self::MODE_SAAS_MULTI_TENANT);
        return in_array($mode, [
            self::MODE_SINGLE_OWNER,
            self::MODE_SINGLE_TEAM,
            self::MODE_SAAS_MULTI_TENANT,
            self::MODE_MARKETPLACE,
        ], true) ? $mode : self::MODE_SAAS_MULTI_TENANT;
    }

    public function isMultiTenant(): bool
    {
        return in_array($this->mode(), [self::MODE_SAAS_MULTI_TENANT, self::MODE_MARKETPLACE], true);
    }

    public function isMarketplace(): bool
    {
        return $this->mode() === self::MODE_MARKETPLACE;
    }

    public function isPanelsEnabled(): bool
    {
        if (in_array($this->mode(), [self::MODE_SINGLE_OWNER, self::MODE_SINGLE_TEAM], true)) {
            return false;
        }
        return filter_var(
            $this->settings->get('operating_mode', 'panels_enabled', true),
            FILTER_VALIDATE_BOOLEAN
        );
    }

    public function allowsPublicCustomers(): bool
    {
        return filter_var(
            $this->settings->get('operating_mode', 'allow_public_customers', true),
            FILTER_VALIDATE_BOOLEAN
        );
    }

    public function marketplaceCommissionPercent(): float
    {
        return max(0.0, min(100.0, (float) $this->settings->get('operating_mode', 'marketplace_commission_percent', 8)));
    }

    public function activeHomeProvider(): string
    {
        return (string) $this->settings->get('operating_mode', 'active_home_module', 'auto_discovered_plugin');
    }
}
