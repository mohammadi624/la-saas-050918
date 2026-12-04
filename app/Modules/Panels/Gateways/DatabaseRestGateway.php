<?php

namespace App\Modules\Panels\Gateways;

use App\Modules\Panels\Contracts\PaymentGatewayInterface;
use Illuminate\Support\Facades\Http;

/**
 * درایور استاندارد REST برای سایر درگاه‌های ایرانی لیست‌شده در دیتابیس:
 * (آیدی‌پی، زیبال، سامان SEP، نکست‌پی، پی‌پینگ، پارسیان PEC، پاسارگاد PEP).
 */
final class DatabaseRestGateway implements PaymentGatewayInterface
{
    public function __construct(
        private readonly string $driverName,
        private readonly string $customLabel,
        private readonly string $merchantId,
        private readonly string $terminalId,
        private readonly string $apiKey,
        private readonly string $currency = 'IRT',
        private readonly bool $sandbox = false,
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
        $sendAmount = $this->currency === 'IRR' ? $amount : $amount * 10;

        $endpoint = match ($this->driverName) {
            'zibal' => 'https://gateway.zibal.ir/v1/request',
            'idpay' => 'https://api.idpay.ir/v1.1/payment',
            'sep' => 'https://sep.shaparak.ir/onlinepg/onlinepg',
            'nextpay' => 'https://nextpay.org/nx/gateway/token',
            'payping' => 'https://api.payping.ir/v2/pay',
            'parsian' => 'https://pec.shaparak.ir/NewIPGServices/Sale/SaleService.asmx',
            'pasargad' => 'https://pep.shaparak.ir/Api/v1/Payment/GetToken',
            default => '',
        };

        if ($endpoint === '' || (trim($this->merchantId) === '' && trim($this->apiKey) === '' && trim($this->terminalId) === '')) {
            return [
                'ok' => false,
                'authority' => null,
                'redirect_url' => null,
                'message' => "کدهای اتصال درگاه «{$this->customLabel}» در تنظیمات پلتفرم وارد نشده است.",
            ];
        }

        $headers = array_filter([
            'X-API-KEY' => $this->apiKey ?: null,
            'Authorization' => $this->apiKey ? 'Bearer ' . $this->apiKey : null,
            'X-SANDBOX' => $this->sandbox ? '1' : null,
        ]);

        try {
            $res = Http::timeout(15)->acceptJson()->withHeaders($headers)->post($endpoint, [
                'merchant' => $this->merchantId,
                'merchantId' => $this->merchantId,
                'terminalId' => $this->terminalId,
                'api_key' => $this->apiKey,
                'amount' => $this->driverName === 'payping' ? $amount : $sendAmount,
                'callbackUrl' => $callbackUrl,
                'callback' => $callbackUrl,
                'returnUrl' => $callbackUrl,
                'orderId' => (string) ($meta['transaction_id'] ?? $meta['order_id'] ?? time()),
                'description' => $description,
            ]);
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'authority' => null,
                'redirect_url' => null,
                'message' => "خطا در اتصال شبکه به درگاه {$this->customLabel}: " . $e->getMessage(),
            ];
        }

        $json = $res->json() ?? [];
        $authority = (string) ($json['trackId'] ?? $json['id'] ?? $json['token'] ?? $json['trans_id'] ?? $json['code'] ?? '');
        $redirect = (string) ($json['link'] ?? $json['redirect_url'] ?? $json['url'] ?? '');

        if ($redirect === '' && $this->driverName === 'zibal' && $authority !== '') {
            $redirect = 'https://gateway.zibal.ir/start/' . $authority;
        } elseif ($redirect === '' && $this->driverName === 'nextpay' && $authority !== '') {
            $redirect = 'https://nextpay.org/nx/gateway/payment/' . $authority;
        } elseif ($redirect === '' && $this->driverName === 'payping' && $authority !== '') {
            $redirect = 'https://api.payping.ir/v2/pay/gotoipg/' . $authority;
        } elseif ($redirect === '' && $this->driverName === 'sep' && $authority !== '') {
            $redirect = 'https://sep.shaparak.ir/OnlinePG/SendToken?token=' . urlencode($authority);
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
            'message' => $json['message'] ?? $json['error_message'] ?? "خطا در برقراری ارتباط با درگاه {$this->customLabel}.",
            'raw' => $json,
        ];
    }

    public function verify(string $authority, int $amount, array $payload = []): array
    {
        $sendAmount = $this->currency === 'IRR' ? $amount : $amount * 10;

        $endpoint = match ($this->driverName) {
            'zibal' => 'https://gateway.zibal.ir/v1/verify',
            'idpay' => 'https://api.idpay.ir/v1.1/payment/verify',
            'sep' => 'https://sep.shaparak.ir/verifyTxnRandomSessionkey/ipg/VerifyTransaction',
            'nextpay' => 'https://nextpay.org/nx/gateway/verify',
            'payping' => 'https://api.payping.ir/v2/pay/verify',
            'pasargad' => 'https://pep.shaparak.ir/Api/v1/Payment/VerifyPayment',
            default => '',
        };

        if ($endpoint === '') {
            return [
                'ok' => false,
                'ref_id' => null,
                'message' => "آدرس تایید برای درگاه {$this->customLabel} تعریف نشده است.",
            ];
        }

        $headers = array_filter([
            'X-API-KEY' => $this->apiKey ?: null,
            'Authorization' => $this->apiKey ? 'Bearer ' . $this->apiKey : null,
            'X-SANDBOX' => $this->sandbox ? '1' : null,
        ]);

        try {
            $res = Http::timeout(15)->acceptJson()->withHeaders($headers)->post($endpoint, [
                'merchant' => $this->merchantId,
                'terminalId' => $this->terminalId,
                'api_key' => $this->apiKey,
                'trackId' => $authority,
                'id' => $authority,
                'trans_id' => $authority,
                'refId' => $payload['refid'] ?? $authority,
                'RefNum' => $payload['RefNum'] ?? $authority,
                'amount' => $this->driverName === 'payping' ? $amount : $sendAmount,
            ]);
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'ref_id' => null,
                'message' => "خطا در تایید شبکه با {$this->customLabel}: " . $e->getMessage(),
                'raw' => $payload,
            ];
        }

        $json = $res->json() ?? [];
        $ok = $res->successful() && (
            ! empty($json['ok'])
            || in_array((int) ($json['result'] ?? -1), [100, 201], true)
            || in_array((int) ($json['status'] ?? -1), [100, 101], true)
            || (int) ($json['code'] ?? -1) === 0
            || (int) ($json['ResultCode'] ?? -1) === 0
        );

        if ($ok) {
            return [
                'ok' => true,
                'ref_id' => (string) ($json['refNumber'] ?? $json['track_id'] ?? $json['Shaparak_Ref_Id'] ?? $authority),
                'message' => "پرداخت با درگاه {$this->customLabel} با موفقیت تایید شد.",
                'raw' => $json,
            ];
        }

        return [
            'ok' => false,
            'ref_id' => null,
            'message' => $json['message'] ?? "تایید تراکنش از سمت درگاه {$this->customLabel} انجام نشد.",
            'raw' => $json,
        ];
    }
}
