<?php

namespace App\Modules\Panels\Services;

use App\Modules\Panels\Models\Panel;
use App\Modules\Panels\Models\PanelOrder;
use App\Modules\Panels\Models\PanelRules;
use App\Modules\Panels\Models\PanelTransaction;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Sazeh\Core\Audit\AuditLogger;
use Sazeh\Core\Contracts\PlatformSettingsContract;

final class SubscriptionCheckoutService
{
    public function __construct(
        private readonly PlatformSettingsContract $settings,
        private readonly GatewayManager $gateways,
        private readonly PlanSynchronizer $synchronizer,
        private readonly AuditLogger $audit,
        private readonly ?CouponService $coupons = null,
    ) {
    }

    private function couponService(): ?CouponService
    {
        if ($this->coupons !== null) {
            return $this->coupons;
        }
        try {
            if (app()->bound(CouponService::class)) {
                return app(CouponService::class);
            }
            if (class_exists(CouponService::class)) {
                return app(CouponService::class);
            }
        } catch (\Throwable) {
        }

        return null;
    }

    private function walletService(): ?\Sazeh\Core\Services\WalletReferralService
    {
        try {
            if (app()->bound(\Sazeh\Core\Contracts\WalletReferralContract::class)) {
                $svc = app(\Sazeh\Core\Contracts\WalletReferralContract::class);
                if ($svc instanceof \Sazeh\Core\Services\WalletReferralService) {
                    return $svc;
                }
            }
            if (class_exists(\Sazeh\Core\Services\WalletReferralService::class)) {
                return app(\Sazeh\Core\Services\WalletReferralService::class);
            }
        } catch (\Throwable) {
        }

        return null;
    }

