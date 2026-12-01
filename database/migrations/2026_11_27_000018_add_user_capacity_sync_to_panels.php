<?php

use App\Modules\Panels\Models\Panel;
use App\Modules\Panels\Models\PanelRules;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('panel_orders')) {
            Schema::table('panel_orders', function (Blueprint $table) {
                if (! Schema::hasColumn('panel_orders', 'extra_users_count')) {
                    $table->unsignedInteger('extra_users_count')->default(0)->after('addons_amount');
                }
                if (! Schema::hasColumn('panel_orders', 'effective_max_users')) {
                    $table->unsignedInteger('effective_max_users')->nullable()->after('extra_users_count');
                }
            });

            DB::table('panel_orders')->where('status', 'paid')->orderBy('id')->chunkById(100, function ($orders) {
                foreach ($orders as $order) {
                    $panel = Panel::find($order->panel_definition_id);
                    $addons = is_string($order->selected_addons ?? null)
                        ? (json_decode($order->selected_addons, true) ?: [])
                        : [];
                    if (empty($addons) && is_string($order->meta ?? null)) {
                        $meta = json_decode($order->meta, true) ?: [];
                        $addons = is_array($meta['selected_addons'] ?? null) ? $meta['selected_addons'] : [];
                    }

                    $cap = PanelRules::capacityBreakdown($panel, $addons);
                    DB::table('panel_orders')->where('id', $order->id)->update([
                        'extra_users_count' => $cap['extra_users'],
                        'effective_max_users' => $cap['total_users'],
                    ]);
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('panel_orders')) {
            Schema::table('panel_orders', function (Blueprint $table) {
                foreach (['effective_max_users', 'extra_users_count'] as $col) {
                    if (Schema::hasColumn('panel_orders', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
