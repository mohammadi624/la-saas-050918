<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('panel_orders')) {
            Schema::create('panel_orders', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('workspace_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('panel_definition_id')->index();
                $table->unsignedBigInteger('core_plan_id')->nullable()->index();
                $table->string('billing_cycle', 20)->default('monthly');
                $table->string('order_type', 20)->default('purchase');
                $table->unsignedBigInteger('base_amount')->default(0);
                $table->unsignedBigInteger('discount_amount')->default(0);
                $table->unsignedBigInteger('vat_amount')->default(0);
                $table->unsignedBigInteger('total_amount')->default(0);
                $table->string('currency', 10)->default('IRT');
                $table->string('status', 24)->default('pending')->index();
                $table->string('invoice_number', 64)->unique();
                $table->string('gateway', 40)->default('sandbox');
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                $table->json('meta')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('panel_transactions')) {
            Schema::create('panel_transactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->constrained('panel_orders')->cascadeOnDelete();
                $table->unsignedBigInteger('workspace_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('gateway', 40)->default('sandbox');
                $table->string('authority', 120)->nullable()->index();
                $table->string('ref_id', 120)->nullable()->index();
                $table->unsignedBigInteger('amount')->default(0);
                $table->string('status', 24)->default('pending')->index();
                $table->json('raw_response')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamps();
            });
        }

        $now = now();
        if (Schema::hasTable('core_permissions')) {
            DB::table('core_permissions')->updateOrInsert(
                ['key' => 'panels.subscribe'],
                [
                    'panel' => 'workspace',
                    'label' => 'مشاهده، خرید و تمدید پنل',
                    'module' => 'panels',
                    'feature' => null,
                    'is_write' => 1,
                    'orphaned_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );

            $permId = DB::table('core_permissions')->where('key', 'panels.subscribe')->value('id');
            if ($permId && Schema::hasTable('core_roles') && Schema::hasTable('core_role_permission')) {
                $roleIds = DB::table('core_roles')
                    ->where('panel', 'workspace')
                    ->whereIn('key', ['subscriber', 'manager'])
                    ->pluck('id');

                foreach ($roleIds as $roleId) {
                    DB::table('core_role_permission')->updateOrInsert(
                        ['role_id' => $roleId, 'permission_id' => $permId],
                        []
                    );
                }
            }
        }

        if (Schema::hasTable('core_menu_items')) {
            $legacyId = DB::table('core_menu_items')
                ->where('panel', 'workspace')
                ->where('title', 'خرید و تمدید پنل')
                ->value('id');

            if ($legacyId) {
                DB::table('core_menu_items')->where('id', $legacyId)->update([
                    'key' => 'w.panels.subscribe',
                    'type' => 'page',
                    'route' => 'panels.subscribe.index',
                    'permission' => 'panels.subscribe',
                    'module' => 'panels',
                    'is_active' => 1,
                    'updated_at' => $now,
                    'deleted_at' => null,
                ]);
                $menuId = $legacyId;
            } else {
                DB::table('core_menu_items')->updateOrInsert(
                    ['panel' => 'workspace', 'key' => 'w.panels.subscribe'],
                    [
                        'parent_id' => null,
                        'title' => 'خرید و تمدید پنل',
                        'icon' => 'box',
                        'type' => 'page',
                        'route' => 'panels.subscribe.index',
                        'url' => null,
                        'html_page_id' => null,
                        'permission' => 'panels.subscribe',
                        'new_tab' => 0,
                        'is_active' => 1,
                        'is_system' => 0,
                        'sort' => 30,
                        'module' => 'panels',
                        'created_at' => $now,
                        'updated_at' => $now,
                        'deleted_at' => null,
                    ]
                );
                $menuId = DB::table('core_menu_items')
                    ->where('panel', 'workspace')
                    ->where('key', 'w.panels.subscribe')
                    ->value('id');
            }

            if ($menuId && Schema::hasTable('core_menu_item_role') && Schema::hasTable('core_roles')) {
                $roleIds = DB::table('core_roles')
                    ->where('panel', 'workspace')
                    ->whereIn('key', ['subscriber', 'manager'])
                    ->pluck('id');

                foreach ($roleIds as $roleId) {
                    DB::table('core_menu_item_role')->updateOrInsert(
                        ['menu_item_id' => $menuId, 'role_id' => $roleId],
                        []
                    );
                }
            }
        }

        try {
            Cache::forget('sazeh:menu:workspace:v2');
            Cache::forget('sazeh:menu:workspace');
            if (Schema::hasTable('cache')) {
                DB::table('cache')->where('key', 'like', '%sazeh:menu%')->delete();
            }
        } catch (\Throwable) {
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('panel_transactions');
        Schema::dropIfExists('panel_orders');
    }
};
