<?php

namespace Sazeh\Core\Plugins;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * مدیریت وضعیت نصب و فعال/غیرفعال‌سازی افزونه‌های دامنه در دیتابیس (core_plugin_manifests).
 */
final class PluginManifestService
{
    /** @var array<string, bool>|null */
    private ?array $activeMapCache = null;

    public function ensureSchema(): void
    {
        try {
            if (! Schema::hasTable('core_plugin_manifests')) {
                Schema::create('core_plugin_manifests', function (Blueprint $table) {
                    $table->id();
                    $table->string('plugin_key', 100)->unique();
                    $table->string('name', 180)->nullable();
                    $table->string('version', 40)->default('1.0.0');
                    $table->string('plugin_class', 255)->nullable();
                    $table->boolean('is_installed')->default(true);
                    $table->boolean('is_active')->default(true)->index();
                    $table->text('supported_modes')->nullable();
                    $table->longText('meta')->nullable();
                    $table->timestamp('installed_at')->nullable();
                    $table->timestamps();
                });
            }
        } catch (\Throwable) {
        }
    }

    public function flushCache(): void
    {
        $this->activeMapCache = null;
    }

    public function syncFromRegistry(DomainPluginRegistry $registry): void
    {
        $this->ensureSchema();
        if (! Schema::hasTable('core_plugin_manifests')) {
            return;
        }

        try {
            $now = now();
            $existing = DB::table('core_plugin_manifests')
                ->pluck('id', 'plugin_key')
                ->all();

            foreach ($registry->all() as $key => $plugin) {
                $schema = $plugin->settingsSchema();
                $name = trim((string) ($schema['label'] ?? $key));
                $modesJson = json_encode(array_values($plugin->supportedModes()), JSON_UNESCAPED_UNICODE);
                $metaJson = json_encode([
                    'home_route' => $plugin->homeRoute(),
                    'billable_features_count' => count($plugin->billableFeatures()),
                    'payable_types_count' => count($plugin->payableTypes()),
                ], JSON_UNESCAPED_UNICODE);

                if (isset($existing[$key])) {
                    DB::table('core_plugin_manifests')
                        ->where('plugin_key', $key)
                        ->update([
                            'name' => mb_substr($name, 0, 175),
                            'plugin_class' => get_class($plugin),
                            'supported_modes' => $modesJson,
                            'meta' => $metaJson,
                            'updated_at' => $now,
                        ]);
                } else {
                    DB::table('core_plugin_manifests')->insert([
                        'plugin_key' => $key,
                        'name' => mb_substr($name, 0, 175),
                        'version' => '1.0.0',
                        'plugin_class' => get_class($plugin),
                        'is_installed' => 1,
                        'is_active' => 1,
                        'supported_modes' => $modesJson,
                        'meta' => $metaJson,
                        'installed_at' => $now,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }

            $this->flushCache();
        } catch (\Throwable) {
        }
    }

    public function isActive(string $pluginKey): bool
    {
        $key = trim($pluginKey);
        if ($key === '') {
            return false;
        }

        $map = $this->loadActiveMap();
        if (! array_key_exists($key, $map)) {
            return true;
        }

        return $map[$key];
    }

    public function setActive(string $pluginKey, bool $active): bool
    {
        $key = trim($pluginKey);
        if ($key === '') {
            return false;
        }

        $this->ensureSchema();
        if (! Schema::hasTable('core_plugin_manifests')) {
            return false;
        }

        $now = now();
        $exists = DB::table('core_plugin_manifests')->where('plugin_key', $key)->exists();
        if ($exists) {
            DB::table('core_plugin_manifests')
                ->where('plugin_key', $key)
                ->update([
                    'is_active' => $active ? 1 : 0,
                    'updated_at' => $now,
                ]);
        } else {
            DB::table('core_plugin_manifests')->insert([
                'plugin_key' => $key,
                'name' => $key,
                'version' => '1.0.0',
                'is_installed' => 1,
                'is_active' => $active ? 1 : 0,
                'installed_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $this->flushCache();

        if (class_exists(\Saas\PlatformConfig\PlatformConfigServiceProvider::class)) {
            \Saas\PlatformConfig\PlatformConfigServiceProvider::syncPluginsToPlatformConfig();
        }

        return true;
    }

    public function allManifests(): Collection
    {
        $this->ensureSchema();
        if (! Schema::hasTable('core_plugin_manifests')) {
            return collect();
        }

        return DB::table('core_plugin_manifests')
            ->orderBy('id')
            ->get()
            ->keyBy('plugin_key');
    }

    /** @return array<string, bool> */
    private function loadActiveMap(): array
    {
        if ($this->activeMapCache !== null) {
            return $this->activeMapCache;
        }

        try {
            if (! Schema::hasTable('core_plugin_manifests')) {
                return $this->activeMapCache = [];
            }

            $rows = DB::table('core_plugin_manifests')
                ->pluck('is_active', 'plugin_key')
                ->all();

            $map = [];
            foreach ($rows as $k => $v) {
                $map[(string) $k] = (bool) $v;
            }

            return $this->activeMapCache = $map;
        } catch (\Throwable) {
            return $this->activeMapCache = [];
        }
    }
}
