<?php

namespace App\Plugins\RealEstate\Models;

use Sazeh\Core\Contracts\PayableContract;

final class SamplePayableItem implements PayableContract
{
    public function __construct(
        private readonly string $id,
        private readonly ?int $workspaceId,
        private readonly ?int $userId,
        private readonly int $amountMinor,
        private readonly string $title = 'سفارش نمونه RealEstate',
    ) {
    }

    public function payableType(): string
    {
        return 'real_estate_item';
    }

    public function payableId(): int|string
    {
        return $this->id;
    }

    public function workspaceId(): ?int
    {
        return $this->workspaceId;
    }

    public function payerUserId(): ?int
    {
        return $this->userId;
    }

    public function grossAmountMinor(): int
    {
        return $this->amountMinor;
    }

    public function description(): string
    {
        return $this->title;
    }

    public function referralCode(): ?string
    {
        return null;
    }

    public function markAsPaid(string $gatewayDriver, string $referenceId, int $paidAmountMinor): void
    {
        // منطق فعال‌سازی آیتم یا ارسال کالا پس از پرداخت موفق
    }

    public function markAsFailed(string $reason): void
    {
        // ثبت خطای پرداخت روی سفارش
    }
}