    /**
     * @return array{ok:bool, order:?PanelOrder, transaction:?PanelTransaction, redirect_url:?string, message:?string}
     */
    public function startCheckout(
        int $workspaceId,
        int $userId,
        Panel $panel,
        string $billingCycle = 'monthly',
        ?string $promoCode = null,
        ?string $gatewayDriver = null,
        array $customerMeta = [],
        array $selectedAddonsInput = [],
        ?int $monthsCount = null,
        bool $useWallet = false
    ): array {
        $corePlanId = $this->synchronizer->syncPanel($panel);
        $maxMonths = $panel->maxSelectableMonths();
        $requestedMonths = $monthsCount !== null && $monthsCount > 0
            ? $monthsCount
            : ($billingCycle === 'yearly' ? 12 : 1);
        $months = max(1, min($maxMonths, $requestedMonths));
        $cycle = $months >= 12 ? 'yearly' : 'monthly';

        $monthlyPlanAmount = max(0, (int) $panel->price_monthly);
        $planBaseAmount = $monthlyPlanAmount * $months;

        $resolvedMonthlyAddons = PanelRules::resolveSelectedAddons($panel->normalizedAddons(), $selectedAddonsInput, 'monthly');
        $addonsMonthlyTotal = (int) $resolvedMonthlyAddons['total'];
        $addonsAmount = $addonsMonthlyTotal * $months;
        $scaledAddonItems = array_map(static function (array $item) use ($months): array {
            $item['months'] = $months;
            $item['monthly_unit_price'] = $item['unit_price'];
            $item['subtotal'] = (int) $item['subtotal'] * $months;

            return $item;
        }, $resolvedMonthlyAddons['items']);

        $baseAmount = $planBaseAmount + $addonsAmount;
        $monthDiscountPct = $panel->discountForMonths($months);
        $monthDiscountAmount = $monthDiscountPct > 0
            ? (int) round(($baseAmount * $monthDiscountPct) / 100)
            : 0;
        $afterMonthDiscount = max(0, $baseAmount - $monthDiscountAmount);
        $promoMeta = $this->resolveDiscountDetails($afterMonthDiscount, $promoCode, $userId, $workspaceId);
        $promoDiscountAmount = (int) $promoMeta['discount_minor'];
        $promoCouponSource = $promoMeta['source'];
        $discountAmount = min($baseAmount, $monthDiscountAmount + $promoDiscountAmount);

        $vatRate = (float) ($this->gateways->setting('vat_rate', 10));
        $taxMode = (string) ($this->gateways->setting('tax_mode', 'exclusive'));
        $taxBasis = (string) ($this->gateways->setting('tax_basis', 'after_discount'));
        $currency = (string) ($this->gateways->setting('currency', 'IRT'));
        $invoicePrefix = (string) ($this->gateways->setting('invoice_prefix', 'INV-2026-'));

        $totals = PanelRules::calculateTotals($baseAmount, $discountAmount, $vatRate, $taxMode, $taxBasis);
        $walletSvc = $useWallet ? $this->walletService() : null;
        $walletAvailable = ($useWallet && $userId > 0 && $walletSvc) ? $walletSvc->getAvailableBalanceForUser($userId) : 0;
        $walletUsedMinor = ($useWallet && $totals['total'] > 0) ? min($totals['total'], $walletAvailable) : 0;
        $gatewayPayable = max(0, $totals['total'] - $walletUsedMinor);

        $currentWorkspacePlanId = Schema::hasTable('core_workspaces')
            ? (int) DB::table('core_workspaces')->where('id', $workspaceId)->value('plan_id')
            : 0;

        $lastPaidOrder = PanelOrder::query()
            ->where('workspace_id', $workspaceId)
            ->where('status', 'paid')
            ->latest('id')
            ->first();

        $orderType = 'purchase';
        $startsAt = now();
        if ($currentWorkspacePlanId > 0 && $currentWorkspacePlanId === $corePlanId) {
            $orderType = 'renew';
            if ($lastPaidOrder?->ends_at && $lastPaidOrder->ends_at->isFuture()) {
                $startsAt = $lastPaidOrder->ends_at->copy();
            }
        } elseif ($currentWorkspacePlanId > 0) {
            $orderType = 'upgrade';
        }

        $endsAt = $startsAt->copy()->addMonths($months);
        $gateway = $this->gateways->resolve($gatewayDriver);

        $capacity = PanelRules::capacityBreakdown($panel, $scaledAddonItems);

        [$order, $transaction] = DB::transaction(function () use (
            $workspaceId, $userId, $panel, $corePlanId, $cycle, $months,
            $monthDiscountPct, $monthDiscountAmount, $promoDiscountAmount, $promoCouponSource, $orderType,
            $totals, $walletUsedMinor, $gatewayPayable, $walletSvc,
            $planBaseAmount, $addonsAmount, $scaledAddonItems, $capacity,
            $currency, $invoicePrefix, $gateway, $startsAt, $endsAt, $promoCode
        ): array {
            $hasAddonCols = Schema::hasColumn('panel_orders', 'addons_amount')
                && Schema::hasColumn('panel_orders', 'selected_addons');
            $hasMonthCols = Schema::hasColumn('panel_orders', 'months_count')
                && Schema::hasColumn('panel_orders', 'month_discount_pct')
                && Schema::hasColumn('panel_orders', 'month_discount_amount');
            $hasCapacityCols = Schema::hasColumn('panel_orders', 'extra_users_count')
                && Schema::hasColumn('panel_orders', 'effective_max_users');

            $orderPayload = [
                'workspace_id' => $workspaceId,
                'user_id' => $userId,
                'panel_definition_id' => $panel->getKey(),
                'core_plan_id' => $corePlanId,
                'billing_cycle' => $cycle,
                'order_type' => $orderType,
                'base_amount' => $totals['base'],
                'discount_amount' => $totals['discount'],
                'vat_amount' => $totals['vat'],
                'total_amount' => $totals['total'],
                'currency' => $currency,
                'status' => $gatewayPayable === 0 ? 'paid' : 'pending',
                'invoice_number' => $invoicePrefix . strtoupper(dechex(time())) . '-' . random_int(100, 999),
                'gateway' => $gatewayPayable === 0 ? ($walletUsedMinor > 0 ? 'wallet' : 'free') : $gateway->driver(),
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'meta' => array_filter([
                    'months_count' => $months,
                    'month_discount_pct' => $monthDiscountPct,
                    'month_discount_amount' => $monthDiscountAmount,
                    'promo_discount_amount' => $promoDiscountAmount,
                    'promo_code' => $promoCode ? strtoupper(trim((string) $promoCode)) : null,
                    'promo_source' => $promoCouponSource,
                    'wallet_used_minor' => $walletUsedMinor > 0 ? $walletUsedMinor : null,
                    'gateway_payable_minor' => $gatewayPayable,
                    'plan_base_amount' => $planBaseAmount,
                    'addons_amount' => $addonsAmount,
                    'selected_addons' => $scaledAddonItems,
                    'base_users' => $capacity['base_users'],
                    'extra_users_count' => $capacity['extra_users'],
                    'effective_max_users' => $capacity['total_users'],
                    'users_unlimited' => $capacity['unlimited'] ? true : null,
                ], fn ($v) => $v !== null && $v !== '' && $v !== []),
            ];

            if ($hasAddonCols) {
                $orderPayload['addons_amount'] = $addonsAmount;
                $orderPayload['selected_addons'] = $scaledAddonItems;
            }
            if ($hasMonthCols) {
                $orderPayload['months_count'] = $months;
                $orderPayload['month_discount_pct'] = $monthDiscountPct;
                $orderPayload['month_discount_amount'] = $monthDiscountAmount;
            }
            if ($hasCapacityCols) {
                $orderPayload['extra_users_count'] = $capacity['extra_users'];
                $orderPayload['effective_max_users'] = $capacity['total_users'];
            }

            $order = PanelOrder::create($orderPayload);

            if ($walletUsedMinor > 0 && $userId > 0 && $walletSvc) {
                $walletSvc->debitForUser(
                    $userId,
                    $walletUsedMinor,
                    'panel_purchase',
                    (string) $order->invoice_number,
                    "پرداخت اشتراک پنل {$panel->title} از کیف پول"
                );
            }

            $transaction = PanelTransaction::create([
                'order_id' => $order->getKey(),
                'workspace_id' => $workspaceId,
                'user_id' => $userId,
                'gateway' => $gatewayPayable === 0 ? ($walletUsedMinor > 0 ? 'wallet' : 'free') : $gateway->driver(),
                'amount' => $gatewayPayable,
                'status' => $gatewayPayable === 0 ? 'verified' : 'pending',
                'paid_at' => $gatewayPayable === 0 ? now() : null,
            ]);

            return [$order, $transaction];
        });

        if ($gatewayPayable === 0) {
            $zeroRef = ($walletUsedMinor > 0 ? 'WALLET-' : 'FREE-') . $order->getKey();
            $this->activateWorkspacePlan($order, $transaction, $zeroRef);

            return [
                'ok' => true,
                'order' => $order,
                'transaction' => $transaction,
                'redirect_url' => route('panels.subscribe.index'),
                'message' => $walletUsedMinor > 0
                    ? "پنل «{$panel->title}» با کسر از موجودی کیف پول با موفقیت فعال شد."
                    : "پنل «{$panel->title}» به‌صورت رایگان برای فضای کاری شما فعال شد.",
            ];
        }

        $callback = $this->buildSignedCallbackUrl($transaction);

        $init = $gateway->initiate(
            $gatewayPayable,
            $callback,
            "خرید/تمدید پنل {$panel->title} ({$order->invoice_number})",
            array_merge($customerMeta, [
                'order_id' => $order->getKey(),
                'transaction_id' => $transaction->getKey(),
            ])
        );

        if (! ($init['ok'] ?? false) || empty($init['redirect_url'])) {
            if ($walletUsedMinor > 0 && $userId > 0 && $walletSvc) {
                $walletSvc->refundToUserWallet(
                    $userId,
                    $walletUsedMinor,
                    (string) $order->invoice_number,
                    "بازگشت وجه کیف پول پس از خطای درگاه برای سفارش {$order->invoice_number}"
                );
            }
            $order->update(['status' => 'failed']);
            $transaction->update(['status' => 'failed', 'raw_response' => $init]);

            return [
                'ok' => false,
                'order' => $order,
                'transaction' => $transaction,
                'redirect_url' => null,
                'message' => $init['message'] ?? 'امکان اتصال به درگاه پرداخت وجود ندارد.',
            ];
        }

        $transaction->update([
            'authority' => $init['authority'] ?? null,
            'raw_response' => $init['raw'] ?? null,
        ]);

        return [
            'ok' => true,
            'order' => $order,
            'transaction' => $transaction,
            'redirect_url' => $init['redirect_url'],
            'message' => null,
        ];
    }

