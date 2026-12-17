<?php

declare(strict_types=1);

namespace Sazeh\Core\Tenancy;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use OverflowException;
use Throwable;

/**
 * مرجع واحد تشخیص وضعیت اشتراک، دسترسی پلاگین و کنترل اتمیک سهمیه‌ها (Sazeh Plugin Standard 2.0).
 *
 * - جایگزین بررسی پراکنده جدول‌های panel_orders / ps_subscriptions / core_subscriptions در کد پلاگین‌ها
 * - پشتیبانی هم‌زمان از هر دو مدل بهره‌برداری: SaaS چندمستاجری و نصب مستقل (single_owner / single_team)
 * - کنترل اتمیک سهمیه سمت سرور با Transaction + قفل کش برای جلوگیری از Race Condition در درخواست‌های هم‌زمان
 * - احراز هویت، عضویت در فضای کاری و مجوز نقش (sazeh.can:<key>.*) مستقل از این سرویس بررسی می‌شوند.
 */
class SubscriptionAccessService
{
    private const STATUS_CACHE_TTL = 120;

    private const FEATURES_CACHE_TTL = 120;

    public function operatingMode(): string
    {
        $mode = strtolower(trim((string) config('sazeh.operating_mode', 'saas_multi_tenant')));

        return $mode !== '' ? $mode : 'saas_multi_tenant';
    }

    public function isStandaloneMode(): bool
    {
        return in_array($this->operatingMode(), ['single_owner', 'single_team'], true);
    }

    /**
     * تعیین یکپارچه وضعیت اشتراک یک فضای کاری با ترتیب اولویت مشخص:
     * 1) حالت نصب مستقل (single_owner / single_team)
     * 2) سفارش پرداخت‌شده فعال در panel_orders
     * 3) اشتراک فعال در ps_subscriptions
     * 4) اشتراک فعال در core_subscriptions
     * 5) در نبود اشتراک فعال: بررسی سوابق منقضی در همان سه جدول (expired در برابر none)
     *
     * @return array{
     *     status: string,
     *     is_valid: bool,
     *     source: string,
     *     core_plan_id: ?int,
     *     ends_at: ?string,
     *     days_left: ?int
     * }
     */
    public function resolveWorkspaceStatus(int $workspaceId, bool $fresh = false): array
    {
        if ($this->isStandaloneMode()) {
            return [
                'status' => 'standalone',
                'is_valid' => true,
                'source' => 'operating_mode',
                'core_plan_id' => null,
                'ends_at' => null,
                'days_left' => null,
            ];
        }

        if ($workspaceId <= 0) {
            return [
                'status' => 'none',
                'is_valid' => false,
                'source' => 'invalid_workspace',
                'core_plan_id' => null,
                'ends_at' => null,
                'days_left' => null,
            ];
        }

        $useCache = ! $fresh && ! app()->runningUnitTests();
        $cacheKey = self::statusCacheKey($workspaceId);
        if ($useCache) {
            try {
                $cached = Cache::get($cacheKey);
                if (is_array($cached) && isset($cached['status'])) {
                    return $cached;
                }
            } catch (Throwable) {
            }
        }

        $result = $this->computeWorkspaceStatus($workspaceId);

        if ($useCache) {
            try {
                Cache::put($cacheKey, $result, self::STATUS_CACHE_TTL);
            } catch (Throwable) {
            }
        }

        return $result;
    }

