<?php

namespace App\Modules\Panels\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Sazeh\Core\Contracts\PayableContract;

class PanelOrder extends Model implements PayableContract
{
    protected $table = 'panel_orders';

    protected $fillable = [
        'workspace_id',
        'user_id',
        'panel_definition_id',
        'core_plan_id',
        'billing_cycle',
        'months_count',
        'month_discount_pct',
        'month_discount_amount',
        'order_type',
        'base_amount',
        'addons_amount',
        'selected_addons',
        'extra_users_count',
        'effective_max_users',
        'discount_amount',
        'vat_amount',
        'total_amount',
        'currency',
        'status',
        'invoice_number',
        'gateway',
        'starts_at',
        'ends_at',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'workspace_id' => 'integer',
            'user_id' => 'integer',
            'panel_definition_id' => 'integer',
            'core_plan_id' => 'integer',
            'months_count' => 'integer',
            'month_discount_pct' => 'integer',
            'month_discount_amount' => 'integer',
            'base_amount' => 'integer',
            'addons_amount' => 'integer',
            'selected_addons' => 'array',
            'extra_users_count' => 'integer',
            'effective_max_users' => 'integer',
            'discount_amount' => 'integer',
            'vat_amount' => 'integer',
            'total_amount' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function panel(): BelongsTo
    {
        return $this->belongsTo(Panel::class, 'panel_definition_id')->withTrashed();
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(PanelTransaction::class, 'order_id');
    }

    public function effectiveMonthsCount(): int
    {
        $m = (int) ($this->months_count ?? ($this->meta['months_count'] ?? 0));
        if ($m > 0) {
            return $m;
        }

        return $this->billing_cycle === 'yearly' ? 12 : 1;
    }

    public function effectiveMonthDiscountPct(): int
    {
        return (int) ($this->month_discount_pct ?? ($this->meta['month_discount_pct'] ?? 0));
    }

    public function extraUsersCount(): int
    {
        $colVal = $this->extra_users_count ?? ($this->meta['extra_users_count'] ?? null);
        if ($colVal !== null && (int) $colVal > 0) {
            return (int) $colVal;
        }

        $addons = is_array($this->selected_addons) ? $this->selected_addons : (is_array($this->meta['selected_addons'] ?? null) ? $this->meta['selected_addons'] : []);

        return PanelRules::extractExtraUsersQty($addons);
    }

    /**
     * @return array{unlimited:bool, raw_base_users:int, base_users:?int, extra_users:int, total_users:?int, label:string, detail:string}
     */
    public function capacitySummary(): array
    {
        $addons = is_array($this->selected_addons)
            ? $this->selected_addons
            : (is_array($this->meta['selected_addons'] ?? null) ? $this->meta['selected_addons'] : []);

        return PanelRules::capacityBreakdown($this->panel, $addons);
    }

    public function effectiveMaxUsers(): ?int
    {
        $summary = $this->capacitySummary();
        if ($summary['unlimited']) {
            return null;
        }

        return $summary['total_users'];
    }

    public function jalaliEndsAt(bool $withTime = false): string
    {
        return PanelRules::toJalali($this->ends_at, $withTime);
    }

    public function jalaliCreatedAt(bool $withTime = true): string
    {
        return PanelRules::toJalali($this->created_at, $withTime);
    }

    public function payableType(): string
    {
        return 'panel_order';
    }

    public function payableId(): int|string
    {
        return (int) $this->getKey();
    }

    public function workspaceId(): ?int
    {
        return $this->workspace_id ? (int) $this->workspace_id : null;
    }

    public function payerUserId(): ?int
    {
        return $this->user_id ? (int) $this->user_id : null;
    }

    public function grossAmountMinor(): int
    {
        return max(0, (int) $this->total_amount);
    }

    public function description(): string
    {
        $title = $this->panel?->title ?? ('پنل #' . $this->panel_definition_id);
        $inv = $this->invoice_number ?: ('ORD-' . $this->getKey());

        return "اشتراک {$title} ({$inv})";
    }

    public function referralCode(): ?string
    {
        $meta = is_array($this->meta) ? $this->meta : [];
        $code = trim((string) ($meta['referral_code'] ?? ''));

        return $code !== '' ? $code : null;
    }

    public function markAsPaid(string $gatewayDriver, string $referenceId, int $paidAmountMinor): void
    {
        if (class_exists(\App\Modules\Panels\Services\SubscriptionCheckoutService::class)
            && app()->bound(\App\Modules\Panels\Services\SubscriptionCheckoutService::class)) {
            app(\App\Modules\Panels\Services\SubscriptionCheckoutService::class)
                ->activatePaidOrderViaContract($this, $gatewayDriver, $referenceId, $paidAmountMinor);

            return;
        }

        if ($this->status !== 'paid') {
            $meta = is_array($this->meta) ? $this->meta : [];
            $meta['unified_ref_id'] = $referenceId;
            $meta['unified_paid_amount'] = $paidAmountMinor;
            $this->forceFill([
                'status' => 'paid',
                'gateway' => $gatewayDriver,
                'meta' => $meta,
            ])->save();
        }
    }

    public function markAsFailed(string $reason): void
    {
        if ($this->status === 'paid') {
            return;
        }

        $meta = is_array($this->meta) ? $this->meta : [];
        $meta['failure_reason'] = $reason;
        $this->forceFill([
            'status' => 'failed',
            'meta' => $meta,
        ])->save();
    }
}