    /**
     * @return array{ok:bool, message:string, order:PanelOrder}
     */
    public function verifyAndActivate(PanelTransaction $transaction, array $payload = []): array
    {
        $order = $transaction->order()->with('panel')->firstOrFail();

        if ($transaction->status === 'verified' && $order->status === 'paid') {
            return [
                'ok' => true,
                'message' => "تراکنش با کد پیگیری {$transaction->ref_id} قبلاً تایید و اعمال شده است.",
                'order' => $order,
            ];
        }

        if ($transaction->status === 'failed' || $order->status === 'failed') {
            return [
                'ok' => false,
                'message' => 'این تراکنش قبلاً ناموفق ثبت شده و قابل بررسی مجدد نیست.',
                'order' => $order,
            ];
        }

        $gateway = $this->gateways->resolve($transaction->gateway);
        $verify = $gateway->verify((string) $transaction->authority, (int) $transaction->amount, $payload);

        if (! ($verify['ok'] ?? false)) {
            return DB::transaction(function () use ($transaction, $order, $verify, $payload): array {
                $lockedTx = PanelTransaction::query()->whereKey($transaction->getKey())->lockForUpdate()->first();
                $lockedOrder = PanelOrder::query()->whereKey($order->getKey())->lockForUpdate()->first();

                if ($lockedTx && $lockedTx->status === 'verified' && $lockedOrder && $lockedOrder->status === 'paid') {
                    return [
                        'ok' => true,
                        'message' => "تراکنش با کد پیگیری {$lockedTx->ref_id} قبلاً تایید شده است.",
                        'order' => $lockedOrder,
                    ];
                }

                if ($lockedTx && $lockedTx->status === 'failed') {
                    return [
                        'ok' => false,
                        'message' => 'این تراکنش قبلاً ناموفق ثبت شده است.',
                        'order' => $lockedOrder ?? $order,
                    ];
                }

                $metaArr = is_array($order->meta) ? $order->meta : [];
                $walletUsed = (int) ($metaArr['wallet_used_minor'] ?? 0);
                if ($walletUsed > 0 && (int) $order->user_id > 0) {
                    $this->walletService()?->refundToUserWallet(
                        (int) $order->user_id,
                        $walletUsed,
                        (string) ($order->invoice_number ?: ('ORD-' . $order->getKey())),
                        "بازگشت وجه کیف پول به علت عدم تایید تراکنش بانکی {$order->invoice_number}"
                    );
                }

                ($lockedTx ?? $transaction)->update([
                    'status' => 'failed',
                    'raw_response' => $verify['raw'] ?? $payload,
                ]);
                ($lockedOrder ?? $order)->update(['status' => 'failed']);

                return [
                    'ok' => false,
                    'message' => $verify['message'] ?? 'پرداخت ناموفق بود یا توسط کاربر لغو شد.',
                    'order' => ($lockedOrder ?? $order)->fresh(),
                ];
            });
        }

        $refId = (string) ($verify['ref_id'] ?? $transaction->authority);
        $this->activateWorkspacePlan($order, $transaction, $refId, $verify['raw'] ?? $payload);

        return [
            'ok' => true,
            'message' => "پرداخت با موفقیت تایید شد. کد پیگیری: {$refId}",
            'order' => $order->fresh(),
        ];
    }

    public function activatePaidOrderViaContract(PanelOrder $order, string $gatewayDriver, string $referenceId, int $paidAmountMinor): void
    {
        if ($order->status === 'paid') {
            return;
        }

        $transaction = PanelTransaction::query()
            ->where('order_id', $order->getKey())
            ->where('status', 'pending')
            ->latest('id')
            ->first();

        if (! $transaction) {
            $transaction = PanelTransaction::create([
                'order_id' => $order->getKey(),
                'workspace_id' => (int) ($order->workspace_id ?? 0),
                'user_id' => (int) ($order->user_id ?? 0),
                'gateway' => $gatewayDriver,
                'amount' => max(0, $paidAmountMinor),
                'status' => 'verified',
                'ref_id' => $referenceId,
                'paid_at' => now(),
            ]);
        }

        $this->activateWorkspacePlan($order, $transaction, $referenceId, ['source' => 'PayableContract'], true);
    }

