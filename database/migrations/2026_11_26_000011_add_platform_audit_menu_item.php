<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('core_menu_items')) {
            return;
        }

        $now = now();
        $systemGroupId = DB::table('core_menu_items')
            ->where('panel', 'platform')
            ->where('key', 'p.system')
            ->value('id');

        DB::table('core_menu_items')->updateOrInsert(
            ['panel' => 'platform', 'key' => 'p.platform-audit'],
            [
                'parent_id' => $systemGroupId,
                'title' => 'نمای کلی و ممیزی پروژه',
                'icon' => 'shield',
                'type' => 'url',
                'route' => null,
                'url' => '/admin/platform-config/overview',
                'html_page_id' => null,
                'permission' => null,
                'new_tab' => 0,
                'is_active' => 1,
                'is_system' => 0,
                'sort' => 6,
                'module' => null,
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ]
        );

        $menuItemId = DB::table('core_menu_items')
            ->where('panel', 'platform')
            ->where('key', 'p.platform-audit')
            ->value('id');

        if ($menuItemId && Schema::hasTable('core_menu_item_role') && Schema::hasTable('core_roles')) {
            $roleIds = DB::table('core_roles')
                ->where('panel', 'platform')
                ->where(function ($q) {
                    $q->where('grants_all', 1)->orWhere('key', 'admin');
                })
                ->pluck('id');

            foreach ($roleIds as $roleId) {
                DB::table('core_menu_item_role')->updateOrInsert(
                    ['menu_item_id' => $menuItemId, 'role_id' => $roleId],
                    []
                );
            }
        }

        try {
            Cache::forget('sazeh:menu:platform:v2');
            Cache::forget('sazeh:menu:platform');
            if (Schema::hasTable('cache')) {
                DB::table('cache')->where('key', 'like', '%sazeh:menu%')->delete();
            }
        } catch (\Throwable) {
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('core_menu_items')) {
            DB::table('core_menu_items')
                ->where('panel', 'platform')
                ->where('key', 'p.platform-audit')
                ->delete();
        }
    }
};
