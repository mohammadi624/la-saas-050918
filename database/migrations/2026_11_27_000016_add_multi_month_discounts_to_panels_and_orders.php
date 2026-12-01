<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('panel_definitions') && ! Schema::hasColumn('panel_definitions', 'month_discounts')) {
            Schema::table('panel_definitions', function (Blueprint $table) {
                $afterCol = Schema::hasColumn('panel_definitions', 'addon_features') ? 'addon_features' : 'features';
                $table->json('month_discounts')->nullable()->after($afterCol);
            });
        }

        if (Schema::hasTable('panel_orders')) {
            Schema::table('panel_orders', function (Blueprint $table) {
                if (! Schema::hasColumn('panel_orders', 'months_count')) {
                    $table->unsignedSmallInteger('months_count')->default(1)->after('billing_cycle');
                }
                if (! Schema::hasColumn('panel_orders', 'month_discount_pct')) {
                    $table->unsignedTinyInteger('month_discount_pct')->default(0)->after('months_count');
                }
                if (! Schema::hasColumn('panel_orders', 'month_discount_amount')) {
                    $table->unsignedBigInteger('month_discount_amount')->default(0)->after('month_discount_pct');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('panel_orders')) {
            Schema::table('panel_orders', function (Blueprint $table) {
                foreach (['month_discount_amount', 'month_discount_pct', 'months_count'] as $col) {
                    if (Schema::hasColumn('panel_orders', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('panel_definitions') && Schema::hasColumn('panel_definitions', 'month_discounts')) {
            Schema::table('panel_definitions', function (Blueprint $table) {
                $table->dropColumn('month_discounts');
            });
        }
    }
};
