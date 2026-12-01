<?php

namespace Sazeh\Core\Contracts;

interface PlatformSettingsContract
{
    public function get(string $group, string $key, mixed $default = null): mixed;

    public function isPublicRegistrationEnabled(): bool;

    public function isOtpLoginEnabled(): bool;

    public function registrationMode(): string;
}
