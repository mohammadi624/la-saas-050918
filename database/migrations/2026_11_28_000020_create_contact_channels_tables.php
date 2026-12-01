<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('core_contact_pages')) {
            Schema::create('core_contact_pages', function (Blueprint $table) {
                $table->id();
                $table->enum('scope', ['platform', 'workspace'])->default('platform');
                $table->foreignId('workspace_id')->nullable()->index();
                $table->string('title', 180);
                $table->string('subtitle', 400)->nullable();
                $table->string('address', 400)->nullable();
                $table->string('working_hours', 200)->nullable();
                $table->boolean('is_enabled')->default(true);
                $table->timestamps();
                $table->unique(['scope', 'workspace_id']);
            });
        }

        if (!Schema::hasTable('core_contact_items')) {
            Schema::create('core_contact_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('contact_page_id')->constrained('core_contact_pages')->cascadeOnDelete();
                $table->enum('kind', ['phone', 'messenger'])->default('messenger');
                $table->string('platform_key', 32)->default('bale');
                $table->string('label', 140);
                $table->string('phone', 40)->nullable();
                $table->string('extension', 24)->nullable();
                $table->string('url', 500)->nullable();
                $table->string('logo_url', 500)->nullable();
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        $now = now();
        $platformPageId = DB::table('core_contact_pages')
            ->where('scope', 'platform')
            ->whereNull('workspace_id')
            ->value('id');

        if (!$platformPageId) {
            $platformPageId = DB::table('core_contact_pages')->insertGetId([
                'scope' => 'platform',
                'workspace_id' => null,
                'title' => 'ارتباط با پشتیبانی و مالک پلتفرم',
                'subtitle' => 'تماس مستقیم با واحد فروش، پشتیبانی و پیام‌رسان بله',
                'working_hours' => 'شنبه تا چهارشنبه ۹ تا ۱۸',
                'is_enabled' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('core_contact_items')->insert([
                [
                    'contact_page_id' => $platformPageId,
                    'kind' => 'phone',
                    'platform_key' => 'phone',
                    'label' => 'دفتر مرکزی و پشتیبانی',
                    'phone' => '021-88990011',
                    'extension' => '101',
                    'url' => null,
                    'logo_url' => null,
                    'is_active' => true,
                    'sort_order' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'contact_page_id' => $platformPageId,
                    'kind' => 'messenger',
                    'platform_key' => 'bale',
                    'label' => 'پشتیبانی در پیام‌رسان بله',
                    'phone' => null,
                    'extension' => null,
                    'url' => 'https://ble.ir/sazeh_support',
                    'logo_url' => null,
                    'is_active' => true,
                    'sort_order' => 2,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);
        }

        if (Schema::hasTable('core_menu_items')) {
            DB::table('core_menu_items')->updateOrInsert(
                ['panel' => 'platform', 'key' => 'p.contact'],
                [
                    'parent_id' => null,
                    'title' => 'صفحه ارتباط مالک',
                    'icon' => 'phone',
                    'type' => 'page',
                    'route' => 'contact.platform.manage',
                    'url' => null,
                    'html_page_id' => null,
                    'permission' => null,
                    'new_tab' => 0,
                    'is_active' => 1,
                    'is_system' => 0,
                    'sort' => 65,
                    'module' => 'contact',
                    'created_at' => $now,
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
                    'type' => 'page',
                    'route' => 'contact.workspace.manage',
                    'url' => null,
                    'html_page_id' => null,
                    'permission' => null,
                    'new_tab' => 0,
                    'is_active' => 1,
                    'is_system' => 0,
                    'sort' => 70,
                    'module' => 'contact',
                    'created_at' => $now,
                    'updated_at' => $now,
                    'deleted_at' => null,
                ]
            );

            if (Schema::hasTable('core_menu_item_role') && Schema::hasTable('core_roles')) {
                $pItemId = DB::table('core_menu_items')->where('panel', 'platform')->where('key', 'p.contact')->value('id');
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

                $wItemId = DB::table('core_menu_items')->where('panel', 'workspace')->where('key', 'w.contact')->value('id');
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
    }

    public function down(): void
    {
        if (Schema::hasTable('core_menu_items')) {
            DB::table('core_menu_items')->whereIn('key', ['p.contact', 'w.contact'])->delete();
        }
        Schema::dropIfExists('core_contact_items');
        Schema::dropIfExists('core_contact_pages');
    }
};
