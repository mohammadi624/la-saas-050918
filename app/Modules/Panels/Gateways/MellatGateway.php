<?php

namespace App\Modules\Panels\Gateways;

use App\Modules\Panels\Contracts\PaymentGatewayInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;

/**
 * ساختار کلاس درگاه به‌پرداخت ملت متصل به کدهای جدول payment_gateways
 * (TerminalId + Username + Password/api_key).
 */
final class MellatGateway implements PaymentGatewayInterface
{
    public function __construct(
        private readonly string $terminalId,
        private readonly string $username,
        private readonly string $password,
        private readonly string $currency = 'IRT',
        private readonly string $customLabel = 'به‌پرداخت ملت (Behpardakht)',
    ) {
    }

    public function driver(): string
    {
        return 'behpardakht';
    }

    public function label(): string
    {
        return $this->customLabel;
    }

    public function initiate(int $amount, string $callbackUrl, string $description, array $meta = []): array
    {
        if (trim($this->terminalId) === '' || trim($this->username) === '' || trim($this->password) === '') {
            return [
                'ok' => false,
                'authority' => null,
                'redirect_url' => null,
                'message' => 'کدهای Terminal ID، نام کاربری و رمز درگاه به‌پرداخت ملت در تنظیمات پلتفرم کامل نشده است.',
            ];
        }

        $sendAmount = $this->currency === 'IRR' ? $amount : $amount * 10;
        $orderId = (int) ($meta['order_id'] ?? time());

        // نمونه ساختار SOAP / Bridge برای bpPayRequest با داده‌های جدول payment_gateways
        if (! class_exists(\SoapClient::class)) {
            return [
                'ok' => false,
                'authority' => null,
                'redirect_url' => null,
                'message' => 'افزونه PHP SOAP روی سرور فعال نیست.',
            ];
        }

        try {
            $client = new \SoapClient('https://bpm.shaparak.ir/pgwchannel/services/pgw?wsdl', ['exceptions' => true]);
            $res = $client->bpPayRequest([
                'terminalId' => (int) $this->terminalId,
                'userName' => $this->username,
                'userPassword' => $this->password,
                'orderId' => $orderId,
                'amount' => $sendAmount,
                'localDate' => now()->format('Ymd'),
                'localTime' => now()->format('His'),
                'additionalData' => $description,
                'callBackUrl' => $callbackUrl,
                'payerId' => 0,
            ]);

            $parts = explode(',', (string) ($res->return ?? ''));
            if (($parts[0] ?? '') === '0' && ! empty($parts[1])) {
                $txId = (int) ($meta['transaction_id'] ?? $orderId);
                $redirectUrl = null;
                if (! empty($meta['mellat_redirect_url'])) {
                    $base = (string) $meta['mellat_redirect_url'];
                    $sep = str_contains($base, '?') ? '&' : '?';
                    $redirectUrl = $base . $sep . 'ref=' . urlencode($parts[1]);
                } elseif (! empty($meta['payable_uuid']) && Route::has('panels.unified.mellat-redirect')) {
                    $redirectUrl = route('panels.unified.mellat-redirect', array_filter([
                        'uuid' => (string) $meta['payable_uuid'],
                        'sig' => $meta['payable_sig'] ?? null,
                        'ref' => $parts[1],
                    ], static fn ($v) => $v !== null && $v !== ''));
                } else {
                    $redirectUrl = route('panels.payment.mellat-redirect', [
                        'transaction' => $txId,
                        'ref' => $parts[1],
                    ]);
                }

                return [
                    'ok' => true,
                    'authority' => $parts[1],
                    'redirect_url' => $redirectUrl,
                    'message' => null,
                    'raw' => ['RefId' => $parts[1]],
                ];
            }

            return [
                'ok' => false,
                'authority' => null,
                'redirect_url' => null,
                'message' => 'خطای به‌پرداخت ملت با کد: ' . ($parts[0] ?? 'unknown'),
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'authority' => null,
                'redirect_url' => null,
                'message' => 'خطا در اتصال به وب‌سرویس به‌پرداخت ملت: ' . $e->getMessage(),
            ];
        }
    }

    public function verify(string $authority, int $amount, array $payload = []): array
    {
        if ((string) ($payload['ResCode'] ?? '-1') !== '0') {
            return [
                'ok' => false,
                'ref_id' => null,
                'message' => 'پرداخت توسط کاربر لغو یا ناموفق بود.',
                'raw' => $payload,
            ];
        }

        $saleOrderId = (int) ($payload['SaleOrderId'] ?? 0);
        $saleRefId = (int) ($payload['SaleReferenceId'] ?? 0);

        if (! class_exists(\SoapClient::class)) {
            return [
                'ok' => false,
                'ref_id' => null,
                'message' => 'افزونه PHP SOAP فعال نیست.',
            ];
        }

        try {
            $client = new \SoapClient('https://bpm.shaparak.ir/pgwchannel/services/pgw?wsdl', ['exceptions' => true]);
            $verify = $client->bpVerifyRequest([
                'terminalId' => (int) $this->terminalId,
                'userName' => $this->username,
                'userPassword' => $this->password,
                'orderId' => $saleOrderId,
                'saleOrderId' => $saleOrderId,
                'saleReferenceId' => $saleRefId,
            ]);

            if ((string) ($verify->return ?? '') === '0') {
                $client->bpSettleRequest([
                    'terminalId' => (int) $this->terminalId,
                    'userName' => $this->username,
                    'userPassword' => $this->password,
                    'orderId' => $saleOrderId,
                    'saleOrderId' => $saleOrderId,
                    'saleReferenceId' => $saleRefId,
                ]);

                return [
                    'ok' => true,
                    'ref_id' => (string) $saleRefId,
                    'message' => 'پرداخت به‌پرداخت ملت تایید و تسویه شد.',
                    'raw' => $payload,
                ];
            }

            return [
                'ok' => false,
                'ref_id' => null,
                'message' => 'تایید تراکنش ملت با کد ' . ($verify->return ?? 'unknown') . ' رد شد.',
                'raw' => $payload,
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'ref_id' => null,
                'message' => 'خطا در تایید تراکنش ملت: ' . $e->getMessage(),
            ];
        }
    }
}
