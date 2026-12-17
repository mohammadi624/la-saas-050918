<?php

namespace Sazeh\Core\Plugins;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;
use Sazeh\Core\Contracts\DomainPluginContract;
use Sazeh\Core\Support\OperatingModeResolver;

/**
 * تعیین‌کننده هوشمند صفحه اصلی سایت عمومی (/) بر اساس تنظیمات حالت بهره‌برداری و افزونه دامنه فعال
 */
final class HomeResolverService
{
    public function __construct(
        private readonly DomainPluginRegistry $registry,
        private readonly OperatingModeResolver $operatingMode,
    ) {
    }

    public function configuredProviderKey(): string
    {
        return trim($this->operatingMode->activeHomeProvider());
    }

    public function activePlugin(): ?DomainPluginContract
    {
        $configured = $this->configuredProviderKey();

        if ($configured === 'core_landing' || $configured === 'panels_storefront') {
            return null;
        }

        if (str_starts_with($configured, 'plugin:')) {
            $pluginKey = trim(substr($configured, 7));
            return $this->registry->homeProvider($pluginKey);
        }

        if ($configured !== '' && $configured !== 'auto_discovered_plugin') {
            $explicit = $this->registry->get($configured);
            if ($explicit !== null && $explicit->homeRoute() !== null) {
                return $explicit;
            }
        }

        $mode = $this->operatingMode->mode();
        foreach ($this->registry->forMode($mode) as $plugin) {
            $hr = $plugin->homeRoute();
            if ($hr !== null && trim($hr) !== '') {
                return $plugin;
            }
        }

        return $this->registry->homeProvider();
    }

    public function resolveRouteName(): ?string
    {
        $configured = $this->configuredProviderKey();

        if ($configured === 'panels_storefront') {
            foreach (['panels.storefront', 'sazeh.panels.subscribe', 'panels.subscribe.index'] as $panelRoute) {
                if (Route::has($panelRoute)) {
                    return $panelRoute;
                }
            }
        }

        if ($configured === 'core_landing') {
            if (Route::has('sazeh.login')) {
                return 'sazeh.login';
            }

            return null;
        }

        $plugin = $this->activePlugin();
        if ($plugin !== null) {
            $routeName = trim((string) $plugin->homeRoute());
            if ($routeName !== '' && Route::has($routeName)) {
                return $routeName;
            }
        }

        foreach (['panels.storefront', 'sazeh.panels.subscribe', 'panels.subscribe.index'] as $panelRoute) {
            if (Route::has($panelRoute)) {
                return $panelRoute;
            }
        }
        if (Route::has('sazeh.login')) {
            return 'sazeh.login';
        }

        return null;
    }

    public function resolveUrl(): string
    {
        $routeName = $this->resolveRouteName();
        if ($routeName !== null && Route::has($routeName)) {
            try {
                return route($routeName);
            } catch (\Throwable) {
            }
        }

        return url('/login');
    }

    public function redirectResponse(): RedirectResponse
    {
        return redirect()->to($this->resolveUrl());
    }

    /**
     * @return array{configured:string, mode:string, plugin_key:?string, route_name:?string, url:string}
     */
    public function describe(): array
    {
        $plugin = $this->activePlugin();

        return [
            'configured' => $this->configuredProviderKey(),
            'mode' => $this->operatingMode->mode(),
            'plugin_key' => $plugin?->key(),
            'route_name' => $this->resolveRouteName(),
            'url' => $this->resolveUrl(),
        ];
    }
}
