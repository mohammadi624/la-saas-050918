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
            $existingId = DB::table('core_plans')->where('key', $panel->code)->value('id');

            if ($existingId) {
                DB::table('core_plans')->where('id', $existingId)->update([
                    'title' => $panel->title,
                    'is_active' => $panel->is_active ? 1 : 0,
                    'updated_at' => $now,
                ]);
                $corePlanId = (int) $existingId;
            } else {
                $corePlanId = (int) DB::table('core_plans')->insertGetId([
                    'key' => $panel->code,
                    'title' => $panel->title,
                    'is_active' => $panel->is_active ? 1 : 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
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

                if ($exists) {
                    DB::table('ps_plans')->where('code', $panel->code)->update($payload);
                } else {
                    DB::table('ps_plans')->insert(array_merge($payload, [
                        'code' => $panel->code,
                        'trial_days' => 14,
                        'grace_days' => 7,
                        'max_sites' => 5,
                        'max_domains' => 5,
                        'storage_quota_mb' => 10240,
                        'modules' => json_encode(['core', 'profile', 'panels', 'platform-settings']),
                        'created_at' => $now,
                    ]));
                }
            }

            return $corePlanId;
        });
    }

    public function deactivateDeletedPanel(Panel $panel): void
    {
        $now = now();
        if (Schema::hasTable('core_plans')) {
            DB::table('core_plans')
                ->where(function ($q) use ($panel) {
                    if (! empty($panel->core_plan_id)) {
                        $q->where('id', (int) $panel->core_plan_id);
                    }
                    if (! empty($panel->code)) {
                        $q->orWhere('key', $panel->code);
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
