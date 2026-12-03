<?php

namespace Sazeh\Core\Events;

use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * گذرگاه رویدادهای دامنه (Event Bus) با قفل Idempotency برای عملیات مالی و حساس.
 */
final class EventBusService
{
    public const SUBSCRIPTION_ACTIVATED = 'subscription.activated';
    public const WORKSPACE_CREATED = 'workspace.created';
    public const PAYMENT_SUCCEEDED = 'payment.succeeded';
    public const PAYMENT_REFUNDED = 'payment.refunded';
    public const PLUGIN_ACTIVATED = 'plugin.activated';
    public const PLUGIN_DEACTIVATED = 'plugin.deactivated';
    public const LICENSE_VERIFIED = 'license.verified';

    public function ensureSchema(): void
    {
        try {
            if (! Schema::hasTable('core_event_deliveries')) {
                Schema::create('core_event_deliveries', function (Blueprint $table): void {
                    $table->id();
                    $table->string('delivery_hash', 64)->unique();
                    $table->string('event_name', 120)->index();
                    $table->string('listener_key', 120)->index();
                    $table->string('idempotency_key', 180)->index();
                    $table->longText('payload')->nullable();
                    $table->string('status', 32)->default('processed');
                    $table->unsignedInteger('attempts')->default(1);
                    $table->timestamp('processed_at')->nullable();
                    $table->timestamps();
                });
            }
        } catch (\Throwable) {
        }
    }

    /**
     * انتشار رویداد استاندارد روی گذرگاه بدون ایجاد وابستگی مستقیم بین افزونه‌ها.
     *
     * @param array<string, mixed> $payload
     * @return array{event:string, idempotency_key:?string}
     */
    public function publish(string $eventName, array $payload = [], ?string $idempotencyKey = null): array
    {
        try {
            if (function_exists('event')) {
                event($eventName, [$payload, $idempotencyKey]);
            }
        } catch (\Throwable) {
        }

        return [
            'event' => $eventName,
            'idempotency_key' => $idempotencyKey,
        ];
    }

    /**
     * اجرای دقیقاً یک‌بار هر شنونده در برابر رویدادهای تکراری (Idempotent Consumer).
     *
     * @param array<string, mixed> $payload
     */
    public function consumeOnce(
        string $eventName,
        string $listenerKey,
        string $idempotencyKey,
        callable $handler,
        array $payload = []
    ): bool {
        $this->ensureSchema();

        $hash = hash('sha256', $eventName . '|' . $listenerKey . '|' . $idempotencyKey);
        if (! Schema::hasTable('core_event_deliveries')) {
            $handler($payload);
            return true;
        }

        $claimed = false;
        try {
            $claimed = DB::transaction(function () use ($hash, $eventName, $listenerKey, $idempotencyKey, $payload): bool {
                $exists = DB::table('core_event_deliveries')
                    ->where('delivery_hash', $hash)
                    ->exists();
                if ($exists) {
                    return false;
                }

                DB::table('core_event_deliveries')->insert([
                    'delivery_hash' => $hash,
                    'event_name' => mb_substr($eventName, 0, 120),
                    'listener_key' => mb_substr($listenerKey, 0, 120),
                    'idempotency_key' => mb_substr($idempotencyKey, 0, 180),
                    'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE),
                    'status' => 'processing',
                    'attempts' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                return true;
            });
        } catch (QueryException) {
            return false;
        }

        if (! $claimed) {
            return false;
        }

        try {
            $handler($payload);

            DB::table('core_event_deliveries')
                ->where('delivery_hash', $hash)
                ->update([
                    'status' => 'processed',
                    'processed_at' => now(),
                    'updated_at' => now(),
                ]);

            return true;
        } catch (\Throwable $e) {
            DB::table('core_event_deliveries')->where('delivery_hash', $hash)->delete();
            throw $e;
        }
    }

    public function hasProcessed(string $eventName, string $listenerKey, string $idempotencyKey): bool
    {
        $this->ensureSchema();
        if (! Schema::hasTable('core_event_deliveries')) {
            return false;
        }

        $hash = hash('sha256', $eventName . '|' . $listenerKey . '|' . $idempotencyKey);

        return DB::table('core_event_deliveries')
            ->where('delivery_hash', $hash)
            ->where('status', 'processed')
            ->exists();
    }
}