    /**
     * ماتریس استاندارد دسترسی یک فضای کاری به یک پلاگین مشخص.
     *
     * توجه امنیتی:
     *  - احراز هویت، عضویت در فضای کاری و مجوز نقش کاربر (sazeh.can:<key>.*) باید مستقل و پیش از این بررسی شوند.
     *  - هنگام انقضا/نبود پلن، مشاهده داشبورد محدود است و ثبت/ویرایش/حذف/خروجی Excel و CSV مسدود می‌شوند؛
     *    مشاهده اطلاعات حساس و دانلود اسناد نیز به‌صورت پیش‌فرض بسته (false) است مگر سیاست صریح پلاگین اجازه دهد.
     *
     * @return array{
     *     allowed: bool,
     *     status: string,
     *     plugin_active: bool,
     *     in_plan: bool,
     *     can_read_dashboard: bool,
     *     can_read_sensitive: bool,
     *     can_write: bool,
     *     can_export: bool,
     *     can_download_docs: bool,
     *     subscription: array<string, mixed>
     * }
     */
    public function pluginAccess(int $workspaceId, string $pluginKey, bool $fresh = false): array
    {
        $key = $this->normalizeKey($pluginKey);
        $sub = $this->resolveWorkspaceStatus($workspaceId, $fresh);
        $pluginActive = $this->isPluginManifestActive($key);

        if (! $pluginActive) {
            return [
                'allowed' => false,
                'status' => 'plugin_inactive',
                'plugin_active' => false,
                'in_plan' => false,
                'can_read_dashboard' => false,
                'can_read_sensitive' => false,
                'can_write' => false,
                'can_export' => false,
                'can_download_docs' => false,
                'subscription' => $sub,
            ];
        }

        $features = $this->workspaceFeatures($workspaceId, $fresh);
        $flagKey = 'plugin.' . $key;
        $hasExplicitFlag = array_key_exists($flagKey, $features);

        if ($sub['status'] === 'standalone') {
            $inPlan = $hasExplicitFlag ? (bool) $features[$flagKey]['enabled'] : true;

            return [
                'allowed' => $inPlan,
                'status' => $inPlan ? 'standalone' : 'not_in_plan',
                'plugin_active' => true,
                'in_plan' => $inPlan,
                'can_read_dashboard' => true,
                'can_read_sensitive' => $inPlan,
                'can_write' => $inPlan,
                'can_export' => $inPlan,
                'can_download_docs' => $inPlan,
                'subscription' => $sub,
            ];
        }

        $inPlan = $hasExplicitFlag
            ? (bool) $features[$flagKey]['enabled']
            : (! empty($sub['core_plan_id']) && $this->isPluginEnabledInCorePlan((int) $sub['core_plan_id'], $flagKey));

        if (! $sub['is_valid']) {
            $st = $sub['status'] === 'expired' ? 'expired' : 'no_plan';

            return [
                'allowed' => false,
                'status' => $st,
                'plugin_active' => true,
                'in_plan' => $inPlan,
                'can_read_dashboard' => true,
                'can_read_sensitive' => false,
                'can_write' => false,
                'can_export' => false,
                'can_download_docs' => false,
                'subscription' => $sub,
            ];
        }

        if (! $inPlan) {
            return [
                'allowed' => false,
                'status' => 'not_in_plan',
                'plugin_active' => true,
                'in_plan' => false,
                'can_read_dashboard' => true,
                'can_read_sensitive' => false,
                'can_write' => false,
                'can_export' => false,
                'can_download_docs' => false,
                'subscription' => $sub,
            ];
        }

        return [
            'allowed' => true,
            'status' => 'active',
            'plugin_active' => true,
            'in_plan' => true,
            'can_read_dashboard' => true,
            'can_read_sensitive' => true,
            'can_write' => true,
            'can_export' => true,
            'can_download_docs' => true,
            'subscription' => $sub,
        ];
    }

    /**
     * خواندن مشخصات یک سهمیه یا قابلیت از core_workspace_features (با کش per-workspace).
     *
     * @return array{enabled: bool, limit: int, is_unlimited: bool, exists: bool}
     */
    public function featureQuota(int $workspaceId, string $featureKey, int $defaultLimit = 0, bool $defaultUnlimited = false): array
    {
        if ($this->isStandaloneMode()) {
            $features = $workspaceId > 0 ? $this->workspaceFeatures($workspaceId) : [];
            if (isset($features[$featureKey])) {
                return [
                    'enabled' => (bool) $features[$featureKey]['enabled'],
                    'limit' => (int) $features[$featureKey]['limit_value'],
                    'is_unlimited' => (bool) $features[$featureKey]['is_unlimited'],
                    'exists' => true,
                ];
            }

            return [
                'enabled' => true,
                'limit' => 0,
                'is_unlimited' => true,
                'exists' => false,
            ];
        }

        $features = $this->workspaceFeatures($workspaceId);
        if (isset($features[$featureKey])) {
            $row = $features[$featureKey];

            return [
                'enabled' => (bool) $row['enabled'],
                'limit' => max(0, (int) $row['limit_value']),
                'is_unlimited' => (bool) $row['is_unlimited'],
                'exists' => true,
            ];
        }

        return [
            'enabled' => $defaultUnlimited || $defaultLimit > 0,
            'limit' => max(0, $defaultLimit),
            'is_unlimited' => $defaultUnlimited,
            'exists' => false,
        ];
    }

