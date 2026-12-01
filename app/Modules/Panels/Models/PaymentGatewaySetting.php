<?php

namespace App\Modules\Panels\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

/**
 * مدل نگهداری کدها و وضعیت درگاه‌های پرداخت در دیتابیس (payment_gateways).
 * تمام درگاه‌ها ثابت در لیست هستند و فقط کدهای هر درگاه قابل ویرایش است.
 */
class PaymentGatewaySetting extends Model
{
    protected $table = 'payment_gateways';

    protected $fillable = [
        'merchant_id',
        'terminal_id',
        'username',
        'api_key',
        'is_sandbox',
        'is_active',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'supports_terminal' => 'boolean',
            'supports_username' => 'boolean',
            'supports_api_key' => 'boolean',
            'is_sandbox' => 'boolean',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)->orderBy('sort_order');
    }

    public function scopeDefault(Builder $q): Builder
    {
        return $q->where('is_default', true);
    }

    public function getPlainApiKey(): string
    {
        $raw = (string) ($this->api_key ?? '');
        if ($raw === '') {
            return '';
        }

        try {
            return Crypt::decryptString($raw);
        } catch (\Throwable) {
            return $raw;
        }
    }

    public function setPlainApiKey(?string $plain): void
    {
        if ($plain === null || trim($plain) === '') {
            return;
        }

        $this->api_key = Crypt::encryptString(trim($plain));
    }
}
