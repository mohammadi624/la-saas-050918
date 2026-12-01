<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('payment_gateways')) {
            Schema::create('payment_gateways', function (Blueprint $table) {
                $table->id();
                $table->string('driver', 40)->unique();
                $table->string('title', 120);
                $table->string('merchant_id', 255)->nullable();
                $table->string('terminal_id', 255)->nullable();
                $table->string('username', 255)->nullable();
                $table->text('api_key')->nullable();
                $table->boolean('supports_terminal')->default(false);
                $table->boolean('supports_username')->default(false);
                $table->boolean('supports_api_key')->default(true);
                $table->boolean('is_sandbox')->default(false);
                $table->boolean('is_active')->default(false);
                $table->boolean('is_default')->default(false);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        $now = now();
        $gateways = [
            ['driver' => 'sandbox', 'title' => 'شبیه‌ساز تست داخلی (Sandbox محلی)', 'supports_terminal' => 0, 'supports_username' => 0, 'supports_api_key' => 0, 'is_sandbox' => 1, 'is_active' => 1, 'is_default' => 1, 'sort_order' => 1, 'merchant_id' => 'SANDBOX-LOCAL'],
            ['driver' => 'zarinpal', 'title' => 'زرین‌پال (Zarinpal)', 'supports_terminal' => 0, 'supports_username' => 0, 'supports_api_key' => 0, 'is_sandbox' => 1, 'is_active' => 0, 'is_default' => 0, 'sort_order' => 2, 'merchant_id' => ''],
            ['driver' => 'sadad', 'title' => 'درگاه پرداخت بانک ملی (سداد)', 'supports_terminal' => 1, 'supports_username' => 0, 'supports_api_key' => 1, 'is_sandbox' => 0, 'is_active' => 0, 'is_default' => 0, 'sort_order' => 3, 'merchant_id' => ''],
            ['driver' => 'behpardakht', 'title' => 'به‌پرداخت ملت (Behpardakht)', 'supports_terminal' => 1, 'supports_username' => 1, 'supports_api_key' => 1, 'is_sandbox' => 0, 'is_active' => 0, 'is_default' => 0, 'sort_order' => 4, 'merchant_id' => ''],
            ['driver' => 'sep', 'title' => 'پرداخت الکترونیک سامان (SEP)', 'supports_terminal' => 1, 'supports_username' => 0, 'supports_api_key' => 0, 'is_sandbox' => 0, 'is_active' => 0, 'is_default' => 0, 'sort_order' => 5, 'merchant_id' => ''],
            ['driver' => 'idpay', 'title' => 'آیدی‌پی (IDPay)', 'supports_terminal' => 0, 'supports_username' => 0, 'supports_api_key' => 1, 'is_sandbox' => 1, 'is_active' => 0, 'is_default' => 0, 'sort_order' => 6, 'merchant_id' => ''],
            ['driver' => 'zibal', 'title' => 'زیبال (Zibal)', 'supports_terminal' => 0, 'supports_username' => 0, 'supports_api_key' => 0, 'is_sandbox' => 0, 'is_active' => 0, 'is_default' => 0, 'sort_order' => 7, 'merchant_id' => ''],
            ['driver' => 'nextpay', 'title' => 'نکست‌پی (NextPay)', 'supports_terminal' => 0, 'supports_username' => 0, 'supports_api_key' => 1, 'is_sandbox' => 0, 'is_active' => 0, 'is_default' => 0, 'sort_order' => 8, 'merchant_id' => ''],
            ['driver' => 'payping', 'title' => 'پی‌پینگ (PayPing)', 'supports_terminal' => 0, 'supports_username' => 0, 'supports_api_key' => 1, 'is_sandbox' => 0, 'is_active' => 0, 'is_default' => 0, 'sort_order' => 9, 'merchant_id' => ''],
            ['driver' => 'parsian', 'title' => 'تجارت الکترونیک پارسیان (PEC)', 'supports_terminal' => 0, 'supports_username' => 0, 'supports_api_key' => 1, 'is_sandbox' => 0, 'is_active' => 0, 'is_default' => 0, 'sort_order' => 10, 'merchant_id' => ''],
            ['driver' => 'pasargad', 'title' => 'پرداخت الکترونیک پاسارگاد (PEP)', 'supports_terminal' => 1, 'supports_username' => 0, 'supports_api_key' => 1, 'is_sandbox' => 0, 'is_active' => 0, 'is_default' => 0, 'sort_order' => 11, 'merchant_id' => ''],
        ];

        foreach ($gateways as $gw) {
            $exists = DB::table('payment_gateways')->where('driver', $gw['driver'])->exists();
            if (! $exists) {
                DB::table('payment_gateways')->insert(array_merge($gw, [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_gateways');
    }
};
