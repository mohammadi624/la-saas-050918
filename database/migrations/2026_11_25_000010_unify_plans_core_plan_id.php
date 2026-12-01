<?php
/*
|==========================================================================
| گام ۲: یکپارچه‌سازی ۳ جدول core_plans، ps_plans و panel_definitions
|==========================================================================
| مسیر فایل: database/migrations/2026_11_25_000010_unify_plans_core_plan_id.php
| اصل معماری:
|  - core_plans + core_plan_features = مرجع واحد فنی Entitlement (متصل به core_workspaces.plan_id)
|  - ps_plans = کاتالوگ قیمت، Trial/Grace و کمپین‌های تخفیف (متصل با core_plan_id)
|  - panel_definitions = متادیتای پنل‌های تجاری (متصل با core_plan_id؛ بدون پرداخت موازی)
|--------------------------------------------------------------------------
*/

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('ps_plans') && !Schema::hasColumn('ps_plans', 'core_plan_id')) {
            Schema::table('ps_plans', function (Blueprint $table) {
                $table->unsignedBigInteger('core_plan_id')->nullable()->after('id');
                $table->unique('core_plan_id', 'ps_plans_core_plan_unique');
            });
        }

        if (Schema::hasTable('panel_definitions') && !Schema::hasColumn('panel_definitions', 'core_plan_id')) {
            Schema::table('panel_definitions', function (Blueprint $table) {
                $table->unsignedBigInteger('core_plan_id')->nullable()->after('id');
                $table->index('core_plan_id', 'panel_definitions_core_plan_idx');
            });
        }

        DB::transaction(function () {
            $now = now();

            // 1) همگام‌سازی رکوردهای panel_definitions -> core_plans + ps_plans
            if (Schema::hasTable('panel_definitions')) {
                $panels = DB::table('panel_definitions')->whereNull('deleted_at')->get();
                foreach ($panels as $panel) {
                    $corePlanId = $this->upsertCorePlan(
                        key: $panel->code,
                        title: $panel->title,
                        isActive: (bool) $panel->is_active,
                        features: [
                            'max_users' => ['enabled' => true, 'limit' => (int) $panel->max_users, 'unlimited' => (bool) $panel->users_unlimited],
                            'max_sites' => ['enabled' => true, 'limit' => 5, 'unlimited' => false],
                        ],
                        now: $now
                    );

                    DB::table('panel_definitions')
                        ->where('id', $panel->id)
                        ->update(['core_plan_id' => $corePlanId]);

                    if (Schema::hasTable('ps_plans')) {
                        $exists = DB::table('ps_plans')->where('code', $panel->code)->exists();
                        if (!$exists) {
                            DB::table('ps_plans')->insert([
                                'core_plan_id' => $corePlanId,
                                'code' => $panel->code,
                                'name' => $panel->title,
                                'monthly_price_minor' => (int) $panel->price_monthly,
                                'annual_price_minor' => (int) $panel->price_yearly,
                                'trial_days' => 14,
                                'grace_days' => 7,
                                'max_users' => (int) $panel->max_users,
                                'max_sites' => 5,
                                'max_domains' => 5,
                                'storage_quota_mb' => 10240,
                                'modules' => json_encode(['core', 'profile', 'panels', 'platform-settings']),
                                'is_active' => (bool) $panel->is_active,
                                'created_at' => $now,
                                'updated_at' => $now,
                            ]);
                        } else {
                            DB::table('ps_plans')
                                ->where('code', $panel->code)
                                ->update(['core_plan_id' => $corePlanId]);
                        }
                    }
                }
            }

            // 2) همگام‌سازی مابقی رکوردهای ps_plans -> core_plans + core_plan_features
            if (Schema::hasTable('ps_plans')) {
                $psPlans = DB::table('ps_plans')->get();
                foreach ($psPlans as $plan) {
                    $corePlanId = $this->upsertCorePlan(
                        key: $plan->code,
                        title: $plan->name,
                        isActive: (bool) $plan->is_active,
                        features: [
                            'max_users' => ['enabled' => true, 'limit' => (int) $plan->max_users, 'unlimited' => ((int) $plan->max_users === 0)],
                            'max_sites' => ['enabled' => true, 'limit' => (int) $plan->max_sites, 'unlimited' => false],
                            'max_domains' => ['enabled' => true, 'limit' => (int) $plan->max_domains, 'unlimited' => false],
                            'storage_mb' => ['enabled' => true, 'limit' => (int) $plan->storage_quota_mb, 'unlimited' => false],
                        ],
                        now: $now
                    );

                    DB::table('ps_plans')
                        ->where('id', $plan->id)
                        ->update(['core_plan_id' => $corePlanId]);
                }
            }

            // 3) تخصیص پلن پیش‌فرض به فضاهای کاری بدون plan_id
            if (Schema::hasTable('core_workspaces')) {
                $defaultCorePlanId = DB::table('core_plans')->where('is_active', 1)->value('id');
                if ($defaultCorePlanId) {
                    DB::table('core_workspaces')
                        ->whereNull('plan_id')
                        ->update(['plan_id' => $defaultCorePlanId]);
                }
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('ps_plans') && Schema::hasColumn('ps_plans', 'core_plan_id')) {
            Schema::table('ps_plans', function (Blueprint $table) {
                $table->dropUnique('ps_plans_core_plan_unique');
                $table->dropColumn('core_plan_id');
            });
        }
        if (Schema::hasTable('panel_definitions') && Schema::hasColumn('panel_definitions', 'core_plan_id')) {
            Schema::table('panel_definitions', function (Blueprint $table) {
                $table->dropIndex('panel_definitions_core_plan_idx');
                $table->dropColumn('core_plan_id');
            });
        }
    }

    private function upsertCorePlan(string $key, string $title, bool $isActive, array $features, $now): int
    {
        $existingId = DB::table('core_plans')->where('key', $key)->value('id');
        if ($existingId) {
            DB::table('core_plans')->where('id', $existingId)->update([
                'title' => $title,
                'is_active' => $isActive ? 1 : 0,
                'updated_at' => $now,
            ]);
            $corePlanId = (int) $existingId;
        } else {
            $corePlanId = (int) DB::table('core_plans')->insertGetId([
                'key' => $key,
                'title' => $title,
                'is_active' => $isActive ? 1 : 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        foreach ($features as $featureKey => $cfg) {
            DB::table('core_plan_features')->updateOrInsert(
                ['plan_id' => $corePlanId, 'feature' => $featureKey],
                [
                    'enabled' => $cfg['enabled'] ? 1 : 0,
                    'limit_value' => (int) $cfg['limit'],
                    'is_unlimited' => $cfg['unlimited'] ? 1 : 0,
                ]
            );
        }

        return $corePlanId;
    }
};
