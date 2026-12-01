<?php

namespace Sazeh\Core\Contracts;

/**
 * قرارداد یکپارچه پرداخت هسته (PayableContract)
 * تمام افزونه‌ها (سفارش فروشگاه، رزرو سرویس خودرو، آگهی ویژه یا خرید پنل) از این طریق به درگاه‌های billing متصل می‌شوند.
 */
interface PayableContract
{
    public function payableType(): string;

    public function payableId(): int|string;

    public function workspaceId(): ?int;

    public function payerUserId(): ?int;

    public function grossAmountMinor(): int;

    public function description(): string;

    public function referralCode(): ?string;

    public function markAsPaid(string $gatewayDriver, string $referenceId, int $paidAmountMinor): void;

    public function markAsFailed(string $reason): void;
}
