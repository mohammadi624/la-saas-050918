<?php

namespace App\Modules\Panels\Services;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Sazeh\Core\Audit\AuditLogger;
use Sazeh\Core\Contracts\PayableContract;
use Sazeh\Core\Contracts\PlatformSettingsContract;
use Sazeh\Core\Contracts\WalletReferralContract;
use Sazeh\Core\Services\WalletReferralService;

/**
 * سرویس پرداخت یکپارچه هسته (Unified Checkout Service)
 * تمام مدل‌های دامنه (فروشگاه، رزرو، آگهی ویژه، سرویس خودرو...) که PayableContract را پیاده‌سازی کنند
 * از این مسیر برای کد تخفیف، کسر کیف پول، درگاه بانکی، تایید بازگشت، پورسانت معرف و استرداد استفاده می‌کنند.
 */
final class UnifiedCheckoutService
{
    /** @var array<string, callable(int|string): ?PayableContract> */
    private array $resolvers = [];

    public function __construct(
        private readonly PlatformSettingsContract $settings,
        private readonly GatewayManager $gateways,
        private readonly CouponService $coupons,
        private readonly ?AuditLogger $audit = null,
    ) {
    }

    public function ensureSchema(): void
    {
        try {
            if (! Schema::hasTable('core_payable_transactions')) {
                Schema::create('core_payable_transactions', function (Blueprint $table) {
                    $table->id();
                    $table->string('uuid', 64)->unique();
                    $table->string('payable_type', 120)->index();
                    $table->string('payable_id', 100)->index();
                    $table->unsignedBigInteger('workspace_id')->nullable()->index();
                    $table->unsignedBigInteger('user_id')->nullable()->index();
                    $table->string('gateway', 40)->default('sandbox');
                    $table->string('authority', 160)->nullable()->index();
                    $table->string('ref_id', 160)->nullable();
                    $table->unsignedBigInteger('gross_amount_minor')->default(0);
                    $table->unsignedBigInteger('discount_amount_minor')->default(0);
                    $table->unsignedBigInteger('wallet_used_minor')->default(0);
                    $table->unsignedBigInteger('gateway_amount_minor')->default(0);
                    $table->string('coupon_code', 64)->nullable();
                    $table->string('referral_code', 64)->nullable();
                    $table->string('description', 255)->nullable();
                    $table->string('status', 32)->default('pending')->index();
                    $table->timestamp('paid_at')->nullable();
                    $table->timestamp('refunded_at')->nullable();
                    $table->longText('meta')->nullable();
                    $table->longText('raw_response')->nullable();
                    $table->timestamps();
                });
            }
        } catch (\Throwable) {
        }
    }

    /**
     * ثبت Resolver برای بازسازی موجودیت PayableContract هنگام Callback یا استرداد
     *
     * @param callable(int|string): ?PayableContract $resolver
     */
    public function registerResolver(string $payableType, callable $resolver): self
    {
        $this->resolvers[trim($payableType)] = $resolver;

        return $this;
    }

    public function resolvePayable(string $payableType, int|string $payableId): ?PayableContract
    {
        $type = trim($payableType);
        if (isset($this->resolvers[$type])) {
            $res = ($this->resolvers[$type])($payableId);

            return $res instanceof PayableContract ? $res : null;
        }

        if (class_exists($type) && is_subclass_of($type, PayableContract::class)) {
            try {
                if (method_exists($type, 'find')) {
                    $found = $type::find($payableId);
                    return $found instanceof PayableContract ? $found : null;
                }
            } catch (\Throwable) {
            }
        }

        return null;
    }

