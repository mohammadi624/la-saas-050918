<?php

namespace App\Modules\Panels\Services;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Sazeh\Core\Contracts\PlatformSettingsContract;

/**
 * موتور مرکزی مدیریت، اعتبارسنجی، اعمال و بازگشت کدهای تخفیف (Coupons)
 * پشتیبانی از core_coupons + سازگاری کامل با ps_discount_campaigns و تنظیمات عمومی discount.
 */
final class CouponService
{
    public function __construct(
        private readonly PlatformSettingsContract $settings,
    ) {
    }

    public function ensureSchema(): void
    {
        try {
            if (! Schema::hasTable('core_coupons')) {
                Schema::create('core_coupons', function (Blueprint $table) {
                    $table->id();
                    $table->string('code', 64)->unique();
                    $table->string('title', 160);
                    $table->string('type', 16)->default('percent'); // percent | fixed
                    $table->unsignedBigInteger('value')->default(0);
                    $table->unsignedBigInteger('max_discount_minor')->default(0);
                    $table->unsignedBigInteger('min_purchase_minor')->default(0);
                    $table->unsignedInteger('max_uses')->nullable();
                    $table->unsignedInteger('used_count')->default(0);
                    $table->unsignedInteger('per_user_limit')->default(1);
                    $table->string('scope', 64)->default('all'); // all | panels | plugins | custom
                    $table->boolean('is_active')->default(true);
                    $table->timestamp('starts_at')->nullable();
                    $table->timestamp('ends_at')->nullable();
                    $table->longText('meta')->nullable();
                    $table->timestamps();
                });
            }

            if (! Schema::hasTable('core_coupon_redemptions')) {
                Schema::create('core_coupon_redemptions', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('coupon_id')->nullable()->index();
                    $table->string('code', 64)->index();
                    $table->unsignedBigInteger('user_id')->nullable()->index();
                    $table->unsignedBigInteger('workspace_id')->nullable()->index();
                    $table->string('reference_code', 120)->index();
                    $table->unsignedBigInteger('discount_minor')->default(0);
                    $table->string('status', 32)->default('applied'); // applied | rolled_back
                    $table->timestamp('created_at')->nullable();
                });
            }
        } catch (\Throwable) {
        }
    }

    /**
     * @return array{valid:bool, source:?string, coupon_id:?int, code:?string, discount_minor:int, message:string}
     */
    public function validateAndCalculate(
        ?string $rawCode,
        int $amountMinor,
        ?int $userId = null,
        string $scope = 'all',
        ?int $workspaceId = null
    ): array {
        $code = strtoupper(trim((string) $rawCode));
        if ($code === '') {
            return [
                'valid' => false,
                'source' => null,
                'coupon_id' => null,
                'code' => null,
                'discount_minor' => 0,
                'message' => '',
            ];
        }

        if ($amountMinor <= 0) {
            return [
                'valid' => false,
                'source' => null,
                'coupon_id' => null,
                'code' => $code,
                'discount_minor' => 0,
                'message' => 'مبلغ سفارش برای اعمال کد تخفیف باید بیشتر از صفر باشد.',
            ];
        }

        $this->ensureSchema();

        // ۱) بررسی در جدول استاندارد core_coupons
        if (Schema::hasTable('core_coupons')) {
            $coupon = DB::table('core_coupons')
                ->whereRaw('UPPER(TRIM(code)) = ?', [$code])
                ->first();

            if ($coupon) {
                return $this->evaluateRow($coupon, 'core_coupons', $amountMinor, $userId, $scope);
            }
        }

        // ۲) سازگاری معکوس با ps_discount_campaigns
        if (Schema::hasTable('ps_discount_campaigns')) {
            $campaign = DB::table('ps_discount_campaigns')
                ->whereRaw('UPPER(TRIM(code)) = ?', [$code])
                ->first();

            if ($campaign) {
                return $this->evaluateRow($campaign, 'ps_discount_campaigns', $amountMinor, $userId, $scope);
            }
        }

        // ۳) سازگاری با کد تخفیف پیش‌فرض در platform_settings
        $defaultCode = strtoupper(trim((string) ($this->settings->get('discount', 'promo_code', '') ?? '')));
        $enabled = filter_var($this->settings->get('discount', 'enabled', false), FILTER_VALIDATE_BOOLEAN);
        if ($enabled && $defaultCode !== '' && hash_equals($defaultCode, $code)) {
            $minOrder = max(0, (int) $this->settings->get('discount', 'min_order_amount', 0));
            if ($minOrder > 0 && $amountMinor < $minOrder) {
                return [
                    'valid' => false,
                    'source' => 'platform_settings',
                    'coupon_id' => null,
                    'code' => $code,
                    'discount_minor' => 0,
                    'message' => 'حداقل مبلغ خرید برای این کد تخفیف ' . number_format($minOrder) . ' تومان است.',
                ];
            }

            $val = (float) $this->settings->get('discount', 'discount_value', 0);
            $type = (string) $this->settings->get('discount', 'discount_type', 'percentage');
            $maxCap = max(0, (int) $this->settings->get('discount', 'max_discount_amount', 0));
            $discount = $type === 'fixed'
                ? (int) round(max(0, $val))
                : (int) round(($amountMinor * max(0, min(100, $val))) / 100);
            if ($maxCap > 0) {
                $discount = min($discount, $maxCap);
            }
            $discount = min($amountMinor, max(0, $discount));

            return [
                'valid' => $discount > 0,
                'source' => 'platform_settings',
                'coupon_id' => null,
                'code' => $code,
                'discount_minor' => $discount,
                'message' => $discount > 0
                    ? ('کد تخفیف اعمال شد: ' . number_format($discount) . ' تخفیف')
                    : 'مقدار تخفیف صفر است.',
            ];
        }

        return [
            'valid' => false,
            'source' => null,
            'coupon_id' => null,
            'code' => $code,
            'discount_minor' => 0,
            'message' => 'کد تخفیف واردشده یافت نشد یا معتبر نیست.',
        ];
    }

    /**
     * @return array{valid:bool, source:string, coupon_id:int, code:string, discount_minor:int, message:string}
     */
    private function evaluateRow(object $row, string $source, int $amountMinor, ?int $userId, string $scope): array
    {
        $code = strtoupper(trim((string) $row->code));
        $id = (int) $row->id;

        if (! (bool) ($row->is_active ?? false)) {
            return ['valid' => false, 'source' => $source, 'coupon_id' => $id, 'code' => $code, 'discount_minor' => 0, 'message' => 'این کد تخفیف غیرفعال است.'];
        }

        $now = now();
        if (! empty($row->starts_at) && Carbon::parse($row->starts_at)->isFuture()) {
            return ['valid' => false, 'source' => $source, 'coupon_id' => $id, 'code' => $code, 'discount_minor' => 0, 'message' => 'زمان شروع استفاده از این کد تخفیف هنوز فرا نرسیده است.'];
        }
        if (! empty($row->ends_at) && Carbon::parse($row->ends_at)->isPast()) {
            return ['valid' => false, 'source' => $source, 'coupon_id' => $id, 'code' => $code, 'discount_minor' => 0, 'message' => 'مهلت استفاده از این کد تخفیف به پایان رسیده است.'];
        }

        $rowScope = trim((string) ($row->scope ?? 'all'));
        if ($rowScope !== '' && $rowScope !== 'all' && $scope !== 'all' && $rowScope !== $scope) {
            return ['valid' => false, 'source' => $source, 'coupon_id' => $id, 'code' => $code, 'discount_minor' => 0, 'message' => 'این کد تخفیف برای این بخش قابل استفاده نیست.'];
        }

        $minPurchase = max(0, (int) ($row->min_purchase_minor ?? 0));
        if ($minPurchase > 0 && $amountMinor < $minPurchase) {
            return ['valid' => false, 'source' => $source, 'coupon_id' => $id, 'code' => $code, 'discount_minor' => 0, 'message' => 'حداقل مبلغ خرید برای این کد تخفیف ' . number_format($minPurchase) . ' است.'];
        }

        $maxUses = $source === 'ps_discount_campaigns'
            ? ((int) ($row->total_usage_limit ?? 0) ?: null)
            : ($row->max_uses !== null ? (int) $row->max_uses : null);
        $usedCount = (int) ($row->used_count ?? 0);
        if ($maxUses !== null && $maxUses > 0 && $usedCount >= $maxUses) {
            return ['valid' => false, 'source' => $source, 'coupon_id' => $id, 'code' => $code, 'discount_minor' => 0, 'message' => 'ظرفیت کل استفاده از این کد تخفیف تکمیل شده است.'];
        }

        $perUserLimit = (int) ($row->per_user_limit ?? 0);
        if ($perUserLimit > 0 && $userId !== null && $userId > 0 && Schema::hasTable('core_coupon_redemptions')) {
            $userUses = DB::table('core_coupon_redemptions')
                ->whereRaw('UPPER(TRIM(code)) = ?', [$code])
                ->where('user_id', $userId)
                ->where('status', 'applied')
                ->count();
            if ($userUses >= $perUserLimit) {
                return ['valid' => false, 'source' => $source, 'coupon_id' => $id, 'code' => $code, 'discount_minor' => 0, 'message' => 'شما قبلاً به سقف مجاز از این کد تخفیف استفاده کرده‌اید.'];
            }
        }

        $type = strtolower((string) ($row->type ?? 'percent'));
        $val = max(0, (int) ($row->value ?? 0));
        $discount = in_array($type, ['percent', 'percentage'], true)
            ? (int) round(($amountMinor * min(100, $val)) / 100)
            : $val;

        $maxCap = max(0, (int) ($row->max_discount_minor ?? 0));
        if ($maxCap > 0) {
            $discount = min($discount, $maxCap);
        }
        $discount = min($amountMinor, max(0, $discount));

        return [
            'valid' => $discount > 0,
            'source' => $source,
            'coupon_id' => $id,
            'code' => $code,
            'discount_minor' => $discount,
            'message' => $discount > 0
                ? ('کد تخفیف اعمال شد: ' . number_format($discount) . ' تخفیف')
                : 'مبلغ تخفیف محاسبه‌شده صفر است.',
        ];
    }

    public function redeem(
        string $rawCode,
        int $discountMinor,
        string $referenceCode,
        ?int $userId = null,
        ?int $workspaceId = null,
        ?string $source = null
    ): bool {
        $code = strtoupper(trim($rawCode));
        if ($code === '' || $discountMinor <= 0 || trim($referenceCode) === '') {
            return false;
        }

        $this->ensureSchema();

        return DB::transaction(function () use ($code, $discountMinor, $referenceCode, $userId, $workspaceId, $source): bool {
            if (Schema::hasTable('core_coupon_redemptions')) {
                $already = DB::table('core_coupon_redemptions')
                    ->where('reference_code', $referenceCode)
                    ->where('status', 'applied')
                    ->exists();
                if ($already) {
                    return false;
                }
            }

            $couponId = null;
            if (Schema::hasTable('core_coupons') && ($source === null || $source === 'core_coupons')) {
                $row = DB::table('core_coupons')->whereRaw('UPPER(TRIM(code)) = ?', [$code])->lockForUpdate()->first();
                if ($row) {
                    $couponId = (int) $row->id;
                    DB::table('core_coupons')->where('id', $couponId)->update([
                        'used_count' => (int) ($row->used_count ?? 0) + 1,
                        'updated_at' => now(),
                    ]);
                }
            } elseif (Schema::hasTable('ps_discount_campaigns')) {
                $row = DB::table('ps_discount_campaigns')->whereRaw('UPPER(TRIM(code)) = ?', [$code])->lockForUpdate()->first();
                if ($row) {
                    DB::table('ps_discount_campaigns')->where('id', (int) $row->id)->update([
                        'used_count' => (int) ($row->used_count ?? 0) + 1,
                        'updated_at' => now(),
                    ]);
                }
            }

            if (Schema::hasTable('core_coupon_redemptions')) {
                DB::table('core_coupon_redemptions')->insert([
                    'coupon_id' => $couponId,
                    'code' => $code,
                    'user_id' => $userId,
                    'workspace_id' => $workspaceId,
                    'reference_code' => $referenceCode,
                    'discount_minor' => $discountMinor,
                    'status' => 'applied',
                    'created_at' => now(),
                ]);
            }

            return true;
        });
    }

    public function rollbackRedemption(string $referenceCode): bool
    {
        if (trim($referenceCode) === '' || ! Schema::hasTable('core_coupon_redemptions')) {
            return false;
        }

        return DB::transaction(function () use ($referenceCode): bool {
            $redemptions = DB::table('core_coupon_redemptions')
                ->where('reference_code', $referenceCode)
                ->where('status', 'applied')
                ->lockForUpdate()
                ->get();

            if ($redemptions->isEmpty()) {
                return false;
            }

            foreach ($redemptions as $red) {
                DB::table('core_coupon_redemptions')
                    ->where('id', $red->id)
                    ->update(['status' => 'rolled_back']);

                if (! empty($red->coupon_id) && Schema::hasTable('core_coupons')) {
                    $c = DB::table('core_coupons')->where('id', (int) $red->coupon_id)->lockForUpdate()->first();
                    if ($c) {
                        DB::table('core_coupons')->where('id', $c->id)->update([
                            'used_count' => max(0, (int) ($c->used_count ?? 0) - 1),
                            'updated_at' => now(),
                        ]);
                    }
                }
            }

            return true;
        });
    }
}
