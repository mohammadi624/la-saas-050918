<?php

namespace App\Modules\Panels\Services;

use App\Modules\Panels\Models\Panel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class PlanSynchronizer
{
    public function syncPanel(Panel $panel): int
    {
        if (! Schema::hasTable('core_plans')) {
            return (int) ($panel->core_plan_id ?? 0);
        }

        return DB::transaction(function () use ($panel): int {
            $now = now();
            $codeCol = Schema::hasColumn('core_plans', 'key') ? 'key' : 'code';
            $hasCoreStorage = Schema::hasColumn('core_plans', 'storage_mb');
            $storageMb = $panel->storage_mb !== null ? max(0, (int) $panel->storage_mb) : null;

            $existingId = DB::table('core_plans')->where($codeCol, $panel->code)->value('id');

            $corePayload = [
                'title' => $panel->title,
                'is_active' => $panel->is_active ? 1 : 0,
                'updated_at' => $now,
            ];
            if ($hasCoreStorage) {
                $corePayload['storage_mb'] = $storageMb;
            }

            if ($existingId) {
                DB::table('core_plans')->where('id', $existingId)->update($corePayload);
                $corePlanId = (int) $existingId;
            } else {
                $corePlanId = (int) DB::table('core_plans')->insertGetId(array_merge($corePayload, [
                    $codeCol => $panel->code,
                    'created_at' => $now,
                ]));
            }

            if (Schema::hasTable('core_plan_features')) {
                DB::table('core_plan_features')->updateOrInsert(
                    ['plan_id' => $corePlanId, 'feature' => 'max_users'],
                    [
                        'enabled' => 1,
                        'limit_value' => (int) $panel->max_users,
                        'is_unlimited' => $panel->users_unlimited ? 1 : 0,
                    ]
                );

                if ($storageMb !== null) {
                    DB::table('core_plan_features')->updateOrInsert(
                        ['plan_id' => $corePlanId, 'feature' => 'storage_mb'],
                        [
                            'enabled' => 1,
                            'limit_value' => $storageMb,
                            'is_unlimited' => $storageMb === 0 ? 1 : 0,
                        ]
                    );
                } else {
                    DB::table('core_plan_features')
                        ->where('plan_id', $corePlanId)
                        ->where('feature', 'storage_mb')
                        ->delete();
                }
            }

            if (Schema::hasColumn('panel_definitions', 'core_plan_id') && (int) $panel->core_plan_id !== $corePlanId) {
                $panel->forceFill(['core_plan_id' => $corePlanId])->saveQuietly();
            }

            if (Schema::hasTable('ps_plans')) {
                $exists = DB::table('ps_plans')->where('code', $panel->code)->exists();
                $payload = [
                    'core_plan_id' => $corePlanId,
                    'name' => $panel->title,
                    'monthly_price_minor' => (int) $panel->price_monthly,
                    'annual_price_minor' => (int) $panel->price_yearly,
                    'max_users' => (int) $panel->max_users,
                    'is_active' => $panel->is_active ? 1 : 0,
                    'updated_at' => $now,
                ];

                if (Schema::hasColumn('ps_plans', 'storage_mb')) {
                    $payload['storage_mb'] = $storageMb;
                }
                if ($storageMb !== null && Schema::hasColumn('ps_plans', 'storage_quota_mb')) {
                    $payload['storage_quota_mb'] = $storageMb;
                }

                if ($exists) {
                    DB::table('ps_plans')->where('code', $panel->code)->update($payload);
                } else {
                    DB::table('ps_plans')->insert(array_merge([
                        'code' => $panel->code,
                        'trial_days' => 14,
                        'grace_days' => 7,
                        'max_sites' => 5,
                        'max_domains' => 5,
                        'storage_quota_mb' => $storageMb ?? 10240,
                        'modules' => json_encode(['core', 'profile', 'panels', 'platform-settings']),
                        'created_at' => $now,
                    ], $payload));
                }
            }

            $this->syncWorkspaceStorageQuotas($corePlanId, $storageMb);

            return $corePlanId;
        });
    }

    private function syncWorkspaceStorageQuotas(int $corePlanId, ?int $storageMb): void
    {
        if ($corePlanId <= 0 || $storageMb === null
            || ! Schema::hasTable('core_workspaces')
            || ! Schema::hasTable('core_workspace_features')) {
            return;
        }

        $workspaces = DB::table('core_workspaces')
            ->where('plan_id', $corePlanId)
            ->get(['id', 'settings']);

        foreach ($workspaces as $ws) {
            $wsSet = ! empty($ws->settings) ? json_decode((string) $ws->settings, true) : [];
            if (is_array($wsSet) && ! empty($wsSet['storage_quota_manual'])) {
                continue;
            }

            $extraMb = 0;
            if ($storageMb > 0 && Schema::hasTable('panel_orders')) {
                $lastOrd = DB::table('panel_orders')
                    ->where('workspace_id', $ws->id)
                    ->where('status', 'paid')
                    ->orderByDesc('id')
                    ->first(['meta', 'selected_addons']);
                if ($lastOrd) {
                    $colAddons = ! empty($lastOrd->selected_addons) ? json_decode((string) $lastOrd->selected_addons, true) : [];
                    $meta = ! empty($lastOrd->meta) ? json_decode((string) $lastOrd->meta, true) : [];
                    $addons = (is_array($colAddons) && $colAddons !== [])
                        ? $colAddons
                        : (is_array($meta) ? ($meta['selected_addons'] ?? ($meta['addons'] ?? [])) : []);
                    if (is_array($addons) && class_exists(\App\Modules\Media\Services\MediaService::class)) {
                        foreach ($addons as $ad) {
                            if (is_array($ad) && ($ad['key'] ?? '') === 'extra-storage') {
                                $extraMb += \App\Modules\Media\Services\MediaService::parseExtraStorageAddonMb($ad);
                            }
                        }
                    }
                }
            }

            $effectiveMb = $storageMb === 0 ? 0 : ($storageMb + $extraMb);
            DB::table('core_workspace_features')->updateOrInsert(
                ['workspace_id' => $ws->id, 'feature' => 'storage_mb'],
                [
                    'enabled' => 1,
                    'limit_value' => $effectiveMb,
                    'is_unlimited' => $effectiveMb === 0 ? 1 : 0,
                ]
            );
        }
    }

    /**
     * فهرست افزونه‌های دامنه ثبت‌شده در DomainPluginRegistry برای نمایش در فرم تعریف پنل.
     *
     * @return array<string, array{key:string, label:string, features:array<string, array{label:string, type:string, default:mixed}>}>
     */
    public static function availableDomainPlugins(): array
    {
        $out = [];
        try {
            if (! class_exists(\Sazeh\Core\Plugins\DomainPluginRegistry::class)
                || ! app()->bound(\Sazeh\Core\Plugins\DomainPluginRegistry::class)) {
                return [];
            }

            $registry = app(\Sazeh\Core\Plugins\DomainPluginRegistry::class);
            $all = method_exists($registry, 'all') ? $registry->all() : [];
            foreach ($all as $plugin) {
                $key = trim((string) $plugin->key());
                if ($key === '') {
                    continue;
                }
                $schema = method_exists($plugin, 'settingsSchema') ? (array) $plugin->settingsSchema() : [];
                $label = trim((string) ($schema['label'] ?? $key));
                $rawFeats = method_exists($plugin, 'billableFeatures') ? (array) $plugin->billableFeatures() : [];
                $feats = [];
                foreach ($rawFeats as $fKey => $meta) {
                    if (! is_string($fKey) || $fKey === '') {
                        continue;
                    }
                    $metaArr = is_array($meta) ? $meta : [];
                    $feats[$fKey] = [
                        'label' => (string) ($metaArr['label'] ?? $fKey),
                        'type' => (string) ($metaArr['type'] ?? 'boolean'),
                        'default' => $metaArr['default'] ?? (($metaArr['type'] ?? 'boolean') === 'numeric' ? 0 : true),
                    ];
                }
                $out[$key] = [
                    'key' => $key,
                    'label' => $label,
                    'features' => $feats,
                ];
            }
        } catch (\Throwable) {
        }

        return $out;
    }

    /**
     * خواندن افزونه‌ها و سهمیه‌های متصل به یک core_plan_id از جدول core_plan_features.
     *
     * @return array{plugins:array<int, string>, features:array<string, array{enabled:bool, limit_value:int, is_unlimited:bool}>}
     */
    public static function readPanelPlugins(int $corePlanId): array
    {
        $plugins = [];
        $features = [];
        if ($corePlanId <= 0 || ! Schema::hasTable('core_plan_features')) {
            return ['plugins' => $plugins, 'features' => $features];
        }

        try {
            $rows = DB::table('core_plan_features')
                ->where('plan_id', $corePlanId)
                ->get(['feature', 'enabled', 'limit_value', 'is_unlimited']);

            foreach ($rows as $row) {
                $f = (string) ($row->feature ?? '');
                if ($f === '') {
                    continue;
                }
                $enabled = (bool) ($row->enabled ?? false);
                if (str_starts_with($f, 'plugin.')) {
                    if ($enabled) {
                        $plugins[] = substr($f, 7);
                    }
                    continue;
                }
                $features[$f] = [
                    'enabled' => $enabled,
                    'limit_value' => (int) ($row->limit_value ?? 0),
                    'is_unlimited' => (bool) ($row->is_unlimited ?? false),
                ];
            }
        } catch (\Throwable) {
        }

        return ['plugins' => array_values(array_unique($plugins)), 'features' => $features];
    }

    /**
     * ذخیره اتصال افزونه‌های دامنه (plugin.<key>) و سهمیه‌های قابل فروش آن‌ها در core_plan_features و ps_plans.modules
     * و همگام‌سازی فضاهای کاری متصل به این پلن.
     */
    public function syncPluginEntitlements(
        int $corePlanId,
        array $selectedPlugins,
        array $pluginFeatures = [],
        ?string $panelCode = null
    ): void {
        if ($corePlanId <= 0 || ! Schema::hasTable('core_plan_features')) {
            return;
        }

        $catalog = self::availableDomainPlugins();
        if ($catalog === []) {
            return;
        }

        $selectedSet = array_flip(array_values(array_filter(array_map(
            static fn ($v) => is_string($v) ? trim($v) : '',
            $selectedPlugins
        ))));

        $toLatin = static fn (mixed $v): string => strtr((string) $v, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);

        foreach ($catalog as $pluginKey => $pMeta) {
            $isSelected = isset($selectedSet[$pluginKey]);
            $flagFeature = 'plugin.' . $pluginKey;

            if ($isSelected) {
                DB::table('core_plan_features')->updateOrInsert(
                    ['plan_id' => $corePlanId, 'feature' => $flagFeature],
                    [
                        'enabled' => 1,
                        'limit_value' => 1,
                        'is_unlimited' => 1,
                    ]
                );

                foreach ($pMeta['features'] as $fKey => $fMeta) {
                    $type = (string) ($fMeta['type'] ?? 'boolean');
                    if ($type === 'numeric') {
                        $rawVal = $pluginFeatures[$fKey] ?? $fMeta['default'] ?? 0;
                        $clean = str_replace([',', '٬', '،', ' '], '', trim($toLatin($rawVal)));
                        $num = ($clean !== '' && is_numeric($clean)) ? max(0, (int) $clean) : max(0, (int) ($fMeta['default'] ?? 0));
                        DB::table('core_plan_features')->updateOrInsert(
                            ['plan_id' => $corePlanId, 'feature' => $fKey],
                            [
                                'enabled' => 1,
                                'limit_value' => $num,
                                'is_unlimited' => $num === 0 ? 1 : 0,
                            ]
                        );
                    } else {
                        $on = filter_var($pluginFeatures[$fKey] ?? false, FILTER_VALIDATE_BOOLEAN);
                        DB::table('core_plan_features')->updateOrInsert(
                            ['plan_id' => $corePlanId, 'feature' => $fKey],
                            [
                                'enabled' => $on ? 1 : 0,
                                'limit_value' => $on ? 1 : 0,
                                'is_unlimited' => 0,
                            ]
                        );
                    }
                }
            } else {
                DB::table('core_plan_features')
                    ->where('plan_id', $corePlanId)
                    ->where('feature', $flagFeature)
                    ->delete();

                $featKeys = array_keys($pMeta['features']);
                if ($featKeys !== []) {
                    DB::table('core_plan_features')
                        ->where('plan_id', $corePlanId)
                        ->whereIn('feature', $featKeys)
                        ->delete();
                }
            }
        }

        if (Schema::hasTable('ps_plans') && Schema::hasColumn('ps_plans', 'modules')) {
            $baseModules = ['core', 'profile', 'panels', 'platform-settings'];
            $activePluginKeys = array_values(array_intersect(array_keys($catalog), array_keys($selectedSet)));
            $mergedModules = array_values(array_unique(array_merge($baseModules, $activePluginKeys)));
            $q = DB::table('ps_plans')->where('core_plan_id', $corePlanId);
            if ($panelCode) {
                $q->orWhere('code', $panelCode);
            }
            $q->update([
                'modules' => json_encode($mergedModules, JSON_UNESCAPED_UNICODE),
                'updated_at' => now(),
            ]);
        }

        if (Schema::hasTable('core_workspaces') && Schema::hasTable('core_workspace_features')) {
            $wsIds = DB::table('core_workspaces')->where('plan_id', $corePlanId)->pluck('id')->all();
            foreach ($wsIds as $wsId) {
                $this->syncWorkspacePluginFeaturesForWorkspace((int) $wsId, $corePlanId);
            }
        }
    }

    /**
     * کپی سهمیه‌ها و مجوزهای افزونه‌های دامنه از core_plan_features به core_workspace_features
     * هنگام خرید، تمدید یا تغییر پلن فضای کاری.
     */
    public function syncWorkspacePluginFeaturesForWorkspace(int $workspaceId, int $corePlanId): void
    {
        if ($workspaceId <= 0 || $corePlanId <= 0
            || ! Schema::hasTable('core_plan_features')
            || ! Schema::hasTable('core_workspace_features')) {
            return;
        }

        $catalog = self::availableDomainPlugins();
        $managedKeys = [];
        foreach ($catalog as $pluginKey => $pMeta) {
            $managedKeys[] = 'plugin.' . $pluginKey;
            foreach (array_keys($pMeta['features']) as $fKey) {
                $managedKeys[] = $fKey;
            }
        }

        // حذف مجوزهای افزونه‌های قبلی این فضا پیش از اعمال پلن جدید (بدون دست زدن به max_users و storage_mb)
        DB::table('core_workspace_features')
            ->where('workspace_id', $workspaceId)
            ->where(function ($q) use ($managedKeys): void {
                $q->where('feature', 'like', 'plugin.%');
                if ($managedKeys !== []) {
                    $q->orWhereIn('feature', $managedKeys);
                }
            })
            ->delete();

        $planRows = DB::table('core_plan_features')
            ->where('plan_id', $corePlanId)
            ->whereNotIn('feature', ['max_users', 'storage_mb'])
            ->get(['feature', 'enabled', 'limit_value', 'is_unlimited']);

        foreach ($planRows as $row) {
            $f = (string) ($row->feature ?? '');
            if ($f === '') {
                continue;
            }
            DB::table('core_workspace_features')->updateOrInsert(
                ['workspace_id' => $workspaceId, 'feature' => $f],
                [
                    'enabled' => (int) ($row->enabled ?? 0),
                    'limit_value' => (int) ($row->limit_value ?? 0),
                    'is_unlimited' => (int) ($row->is_unlimited ?? 0),
                ]
            );
        }

        if (class_exists(\Sazeh\Core\Tenancy\SubscriptionAccessService::class)) {
            try {
                app(\Sazeh\Core\Tenancy\SubscriptionAccessService::class)->flushCache($workspaceId);
            } catch (\Throwable) {
            }
        }
    }

    public function deactivateDeletedPanel(Panel $panel): void
    {
        $now = now();
        if (Schema::hasTable('core_plans')) {
            $codeCol = Schema::hasColumn('core_plans', 'key') ? 'key' : 'code';
            DB::table('core_plans')
                ->where(function ($q) use ($panel, $codeCol) {
                    if (! empty($panel->core_plan_id)) {
                        $q->where('id', (int) $panel->core_plan_id);
                    }
                    if (! empty($panel->code)) {
                        $q->orWhere($codeCol, $panel->code);
                    }
                })
                ->update([
                    'is_active' => 0,
                    'updated_at' => $now,
                ]);
        }

        if (Schema::hasTable('ps_plans') && ! empty($panel->code)) {
            DB::table('ps_plans')
                ->where('code', $panel->code)
                ->update([
                    'is_active' => 0,
                    'updated_at' => $now,
                ]);
        }
    }
}
