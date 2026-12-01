<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('panel_definitions') && ! Schema::hasColumn('panel_definitions', 'addon_features')) {
            Schema::table('panel_definitions', function (Blueprint $table) {
                $table->json('addon_features')->nullable()->after('features');
            });
        }

        if (Schema::hasTable('panel_orders')) {
            Schema::table('panel_orders', function (Blueprint $table) {
                if (! Schema::hasColumn('panel_orders', 'addons_amount')) {
                    $table->unsignedBigInteger('addons_amount')->default(0)->after('base_amount');
                }
                if (! Schema::hasColumn('panel_orders', 'selected_addons')) {
                    $table->json('selected_addons')->nullable()->after('addons_amount');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('panel_orders')) {
            Schema::table('panel_orders', function (Blueprint $table) {
                if (Schema::hasColumn('panel_orders', 'selected_addons')) {
                    $table->dropColumn('selected_addons');
                }
                if (Schema::hasColumn('panel_orders', 'addons_amount')) {
                    $table->dropColumn('addons_amount');
                }
            });
        }

        if (Schema::hasTable('panel_definitions') && Schema::hasColumn('panel_definitions', 'addon_features')) {
            Schema::table('panel_definitions', function (Blueprint $table) {
                $table->dropColumn('addon_features');
            });
        }
    }
};
