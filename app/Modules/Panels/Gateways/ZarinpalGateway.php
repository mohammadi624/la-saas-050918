<?php

namespace App\Modules\Panels\Gateways;

use App\Modules\Panels\Contracts\PaymentGatewayInterface;
use Illuminate\Support\Facades\Http;

/**
 * پیاده‌سازی درگاه زرین‌پال (v4 REST API) با کدهای خوانده‌شده از دیتابیس payment_gateways.
 */
final class ZarinpalGateway implements PaymentGatewayInterface
{
    public function __construct(
        private readonly string $merchantId,
        private readonly bool $sandbox = true,
        private readonly string $currency = 'IRT',
        private readonly string $customLabel = 'زرین‌پال (Zarinpal)',
    ) {
    }

    public function driver(): string
    {
        return 'zarinpal';
    }

    public function label(): string
    {
        return $this->customLabel;
    }

    public function initiate(int $amount, string $callbackUrl, string $description, array $meta = []): array
    {
        if (trim($this->merchantId) === '') {
            return [
                'ok' => false,
                'authority' => null,
                'redirect_url' => null,
                'message' => 'کد Merchant ID زرین‌پال در جدول درگاه‌های تنظیمات پلتفرم وارد نشده است.',
            ];
        }

        $baseHost = $this->sandbox ? 'https://sandbox.zarinpal.com' : 'https://api.zarinpal.com';
        $payHost = $this->sandbox ? 'https://sandbox.zarinpal.com/pg/StartPay/' : 'https://www.zarinpal.com/pg/StartPay/';
        $sendAmount = $this->currency === 'IRR' ? $amount : $amount * 10;

        try {
            $res = Http::timeout(15)->acceptJson()->post($baseHost . '/pg/v4/payment/request.json', [
                'merchant_id' => $this->merchantId,
                'amount' => $sendAmount,
                'callback_url' => $callbackUrl,
                'description' => $description,
                'metadata' => array_filter([
                    'email' => $meta['email'] ?? null,
                    'mobile' => $meta['mobile'] ?? null,
                ]),
            ]);
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'authority' => null,
                'redirect_url' => null,
                'message' => 'خطا در اتصال شبکه به درگاه زرین‌پال: ' . $e->getMessage(),
            ];
        }

        $json = $res->json() ?? [];
        $code = (int) ($json['data']['code'] ?? 0);
        $authority = $json['data']['authority'] ?? null;

        if ($res->successful() && $code === 100 && is_string($authority) && $authority !== '') {
            return [
                'ok' => true,
                'authority' => $authority,
                'redirect_url' => $payHost . $authority,
                'message' => null,
                'raw' => $json,
            ];
        }

        return [
            'ok' => false,
            'authority' => null,
            'redirect_url' => null,
            'message' => $json['errors']['message'] ?? 'خطا در اتصال به درگاه زرین‌پال.',
            'raw' => $json,
        ];
    }

    public function verify(string $authority, int $amount, array $payload = []): array
    {
        $status = strtoupper((string) ($payload['Status'] ?? 'NOK'));
        if ($status !== 'OK') {
            return [
                'ok' => false,
                'ref_id' => null,
                'message' => 'پرداخت توسط کاربر لغو یا ناموفق بوده است.',
                'raw' => $payload,
            ];
        }

        $baseHost = $this->sandbox ? 'https://sandbox.zarinpal.com' : 'https://api.zarinpal.com';
        $sendAmount = $this->currency === 'IRR' ? $amount : $amount * 10;

        try {
            $res = Http::timeout(15)->acceptJson()->post($baseHost . '/pg/v4/payment/verify.json', [
                'merchant_id' => $this->merchantId,
                'amount' => $sendAmount,
                'authority' => $authority,
            ]);
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'ref_id' => null,
                'message' => 'خطا در ارتباط تایید با زرین‌پال: ' . $e->getMessage(),
                'raw' => $payload,
            ];
        }

        $json = $res->json() ?? [];
        $code = (int) ($json['data']['code'] ?? 0);

        if ($res->successful() && in_array($code, [100, 101], true)) {
            return [
                'ok' => true,
                'ref_id' => (string) ($json['data']['ref_id'] ?? $authority),
                'message' => 'پرداخت زرین‌پال با موفقیت تایید شد.',
                'raw' => $json,
            ];
        }

        return [
            'ok' => false,
            'ref_id' => null,
            'message' => $json['errors']['message'] ?? 'تایید تراکنش توسط زرین‌پال رد شد.',
            'raw' => $json,
        ];
    }
}
