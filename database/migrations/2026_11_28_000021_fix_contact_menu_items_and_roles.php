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

        DB::table('core_menu_items')->updateOrInsert(
            ['panel' => 'platform', 'key' => 'p.contact'],
            [
                'parent_id' => null,
                'title' => 'صفحه ارتباط مالک',
                'icon' => 'phone',
                'type' => 'url',
                'route' => null,
                'url' => '/admin/contact',
                'html_page_id' => null,
                'permission' => null,
                'new_tab' => 0,
                'is_active' => 1,
                'is_system' => 0,
                'sort' => 65,
                'module' => null,
                'updated_at' => $now,
                'deleted_at' => null,
            ]
        );

        DB::table('core_menu_items')->updateOrInsert(
            ['panel' => 'workspace', 'key' => 'w.contact'],
            [
                'parent_id' => null,
                'title' => 'صفحه ارتباط ما',
                'icon' => 'phone',
                'type' => 'url',
                'route' => null,
                'url' => '/panel/contact',
                'html_page_id' => null,
                'permission' => null,
                'new_tab' => 0,
                'is_active' => 1,
                'is_system' => 0,
                'sort' => 70,
                'module' => null,
                'updated_at' => $now,
                'deleted_at' => null,
            ]
        );

        if (Schema::hasTable('core_menu_item_role') && Schema::hasTable('core_roles')) {
            $pItemId = DB::table('core_menu_items')
                ->where('panel', 'platform')
                ->where('key', 'p.contact')
                ->value('id');

            if ($pItemId) {
                $pRoles = DB::table('core_roles')
                    ->where('panel', 'platform')
                    ->where(function ($q) {
                        $q->where('grants_all', 1)->orWhere('key', 'admin');
                    })
                    ->pluck('id');

                foreach ($pRoles as $roleId) {
                    DB::table('core_menu_item_role')->updateOrInsert(
                        ['menu_item_id' => $pItemId, 'role_id' => $roleId],
                        []
                    );
                }
            }

            $wItemId = DB::table('core_menu_items')
                ->where('panel', 'workspace')
                ->where('key', 'w.contact')
                ->value('id');

            if ($wItemId) {
                $wRoles = DB::table('core_roles')
                    ->where('panel', 'workspace')
                    ->where(function ($q) {
                        $q->where('grants_all', 1)->orWhereIn('key', ['subscriber', 'manager', 'owner']);
                    })
                    ->pluck('id');

                if ($wRoles->isEmpty()) {
                    $wRoles = DB::table('core_roles')->where('panel', 'workspace')->pluck('id');
                }

                foreach ($wRoles as $roleId) {
                    DB::table('core_menu_item_role')->updateOrInsert(
                        ['menu_item_id' => $wItemId, 'role_id' => $roleId],
                        []
                    );
                }
            }
        }

        try {
            Cache::forget('sazeh:menu:platform:v2');
            Cache::forget('sazeh:menu:platform');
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
        // نگه داشتن آیتم منو هنگام rollback جزیی
    }
};