    public function activateWorkspacePlan(PanelOrder $order, PanelTransaction $transaction, string $refId, array $raw = [], bool $skipCouponAndCommission = false): void
    {
        $order->loadMissing('panel');
        $capacity = $order->capacitySummary();
        $isUnlimited = (bool) ($capacity['unlimited'] ?? false);
        $extraUsers = (int) ($capacity['extra_users'] ?? 0);
        $effectiveMaxUsers = $capacity['total_users'];

        $baseStorageMb = null;
        if ($order->panel && Schema::hasColumn('panel_definitions', 'storage_mb')) {
            $rawStorage = DB::table('panel_definitions')->where('id', $order->panel->getKey())->value('storage_mb');
            if ($rawStorage !== null && is_numeric($rawStorage)) {
                $baseStorageMb = max(0, (int) $rawStorage);
            }
        }
        if ($baseStorageMb === null && $order->core_plan_id && Schema::hasTable('core_plans') && Schema::hasColumn('core_plans', 'storage_mb')) {
            $rawPlanStorage = DB::table('core_plans')->where('id', $order->core_plan_id)->value('storage_mb');
            if ($rawPlanStorage !== null && is_numeric($rawPlanStorage)) {
                $baseStorageMb = max(0, (int) $rawPlanStorage);
            }
        }
        if ($baseStorageMb === null && class_exists(\App\Modules\Media\Services\MediaService::class)) {
            $baseStorageMb = (int) (app(\App\Modules\Media\Services\MediaService::class)->getConfig()['media_default_quota_mb'] ?? 250);
        }
        $baseStorageMb = $baseStorageMb ?? 250;

        $extraStorageMb = 0;
        $orderMetaArr = is_array($order->meta) ? $order->meta : [];
        $orderAddons = $orderMetaArr['selected_addons'] ?? ($order->selected_addons ?? []);
        if (is_array($orderAddons) && class_exists(\App\Modules\Media\Services\MediaService::class)) {
            foreach ($orderAddons as $ad) {
                if (is_array($ad) && ($ad['key'] ?? '') === 'extra-storage') {
                    $extraStorageMb += \App\Modules\Media\Services\MediaService::parseExtraStorageAddonMb($ad);
                }
            }
        }
        $storageUnlimited = ($baseStorageMb === 0);
        $effectiveStorageMb = $storageUnlimited ? 0 : ($baseStorageMb + $extraStorageMb);

        DB::transaction(function () use ($order, $transaction, $refId, $raw, $capacity, $isUnlimited, $extraUsers, $effectiveMaxUsers, $baseStorageMb, $extraStorageMb, $effectiveStorageMb, $storageUnlimited): void {
            $transaction->update([
                'status' => 'verified',
                'ref_id' => $refId,
                'paid_at' => now(),
                'raw_response' => $raw,
            ]);

            $orderUpdates = ['status' => 'paid'];
            $meta = is_array($order->meta) ? $order->meta : [];
            $meta['base_users'] = $capacity['base_users'];
            $meta['extra_users_count'] = $extraUsers;
            $meta['effective_max_users'] = $effectiveMaxUsers;
            $meta['users_unlimited'] = $isUnlimited;
            $meta['base_storage_mb'] = $baseStorageMb;
            $meta['extra_storage_mb'] = $extraStorageMb;
            $meta['effective_storage_mb'] = $effectiveStorageMb;
            $meta['storage_unlimited'] = $storageUnlimited;
            $orderUpdates['meta'] = $meta;

            if (Schema::hasColumn('panel_orders', 'extra_users_count')) {
                $orderUpdates['extra_users_count'] = $extraUsers;
            }
            if (Schema::hasColumn('panel_orders', 'effective_max_users')) {
                $orderUpdates['effective_max_users'] = $effectiveMaxUsers;
            }
            $order->update($orderUpdates);

            if (Schema::hasTable('core_workspaces')) {
                $wsUpdates = [
                    'plan_id' => $order->core_plan_id,
                    'status' => 'active',
                    'updated_at' => now(),
                ];
                if (Schema::hasColumn('core_workspaces', 'max_users')) {
                    $wsUpdates['max_users'] = $isUnlimited ? 0 : (int) $effectiveMaxUsers;
                }
                if (Schema::hasColumn('core_workspaces', 'effective_max_users')) {
                    $wsUpdates['effective_max_users'] = $isUnlimited ? null : (int) $effectiveMaxUsers;
                }
                if (Schema::hasColumn('core_workspaces', 'extra_users_count')) {
                    $wsUpdates['extra_users_count'] = $extraUsers;
                }

                DB::table('core_workspaces')
                    ->where('id', $order->workspace_id)
                    ->update($wsUpdates);
            }

            if (Schema::hasTable('core_workspace_features')) {
                DB::table('core_workspace_features')->updateOrInsert(
                    ['workspace_id' => $order->workspace_id, 'feature' => 'max_users'],
                    [
                        'enabled' => 1,
                        'limit_value' => $isUnlimited ? 0 : (int) $effectiveMaxUsers,
                        'is_unlimited' => $isUnlimited ? 1 : 0,
                    ]
                );

                $manualOverride = false;
                if (Schema::hasTable('core_workspaces') && Schema::hasColumn('core_workspaces', 'settings')) {
                    $rawWsSet = DB::table('core_workspaces')->where('id', $order->workspace_id)->value('settings');
                    $wsSet = !empty($rawWsSet) ? json_decode((string) $rawWsSet, true) : [];
                    $manualOverride = is_array($wsSet) && !empty($wsSet['storage_quota_manual']);
                }
                if (!$manualOverride) {
                    DB::table('core_workspace_features')->updateOrInsert(
                        ['workspace_id' => $order->workspace_id, 'feature' => 'storage_mb'],
                        [
                            'enabled' => 1,
                            'limit_value' => $effectiveStorageMb,
                            'is_unlimited' => $storageUnlimited ? 1 : 0,
                        ]
                    );
                }

                $targetCorePlanId = (int) ($order->core_plan_id ?: ($order->panel?->core_plan_id ?? 0));
                if ($targetCorePlanId > 0 && class_exists(PlanSynchronizer::class)) {
                    app(PlanSynchronizer::class)->syncWorkspacePluginFeaturesForWorkspace(
                        (int) $order->workspace_id,
                        $targetCorePlanId
                    );
                }
            }

            if (Schema::hasTable('ps_subscriptions')) {
                $subQuery = DB::table('ps_subscriptions')->where('workspace_id', $order->workspace_id);
                if ($subQuery->exists()) {
                    $subUpdates = [
                        'status' => 'active',
                        'ends_at' => $order->ends_at,
                        'updated_at' => now(),
                    ];
                    if (Schema::hasColumn('ps_subscriptions', 'core_plan_id')) {
                        $subUpdates['core_plan_id'] = $order->core_plan_id;
                    }
                    if (Schema::hasColumn('ps_subscriptions', 'max_users')) {
                        $subUpdates['max_users'] = $isUnlimited ? 0 : (int) $effectiveMaxUsers;
                    }
                    $subQuery->update($subUpdates);
                }
            }
        });

        $this->audit->log('panel.subscription.paid', $order, [
            'workspace_id' => $order->workspace_id,
            'core_plan_id' => $order->core_plan_id,
            'order_type' => $order->order_type,
            'ref_id' => $refId,
            'total_amount' => $order->total_amount,
            'base_users' => $capacity['base_users'],
            'extra_users_count' => $extraUsers,
            'effective_max_users' => $effectiveMaxUsers,
            'users_unlimited' => $isUnlimited,
        ]);

        // پاکسازی کش سهمیه‌ها و ثبت مصرف کد تخفیف
        try {
            if (class_exists(\Sazeh\Core\Billing\EntitlementService::class) && app()->bound(\Sazeh\Core\Billing\EntitlementService::class)) {
                app(\Sazeh\Core\Billing\EntitlementService::class)->flushCache((int) $order->workspace_id);
            }
            if (class_exists(\Sazeh\Core\Tenancy\SubscriptionAccessService::class)) {
                app(\Sazeh\Core\Tenancy\SubscriptionAccessService::class)->flushCache((int) $order->workspace_id);
            }
            if (! $skipCouponAndCommission) {
                $metaOrd = is_array($order->meta) ? $order->meta : [];
                $usedCode = trim((string) ($metaOrd['promo_code'] ?? ''));
                $usedDiscount = (int) ($metaOrd['promo_discount_amount'] ?? 0);
                if ($usedCode !== '' && $usedDiscount > 0) {
                    $this->couponService()?->redeem(
                        $usedCode,
                        $usedDiscount,
                        (string) ($order->invoice_number ?: ('ORD-' . $order->getKey())),
                        $order->user_id ? (int) $order->user_id : null,
                        $order->workspace_id ? (int) $order->workspace_id : null,
                        isset($metaOrd['promo_source']) ? (string) $metaOrd['promo_source'] : null
                    );
                }
            }
        } catch (\Throwable) {
        }

        // محاسبه و ثبت خودکار پورسانت معرف پس از پرداخت موفق سفارش پنل
        if (! $skipCouponAndCommission && (int) $order->total_amount > 0 && (int) $order->user_id > 0) {
            try {
                $walletService = app()->bound(\Sazeh\Core\Contracts\WalletReferralContract::class)
                    ? app(\Sazeh\Core\Contracts\WalletReferralContract::class)
                    : (class_exists(\Sazeh\Core\Services\WalletReferralService::class)
                        ? app(\Sazeh\Core\Services\WalletReferralService::class)
                        : null);

                if ($walletService && method_exists($walletService, 'attributeCommissionForUserOrder')) {
                    $isFirstPaidOrder = !PanelOrder::query()
                        ->where('user_id', (int) $order->user_id)
                        ->where('status', 'paid')
                        ->where('id', '!=', (int) $order->getKey())
                        ->exists();

                    $payableType = 'panel_' . ((string) ($order->order_type ?: 'purchase'));
                    $referenceCode = (string) ($order->invoice_number ?: ('ORD-' . $order->getKey()));

                    $walletService->attributeCommissionForUserOrder(
                        (int) $order->user_id,
                        (int) $order->total_amount,
                        $referenceCode,
                        $payableType,
                        $isFirstPaidOrder
                    );
                    $holdDays = max(0, (int) $this->settings->get('wallet_referral', 'referral_hold_days', 0));
                    if ($holdDays <= 0 && method_exists($walletService, 'releasePendingByReference')) {
                        $walletService->releasePendingByReference($referenceCode);
                    }
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Referral commission attribution failed: ' . $e->getMessage(), [
                    'order_id' => $order->getKey(),
                ]);
            }
        }
    }

    /**
     * محاسبه ظرفیت کل فعال فضای کاری (سقف پایه پنل + کاربر اضافی خریداری‌شده) + تعداد اعضای فعلی
     *
     * @return array{unlimited:bool, base_users:?int, extra_users:int, total_users:?int, used_users:?int, remaining_users:?int, label:string, detail:string}
     */
    public function workspaceCapacitySummary(int $workspaceId, ?Panel $activePanel = null, ?PanelOrder $activeOrder = null): array
    {
        $addons = [];
        if ($activeOrder) {
            $addons = is_array($activeOrder->selected_addons)
                ? $activeOrder->selected_addons
                : (is_array($activeOrder->meta['selected_addons'] ?? null) ? $activeOrder->meta['selected_addons'] : []);
            $activePanel ??= $activeOrder->panel;
        }

        $summary = PanelRules::capacityBreakdown($activePanel, $addons);

        if (! $summary['unlimited'] && $workspaceId > 0 && Schema::hasTable('core_workspaces')) {
            if (Schema::hasColumn('core_workspaces', 'effective_max_users')) {
                $storedCap = DB::table('core_workspaces')->where('id', $workspaceId)->value('effective_max_users');
                if ($storedCap !== null && (int) $storedCap > 0 && (int) $storedCap > (int) $summary['total_users']) {
                    $summary['total_users'] = (int) $storedCap;
                    $summary['extra_users'] = max(0, (int) $storedCap - (int) ($summary['base_users'] ?? 0));
                    $summary['label'] = $summary['total_users'] . ' کاربر';
                    $summary['detail'] = $summary['extra_users'] > 0
                        ? (($summary['base_users'] ?? 0) . ' کاربر پایه + ' . $summary['extra_users'] . ' کاربر اضافی')
                        : $summary['detail'];
                }
            }
        }

        $usedUsers = null;
        if ($workspaceId > 0) {
            if (Schema::hasTable('core_memberships') && Schema::hasColumn('core_memberships', 'workspace_id')) {
                $mq = DB::table('core_memberships')->where('workspace_id', $workspaceId);
                if (Schema::hasColumn('core_memberships', 'deleted_at')) {
                    $mq->whereNull('deleted_at');
                }
                if (Schema::hasColumn('core_memberships', 'status')) {
                    $mq->where('status', 'active');
                }
                $usedUsers = (int) $mq->count();
            } else {
                foreach (['core_workspace_user', 'core_workspace_members', 'workspace_users'] as $memberTable) {
                    if (Schema::hasTable($memberTable) && Schema::hasColumn($memberTable, 'workspace_id')) {
                        $usedUsers = (int) DB::table($memberTable)->where('workspace_id', $workspaceId)->count();
                        break;
                    }
                }
            }
        }

        $remainingUsers = (! $summary['unlimited'] && $usedUsers !== null && $summary['total_users'] !== null)
            ? max(0, (int) $summary['total_users'] - $usedUsers)
            : null;

        return [
            'unlimited' => $summary['unlimited'],
            'base_users' => $summary['base_users'],
            'extra_users' => $summary['extra_users'],
            'total_users' => $summary['total_users'],
            'used_users' => $usedUsers,
            'remaining_users' => $remainingUsers,
            'label' => $summary['label'],
            'detail' => $summary['detail'],
        ];
    }

    /**
     * @return array{discount_minor:int, source:?string, message:?string}
     */
    private function resolveDiscountDetails(int $baseAmount, ?string $promoCode, ?int $userId = null, ?int $workspaceId = null): array
    {
        $code = trim((string) $promoCode);
        if ($code === '' || $baseAmount <= 0) {
            return ['discount_minor' => 0, 'source' => null, 'message' => null];
        }

        $couponSvc = $this->couponService();
        if ($couponSvc) {
            $res = $couponSvc->validateAndCalculate($code, $baseAmount, $userId, 'panels', $workspaceId);
            return [
                'discount_minor' => (int) ($res['discount_minor'] ?? 0),
                'source' => $res['source'] ?? null,
                'message' => $res['message'] ?? null,
            ];
        }

        return [
            'discount_minor' => $this->resolveDiscountAmount($baseAmount, $code),
            'source' => null,
            'message' => null,
        ];
    }

    private function resolveDiscountAmount(int $baseAmount, ?string $promoCode): int
    {
        $code = trim((string) $promoCode);
        if ($code === '' || $baseAmount <= 0) {
            return 0;
        }

        $couponSvc = $this->couponService();
        if ($couponSvc) {
            $res = $couponSvc->validateAndCalculate($code, $baseAmount, auth()->id(), 'panels', null);
            return (int) ($res['discount_minor'] ?? 0);
        }

        if (Schema::hasTable('ps_discount_campaigns')) {
            $campaign = DB::table('ps_discount_campaigns')
                ->whereRaw('LOWER(code) = ?', [strtolower($code)])
                ->where('is_active', 1)
                ->first();

            if ($campaign && $baseAmount >= (int) ($campaign->min_purchase_minor ?? 0)) {
                $discount = ($campaign->type ?? 'percent') === 'percent'
                    ? (int) round(($baseAmount * (int) $campaign->value) / 100)
                    : (int) $campaign->value;

                $maxCap = (int) ($campaign->max_discount_minor ?? 0);

                return $maxCap > 0 ? min($discount, $maxCap) : $discount;
            }
        }

        $defaultCode = trim((string) ($this->settings->get('discount', 'promo_code', '') ?? ''));
        $enabled = filter_var($this->settings->get('discount', 'enabled', false), FILTER_VALIDATE_BOOLEAN);
        if ($enabled && $defaultCode !== '' && strcasecmp($code, $defaultCode) === 0) {
            $val = (float) $this->settings->get('discount', 'discount_value', 0);
            $type = (string) $this->settings->get('discount', 'discount_type', 'percentage');

            return $type === 'fixed' ? (int) $val : (int) round(($baseAmount * $val) / 100);
        }

        return 0;
    }

    public function buildSignedCallbackUrl(PanelTransaction $transaction): string
    {
        $callback = $this->gateways->callbackUrl();
        $sig = hash_hmac(
            'sha256',
            $transaction->getKey() . '|' . $transaction->workspace_id,
            (string) config('app.key', 'sazeh-panels')
        );
        $sep = str_contains($callback, '?') ? '&' : '?';

        return $callback . $sep . 'tx=' . $transaction->getKey() . '&sig=' . $sig;
    }

    public function verifyCallbackSignature(PanelTransaction $transaction, string $sig): bool
    {
        if ($sig === '') {
            return false;
        }
        $expected = hash_hmac(
            'sha256',
            $transaction->getKey() . '|' . $transaction->workspace_id,
            (string) config('app.key', 'sazeh-panels')
        );

        return hash_equals($expected, $sig);
    }

    /**
     * بررسی تکمیل بودن مشخصات فردی خریدار (نام، نام خانوادگی، موبایل، کد ملی)
     */
    public function buyerProfileStatus(mixed $user, array $conditions): array
    {
        $firstName = trim((string) ($user->first_name ?? ''));
        $lastName = trim((string) ($user->last_name ?? ''));
        $fullName = trim((string) ($user->name ?? ''));
        $mobile = trim((string) ($user->mobile ?? $user->phone ?? ''));
        $nationalCode = trim((string) ($user->national_code ?? ''));
        $email = trim((string) ($user->email ?? ''));

        // اگر ستون first_name/last_name خالی باشد ولی name دو کلمه معتبر داشته باشد، تفکیک کن
        if (($firstName === '' || $lastName === '') && $fullName !== '') {
            $cleanName = preg_replace('/\s+/u', ' ', $fullName) ?? '';
            $isJustPhoneOrPlaceholder = preg_match('/^[0-9۰-۹+\-\s]+$/u', $cleanName) || in_array($cleanName, ['کاربر', 'مهمان', 'user'], true);
            if (! $isJustPhoneOrPlaceholder) {
                $parts = explode(' ', $cleanName);
                if (count($parts) >= 2) {
                    if ($firstName === '') {
                        $firstName = trim($parts[0]);
                    }
                    if ($lastName === '') {
                        $lastName = trim(implode(' ', array_slice($parts, 1)));
                    }
                }
            }
        }

        $missing = [];
        $missingKeys = [];

        if (! empty($conditions['require_complete_profile'])) {
            if (mb_strlen($firstName) < 2) {
                $missing[] = 'نام';
                $missingKeys[] = 'first_name';
            }
            if (mb_strlen($lastName) < 2) {
                $missing[] = 'نام خانوادگی';
                $missingKeys[] = 'last_name';
            }
        }

        if (! empty($conditions['require_mobile'])) {
            $normMobile = preg_replace('/[^0-9]/', '', strtr($mobile, ['۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9'])) ?? '';
            if (strlen($normMobile) < 10) {
                $missing[] = 'شماره موبایل معتبر';
                $missingKeys[] = 'mobile';
            }
        }

        if (! empty($conditions['require_national_code'])) {
            $normNc = preg_replace('/[^0-9]/', '', strtr($nationalCode, ['۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9'])) ?? '';
            if (strlen($normNc) !== 10) {
                $missing[] = 'کد ملی ۱۰ رقمی';
                $missingKeys[] = 'national_code';
            }
        }

        return [
            'complete' => count($missing) === 0,
            'missing' => $missing,
            'missing_keys' => $missingKeys,
            'values' => [
                'first_name' => $firstName,
                'last_name' => $lastName,
                'full_name' => trim($firstName . ' ' . $lastName) !== '' ? trim($firstName . ' ' . $lastName) : $fullName,
                'mobile' => $mobile,
                'national_code' => $nationalCode,
                'email' => $email,
            ],
        ];
    }

    public function updateBuyerProfile(mixed $user, array $input): array
    {
        $userId = (int) ($user?->getKey() ?? 0);
        if ($userId <= 0 || ! Schema::hasTable('users')) {
            return ['ok' => false, 'message' => 'کاربر معتبر یافت نشد.'];
        }

        $firstName = trim((string) ($input['first_name'] ?? ''));
        $lastName = trim((string) ($input['last_name'] ?? ''));
        $mobile = trim((string) ($input['mobile'] ?? ''));
        $nationalCode = trim((string) ($input['national_code'] ?? ''));

        $updates = [];
        if (Schema::hasColumn('users', 'first_name')) {
            $updates['first_name'] = $firstName;
        }
        if (Schema::hasColumn('users', 'last_name')) {
            $updates['last_name'] = $lastName;
        }
        if (Schema::hasColumn('users', 'name') && ($firstName !== '' || $lastName !== '')) {
            $updates['name'] = trim($firstName . ' ' . $lastName);
        }
        if ($mobile !== '' && Schema::hasColumn('users', 'mobile')) {
            $updates['mobile'] = strtr($mobile, ['۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9']);
        }
        if ($nationalCode !== '' && Schema::hasColumn('users', 'national_code')) {
            $updates['national_code'] = strtr($nationalCode, ['۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9']);
        }
        if (Schema::hasColumn('users', 'updated_at')) {
            $updates['updated_at'] = now();
        }

        if (! empty($updates)) {
            DB::table('users')->where('id', $userId)->update($updates);
        }

        $freshUser = DB::table('users')->where('id', $userId)->first();
        $this->audit->log('panel.buyer_profile.updated', $user, ['user_id' => $userId]);

        return [
            'ok' => true,
            'message' => 'مشخصات فردی شما با موفقیت ثبت شد.',
            'user' => $freshUser,
        ];
    }

    public function sendPurchaseOtp(int $workspaceId, mixed $user, array $conditions): array
    {
        $userId = (int) ($user?->getKey() ?? 0);
        if ($userId <= 0) {
            return ['ok' => false, 'message' => 'کاربر احراز نشده است.'];
        }

        $ttl = max(30, min(600, (int) ($conditions['otp_ttl_seconds'] ?? 120)));
        $channel = (string) ($conditions['otp_channel'] ?? 'auto');
        $cacheKey = "panels:purchase_otp:{$workspaceId}:{$userId}";

        $existing = Cache::get($cacheKey);
        if (is_array($existing) && ! empty($existing['sent_at']) && (time() - (int) $existing['sent_at']) < 20) {
            $wait = 20 - (time() - (int) $existing['sent_at']);
            return [
                'ok' => false,
                'message' => "لطفاً {$wait} ثانیه تا درخواست مجدد کد صبر کنید.",
            ];
        }

        $code = (string) random_int(100000, 999999);
        Cache::put($cacheKey, [
            'hash' => Hash::make($code),
            'attempts' => 0,
            'sent_at' => time(),
            'expires_at' => time() + $ttl,
        ], now()->addSeconds($ttl));

        $mobile = trim((string) ($user->mobile ?? $user->phone ?? ''));
        $email = trim((string) ($user->email ?? ''));
        $deliveredReal = false;
        $targetLabel = $mobile !== '' ? $mobile : ($email !== '' ? $email : 'حساب کاربری');

        // ارسال ایمیل واقعی در صورت انتخاب کانال ایمیل یا auto با پیکربندی SMTP واقعی
        if (($channel === 'email' || ($channel === 'auto' && $mobile === '')) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $mailer = (string) config('mail.default', 'log');
            if (! in_array($mailer, ['log', 'array'], true)) {
                try {
                    Mail::raw("کد تایید خرید اشتراک پنل شما: {$code} (اعتبار: {$ttl} ثانیه)", function ($m) use ($email) {
                        $m->to($email)->subject('کد یک‌بارمصرف تایید خرید پنل');
                    });
                    $deliveredReal = true;
                    $targetLabel = $email;
                } catch (\Throwable) {
                    $deliveredReal = false;
                }
            }
        }

        $isLocalOrSandbox = app()->environment(['local', 'testing']) || ! $deliveredReal;

        return [
            'ok' => true,
            'ttl' => $ttl,
            'target' => $targetLabel,
            'demo_code' => $isLocalOrSandbox ? $code : null,
            'message' => $deliveredReal
                ? "کد یک‌بارمصرف تایید خرید به {$targetLabel} ارسال شد."
                : "کد تایید خرید صادر شد" . ($isLocalOrSandbox ? " (حالت تست: {$code})" : '.'),
        ];
    }

    public function verifyPurchaseOtp(int $workspaceId, int $userId, string $code, array $conditions): array
    {
        $normalizedCode = trim(strtr($code, ['۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9']));
        if ($normalizedCode === '') {
            return ['ok' => false, 'message' => 'کد تایید را وارد کنید.'];
        }

        $cacheKey = "panels:purchase_otp:{$workspaceId}:{$userId}";
        $record = Cache::get($cacheKey);
        if (! is_array($record) || empty($record['hash'])) {
            return ['ok' => false, 'message' => 'کد تایید منقضی شده است؛ لطفاً کد جدید دریافت کنید.'];
        }

        $maxAttempts = max(1, min(10, (int) ($conditions['otp_max_attempts'] ?? 5)));
        $attempts = (int) ($record['attempts'] ?? 0);
        if ($attempts >= $maxAttempts) {
            Cache::forget($cacheKey);
            return ['ok' => false, 'message' => 'تعداد تلاش‌های ناموفق بیش از حد مجاز بود. کد جدید دریافت کنید.'];
        }

        if (! Hash::check($normalizedCode, (string) $record['hash'])) {
            $record['attempts'] = $attempts + 1;
            $remSec = max(10, ((int) ($record['expires_at'] ?? time() + 60)) - time());
            Cache::put($cacheKey, $record, now()->addSeconds($remSec));

            return ['ok' => false, 'message' => 'کد یک‌بارمصرف واردشده نادرست است.'];
        }

        Cache::forget($cacheKey);
        $token = Str::random(40);
        Cache::put("panels:purchase_otp_ok:{$workspaceId}:{$userId}:{$token}", true, now()->addMinutes(15));

        return [
            'ok' => true,
            'token' => $token,
            'message' => 'کد یک‌بارمصرف با موفقیت تایید شد.',
        ];
    }

    public function consumePurchaseOtpToken(int $workspaceId, int $userId, string $token): bool
    {
        $t = trim($token);
        if ($t === '' || $userId <= 0) {
            return false;
        }

        $key = "panels:purchase_otp_ok:{$workspaceId}:{$userId}:{$t}";

        return (bool) Cache::pull($key, false);
    }

    public function previewPromoDiscount(Panel $panel, int $monthsCount, array $selectedAddonsInput, ?string $promoCode): array
    {
        $maxMonths = $panel->maxSelectableMonths();
        $months = max(1, min($maxMonths, $monthsCount));
        $planBaseAmount = max(0, (int) $panel->price_monthly) * $months;
        $resolvedAddons = PanelRules::resolveSelectedAddons($panel->normalizedAddons(), $selectedAddonsInput, 'monthly');
        $addonsAmount = ((int) $resolvedAddons['total']) * $months;
        $baseAmount = $planBaseAmount + $addonsAmount;

        $monthDiscountPct = $panel->discountForMonths($months);
        $monthDiscountAmount = $monthDiscountPct > 0 ? (int) round(($baseAmount * $monthDiscountPct) / 100) : 0;
        $afterMonthDiscount = max(0, $baseAmount - $monthDiscountAmount);

        $code = trim((string) $promoCode);
        $promoDiscountAmount = $this->resolveDiscountAmount($afterMonthDiscount, $code);
        $discountAmount = min($baseAmount, $monthDiscountAmount + $promoDiscountAmount);

        $vatRate = (float) ($this->gateways->setting('vat_rate', 10));
        $taxMode = (string) ($this->gateways->setting('tax_mode', 'exclusive'));
        $taxBasis = (string) ($this->gateways->setting('tax_basis', 'after_discount'));
        $totals = PanelRules::calculateTotals($baseAmount, $discountAmount, $vatRate, $taxMode, $taxBasis);

        return [
            'ok' => $code === '' || $promoDiscountAmount > 0,
            'valid' => $promoDiscountAmount > 0,
            'promo_discount_amount' => $promoDiscountAmount,
            'month_discount_amount' => $monthDiscountAmount,
            'total_amount' => $totals['total'],
            'vat_amount' => $totals['vat'],
            'message' => $code === ''
                ? 'کد تخفیف حذف شد.'
                : ($promoDiscountAmount > 0
                    ? 'کد تخفیف اعمال شد: ' . number_format($promoDiscountAmount) . ' تخفیف اضافه'
                    : 'کد تخفیف نامعتبر یا منقضی است یا به حداقل مبلغ سفارش نرسیده است.'),
        ];
    }

    public function retryOrder(PanelOrder $order, int $workspaceId, int $userId, array $customerMeta = []): array
    {
        if ((int) $order->workspace_id !== $workspaceId) {
            return ['ok' => false, 'redirect_url' => null, 'message' => 'دسترسی به این سفارش مجاز نیست.'];
        }
        if ($order->status === 'paid') {
            return ['ok' => false, 'redirect_url' => null, 'message' => 'این سفارش قبلاً پرداخت و فعال شده است.'];
        }

        $order->loadMissing('panel');
        if (! $order->panel || $order->panel->trashed() || ! $order->panel->is_active) {
            return ['ok' => false, 'redirect_url' => null, 'message' => 'این پنل غیرفعال یا حذف شده است؛ لطفاً از لیست پنل‌های فعال اشتراک جدید انتخاب کنید.'];
        }
        $gateway = $this->gateways->resolve($order->gateway);
        $amount = max(0, (int) $order->total_amount);

        $transaction = PanelTransaction::create([
            'order_id' => $order->getKey(),
            'workspace_id' => $workspaceId,
            'user_id' => $userId,
            'gateway' => $gateway->driver(),
            'amount' => $amount,
            'status' => $amount === 0 ? 'verified' : 'pending',
            'paid_at' => $amount === 0 ? now() : null,
        ]);

        if ($amount === 0) {
            $this->activateWorkspacePlan($order, $transaction, 'FREE-RETRY-' . $order->getKey());
            return [
                'ok' => true,
                'redirect_url' => route('panels.subscribe.index'),
                'message' => 'سفارش با موفقیت رایگان فعال شد.',
            ];
        }

        $callback = $this->buildSignedCallbackUrl($transaction);
        $panelTitle = $order->panel?->title ?? 'پنل اشتراک';
        $init = $gateway->initiate(
            $amount,
            $callback,
            "پرداخت مجدد {$panelTitle} ({$order->invoice_number})",
            array_merge($customerMeta, [
                'order_id' => $order->getKey(),
                'transaction_id' => $transaction->getKey(),
            ])
        );

        if (! ($init['ok'] ?? false) || empty($init['redirect_url'])) {
            $transaction->update(['status' => 'failed', 'raw_response' => $init]);
            return [
                'ok' => false,
                'redirect_url' => null,
                'message' => $init['message'] ?? 'امکان اتصال مجدد به درگاه پرداخت وجود ندارد.',
            ];
        }

        $transaction->update([
            'authority' => $init['authority'] ?? null,
            'raw_response' => $init['raw'] ?? null,
        ]);

        return [
            'ok' => true,
            'redirect_url' => $init['redirect_url'],
            'message' => null,
        ];
    }
}
