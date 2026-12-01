<?php

namespace App\Modules\Panels\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Panel extends Model
{
    use SoftDeletes;

    protected $table = 'panel_definitions';

    protected $attributes = [
        'price_monthly' => 0,
        'price_yearly' => 0,
        'users_unlimited' => false,
        'max_users' => 5,
        'storage_mb' => null,
        'is_active' => true,
        'sort' => 0,
    ];

    protected $fillable = [
        'core_plan_id', 'title', 'code', 'description', 'price_monthly', 'price_yearly',
        'users_unlimited', 'max_users', 'storage_mb', 'features', 'addon_features', 'month_discounts', 'is_active', 'sort',
    ];

    protected function casts(): array
    {
        return [
            'core_plan_id' => 'integer',
            'price_monthly' => 'integer',
            'price_yearly' => 'integer',
            'users_unlimited' => 'boolean',
            'max_users' => 'integer',
            'storage_mb' => 'integer',
            'features' => 'array',
            'addon_features' => 'array',
            'month_discounts' => 'array',
            'is_active' => 'boolean',
            'sort' => 'integer',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(config('sazeh.user_model'), 'created_by');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(PanelOrder::class, 'panel_definition_id');
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function usersLabel(): string
    {
        return PanelRules::usersLabel(
            (bool) ($this->users_unlimited ?? false),
            (int) ($this->max_users ?? 0)
        );
    }

    public function yearlyDiscount(): int
    {
        $configured = $this->discountForMonths(12);
        if ($configured > 0) {
            return $configured;
        }

        return PanelRules::yearlyDiscount(
            (int) ($this->price_monthly ?? 0),
            (int) ($this->price_yearly ?? 0)
        );
    }

    /**
     * @return array<int, array{key:string, title:string, description:string, pricing_type:string, price_monthly:int, price_yearly:int, max_qty:int, unit_label:string}>
     */
    public function normalizedAddons(): array
    {
        return PanelRules::parseAddons(is_array($this->addon_features) ? $this->addon_features : []);
    }

    /**
     * @return array{max_months:int, step_pct:int, max_discount_pct:int}
     */
    public function normalizedMonthDiscounts(): array
    {
        if (is_array($this->month_discounts) && ! empty($this->month_discounts)) {
            return PanelRules::parseMonthDiscounts($this->month_discounts);
        }

        $defaults = PanelRules::defaultMonthDiscounts();
        $legacyYearlyPct = PanelRules::yearlyDiscount(
            (int) ($this->price_monthly ?? 0),
            (int) ($this->price_yearly ?? 0)
        );
        if ($legacyYearlyPct > 0 && $legacyYearlyPct > $defaults['max_discount_pct']) {
            $defaults['max_discount_pct'] = min(90, $legacyYearlyPct);
        }

        return $defaults;
    }

    public function maxSelectableMonths(): int
    {
        return max(1, min(36, (int) ($this->normalizedMonthDiscounts()['max_months'] ?? 12)));
    }

    public function discountForMonths(int $months): int
    {
        return PanelRules::discountForMonths($this->normalizedMonthDiscounts(), $months);
    }

    /**
     * @return array<int, int>
     */
    public function monthDiscountSchedule(): array
    {
        $cfg = $this->normalizedMonthDiscounts();
        $max = max(1, min(36, (int) ($cfg['max_months'] ?? 12)));
        $out = [];
        for ($m = 1; $m <= $max; $m++) {
            $out[$m] = PanelRules::discountForMonths($cfg, $m);
        }

        return $out;
    }
}