    /**
     * @param array{promo_code?:?string, use_wallet?:bool, gateway_driver?:?string, customer_meta?:array, scope?:string, return_url?:?string} $options
     * @return array{ok:bool, paid_immediately:bool, transaction:?object, redirect_url:?string, message:?string}
     */
    public function initiatePayment(PayableContract $payable, array $options = []): array
    {
        $this->ensureSchema();

        $gross = max(0, $payable->grossAmountMinor());
        $userId = $payable->payerUserId() ? (int) $payable->payerUserId() : null;
        $workspaceId = $payable->workspaceId() ? (int) $payable->workspaceId() : null;
        $payableType = $payable->payableType();
        $payableId = (string) $payable->payableId();
        $description = mb_substr($payable->description(), 0, 250);
        $referralCode = $payable->referralCode() ? strtoupper(trim((string) $payable->referralCode())) : null;

        $promoCodeInput = trim((string) ($options['promo_code'] ?? ($options['coupon_code'] ?? '')));
        $useWallet = (bool) ($options['use_wallet'] ?? false);
        $gatewayDriver = $options['gateway_driver'] ?? null;
        $customerMeta = is_array($options['customer_meta'] ?? null) ? $options['customer_meta'] : [];
        $scope = (string) ($options['scope'] ?? $payableType);
        $returnUrl = trim((string) ($options['return_url'] ?? ''));

        $discountMinor = 0;
        $appliedCouponCode = null;
        $couponSource = null;
        if ($promoCodeInput !== '') {
            $couponRes = $this->coupons->validateAndCalculate($promoCodeInput, $gross, $userId, $scope, $workspaceId);
            if (! $couponRes['valid']) {
                return [
                    'ok' => false,
                    'paid_immediately' => false,
                    'transaction' => null,
                    'redirect_url' => null,
                    'message' => $couponRes['message'] ?: 'کد تخفیف نامعتبر است.',
                ];
            }
            $discountMinor = (int) $couponRes['discount_minor'];
            $appliedCouponCode = $couponRes['code'];
            $couponSource = $couponRes['source'];
        }

        $afterDiscount = max(0, $gross - $discountMinor);
        $walletService = $this->resolveWalletService();
        $walletUsed = 0;
        if ($useWallet && $userId && $afterDiscount > 0 && $walletService) {
            $avail = $walletService->getAvailableBalanceForUser($userId);
            $walletUsed = min($afterDiscount, $avail);
        }

        $gatewayAmount = max(0, $afterDiscount - $walletUsed);
        $uuid = 'PAY-' . strtoupper(Str::random(12));
        $gateway = $this->gateways->resolveForPayable($payable, is_string($gatewayDriver) ? $gatewayDriver : null);
        $driverName = $gatewayAmount === 0 ? ($walletUsed > 0 ? 'wallet' : 'free') : $gateway->driver();
        $now = now();

        $txId = DB::transaction(function () use (
            $uuid, $payableType, $payableId, $workspaceId, $userId, $driverName,
            $gross, $discountMinor, $walletUsed, $gatewayAmount,
            $appliedCouponCode, $referralCode, $description, $couponSource, $returnUrl, $walletService, $now
        ): int {
            if ($walletUsed > 0 && $userId && $walletService) {
                $walletService->debitForUser(
                    $userId,
                    $walletUsed,
                    'order_payment',
                    $uuid,
                    'پرداخت از کیف پول: ' . $description
                );
            }

            return DB::table('core_payable_transactions')->insertGetId([
                'uuid' => $uuid,
                'payable_type' => $payableType,
                'payable_id' => $payableId,
                'workspace_id' => $workspaceId,
                'user_id' => $userId,
                'gateway' => $driverName,
                'authority' => null,
                'ref_id' => $gatewayAmount === 0 ? ($walletUsed > 0 ? 'WALLET-' . $uuid : 'FREE-' . $uuid) : null,
                'gross_amount_minor' => $gross,
                'discount_amount_minor' => $discountMinor,
                'wallet_used_minor' => $walletUsed,
                'gateway_amount_minor' => $gatewayAmount,
                'coupon_code' => $appliedCouponCode,
                'referral_code' => $referralCode,
                'description' => $description,
                'status' => $gatewayAmount === 0 ? 'paid' : 'pending',
                'paid_at' => $gatewayAmount === 0 ? $now : null,
                'meta' => json_encode(array_filter([
                    'coupon_source' => $couponSource,
                    'return_url' => $returnUrl !== '' ? $returnUrl : null,
                    'scope' => $payableType,
                ], fn ($v) => $v !== null), JSON_UNESCAPED_UNICODE),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        });

        $tx = DB::table('core_payable_transactions')->where('id', $txId)->first();

        if ($gatewayAmount === 0) {
            $refId = (string) ($tx->ref_id ?? ('FREE-' . $uuid));
            $this->finalizeSuccessfulTransaction($tx, $payable, $refId, ['driver' => $driverName]);

            return [
                'ok' => true,
                'paid_immediately' => true,
                'transaction' => DB::table('core_payable_transactions')->where('id', $txId)->first(),
                'redirect_url' => $returnUrl !== '' ? $returnUrl : null,
                'message' => 'پرداخت با موفقیت تکمیل شد.',
            ];
        }

        $callback = $this->buildSignedCallbackUrl($uuid);
        $sig = $this->signUuid($uuid);
        $sandboxRedirectUrl = Route::has('panels.unified.sandbox')
            ? route('panels.unified.sandbox', ['uuid' => $uuid, 'sig' => $sig])
            : null;
        $mellatRedirectUrl = Route::has('panels.unified.mellat-redirect')
            ? route('panels.unified.mellat-redirect', ['uuid' => $uuid, 'sig' => $sig])
            : null;

        $init = $gateway->initiate(
            $gatewayAmount,
            $callback,
            $description,
            array_merge($customerMeta, array_filter([
                'payable_uuid' => $uuid,
                'payable_sig' => $sig,
                'payable_type' => $payableType,
                'payable_id' => $payableId,
                'transaction_id' => $txId,
                'order_id' => $txId,
                'sandbox_redirect_url' => $sandboxRedirectUrl,
                'mellat_redirect_url' => $mellatRedirectUrl,
            ], static fn ($v) => $v !== null && $v !== ''))
        );

        if (! ($init['ok'] ?? false) || empty($init['redirect_url'])) {
            if ($walletUsed > 0 && $userId && $walletService) {
                $walletService->refundToUserWallet($userId, $walletUsed, $uuid, 'بازگشت خودکار وجه کیف پول پس از خطای درگاه: ' . $description);
            }
            DB::table('core_payable_transactions')->where('id', $txId)->update([
                'status' => 'failed',
                'raw_response' => json_encode($init, JSON_UNESCAPED_UNICODE),
                'updated_at' => now(),
            ]);
            $payable->markAsFailed((string) ($init['message'] ?? 'امکان اتصال به درگاه پرداخت وجود ندارد.'));

            return [
                'ok' => false,
                'paid_immediately' => false,
                'transaction' => DB::table('core_payable_transactions')->where('id', $txId)->first(),
                'redirect_url' => null,
                'message' => $init['message'] ?? 'امکان اتصال به درگاه پرداخت وجود ندارد.',
            ];
        }

        $redirectUrl = $gateway->driver() === 'sandbox'
            ? ($sandboxRedirectUrl ?: (string) $init['redirect_url'])
            : (string) $init['redirect_url'];

        DB::table('core_payable_transactions')->where('id', $txId)->update([
            'authority' => $init['authority'] ?? null,
            'raw_response' => json_encode($init['raw'] ?? [], JSON_UNESCAPED_UNICODE),
            'updated_at' => now(),
        ]);

        return [
            'ok' => true,
            'paid_immediately' => false,
            'transaction' => DB::table('core_payable_transactions')->where('id', $txId)->first(),
            'redirect_url' => $redirectUrl,
            'message' => null,
        ];
    }

    /**
     * @return array{ok:bool, already_paid?:bool, message:string, transaction:?object}
     */
    public function verifyCallback(object|string $txOrUuid, array $payload = [], ?PayableContract $explicitPayable = null): array
    {
        $this->ensureSchema();

        $uuid = is_string($txOrUuid) ? $txOrUuid : (string) ($txOrUuid->uuid ?? '');
        if ($uuid === '') {
            return ['ok' => false, 'message' => 'تراکنش یافت نشد.', 'transaction' => null];
        }

        $tx = DB::table('core_payable_transactions')->where('uuid', $uuid)->first();
        if (! $tx) {
            return ['ok' => false, 'message' => 'تراکنش در سیستم وجود ندارد.', 'transaction' => null];
        }

        if ($tx->status === 'paid') {
            return [
                'ok' => true,
                'already_paid' => true,
                'message' => 'تراکنش با کد پیگیری ' . ($tx->ref_id ?? $tx->uuid) . ' قبلاً تایید شده است.',
                'transaction' => $tx,
            ];
        }

        $payable = $explicitPayable ?? $this->resolvePayable((string) $tx->payable_type, (string) $tx->payable_id);
        $gateway = $payable
            ? $this->gateways->resolveForPayable($payable, $tx->gateway)
            : $this->gateways->resolve($tx->gateway);
        $verify = $gateway->verify((string) ($tx->authority ?? ''), (int) $tx->gateway_amount_minor, $payload);

        if (! ($verify['ok'] ?? false)) {
            $failMsg = (string) ($verify['message'] ?? 'پرداخت ناموفق بود یا توسط کاربر لغو شد.');
            DB::transaction(function () use ($tx, $verify, $payload): void {
                $locked = DB::table('core_payable_transactions')->where('id', $tx->id)->lockForUpdate()->first();
                if (! $locked || $locked->status === 'paid') {
                    return;
                }
                DB::table('core_payable_transactions')->where('id', $tx->id)->update([
                    'status' => 'failed',
                    'raw_response' => json_encode($verify['raw'] ?? $payload, JSON_UNESCAPED_UNICODE),
                    'updated_at' => now(),
                ]);
            });

            if ((int) $tx->wallet_used_minor > 0 && ! empty($tx->user_id)) {
                $walletService = $this->resolveWalletService();
                $walletService?->refundToUserWallet(
                    (int) $tx->user_id,
                    (int) $tx->wallet_used_minor,
                    (string) $tx->uuid,
                    'بازگشت وجه کیف پول پس از عدم تایید درگاه'
                );
            }

            $payable?->markAsFailed($failMsg);

            return [
                'ok' => false,
                'message' => $failMsg,
                'transaction' => DB::table('core_payable_transactions')->where('id', $tx->id)->first(),
            ];
        }

        $refId = (string) ($verify['ref_id'] ?? ($tx->authority ?: $tx->uuid));

        $markedNow = DB::transaction(function () use ($tx, $refId, $verify, $payload): bool {
            $locked = DB::table('core_payable_transactions')->where('id', $tx->id)->lockForUpdate()->first();
            if (! $locked || $locked->status === 'paid') {
                return false;
            }

            DB::table('core_payable_transactions')->where('id', $tx->id)->update([
                'status' => 'paid',
                'ref_id' => $refId,
                'paid_at' => now(),
                'raw_response' => json_encode($verify['raw'] ?? $payload, JSON_UNESCAPED_UNICODE),
                'updated_at' => now(),
            ]);

            return true;
        });

        $freshTx = DB::table('core_payable_transactions')->where('id', $tx->id)->first();
        if ($markedNow) {
            $this->finalizeSuccessfulTransaction($freshTx, $payable, $refId, $verify['raw'] ?? $payload);
        }

        return [
            'ok' => true,
            'message' => 'پرداخت با موفقیت تایید شد. کد پیگیری: ' . $refId,
            'transaction' => $freshTx,
        ];
    }

    /**
     * استرداد کامل تراکنش موفق به کیف پول کاربر + بازگشت مصرف کد تخفیف
     *
     * @return array{ok:bool, message:string, refunded_amount_minor:int}
     */
    public function refundTransaction(string $txUuid, string $reason = '', bool $toWallet = true): array
    {
        $this->ensureSchema();

        $tx = DB::table('core_payable_transactions')->where('uuid', $txUuid)->first();
        if (! $tx) {
            return ['ok' => false, 'message' => 'تراکنش یافت نشد.', 'refunded_amount_minor' => 0];
        }

        $refundAmount = (int) $tx->wallet_used_minor + (int) $tx->gateway_amount_minor;
        if ($tx->status !== 'paid') {
            return ['ok' => false, 'message' => 'تنها تراکنش‌های پرداخت‌شده قابل استرداد هستند.', 'refunded_amount_minor' => 0];
        }

        $updated = DB::transaction(function () use ($tx, $reason): bool {
            $locked = DB::table('core_payable_transactions')->where('id', $tx->id)->lockForUpdate()->first();
            if (! $locked || $locked->status !== 'paid') {
                return false;
            }

            $meta = ! empty($locked->meta) ? json_decode((string) $locked->meta, true) : [];
            if (! is_array($meta)) {
                $meta = [];
            }
            $meta['refund_reason'] = $reason;

            DB::table('core_payable_transactions')->where('id', $locked->id)->update([
                'status' => 'refunded',
                'refunded_at' => now(),
                'meta' => json_encode($meta, JSON_UNESCAPED_UNICODE),
                'updated_at' => now(),
            ]);

            return true;
        });

        if (! $updated) {
            return ['ok' => false, 'message' => 'این تراکنش قبلاً مسترد شده است.', 'refunded_amount_minor' => 0];
        }

        if ($toWallet && ! empty($tx->user_id) && $refundAmount > 0) {
            $walletService = $this->resolveWalletService();
            $walletService?->refundToUserWallet(
                (int) $tx->user_id,
                $refundAmount,
                (string) $tx->uuid,
                trim($reason) !== '' ? $reason : ('استرداد تراکنش ' . $tx->uuid)
            );
        }

        $this->coupons->rollbackRedemption((string) $tx->uuid);

        $this->audit?->log('sazeh.payable.refunded', null, [
            'uuid' => $tx->uuid,
            'payable_type' => $tx->payable_type,
            'payable_id' => $tx->payable_id,
            'refunded_amount_minor' => $refundAmount,
            'reason' => $reason,
        ]);

        event('sazeh.payable.refunded', [$tx, $reason]);

        if (class_exists(\Sazeh\Core\Events\EventBusService::class) && app()->bound(\Sazeh\Core\Events\EventBusService::class)) {
            app(\Sazeh\Core\Events\EventBusService::class)->publish(
                \Sazeh\Core\Events\EventBusService::PAYMENT_REFUNDED,
                [
                    'transaction_uuid' => (string) $tx->uuid,
                    'payable_type' => (string) $tx->payable_type,
                    'payable_id' => (string) $tx->payable_id,
                    'workspace_id' => $tx->workspace_id ? (int) $tx->workspace_id : null,
                    'user_id' => $tx->user_id ? (int) $tx->user_id : null,
                    'refunded_amount_minor' => $refundAmount,
                    'reason' => $reason,
                ],
                'refund:' . (string) $tx->uuid
            );
        }

        return [
            'ok' => true,
            'message' => 'مبلغ ' . number_format($refundAmount) . ' با موفقیت به کیف پول بازگشت داده شد.',
            'refunded_amount_minor' => $refundAmount,
        ];
    }

    private function finalizeSuccessfulTransaction(object $tx, ?PayableContract $payable, string $refId, mixed $raw = []): void
    {
        $totalSettled = (int) $tx->wallet_used_minor + (int) $tx->gateway_amount_minor;
        $payable?->markAsPaid((string) $tx->gateway, $refId, $totalSettled);

        if (! empty($tx->coupon_code) && (int) $tx->discount_amount_minor > 0) {
            $meta = ! empty($tx->meta) ? json_decode((string) $tx->meta, true) : [];
            $source = is_array($meta) ? ($meta['coupon_source'] ?? null) : null;
            $this->coupons->redeem(
                (string) $tx->coupon_code,
                (int) $tx->discount_amount_minor,
                (string) $tx->uuid,
                $tx->user_id ? (int) $tx->user_id : null,
                $tx->workspace_id ? (int) $tx->workspace_id : null,
                is_string($source) ? $source : null
            );
        }

        if ($totalSettled > 0) {
            try {
                $walletService = $this->resolveWalletService();
                if ($walletService) {
                    if (! empty($tx->referral_code)) {
                        $walletService->attributeReferralCommission(
                            (string) $tx->referral_code,
                            $totalSettled,
                            (string) $tx->uuid,
                            (string) $tx->payable_type
                        );
                    } elseif (! empty($tx->user_id)) {
                        $walletService->attributeCommissionForUserOrder(
                            (int) $tx->user_id,
                            $totalSettled,
                            (string) $tx->uuid,
                            (string) $tx->payable_type,
                            true
                        );
                    }
                    $holdDays = max(0, (int) $this->settings->get('wallet_referral', 'referral_hold_days', 0));
                    if ($holdDays <= 0 && method_exists($walletService, 'releasePendingByReference')) {
                        $walletService->releasePendingByReference((string) $tx->uuid);
                    }
                }
            } catch (\Throwable) {
            }
        }

        $this->audit?->log('sazeh.payable.paid', null, [
            'uuid' => $tx->uuid,
            'payable_type' => $tx->payable_type,
            'payable_id' => $tx->payable_id,
            'gateway' => $tx->gateway,
            'ref_id' => $refId,
            'total_settled_minor' => $totalSettled,
        ]);

        event('sazeh.payable.paid', [$tx, $payable, $refId, $raw]);

        if (class_exists(\Sazeh\Core\Events\EventBusService::class) && app()->bound(\Sazeh\Core\Events\EventBusService::class)) {
            app(\Sazeh\Core\Events\EventBusService::class)->publish(
                \Sazeh\Core\Events\EventBusService::PAYMENT_SUCCEEDED,
                [
                    'transaction_uuid' => (string) $tx->uuid,
                    'payable_type' => (string) $tx->payable_type,
                    'payable_id' => (string) $tx->payable_id,
                    'workspace_id' => $tx->workspace_id ? (int) $tx->workspace_id : null,
                    'user_id' => $tx->user_id ? (int) $tx->user_id : null,
                    'ref_id' => $refId,
                    'total_settled_minor' => $totalSettled,
                ],
                'tx:' . (string) $tx->uuid
            );
        }
    }

    public function signUuid(string $uuid): string
    {
        return hash_hmac('sha256', 'unified:' . $uuid, (string) config('app.key', 'sazeh-panels'));
    }

    public function verifySignature(string $uuid, string $sig): bool
    {
        if ($uuid === '' || $sig === '') {
            return false;
        }

        return hash_equals($this->signUuid($uuid), $sig);
    }

    private function buildSignedCallbackUrl(string $uuid): string
    {
        $callback = route('panels.unified.callback');
        $sep = str_contains($callback, '?') ? '&' : '?';

        return $callback . $sep . 'uuid=' . urlencode($uuid) . '&sig=' . $this->signUuid($uuid);
    }

    private function resolveWalletService(): ?WalletReferralService
    {
        try {
            if (app()->bound(WalletReferralContract::class)) {
                $svc = app(WalletReferralContract::class);
                if ($svc instanceof WalletReferralService) {
                    return $svc;
                }
            }
            if (class_exists(WalletReferralService::class)) {
                return app(WalletReferralService::class);
            }
        } catch (\Throwable) {
        }

        return null;
    }
}
