<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('core_public_accounts')) {
            Schema::create('core_public_accounts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->index();
                $table->string('full_name', 140);
                $table->string('mobile', 20)->unique();
                $table->string('actor_type', 32)->default('customer'); // customer | advertiser | referrer
                $table->string('referral_code', 24)->unique();
                $table->string('referred_by_code', 24)->nullable()->index();
                $table->boolean('otp_verified')->default(false);
                $table->timestamp('otp_verified_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('core_wallets')) {
            Schema::create('core_wallets', function (Blueprint $table) {
                $table->id();
                $table->foreignId('public_account_id')->unique()->constrained('core_public_accounts')->cascadeOnDelete();
                $table->unsignedBigInteger('available_minor')->default(0);
                $table->unsignedBigInteger('pending_minor')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('core_wallet_transactions')) {
            Schema::create('core_wallet_transactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('wallet_id')->constrained('core_wallets')->cascadeOnDelete();
                $table->foreignId('public_account_id')->index();
                $table->string('kind', 48); // referral_commission | marketplace_share | order_payment | payout_debit
                $table->enum('direction', ['credit', 'debit']);
                $table->unsignedBigInteger('amount_minor');
                $table->enum('status', ['released', 'pending'])->default('released');
                $table->string('reference_code', 64)->index();
                $table->string('description', 255)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('core_payout_requests')) {
            Schema::create('core_payout_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('public_account_id')->constrained('core_public_accounts')->cascadeOnDelete();
                $table->unsignedBigInteger('amount_minor');
                $table->string('iban', 34);
                $table->enum('status', ['pending', 'paid', 'rejected'])->default('pending');
                $table->string('tracking_code', 64)->nullable();
                $table->text('admin_note')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('core_plugin_manifests')) {
            Schema::create('core_plugin_manifests', function (Blueprint $table) {
                $table->id();
                $table->string('plugin_key', 64)->unique();
                $table->string('composer_package', 140);
                $table->string('version', 32)->default('1.0.0');
                $table->string('lifecycle', 32)->default('discovered');
                $table->json('supported_modes')->nullable();
                $table->string('home_route', 120)->nullable();
                $table->json('extension_manifest')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('core_plugin_manifests');
        Schema::dropIfExists('core_payout_requests');
        Schema::dropIfExists('core_wallet_transactions');
        Schema::dropIfExists('core_wallets');
        Schema::dropIfExists('core_public_accounts');
    }
};