    /**
     * بررسی فعال بودن یک قابلیت بولی (<key>_<capability>).
     */
    public function hasCapability(int $workspaceId, string $capabilityKey, bool $default = false): bool
    {
        if ($this->isStandaloneMode()) {
            $features = $workspaceId > 0 ? $this->workspaceFeatures($workspaceId) : [];

            return isset($features[$capabilityKey]) ? (bool) $features[$capabilityKey]['enabled'] : true;
        }

        $features = $this->workspaceFeatures($workspaceId);
        if (! isset($features[$capabilityKey])) {
            return $default;
        }

        return (bool) $features[$capabilityKey]['enabled'];
    }

    /**
     * بررسی عددی سقف سهمیه سمت سرور.
     *
     * @return array{allowed: bool, reason: ?string, limit: int, is_unlimited: bool, current: int, remaining: ?int}
     */
    public function checkQuota(
        int $workspaceId,
        string $featureKey,
        int $currentCount,
        int $increment = 1,
        int $defaultLimit = 0,
        bool $defaultUnlimited = false
    ): array {
        $inc = max(1, $increment);
        $cur = max(0, $currentCount);
        $quota = $this->featureQuota($workspaceId, $featureKey, $defaultLimit, $defaultUnlimited);

        if (! $quota['enabled']) {
            return [
                'allowed' => false,
                'reason' => 'این قابلیت یا سهمیه در پلن فعلی فضای کاری فعال نیست.',
                'limit' => $quota['limit'],
                'is_unlimited' => false,
                'current' => $cur,
                'remaining' => 0,
            ];
        }

        if ($quota['is_unlimited']) {
            return [
                'allowed' => true,
                'reason' => null,
                'limit' => 0,
                'is_unlimited' => true,
                'current' => $cur,
                'remaining' => null,
            ];
        }

        $limit = $quota['limit'];
        $remaining = max(0, $limit - $cur);
        if (($cur + $inc) > $limit) {
            return [
                'allowed' => false,
                'reason' => "سقف سهمیه «{$featureKey}» ({$limit} مورد) تکمیل شده است. برای ثبت مورد جدید پلن را ارتقا دهید.",
                'limit' => $limit,
                'is_unlimited' => false,
                'current' => $cur,
                'remaining' => $remaining,
            ];
        }

        return [
            'allowed' => true,
            'reason' => null,
            'limit' => $limit,
            'is_unlimited' => false,
            'current' => $cur,
            'remaining' => max(0, $limit - ($cur + $inc)),
        ];
    }

