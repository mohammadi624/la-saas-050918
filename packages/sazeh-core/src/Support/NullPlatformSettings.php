<?php

namespace Sazeh\Core\Support;

use Sazeh\Core\Contracts\PlatformSettingsContract;

final class NullPlatformSettings implements PlatformSettingsContract
{
    public function get(string $group, string $key, mixed $default = null): mixed
    {
        return config("sazeh.{$group}.{$key}", $default);
    }

    public function isPublicRegistrationEnabled(): bool
    {
        return $this->registrationMode() === 'public';
    }

    public function isOtpLoginEnabled(): bool
    {
        return (bool) config('sazeh.login.otp', false);
    }

    public function registrationMode(): string
    {
        return (string) config('sazeh.registration.mode', 'closed');
    }
}
