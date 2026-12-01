<?php

namespace Sazeh\Core\Contracts;

/**
 * قرارداد استاندارد درگاه پرداخت در هسته (Sazeh Core).
 * تمام ماژول‌های پرداختی و افزونه‌هایی مانند Panels از این قرارداد استفاده می‌کنند
 * تا وابستگی مستقیم بین هسته و درایورهای بانکی وجود نداشته باشد.
 */
interface PaymentGatewayContract
{
    public function driver(): string;

    public function label(): string;

    /**
     * شروع تراکنش و دریافت نشانی هدایت به درگاه.
     *
     * @return array{ok:bool, authority:?string, redirect_url:?string, message:?string, raw?:array}
     */
    public function initiate(int $amount, string $callbackUrl, string $description, array $meta = []): array;

    /**
     * تایید نهایی تراکنش پس از بازگشت کاربر از درگاه.
     *
     * @return array{ok:bool, ref_id:?string, message:?string, raw?:array}
     */
    public function verify(string $authority, int $amount, array $payload = []): array;
}