    /**
     * اجرای اتمیک بررسی سهمیه + ثبت رکورد برای جلوگیری از عبور هم‌زمان (Race Condition).
     *
     * - روی درایورهای پشتیبانی‌کننده از Lock (مثل redis/database/file)، قفل انحصاری per-(workspace, feature) می‌گیرد.
     * - شمارش و ثبت را داخل DB::connection($connection)->transaction() اجرا می‌کند (پشتیبانی از دیتابیس مشترک و plugin_<key>).
     * - در صورت تکمیل سقف، OverflowException با پیام فارسی پرتاب می‌کند.
     *
     * @template T
     * @param  callable(): int  $countCallback
     * @param  callable(): T    $createCallback
     * @return T
     *
     * @throws OverflowException
     */
    public function runWithAtomicQuota(
        int $workspaceId,
        string $featureKey,
        callable $countCallback,
        callable $createCallback,
        ?string $connection = null,
        int $increment = 1,
        int $lockSeconds = 10,
        int $defaultLimit = 0,
        bool $defaultUnlimited = false
    ): mixed {
        $enteredCallback = false;
        $execute = function () use (
            $workspaceId,
            $featureKey,
            $countCallback,
            $createCallback,
            $connection,
            $increment,
            $defaultLimit,
            $defaultUnlimited,
            &$enteredCallback
        ): mixed {
            $enteredCallback = true;
            $connName = ($connection !== null && trim($connection) !== '')
                ? trim($connection)
                : $this->defaultConnection();

            return DB::connection($connName)->transaction(function () use (
                $workspaceId,
                $featureKey,
                $countCallback,
                $createCallback,
                $increment,
                $defaultLimit,
                $defaultUnlimited
            ): mixed {
                $current = (int) $countCallback();
                $check = $this->checkQuota(
                    $workspaceId,
                    $featureKey,
                    $current,
                    $increment,
                    $defaultLimit,
                    $defaultUnlimited
                );

                if (! $check['allowed']) {
                    throw new OverflowException((string) ($check['reason'] ?? 'سقف سهمیه پلن تکمیل شده است.'));
                }

                return $createCallback();
            });
        };

        $lockKey = sprintf('sazeh:quota_lock:%d:%s', $workspaceId, $this->normalizeKey($featureKey));
        try {
            $store = Cache::getStore();
            if (method_exists($store, 'lock')) {
                return Cache::lock($lockKey, max(2, $lockSeconds))->block(5, $execute);
            }
        } catch (OverflowException $e) {
            throw $e;
        } catch (Throwable $e) {
            if ($enteredCallback) {
                throw $e;
            }
            // درایور کش از قفل پشتیبانی نمی‌کند؛ به تراکنش دیتابیس بسنده می‌شود
        }

        return $execute();
    }

    /**
     * پاک‌سازی کش اشتراک و سهمیه‌های یک فضای کاری پس از پرداخت، تغییر پلن یا همگام‌سازی.
     */
    public function flushCache(int $workspaceId): void
    {
        if ($workspaceId <= 0) {
            return;
        }

        foreach ([self::statusCacheKey($workspaceId), self::featuresCacheKey($workspaceId)] as $ck) {
            try {
                Cache::forget($ck);
            } catch (Throwable) {
            }
        }
    }

