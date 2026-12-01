<?php

namespace App\Modules\Panels\Gateways;

use App\Modules\Panels\Contracts\PaymentGatewayInterface;
use Illuminate\Support\Facades\Http;

/**
 * پیاده‌سازی درگاه پرداخت بانک ملی (سداد) متصل به کدهای دیتابیس payment_gateways
 * (MerchantId + TerminalId + TerminalKey/api_key).
 */
final class MelliSadadGateway implements PaymentGatewayInterface
{
    public function __construct(
        private readonly string $merchantId,
        private readonly string $terminalId,
        private readonly string $terminalKey,
        private readonly string $currency = 'IRT',
        private readonly string $customLabel = 'درگاه پرداخت بانک ملی (سداد)',
    ) {
    }

    public function driver(): string
    {
        return 'sadad';
    }

    public function label(): string
    {
        return $this->customLabel;
    }

    public function initiate(int $amount, string $callbackUrl, string $description, array $meta = []): array
    {
        if (trim($this->merchantId) === '' || trim($this->terminalId) === '' || trim($this->terminalKey) === '') {
            return [
                'ok' => false,
                'authority' => null,
                'redirect_url' => null,
                'message' => 'کدهای Merchant ID، Terminal ID و کلید ترمینال (API Key) بانک ملی در جدول درگاه‌ها کامل نشده است.',
            ];
        }

        $orderId = (int) ($meta['transaction_id'] ?? $meta['order_id'] ?? time());
        $sendAmount = $this->currency === 'IRR' ? $amount : $amount * 10; // سداد ریال می‌گیرد
        $signData = $this->encryptPkcs7("{$this->terminalId};{$orderId};{$sendAmount}");

        try {
            $res = Http::timeout(15)->acceptJson()->post('https://sadad.shaparak.ir/vpg/api/v0/Request/PaymentRequest', [
                'TerminalId' => $this->terminalId,
                'MerchantId' => $this->merchantId,
                'Amount' => $sendAmount,
                'SignData' => $signData,
                'ReturnUrl' => $callbackUrl,
                'LocalDateTime' => now()->format('m/d/Y g:i:s a'),
                'OrderId' => $orderId,
                'AdditionalData' => $description,
            ]);
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'authority' => null,
                'redirect_url' => null,
                'message' => 'خطا در اتصال شبکه به درگاه بانک ملی (سداد): ' . $e->getMessage(),
            ];
        }

        $json = $res->json() ?? [];
        $resCode = (int) ($json['ResCode'] ?? -1);
        $token = (string) ($json['Token'] ?? '');

        if ($res->successful() && $resCode === 0 && $token !== '') {
            return [
                'ok' => true,
                'authority' => $token,
                'redirect_url' => 'https://sadad.shaparak.ir/VPG/Purchase?Token=' . urlencode($token),
                'message' => null,
                'raw' => $json,
            ];
        }

        return [
            'ok' => false,
            'authority' => null,
            'redirect_url' => null,
            'message' => $json['Description'] ?? 'خطا در برقراری ارتباط با درگاه بانک ملی (سداد).',
            'raw' => $json,
        ];
    }

    public function verify(string $authority, int $amount, array $payload = []): array
    {
        $resCode = (int) ($payload['ResCode'] ?? -1);
        $token = (string) ($payload['token'] ?? $payload['Token'] ?? $authority);
        if ($resCode !== 0 || $token === '') {
            return [
                'ok' => false,
                'ref_id' => null,
                'message' => 'پرداخت در درگاه بانک ملی تکمیل نشد.',
                'raw' => $payload,
            ];
        }

        try {
            $res = Http::timeout(15)->acceptJson()->post('https://sadad.shaparak.ir/vpg/api/v0/Advice/Verify', [
                'Token' => $token,
                'SignData' => $this->encryptPkcs7($token),
            ]);
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'ref_id' => null,
                'message' => 'خطا در ارتباط تایید بانک ملی: ' . $e->getMessage(),
                'raw' => $payload,
            ];
        }

        $json = $res->json() ?? [];
        if ($res->successful() && (int) ($json['ResCode'] ?? -1) === 0) {
            return [
                'ok' => true,
                'ref_id' => (string) ($json['SystemTraceNo'] ?? $json['RetrivalRefNo'] ?? $token),
                'message' => 'پرداخت بانک ملی با موفقیت تایید شد.',
                'raw' => $json,
            ];
        }

        return [
            'ok' => false,
            'ref_id' => null,
            'message' => $json['Description'] ?? 'تایید تراکنش بانک ملی ناموفق بود.',
            'raw' => $json,
        ];
    }

    private function encryptPkcs7(string $data): string
    {
        $key = base64_decode($this->terminalKey, true) ?: $this->terminalKey;
        $cipher = openssl_encrypt($data, 'DES-EDE3', $key, OPENSSL_RAW_DATA);

        return $cipher === false ? '' : base64_encode($cipher);
    }
}
