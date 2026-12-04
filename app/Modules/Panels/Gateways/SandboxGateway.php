<?php

namespace App\Modules\Panels\Gateways;

use App\Modules\Panels\Contracts\PaymentGatewayInterface;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * درگاه آزمایشی محلی برای تست کامل فرآیند خرید و تمدید روی localhost.
 */
final class SandboxGateway implements PaymentGatewayInterface
{
    public function __construct(
        private readonly string $customLabel = 'شبیه‌ساز تست داخلی (Sandbox محلی)',
    ) {
    }

    public function driver(): string
    {
        return 'sandbox';
    }

    public function label(): string
    {
        return $this->customLabel;
    }

    public function initiate(int $amount, string $callbackUrl, string $description, array $meta = []): array
    {
        $authority = 'SBX-' . strtoupper(Str::random(14));
        $txId = (int) ($meta['transaction_id'] ?? 0);

        if (! empty($meta['sandbox_redirect_url'])) {
            $base = (string) $meta['sandbox_redirect_url'];
            $redirectUrl = $base . (str_contains($base, '?') ? '&' : '?') . http_build_query([
                'authority' => $authority,
            ]);
        } elseif (! empty($meta['payable_uuid']) && Route::has('panels.unified.sandbox')) {
            $redirectUrl = route('panels.unified.sandbox', array_filter([
                'uuid' => (string) $meta['payable_uuid'],
                'sig' => $meta['payable_sig'] ?? null,
                'authority' => $authority,
            ], static fn ($v) => $v !== null && $v !== ''));
        } elseif ($txId > 0 && Route::has('panels.payment.sandbox')) {
            $redirectUrl = route('panels.payment.sandbox', ['transaction' => $txId, 'authority' => $authority]);
        } else {
            $redirectUrl = $callbackUrl . (str_contains($callbackUrl, '?') ? '&' : '?') . http_build_query([
                'authority' => $authority,
                'Status' => 'OK',
            ]);
        }

        return [
            'ok' => true,
            'authority' => $authority,
            'redirect_url' => $redirectUrl,
            'message' => null,
            'raw' => ['driver' => 'sandbox', 'amount' => $amount],
        ];
    }

    public function verify(string $authority, int $amount, array $payload = []): array
    {
        $status = strtoupper((string) ($payload['Status'] ?? $payload['status'] ?? 'OK'));
        if (! in_array($status, ['OK', 'SUCCESS', 'PAID', '1'], true)) {
            return [
                'ok' => false,
                'ref_id' => null,
                'message' => 'تراکنش توسط کاربر در شبیه‌ساز لغو شد.',
                'raw' => $payload,
            ];
        }

        return [
            'ok' => true,
            'ref_id' => 'REF-' . random_int(10000000, 99999999),
            'message' => 'پرداخت آزمایشی با موفقیت تایید شد.',
            'raw' => array_merge($payload, ['authority' => $authority, 'amount' => $amount]),
        ];
    }
}
