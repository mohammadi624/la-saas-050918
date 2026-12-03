<?php

namespace App\Modules\Licensing\Services;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * سیستم مدیریت لایسنس نصب نرم‌افزار (مستقل از اشتراک SaaS فضاهای کاری).
 * پشتیبانی از لایسنس سالانه، قفل دستگاه، مهلت آفلاین، تمدید/تعلیق، انتقال و امضای HMAC.
 */
final class LicenseManagerService
{
    public function ensureSchema(): void
    {
        try {
            if (! Schema::hasTable('core_licenses')) {
                Schema::create('core_licenses', function (Blueprint $table): void {
                    $table->id();
                    $table->string('license_key', 64)->unique();
                    $table->string('product_code', 80)->default('sazeh-core')->index();
                    $table->string('holder_name', 160);
                    $table->string('holder_email', 160)->nullable();
                    $table->string('plan_code', 80)->default('annual');
                    $table->unsignedInteger('max_installations')->default(1);
                    $table->unsignedInteger('offline_grace_days')->default(7);
                    $table->string('status', 32)->default('active')->index();
                    $table->timestamp('issued_at')->nullable();
                    $table->timestamp('expires_at')->nullable()->index();
                    $table->timestamp('last_verified_at')->nullable();
                    $table->longText('last_signed_payload')->nullable();
                    $table->longText('meta')->nullable();
                    $table->timestamps();
                });
            }

            if (! Schema::hasTable('core_license_installations')) {
                Schema::create('core_license_installations', function (Blueprint $table): void {
                    $table->id();
                    $table->unsignedBigInteger('license_id')->index();
                    $table->string('machine_fingerprint', 128)->index();
                    $table->string('domain', 180)->nullable();
                    $table->string('host_label', 120)->nullable();
                    $table->string('status', 32)->default('active')->index();
                    $table->timestamp('activated_at')->nullable();
                    $table->timestamp('last_seen_at')->nullable();
                    $table->longText('meta')->nullable();
                    $table->timestamps();
                });
            }
        } catch (\Throwable) {
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    public function issueLicense(array $data): object
    {
        $this->ensureSchema();

        $now = now();
        $key = strtoupper(trim((string) ($data['license_key'] ?? '')));
        if ($key === '') {
            $key = 'SZH-' . implode('-', [
                Str::upper(Str::random(4)),
                Str::upper(Str::random(4)),
                Str::upper(Str::random(4)),
                Str::upper(Str::random(4)),
            ]);
        }

        $days = max(1, (int) ($data['validity_days'] ?? 365));
        $expiresAt = ! empty($data['expires_at'])
            ? Carbon::parse((string) $data['expires_at'])
            : $now->copy()->addDays($days);

        $id = DB::table('core_licenses')->insertGetId([
            'license_key' => $key,
            'product_code' => trim((string) ($data['product_code'] ?? 'sazeh-core')) ?: 'sazeh-core',
            'holder_name' => trim((string) ($data['holder_name'] ?? 'مشتری سازمانی')),
            'holder_email' => ! empty($data['holder_email']) ? trim((string) $data['holder_email']) : null,
            'plan_code' => trim((string) ($data['plan_code'] ?? 'annual')) ?: 'annual',
            'max_installations' => max(1, (int) ($data['max_installations'] ?? 1)),
            'offline_grace_days' => max(0, (int) ($data['offline_grace_days'] ?? 7)),
            'status' => 'active',
            'issued_at' => $now,
            'expires_at' => $expiresAt,
            'last_verified_at' => $now,
            'meta' => json_encode($data['meta'] ?? [], JSON_UNESCAPED_UNICODE),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return DB::table('core_licenses')->where('id', $id)->first();
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function activate(string $licenseKey, string $machineFingerprint, array $context = []): array
    {
        $this->ensureSchema();

        $key = strtoupper(trim($licenseKey));
        $fp = trim($machineFingerprint);
        if ($key === '' || $fp === '') {
            return ['ok' => false, 'status' => 'invalid_input', 'message' => 'کلید لایسنس و شناسه دستگاه الزامی است.'];
        }

        $license = DB::table('core_licenses')->where('license_key', $key)->first();
        if (! $license) {
            return ['ok' => false, 'status' => 'not_found', 'message' => 'کلید لایسنس یافت نشد.'];
        }

        if ($license->status !== 'active') {
            return ['ok' => false, 'status' => (string) $license->status, 'message' => 'لایسنس در وضعیت غیرفعال یا معلق است.'];
        }

        if ($license->expires_at && Carbon::parse($license->expires_at)->isPast()) {
            DB::table('core_licenses')->where('id', $license->id)->update(['status' => 'expired', 'updated_at' => now()]);
            return ['ok' => false, 'status' => 'expired', 'message' => 'اعتبار سالانه این لایسنس به پایان رسیده است.'];
        }

        $now = now();
        $existingInst = DB::table('core_license_installations')
            ->where('license_id', $license->id)
            ->where('machine_fingerprint', $fp)
            ->where('status', 'active')
            ->first();

        if ($existingInst) {
            DB::table('core_license_installations')->where('id', $existingInst->id)->update([
                'domain' => $context['domain'] ?? $existingInst->domain,
                'host_label' => $context['host_label'] ?? $existingInst->host_label,
                'last_seen_at' => $now,
                'updated_at' => $now,
            ]);
        } else {
            $activeCount = DB::table('core_license_installations')
                ->where('license_id', $license->id)
                ->where('status', 'active')
                ->count();

            if ($activeCount >= (int) $license->max_installations) {
                return [
                    'ok' => false,
                    'status' => 'limit_exceeded',
                    'message' => "سقف تعداد نصب مجاز ({$license->max_installations} دستگاه) پر شده است. برای نصب جدید ابتدا لایسنس را منتقل کنید.",
                ];
            }

            DB::table('core_license_installations')->insert([
                'license_id' => $license->id,
                'machine_fingerprint' => $fp,
                'domain' => $context['domain'] ?? null,
                'host_label' => $context['host_label'] ?? null,
                'status' => 'active',
                'activated_at' => $now,
                'last_seen_at' => $now,
                'meta' => json_encode($context, JSON_UNESCAPED_UNICODE),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $signed = $this->signResponse([
            'license_key' => $license->license_key,
            'product_code' => $license->product_code,
            'plan_code' => $license->plan_code,
            'machine_fingerprint' => $fp,
            'status' => 'active',
            'max_installations' => (int) $license->max_installations,
            'offline_grace_days' => (int) $license->offline_grace_days,
            'expires_at' => $license->expires_at ? Carbon::parse($license->expires_at)->toIso8601String() : null,
            'verified_at' => $now->toIso8601String(),
        ]);

        DB::table('core_licenses')->where('id', $license->id)->update([
            'last_verified_at' => $now,
            'last_signed_payload' => json_encode($signed, JSON_UNESCAPED_UNICODE),
            'updated_at' => $now,
        ]);

        return [
            'ok' => true,
            'status' => 'active',
            'message' => 'لایسنس با موفقیت روی این دستگاه فعال و امضا شد.',
            'signed' => $signed,
        ];
    }

    /**
     * اعتبارسنجی وضعیت مؤثر لایسنس با پشتیبانی از مهلت قطعی اینترنت و بررسی امضای دیجیتال پاسخ.
     *
     * @param array<string, mixed>|null $cachedSignedResponse
     * @return array<string, mixed>
     */
    public function checkEffectiveStatus(
        string $licenseKey,
        string $machineFingerprint,
        ?array $cachedSignedResponse = null,
        ?\DateTimeInterface $asOf = null
    ): array {
        $this->ensureSchema();
        $now = $asOf ? Carbon::instance($asOf) : now();
        $key = strtoupper(trim($licenseKey));
        $fp = trim($machineFingerprint);

        if ($cachedSignedResponse !== null && ! $this->verifySignedResponse($cachedSignedResponse)) {
            return ['ok' => false, 'status' => 'invalid_signature', 'message' => 'امضای دیجیتال پاسخ لایسنس نامعتبر یا دستکاری‌شده است.'];
        }

        $license = DB::table('core_licenses')->where('license_key', $key)->first();
        if (! $license) {
            return ['ok' => false, 'status' => 'not_found', 'message' => 'لایسنس یافت نشد.'];
        }

        if (in_array($license->status, ['suspended', 'revoked'], true)) {
            return ['ok' => false, 'status' => (string) $license->status, 'message' => 'این لایسنس توسط مدیر سیستم معلق یا لغو شده است.'];
        }

        $inst = DB::table('core_license_installations')
            ->where('license_id', $license->id)
            ->where('machine_fingerprint', $fp)
            ->where('status', 'active')
            ->first();

        if (! $inst) {
            return ['ok' => false, 'status' => 'device_mismatch', 'message' => 'این دستگاه در فهرست نصب‌های مجاز لایسنس ثبت نشده است.'];
        }

        if ($license->expires_at && Carbon::parse($license->expires_at)->lt($now)) {
            return ['ok' => false, 'status' => 'expired', 'message' => 'تاریخ اعتبار لایسنس منقضی شده است.'];
        }

        $lastVerified = $license->last_verified_at
            ? Carbon::parse($license->last_verified_at)
            : ($license->issued_at ? Carbon::parse($license->issued_at) : $now);

        $graceDays = max(0, (int) $license->offline_grace_days);
        $graceUntil = $lastVerified->copy()->addDays($graceDays);

        if ($now->greaterThan($graceUntil)) {
            return [
                'ok' => false,
                'status' => 'offline_expired',
                'message' => "مهلت {$graceDays} روزه استفاده آفلاین به پایان رسیده است؛ اتصال آنلاین جهت اعتبارسنجی نیاز است.",
            ];
        }

        $isOfflineGrace = $now->greaterThanOrEqualTo($lastVerified->copy()->addHours(24));

        return [
            'ok' => true,
            'status' => $isOfflineGrace ? 'offline_grace' : 'active',
            'grace_until' => $graceUntil->toIso8601String(),
            'message' => $isOfflineGrace ? 'لایسنس در دوره مهلت آفلاین معتبر است.' : 'لایسنس فعال و معتبر است.',
        ];
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function signPayload(array $payload): string
    {
        $clean = $payload;
        unset($clean['signature']);
        ksort($clean);
        $canonical = json_encode($clean, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return hash_hmac('sha256', 'sazeh-license:' . $canonical, (string) config('app.key', 'sazeh-license-secret'));
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function signResponse(array $payload): array
    {
        $payload['signature'] = $this->signPayload($payload);

        return $payload;
    }

    /**
     * @param array<string, mixed> $signed
     */
    public function verifySignedResponse(array $signed): bool
    {
        $sig = (string) ($signed['signature'] ?? '');
        if ($sig === '') {
            return false;
        }

        return hash_equals($this->signPayload($signed), $sig);
    }

    /**
     * @return array{ok:bool, expires_at:?string, message:string}
     */
    public function renew(string $licenseKey, int $days = 365): array
    {
        $this->ensureSchema();
        $license = DB::table('core_licenses')->where('license_key', strtoupper(trim($licenseKey)))->first();
        if (! $license) {
            return ['ok' => false, 'expires_at' => null, 'message' => 'لایسنس یافت نشد.'];
        }

        $base = ($license->expires_at && Carbon::parse($license->expires_at)->isFuture())
            ? Carbon::parse($license->expires_at)
            : now();
        $newExpiry = $base->copy()->addDays(max(1, $days));

        DB::table('core_licenses')->where('id', $license->id)->update([
            'status' => 'active',
            'expires_at' => $newExpiry,
            'updated_at' => now(),
        ]);

        return [
            'ok' => true,
            'expires_at' => $newExpiry->toIso8601String(),
            'message' => 'لایسنس با موفقیت تمدید شد.',
        ];
    }

    public function suspend(string $licenseKey, string $reason = ''): bool
    {
        $this->ensureSchema();
        $license = DB::table('core_licenses')->where('license_key', strtoupper(trim($licenseKey)))->first();
        if (! $license) {
            return false;
        }

        $meta = json_decode((string) ($license->meta ?? '{}'), true);
        if (! is_array($meta)) {
            $meta = [];
        }
        if ($reason !== '') {
            $meta['suspend_reason'] = $reason;
        }

        DB::table('core_licenses')->where('id', $license->id)->update([
            'status' => 'suspended',
            'meta' => json_encode($meta, JSON_UNESCAPED_UNICODE),
            'updated_at' => now(),
        ]);

        return true;
    }

    public function reactivate(string $licenseKey): bool
    {
        $this->ensureSchema();
        return DB::table('core_licenses')
            ->where('license_key', strtoupper(trim($licenseKey)))
            ->update(['status' => 'active', 'updated_at' => now()]) > 0;
    }

    /**
     * انتقال نصب لایسنس از یک دستگاه به دستگاه جدید.
     *
     * @param array<string, mixed> $toContext
     * @return array<string, mixed>
     */
    public function transfer(string $licenseKey, string $fromFingerprint, string $toFingerprint, array $toContext = []): array
    {
        $this->ensureSchema();
        $key = strtoupper(trim($licenseKey));
        $fromFp = trim($fromFingerprint);
        $toFp = trim($toFingerprint);

        if ($fromFp === '' || $toFp === '' || $fromFp === $toFp) {
            return ['ok' => false, 'status' => 'invalid_transfer', 'message' => 'شناسه دستگاه مبدأ و مقصد باید معتبر و متفاوت باشند.'];
        }

        $license = DB::table('core_licenses')->where('license_key', $key)->first();
        if (! $license) {
            return ['ok' => false, 'status' => 'not_found', 'message' => 'لایسنس یافت نشد.'];
        }

        $oldInst = DB::table('core_license_installations')
            ->where('license_id', $license->id)
            ->where('machine_fingerprint', $fromFp)
            ->where('status', 'active')
            ->first();

        if (! $oldInst) {
            return ['ok' => false, 'status' => 'source_not_found', 'message' => 'نصب فعال روی دستگاه مبدأ یافت نشد.'];
        }

        DB::table('core_license_installations')->where('id', $oldInst->id)->update([
            'status' => 'transferred',
            'updated_at' => now(),
        ]);

        return $this->activate($key, $toFp, $toContext);
    }

    public function listLicenses(): Collection
    {
        $this->ensureSchema();
        if (! Schema::hasTable('core_licenses')) {
            return collect();
        }

        $installCounts = DB::table('core_license_installations')
            ->where('status', 'active')
            ->selectRaw('license_id, COUNT(*) as cnt')
            ->groupBy('license_id')
            ->pluck('cnt', 'license_id')
            ->all();

        $activeInstallations = DB::table('core_license_installations')
            ->where('status', 'active')
            ->orderByDesc('id')
            ->get()
            ->groupBy('license_id');

        return DB::table('core_licenses')->orderByDesc('id')->get()->map(function ($row) use ($installCounts, $activeInstallations) {
            $row->active_installations_count = (int) ($installCounts[$row->id] ?? 0);
            $row->installations = $activeInstallations->get($row->id, collect());
            return $row;
        });
    }
}
