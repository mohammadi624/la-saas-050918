<?php

namespace App\Modules\Panels\Gateways;

use App\Modules\Panels\Contracts\PaymentGatewayInterface;
use Illuminate\Support\Facades\Http;

/**
 * درایور منعطف درگاه دلخواه (یا آیدی‌پی/زیبال) بر اساس آدرس‌ها و کلیدهای واردشده در تنظیمات پلتفرم.
 */
final class CustomHttpGateway implements PaymentGatewayInterface
{
    public function __construct(
        private readonly string $driverName,
        private readonly string $customLabel,
        private readonly string $merchantId,
        private readonly string $apiKey,
        private readonly string $requestUrl,
        private readonly string $verifyUrl,
    ) {
    }

    public function driver(): string
    {
        return $this->driverName;
    }

    public function label(): string
    {
        return $this->customLabel;
    }

    public function initiate(int $amount, string $callbackUrl, string $description, array $meta = []): array
    {
        $endpoint = trim($this->requestUrl) !== '' ? trim($this->requestUrl) : match ($this->driverName) {
            'zibal' => 'https://gateway.zibal.ir/v1/request',
            'idpay' => 'https://api.idpay.ir/v1.1/payment',
            default => '',
        };

        if ($endpoint === '') {
            return [
                'ok' => false,
                'authority' => null,
                'redirect_url' => null,
                'message' => 'آدرس ایجاد تراکنش (Request URL) در تنظیمات پلتفرم تعریف نشده است.',
            ];
        }

        $headers = array_filter([
            'X-API-KEY' => $this->apiKey ?: null,
            'Authorization' => $this->apiKey ? 'Bearer ' . $this->apiKey : null,
        ]);

        $res = Http::timeout(15)->acceptJson()->withHeaders($headers)->post($endpoint, [
            'merchant' => $this->merchantId,
            'merchant_id' => $this->merchantId,
            'amount' => $amount,
            'callbackUrl' => $callbackUrl,
            'callback' => $callbackUrl,
            'order_id' => $meta['order_id'] ?? null,
            'description' => $description,
        ]);

        $json = $res->json() ?? [];
        $authority = (string) ($json['trackId'] ?? $json['id'] ?? $json['authority'] ?? $json['token'] ?? '');
        $redirect = (string) ($json['link'] ?? $json['redirect_url'] ?? $json['payment_url'] ?? '');

        if ($redirect === '' && $this->driverName === 'zibal' && $authority !== '') {
            $redirect = 'https://gateway.zibal.ir/start/' . $authority;
        }

        if ($res->successful() && $authority !== '' && $redirect !== '') {
            return [
                'ok' => true,
                'authority' => $authority,
                'redirect_url' => $redirect,
                'message' => null,
                'raw' => $json,
            ];
        }

        return [
            'ok' => false,
            'authority' => null,
            'redirect_url' => null,
            'message' => $json['message'] ?? $json['error_message'] ?? 'خطا در برقراری ارتباط با درگاه دلخواه.',
            'raw' => $json,
        ];
    }

    public function verify(string $authority, int $amount, array $payload = []): array
    {
        $endpoint = trim($this->verifyUrl) !== '' ? trim($this->verifyUrl) : match ($this->driverName) {
            'zibal' => 'https://gateway.zibal.ir/v1/verify',
            'idpay' => 'https://api.idpay.ir/v1.1/payment/verify',
            default => '',
        };

        if ($endpoint === '') {
            return [
                'ok' => false,
                'ref_id' => null,
                'message' => 'آدرس تایید تراکنش (Verify URL) در تنظیمات پلتفرم تعریف نشده است.',
            ];
        }

        $headers = array_filter([
            'X-API-KEY' => $this->apiKey ?: null,
            'Authorization' => $this->apiKey ? 'Bearer ' . $this->apiKey : null,
        ]);

        $res = Http::timeout(15)->acceptJson()->withHeaders($headers)->post($endpoint, [
            'merchant' => $this->merchantId,
            'merchant_id' => $this->merchantId,
            'trackId' => $authority,
            'id' => $authority,
            'authority' => $authority,
            'amount' => $amount,
        ]);

        $json = $res->json() ?? [];
        $ok = $res->successful() && (
            ! empty($json['ok'])
            || (int) ($json['result'] ?? 0) === 100
            || (int) ($json['status'] ?? 0) === 100
        );

        if ($ok) {
            return [
                'ok' => true,
                'ref_id' => (string) ($json['refNumber'] ?? $json['track_id'] ?? $json['ref_id'] ?? $authority),
                'message' => 'تراکنش با موفقیت تایید شد.',
                'raw' => $json,
            ];
        }

        return [
            'ok' => false,
            'ref_id' => null,
            'message' => $json['message'] ?? 'تایید تراکنش از سمت درگاه انجام نشد.',
            'raw' => $json,
        ];
    }
}
