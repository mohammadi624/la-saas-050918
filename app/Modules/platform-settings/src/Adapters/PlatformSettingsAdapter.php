<?php

namespace Saas\PlatformConfig\Adapters;

use Saas\PlatformConfig\Services\SettingsService;
use Sazeh\Core\Contracts\PlatformSettingsContract;

final class PlatformSettingsAdapter implements PlatformSettingsContract
{
    public function __construct(
        private readonly SettingsService $settings,
    ) {
    }

    public function get(string $group, string $key, mixed $default = null): mixed
    {
        return $this->settings->get($group, $key, $default);
    }

    public function isPublicRegistrationEnabled(): bool
    {
        return filter_var(
            $this->settings->get('auth', 'public_registration', true),
            FILTER_VALIDATE_BOOLEAN
        );
    }

    public function isOtpLoginEnabled(): bool
    {
        $method = strtolower(trim((string) $this->settings->get('auth', 'login_method', 'mobile_otp'), " \t\n\r\0\x0B\"'"));
        return str_contains($method, 'otp') || in_array($method, ['mixed', 'both', 'all'], true);
    }

    public function registrationMode(): string
    {
        return $this->isPublicRegistrationEnabled() ? 'public' : 'closed';
    }
}
