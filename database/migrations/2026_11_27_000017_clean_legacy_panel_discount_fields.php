<?php

use App\Modules\Panels\Models\PanelRules;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('panel_definitions')) {
            return;
        }

        DB::table('panel_definitions')->orderBy('id')->chunkById(100, function ($rows) {
            foreach ($rows as $row) {
                $updates = [];

                if (isset($row->sort) && (int) $row->sort < 0) {
                    $updates['sort'] = 0;
                }
                if (isset($row->price_monthly) && (int) $row->price_monthly < 0) {
                    $updates['price_monthly'] = 0;
                }

                if (Schema::hasColumn('panel_definitions', 'month_discounts') && ! empty($row->month_discounts)) {
                    $decoded = is_string($row->month_discounts)
                        ? json_decode($row->month_discounts, true)
                        : (is_array($row->month_discounts) ? $row->month_discounts : null);

                    if (is_array($decoded) && (array_key_exists('tiers', $decoded) || array_key_exists('extra_base_pct', $decoded))) {
                        $updates['month_discounts'] = json_encode(PanelRules::parseMonthDiscounts($decoded), JSON_UNESCAPED_UNICODE);
                    }
                }

                if (! empty($updates)) {
                    DB::table('panel_definitions')->where('id', $row->id)->update($updates);
                }
            }
        });
    }

    public function down(): void
    {
        // پاک‌سازی داده‌های قدیمی غیرقابل بازگشت است و نیاز به rollback ندارد.
    }
};
