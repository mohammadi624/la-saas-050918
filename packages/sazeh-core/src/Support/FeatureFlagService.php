<?php

namespace Sazeh\Core\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * سرویس مدیریت پرچم‌های قابلیت (Feature Flags) در سطح پلتفرم و فضای کاری.
 */
final class FeatureFlagService
{
    public function isEnabled(string $flagKey, ?int $workspaceId = null, bool $default = false): bool
    {
        $key = trim($flagKey);
        if ($key === '') {
            return $default;
        }

        try {
            if (! Schema::hasTable('platform_settings')) {
                return $default;
            }

            if ($workspaceId !== null && $workspaceId > 0) {
                $wsRow = DB::table('platform_settings')
                    ->where('scope', 'workspace')
                    ->where('scope_id', $workspaceId)
                    ->where('group_name', 'feature_flags')
                    ->where('setting_key', $key)
                    ->first(['setting_value']);

                if ($wsRow !== null) {
                    return filter_var($wsRow->setting_value, FILTER_VALIDATE_BOOLEAN);
                }
            }

            $platformRow = DB::table('platform_settings')
                ->where('scope', 'platform')
                ->whereNull('scope_id')
                ->where('group_name', 'feature_flags')
                ->where('setting_key', $key)
                ->first(['setting_value']);

            if ($platformRow !== null) {
                return filter_var($platformRow->setting_value, FILTER_VALIDATE_BOOLEAN);
            }
        } catch (\Throwable) {
        }

        return $default;
    }

    public function setFlag(string $flagKey, bool $enabled, ?int $workspaceId = null, ?string $description = null): void
    {
        $key = trim($flagKey);
        if ($key === '' || ! Schema::hasTable('platform_settings')) {
            return;
        }

        $scope = ($workspaceId !== null && $workspaceId > 0) ? 'workspace' : 'platform';
        $scopeId = ($workspaceId !== null && $workspaceId > 0) ? $workspaceId : null;
        $now = now();

        $query = DB::table('platform_settings')
            ->where('scope', $scope)
            ->where('group_name', 'feature_flags')
            ->where('setting_key', $key);
        if ($scopeId === null) {
            $query->whereNull('scope_id');
        } else {
            $query->where('scope_id', $scopeId);
        }

        $existing = $query->first(['id']);
        $val = $enabled ? '1' : '0';

        if ($existing) {
            DB::table('platform_settings')->where('id', $existing->id)->update([
                'setting_value' => $val,
                'setting_type' => 'boolean',
                'description' => $description,
                'updated_at' => $now,
            ]);
        } else {
            DB::table('platform_settings')->insert([
                'scope' => $scope,
                'scope_id' => $scopeId,
                'group_name' => 'feature_flags',
                'setting_key' => $key,
                'setting_value' => $val,
                'setting_type' => 'boolean',
                'is_encrypted' => false,
                'description' => $description,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $cachePrefix = (string) config('platform-config.cache_prefix', 'saas_platform_config');
        $scopeTag = $scopeId === null ? 'global' : (string) $scopeId;
        Cache::forget("{$cachePrefix}:{$scope}:{$scopeTag}:feature_flags:{$key}");
    }

    /**
     * @return array<string, bool>
     */
    public function allFlags(?int $workspaceId = null): array
    {
        $flags = [];
        try {
            if (! Schema::hasTable('platform_settings')) {
                return $flags;
            }

            $platformRows = DB::table('platform_settings')
                ->where('scope', 'platform')
                ->whereNull('scope_id')
                ->where('group_name', 'feature_flags')
                ->get(['setting_key', 'setting_value']);

            foreach ($platformRows as $row) {
                $flags[(string) $row->setting_key] = filter_var($row->setting_value, FILTER_VALIDATE_BOOLEAN);
            }

            if ($workspaceId !== null && $workspaceId > 0) {
                $wsRows = DB::table('platform_settings')
                    ->where('scope', 'workspace')
                    ->where('scope_id', $workspaceId)
                    ->where('group_name', 'feature_flags')
                    ->get(['setting_key', 'setting_value']);

                foreach ($wsRows as $row) {
                    $flags[(string) $row->setting_key] = filter_var($row->setting_value, FILTER_VALIDATE_BOOLEAN);
                }
            }
        } catch (\Throwable) {
        }

        return $flags;
    }
}