    /**
     * @return array{
     *     status: string,
     *     is_valid: bool,
     *     source: string,
     *     core_plan_id: ?int,
     *     ends_at: ?string,
     *     days_left: ?int
     * }
     */
    private function computeWorkspaceStatus(int $workspaceId): array
    {
        $conn = $this->defaultConnection();
        $now = Carbon::now();
        $sawExpired = false;
        $latestExpiredEndsAt = null;
        $latestExpiredPlanId = null;
        $latestExpiredSource = 'none';

        try {
            // 1) panel_orders (بالاترین اولویت: سفارش‌های پرداخت‌شده واقعی)
            if (Schema::connection($conn)->hasTable('panel_orders')) {
                $hasEnds = Schema::connection($conn)->hasColumn('panel_orders', 'ends_at');
                $hasPlan = Schema::connection($conn)->hasColumn('panel_orders', 'core_plan_id');
                $cols = ['id', 'status'];
                if ($hasEnds) {
                    $cols[] = 'ends_at';
                }
                if ($hasPlan) {
                    $cols[] = 'core_plan_id';
                }

                $rows = DB::connection($conn)
                    ->table('panel_orders')
                    ->where('workspace_id', $workspaceId)
                    ->where('status', 'paid')
                    ->orderByDesc('id')
                    ->limit(25)
                    ->get($cols);

                foreach ($rows as $row) {
                    $ends = $hasEnds && ! empty($row->ends_at) ? $this->parseDate($row->ends_at) : null;
                    $planId = $hasPlan && ! empty($row->core_plan_id) ? (int) $row->core_plan_id : null;
                    if ($ends === null || $ends->greaterThan($now)) {
                        return $this->buildActiveStatus('active', 'panel_orders', $planId, $ends, $now);
                    }
                    $sawExpired = true;
                    if ($latestExpiredEndsAt === null || $ends->greaterThan($latestExpiredEndsAt)) {
                        $latestExpiredEndsAt = $ends;
                        $latestExpiredPlanId = $planId;
                        $latestExpiredSource = 'panel_orders';
                    }
                }
            }

            // 2) ps_subscriptions
            if (Schema::connection($conn)->hasTable('ps_subscriptions')) {
                $hasEnds = Schema::connection($conn)->hasColumn('ps_subscriptions', 'ends_at');
                $hasPlan = Schema::connection($conn)->hasColumn('ps_subscriptions', 'core_plan_id');
                $cols = ['id', 'status'];
                if ($hasEnds) {
                    $cols[] = 'ends_at';
                }
                if ($hasPlan) {
                    $cols[] = 'core_plan_id';
                }

                $rows = DB::connection($conn)
                    ->table('ps_subscriptions')
                    ->where('workspace_id', $workspaceId)
                    ->orderByDesc('id')
                    ->limit(10)
                    ->get($cols);

                foreach ($rows as $row) {
                    $st = strtolower(trim((string) ($row->status ?? '')));
                    $ends = $hasEnds && ! empty($row->ends_at) ? $this->parseDate($row->ends_at) : null;
                    $planId = $hasPlan && ! empty($row->core_plan_id) ? (int) $row->core_plan_id : null;
                    if (in_array($st, ['active', 'trial', 'trialing'], true) && ($ends === null || $ends->greaterThan($now))) {
                        return $this->buildActiveStatus($st === 'active' ? 'active' : 'trial', 'ps_subscriptions', $planId, $ends, $now);
                    }
                    if (in_array($st, ['expired', 'active', 'trial', 'trialing', 'past_due', 'canceled'], true)) {
                        $sawExpired = true;
                        if ($ends !== null && ($latestExpiredEndsAt === null || $ends->greaterThan($latestExpiredEndsAt))) {
                            $latestExpiredEndsAt = $ends;
                            $latestExpiredPlanId = $planId;
                            $latestExpiredSource = 'ps_subscriptions';
                        }
                    }
                }
            }

            // 3) core_subscriptions
            if (Schema::connection($conn)->hasTable('core_subscriptions')) {
                $hasEnds = Schema::connection($conn)->hasColumn('core_subscriptions', 'ends_at');
                $planCol = Schema::connection($conn)->hasColumn('core_subscriptions', 'plan_id')
                    ? 'plan_id'
                    : (Schema::connection($conn)->hasColumn('core_subscriptions', 'core_plan_id') ? 'core_plan_id' : null);
                $cols = ['id', 'status'];
                if ($hasEnds) {
                    $cols[] = 'ends_at';
                }
                if ($planCol !== null) {
                    $cols[] = $planCol;
                }

                $rows = DB::connection($conn)
                    ->table('core_subscriptions')
                    ->where('workspace_id', $workspaceId)
                    ->orderByDesc('id')
                    ->limit(10)
                    ->get($cols);

                foreach ($rows as $row) {
                    $st = strtolower(trim((string) ($row->status ?? '')));
                    $ends = $hasEnds && ! empty($row->ends_at) ? $this->parseDate($row->ends_at) : null;
                    $planId = $planCol !== null && ! empty($row->{$planCol}) ? (int) $row->{$planCol} : null;
                    if (in_array($st, ['active', 'trial', 'trialing'], true) && ($ends === null || $ends->greaterThan($now))) {
                        return $this->buildActiveStatus($st === 'active' ? 'active' : 'trial', 'core_subscriptions', $planId, $ends, $now);
                    }
                    if (in_array($st, ['expired', 'active', 'trial', 'trialing', 'past_due', 'canceled'], true)) {
                        $sawExpired = true;
                        if ($ends !== null && ($latestExpiredEndsAt === null || $ends->greaterThan($latestExpiredEndsAt))) {
                            $latestExpiredEndsAt = $ends;
                            $latestExpiredPlanId = $planId;
                            $latestExpiredSource = 'core_subscriptions';
                        }
                    }
                }
            }
        } catch (Throwable) {
        }

        if ($sawExpired) {
            return [
                'status' => 'expired',
                'is_valid' => false,
                'source' => $latestExpiredSource,
                'core_plan_id' => $latestExpiredPlanId,
                'ends_at' => $latestExpiredEndsAt?->toDateTimeString(),
                'days_left' => 0,
            ];
        }

        return [
            'status' => 'none',
            'is_valid' => false,
            'source' => 'none',
            'core_plan_id' => null,
            'ends_at' => null,
            'days_left' => null,
        ];
    }

