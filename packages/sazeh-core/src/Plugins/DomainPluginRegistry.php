<?php

namespace Sazeh\Core\Plugins;

use Sazeh\Core\Contracts\DomainPluginContract;

/**
 * رجیستری مرکزی افزونه‌های دامنه (Domain Plugins Registry)
 * هر افزونه (املاک، فروشگاه، کلینیک و...) پس از پیاده‌سازی DomainPluginContract در اینجا ثبت می‌شود.
 */
final class DomainPluginRegistry
{
    /** @var array<string, DomainPluginContract> */
    private array $plugins = [];

    public function register(DomainPluginContract|string $plugin): self
    {
        if (is_string($plugin)) {
            if (! class_exists($plugin)) {
                return $this;
            }
            $plugin = app($plugin);
        }

        if (! $plugin instanceof DomainPluginContract) {
            return $this;
        }

        $key = trim($plugin->key());
        if ($key !== '') {
            $this->plugins[$key] = $plugin;
        }

        return $this;
    }

    /** @param array<int, DomainPluginContract|string> $plugins */
    public function registerMany(array $plugins): self
    {
        foreach ($plugins as $plugin) {
            $this->register($plugin);
        }

        return $this;
    }

    /** @return array<string, DomainPluginContract> */
    public function all(): array
    {
        return $this->plugins;
    }

    /** @return array<string, DomainPluginContract> */
    public function active(): array
    {
        $out = [];
        foreach ($this->plugins as $key => $plugin) {
            if ($this->isPluginActive($key)) {
                $out[$key] = $plugin;
            }
        }

        return $out;
    }

    public function get(string $key): ?DomainPluginContract
    {
        return $this->plugins[trim($key)] ?? null;
    }

    public function has(string $key): bool
    {
        return isset($this->plugins[trim($key)]);
    }

    public function unregister(string $key): self
    {
        unset($this->plugins[trim($key)]);

        return $this;
    }

    /** @return array<int, string> */
    public function keys(): array
    {
        return array_keys($this->plugins);
    }

    /**
     * افزونه‌های فعال که از حالت بهره‌برداری فعلی پشتیبانی می‌کنند
     *
     * @return array<string, DomainPluginContract>
     */
    public function forMode(string $mode): array
    {
        $out = [];
        foreach ($this->active() as $key => $plugin) {
            $modes = $plugin->supportedModes();
            if ($modes === [] || in_array($mode, $modes, true)) {
                $out[$key] = $plugin;
            }
        }

        return $out;
    }

    /**
     * فهرست تجمیعی قابلیت‌های قابل فروش افزونه‌های فعال برای ماژول Panels
     *
     * @return array<string, array<string, mixed>>
     */
    public function allBillableFeatures(): array
    {
        $out = [];
        foreach ($this->active() as $key => $plugin) {
            foreach ($plugin->billableFeatures() as $featureKey => $meta) {
                if (is_string($meta)) {
                    $out[(string) $featureKey] = ['key' => (string) $featureKey, 'label' => $meta, 'plugin' => $key];
                } elseif (is_array($meta)) {
                    $resolvedKey = (string) ($meta['key'] ?? (is_string($featureKey) ? $featureKey : $key));
                    $out[$resolvedKey] = array_merge($meta, ['key' => $resolvedKey, 'plugin' => $key]);
                }
            }
        }

        return $out;
    }

    /**
     * اسکیمای تب‌های تنظیمات افزونه‌های فعال جهت نمایش در platform-settings
     *
     * @return array<string, array<string, mixed>>
     */
    public function allSettingsSchemas(): array
    {
        $out = [];
        foreach ($this->active() as $key => $plugin) {
            $schema = $plugin->settingsSchema();
            if ($schema !== []) {
                $out[$key] = $schema;
            }
        }

        return $out;
    }

    /**
     * تمام موضوعات قابل پرداخت ثبت‌شده توسط افزونه‌های فعال
     *
     * @return array<string, mixed>
     */
    public function allPayableTypes(): array
    {
        $out = [];
        foreach ($this->active() as $key => $plugin) {
            foreach ($plugin->payableTypes() as $typeKey => $meta) {
                if (is_string($meta) && is_int($typeKey)) {
                    $out[$meta] = ['type' => $meta, 'plugin' => $key];
                } else {
                    $out[(string) $typeKey] = is_array($meta)
                        ? array_merge($meta, ['plugin' => $key])
                        : ['label' => (string) $meta, 'plugin' => $key];
                }
            }
        }

        return $out;
    }

    /**
     * نقش‌های عمومی ثبت‌شده توسط افزونه‌های فعال
     *
     * @return array<string, mixed>
     */
    public function allPublicActorRoles(): array
    {
        $out = [];
        foreach ($this->active() as $key => $plugin) {
            foreach ($plugin->publicActorRoles() as $roleKey => $meta) {
                if (is_string($meta) && is_int($roleKey)) {
                    $out[$meta] = ['key' => $meta, 'plugin' => $key];
                } else {
                    $out[(string) $roleKey] = $meta;
                }
            }
        }

        return $out;
    }

    /**
     * رویدادهای دامنه تمام افزونه‌های فعال
     *
     * @return array<string, array<int|string, mixed>>
     */
    public function allDomainEvents(): array
    {
        $out = [];
        foreach ($this->active() as $key => $plugin) {
            $events = $plugin->domainEvents();
            if ($events !== []) {
                $out[$key] = $events;
            }
        }

        return $out;
    }

    public function homeProvider(?string $preferredKey = null): ?DomainPluginContract
    {
        $activePlugins = $this->active();

        if ($preferredKey !== null && $preferredKey !== '' && isset($activePlugins[$preferredKey])) {
            if ($activePlugins[$preferredKey]->homeRoute() !== null) {
                return $activePlugins[$preferredKey];
            }
        }

        foreach ($activePlugins as $plugin) {
            if ($plugin->homeRoute() !== null) {
                return $plugin;
            }
        }

        return null;
    }

    public function homeRoute(?string $preferredKey = null): ?string
    {
        return $this->homeProvider($preferredKey)?->homeRoute();
    }

    private function isPluginActive(string $pluginKey): bool
    {
        try {
            if (app()->bound(PluginManifestService::class)) {
                return app(PluginManifestService::class)->isActive($pluginKey);
            }
        } catch (\Throwable) {
        }

        return true;
    }
}
