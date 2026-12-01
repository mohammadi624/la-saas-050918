<?php

namespace App\Modules\Panels\Services;

use App\Modules\Panels\Contracts\PaymentGatewayInterface;
use App\Modules\Panels\Gateways\DatabaseRestGateway;
use App\Modules\Panels\Gateways\MellatGateway;
use App\Modules\Panels\Gateways\MelliSadadGateway;
use App\Modules\Panels\Gateways\SandboxGateway;
use App\Modules\Panels\Gateways\ZarinpalGateway;
use App\Modules\Panels\Models\PaymentGatewaySetting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Sazeh\Core\Contracts\PaymentGatewayContract;
use Sazeh\Core\Contracts\PlatformSettingsContract;

/**
 * خواندن لیست درگاه‌های فعال از جدول دیتابیس (payment_gateways) + قرارداد تنظیمات هسته
 * و تزریق پیاده‌سازی استاندارد (Zarinpal / MelliSadad / Mellat / Sandbox / ...).
 */
final class GatewayManager
{
    public function __construct(
        private readonly PlatformSettingsContract $settings,
    ) {
    }

    public function activeGateways(): Collection
    {
        if (! Schema::hasTable('payment_gateways')) {
            return collect();
        }

        return PaymentGatewaySetting::active()->get();
    }

    public function resolve(?string $requestedDriver = null): PaymentGatewayInterface
    {
        $currency = (string) ($this->setting('currency', 'IRT') ?? 'IRT');
        $row = null;

        if (Schema::hasTable('payment_gateways')) {
            if ($requestedDriver !== null && trim($requestedDriver) !== '') {
                $row = PaymentGatewaySetting::active()
                    ->where('driver', strtolower(trim($requestedDriver)))
                    ->first();
            }

            $row ??= PaymentGatewaySetting::active()->default()->first()
                ?? PaymentGatewaySetting::active()->first();
        }

        if ($row instanceof PaymentGatewaySetting) {
            $gateway = $this->buildFromDatabaseRow($row, $currency);
            app()->instance(PaymentGatewayContract::class, $gateway);

            return $gateway;
        }

        // Fallback به شبیه‌ساز در صورت نبود رکورد در دیتابیس
        $fallback = new SandboxGateway('شبیه‌ساز تست داخلی (Sandbox محلی)');
        app()->instance(PaymentGatewayContract::class, $fallback);

        return $fallback;
    }

    private function buildFromDatabaseRow(PaymentGatewaySetting $row, string $currency): PaymentGatewayInterface
    {
        $merchantId = (string) ($row->merchant_id ?? '');
        $terminalId = (string) ($row->terminal_id ?? '');
        $username = (string) ($row->username ?? '');
        $apiKey = $row->getPlainApiKey();

        return match ($row->driver) {
            'sandbox' => new SandboxGateway($row->title),
            'zarinpal' => new ZarinpalGateway($merchantId, $row->is_sandbox, $currency, $row->title),
            'sadad' => new MelliSadadGateway($merchantId, $terminalId, $apiKey, $currency, $row->title),
            'behpardakht' => new MellatGateway($terminalId, $username, $apiKey, $currency, $row->title),
            default => new DatabaseRestGateway(
                driverName: $row->driver,
                customLabel: $row->title,
                merchantId: $merchantId,
                terminalId: $terminalId,
                apiKey: $apiKey,
                currency: $currency,
            ),
        };
    }

    public function setting(string $key, mixed $default = null): mixed
    {
        $val = $this->settings->get('finance', $key, null);
        if ($val !== null && $val !== '') {
            return $val;
        }

        return $this->settings->get('billing', $key, $default);
    }

    public function activeTitle(): string
    {
        return $this->resolve()->label();
    }

    public function activeDriver(): string
    {
        return $this->resolve()->driver();
    }

    public function callbackUrl(): string
    {
        return route('panels.payment.callback');
    }

    /**
     * خواندن شرایط خرید پنل از تنظیمات پلتفرم (گروه panel_purchase)
     */
    public function purchaseConditions(): array
    {
        $defaults = [
            'require_complete_profile' => true,
            'require_mobile' => true,
            'require_national_code' => false,
            'require_purchase_otp' => true,
            'otp_channel' => 'auto',
            'otp_ttl_seconds' => 120,
            'otp_max_attempts' => 5,
            'require_terms_acceptance' => true,
            'allow_midcycle_addon_upgrade' => true,
            'purchase_terms_title' => 'شرایط و قوانین خرید و تمدید اشتراک پنل',
            'purchase_terms_text' => "۱. مسئولیت صحت مشخصات فردی ثبت‌شده (نام، نام خانوادگی و شماره تماس) بر عهده خریدار است.
۲. اشتراک و ظرفیت کاربران (پایه + کاربر اضافی) بلافاصله پس از تایید تراکنش بانکی فعال می‌شود.
۳. در صورت تمدید پیش از پایان دوره، مدت جدید به انتهای اعتبار فعلی اضافه خواهد شد.",
        ];

        $stored = [];
        try {
            if (Schema::hasTable('platform_settings')) {
                $stored = \Illuminate\Support\Facades\DB::table('platform_settings')
                    ->where('scope', 'platform')
                    ->whereNull('scope_id')
                    ->where('group_name', 'panel_purchase')
                    ->pluck('setting_value', 'setting_key')
                    ->all();
            }
        } catch (\Throwable) {
            $stored = [];
        }

        $getVal = function (string $key, mixed $default) use ($stored): mixed {
            if (array_key_exists($key, $stored) && $stored[$key] !== null && $stored[$key] !== '') {
                return $stored[$key];
            }

            $v = $this->settings->get('panel_purchase', $key, null);

            return ($v !== null && $v !== '') ? $v : $default;
        };

        return [
            'require_complete_profile' => filter_var($getVal('require_complete_profile', $defaults['require_complete_profile']), FILTER_VALIDATE_BOOLEAN),
            'require_mobile' => filter_var($getVal('require_mobile', $defaults['require_mobile']), FILTER_VALIDATE_BOOLEAN),
            'require_national_code' => filter_var($getVal('require_national_code', $defaults['require_national_code']), FILTER_VALIDATE_BOOLEAN),
            'require_purchase_otp' => filter_var($getVal('require_purchase_otp', $defaults['require_purchase_otp']), FILTER_VALIDATE_BOOLEAN),
            'otp_channel' => (string) $getVal('otp_channel', $defaults['otp_channel']),
            'otp_ttl_seconds' => max(30, min(600, (int) $getVal('otp_ttl_seconds', $defaults['otp_ttl_seconds']))),
            'otp_max_attempts' => max(1, min(10, (int) $getVal('otp_max_attempts', $defaults['otp_max_attempts']))),
            'require_terms_acceptance' => filter_var($getVal('require_terms_acceptance', $defaults['require_terms_acceptance']), FILTER_VALIDATE_BOOLEAN),
            'allow_midcycle_addon_upgrade' => filter_var($getVal('allow_midcycle_addon_upgrade', $defaults['allow_midcycle_addon_upgrade']), FILTER_VALIDATE_BOOLEAN),
            'purchase_terms_title' => (string) $getVal('purchase_terms_title', $defaults['purchase_terms_title']),
            'purchase_terms_text' => (string) $getVal('purchase_terms_text', $defaults['purchase_terms_text']),
        ];
    }
}
