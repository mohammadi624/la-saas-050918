<?php

namespace Sazeh\Core\Contracts;

interface WalletReferralContract
{
    /** واریز به کیف پول کاربر یا فروشنده (آنی یا در انتظار تکمیل سفارش) */
    public function credit(
        int $accountId,
        int $amountMinor,
        string $kind,
        string $referenceCode,
        string $description = '',
        bool $pending = false
    ): void;

    /** محاسبه و ثبت پورسانت معرف بر اساس تنظیمات wallet_referral پلتفرم */
    public function attributeReferralCommission(
        string $referralCode,
        int $orderAmountMinor,
        string $referenceCode,
        string $payableType = 'domain_order'
    ): ?int;

    /** آزادسازی موجودی معلق پس از تحویل کالا یا تکمیل خدمت */
    public function releasePendingByReference(string $referenceCode): int;

    /** ثبت درخواست تسویه شبا با بررسی حداقل مبلغ و کسر از موجودی قابل برداشت */
    public function requestPayout(int $accountId, int $amountMinor, string $iban): int;
}