    /**
     * @return array<string, array{enabled: bool, limit_value: int, is_unlimited: bool}>
     */
    private function workspaceFeatures(int $workspaceId, bool $fresh = false): array
    {
        if ($workspaceId <= 0) {
            return [];
        }

        $useCache = ! $fresh && ! app()->runningUnitTests();
        $cacheKey = self::featuresCacheKey($workspaceId);
        if ($useCache) {
            try {
                $cached = Cache::get($cacheKey);
                if (is_array($cached)) {
                    return $cached;
                }
            } catch (Throwable) {
            }
        }

        $map = [];
        try {
            $conn = $this->defaultConnection();
            if (Schema::connection($conn)->hasTable('core_workspace_features')) {
                $rows = DB::connection($conn)
                    ->table('core_workspace_features')
                    ->where('workspace_id', $workspaceId)
                    ->get(['feature', 'enabled', 'limit_value', 'is_unlimited']);

                foreach ($rows as $row) {
                    $f = trim((string) ($row->feature ?? ''));
                    if ($f !== '') {
                        $map[$f] = [
                            'enabled' => (bool) ($row->enabled ?? false),
                            'limit_value' => (int) ($row->limit_value ?? 0),
                            'is_unlimited' => (bool) ($row->is_unlimited ?? false),
                        ];
                    }
                }
            }
        } catch (Throwable) {
        }

        if ($useCache) {
            try {
                Cache::put($cacheKey, $map, self::FEATURES_CACHE_TTL);
            } catch (Throwable) {
            }
        }

        return $map;
    }

    private function isPluginManifestActive(string $key): bool
    {
        if ($key === '') {
            return false;
        }

        try {
            $conn = $this->defaultConnection();
            $schema = Schema::connection($conn);
            if (! $schema->hasTable('core_plugin_manifests') || ! $schema->hasColumn('core_plugin_manifests', 'is_active')) {
                return true;
            }
            $keyCol = $schema->hasColumn('core_plugin_manifests', 'plugin_key')
                ? 'plugin_key'
                : ($schema->hasColumn('core_plugin_manifests', 'key') ? 'key' : null);
            if ($keyCol === null) {
                return true;
            }

            $row = DB::connection($conn)
                ->table('core_plugin_manifests')
                ->where($keyCol, $key)
                ->first(['is_active']);

            if ($row === null) {
                return true;
            }

            return (bool) ($row->is_active ?? false);
        } catch (Throwable) {
            return true;
        }
    }

    private function isPluginEnabledInCorePlan(int $corePlanId, string $flagKey): bool
    {
        try {
            $conn = $this->defaultConnection();
            if (! Schema::connection($conn)->hasTable('core_plan_features')) {
                return false;
            }

            return (bool) DB::connection($conn)
                ->table('core_plan_features')
                ->where('plan_id', $corePlanId)
                ->where('feature', $flagKey)
                ->where('enabled', 1)
                ->exists();
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * @return array{
     *     status: string,
     *     is_valid: bool,
     *     source: string,
     *     core_plan_id: ?int,
     *     ends_at: ?string,
     *     days_left: ?int
     * }
     */
    private function buildActiveStatus(string $status, string $source, ?int $planId, ?Carbon $ends, Carbon $now): array
    {
        return [
            'status' => $status,
            'is_valid' => true,
            'source' => $source,
            'core_plan_id' => $planId,
            'ends_at' => $ends?->toDateTimeString(),
            'days_left' => $ends !== null ? max(0, (int) $now->diffInDays($ends, false)) : null,
        ];
    }

    private function parseDate(mixed $value): ?Carbon
    {
        try {
            return $value instanceof Carbon ? $value : Carbon::parse((string) $value);
        } catch (Throwable) {
            return null;
        }
    }

    private function normalizeKey(string $raw): string
    {
        return strtolower(preg_replace('/[^a-zA-Z0-9_.-]/', '', trim($raw)) ?? '');
    }

    private function defaultConnection(): string
    {
        return (string) config('database.default', 'mysql');
    }

    private static function statusCacheKey(int $workspaceId): string
    {
        return 'sazeh:sub_access:ws:' . $workspaceId . ':v1';
    }

    private static function featuresCacheKey(int $workspaceId): string
    {
        return 'sazeh:sub_features:ws:' . $workspaceId . ':v1';
    }
}
