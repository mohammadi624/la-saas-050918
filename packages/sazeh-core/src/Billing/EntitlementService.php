<?php

namespace Sazeh\Core\Billing;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Sazeh\Core\Models\PlanFeature;
use Sazeh\Core\Models\Workspace;
use Sazeh\Core\Support\SeatPolicy;

/**
 * قابلیت‌ها، سهمیه عددی و وضعیت اشتراک هر فضای کاری.
 * ترکیب تنظیمات پلن (core_plan_features) + سهمیه اختصاصی فضا (core_workspace_features)
 * همراه با تطبیق کلیدهای max_users و members و بررسی مهلت اشتراک.
 */
class EntitlementService
{
    /** @var array<int, array{plan_id:int, features:array<string, array{enabled:bool, limit_value:int, is_unlimited:bool, source:string}>}> */
    private array $featureCache = [];

    public function enabled(): bool
    {
        return (bool) config('sazeh.billing.enabled');
    }

    public function flushCache(?int $workspaceId = null): void
    {
        if ($workspaceId === null) {
            $this->featureCache = [];
            return;
        }
        unset($this->featureCache[$workspaceId]);
    }

    /** @return (callable(string):bool)|null  null یعنی محدودیتی نیست */
    public function checker(Workspace $ws): ?callable
    {
        if (! $this->enabled()) {
            return null;
        }
        $features = $this->features($ws);

        return fn (string $feature) => (bool) ($features[$feature]['enabled'] ?? false);
    }

    public function allows(Workspace $ws, string $feature): bool
    {
        $c = $this->checker($ws);

        return $c === null || $c($feature);
    }

    public function seats(Workspace $ws): SeatPolicy
    {
        if (! $this->enabled()) {
            return config('sazeh.seats.unlimited', true)
                ? SeatPolicy::unlimited()
                : SeatPolicy::of((int) config('sazeh.seats.limit', 0));
        }

        $features = $this->features($ws);
        $f = $features['max_users'] ?? ($features['members'] ?? null);
        if (! $f || ! $f['enabled']) {
            return SeatPolicy::of(0);
        }

        return $f['is_unlimited'] ? SeatPolicy::unlimited() : SeatPolicy::of((int) $f['limit_value']);
    }

    /** تعداد صندلی مصرف‌شده: همه عضویت‌ها (فعال و معلق) به‌جز مالک */
    public function seatsUsed(Workspace $ws): int
    {
        return $ws->memberships()->where('user_id', '!=', $ws->owner_id ?? 0)->count();
    }

    /**
     * سهمیه عددی هر قابلیت (مثل max_users، storage_mb، max_listings، max_products و...).
     * اگر core_workspace_features برای فضا مقدار داشته باشد، اولویت بالاتری نسبت به پلن دارد.
     */
    public function quota(Workspace $ws, string $feature, bool $respectBillingFlag = true): SeatPolicy
    {
        $features = $this->features($ws);
        $entry = $features[$feature] ?? null;

        if ($respectBillingFlag && ! $this->enabled() && ($entry['source'] ?? null) !== 'workspace') {
            return SeatPolicy::unlimited();
        }

        if (! $entry || ! $entry['enabled']) {
            return SeatPolicy::of(0);
        }

        return $entry['is_unlimited']
            ? SeatPolicy::unlimited()
            : SeatPolicy::of((int) $entry['limit_value']);
    }

    /**
     * بررسی اینکه آیا مصرف فعلی + مقدار جدید در سقف سهمیه مجاز می‌گنجد یا خیر.
     */
    public function withinQuota(Workspace $ws, string $feature, int $currentUsage, int $increment = 1, bool $respectBillingFlag = true): bool
    {
        $policy = $this->quota($ws, $feature, $respectBillingFlag);
        if ($policy->unlimited) {
            return true;
        }
        if ($policy->limit === 0) {
            return false;
        }

        return ($currentUsage + max(0, $increment)) <= $policy->limit;
    }

    /**
     * محاسبه وضعیت چرخه حیات اشتراک فضای کاری:
     * active (فعال) -> grace (مهلت پرداخت) -> read_only (فقط‌خواندنی) -> expired (منقضی / معلق)
     *
     * @return array{status:string, active:bool, ends_at:?Carbon, grace_ends_at:?Carbon, read_only_ends_at:?Carbon, days_left:int, source:string, message:string}
     */
    public function subscriptionStatus(Workspace $ws): array
    {
        $wsId = (int) $ws->getKey();
        $wsStatus = strtolower((string) ($ws->status ?? 'active'));

        if ($wsStatus === 'suspended') {
            return [
                'status' => 'expired',
                'active' => false,
                'ends_at' => null,
                'grace_ends_at' => null,
                'read_only_ends_at' => null,
                'days_left' => 0,
                'source' => 'workspace_status',
                'message' => 'اشتراک این فضای کاری معلق شده است. برای ادامه فعالیت اشتراک را تمدید کنید.',
            ];
        }

        $endsAt = null;
        $source = 'none';

        try {
            if (Schema::hasTable('panel_orders') && Schema::hasColumn('panel_orders', 'ends_at')) {
                $ord = DB::table('panel_orders')
                    ->where('workspace_id', $wsId)
                    ->where('status', 'paid')
                    ->whereNotNull('ends_at')
                    ->orderByDesc('ends_at')
                    ->orderByDesc('id')
                    ->first(['ends_at']);
                if ($ord && ! empty($ord->ends_at)) {
                    $endsAt = Carbon::parse($ord->ends_at);
                    $source = 'panel_orders';
                }
            }
        } catch (\Throwable) {
        }

        if ($endsAt === null) {
            try {
                if (Schema::hasTable('ps_subscriptions') && Schema::hasColumn('ps_subscriptions', 'ends_at')) {
                    $sub = DB::table('ps_subscriptions')
                        ->where('workspace_id', $wsId)
                        ->whereNotNull('ends_at')
                        ->orderByDesc('ends_at')
                        ->orderByDesc('id')
                        ->first(['ends_at']);
                    if ($sub && ! empty($sub->ends_at)) {
                        $endsAt = Carbon::parse($sub->ends_at);
                        $source = 'ps_subscriptions';
                    }
                }
            } catch (\Throwable) {
            }
        }

        if ($endsAt === null) {
            if ($wsStatus === 'read_only') {
                return [
                    'status' => 'read_only',
                    'active' => false,
                    'ends_at' => null,
                    'grace_ends_at' => null,
                    'read_only_ends_at' => null,
                    'days_left' => 0,
                    'source' => 'workspace_status',
                    'message' => 'اشتراک فضای کاری در حالت فقط‌خواندنی است؛ امکان ایجاد یا ویرایش وجود ندارد.',
                ];
            }

            $requireSub = (bool) config('sazeh.subscriptions.require_subscription', false);
            if ($requireSub && ! $ws->plan_id) {
                return [
                    'status' => 'expired',
                    'active' => false,
                    'ends_at' => null,
                    'grace_ends_at' => null,
                    'read_only_ends_at' => null,
                    'days_left' => 0,
                    'source' => 'require_subscription',
                    'message' => 'این فضای کاری اشتراک فعال ندارد؛ لطفاً یکی از پنل‌ها را تهیه کنید.',
                ];
            }

            return [
                'status' => 'active',
                'active' => true,
                'ends_at' => null,
                'grace_ends_at' => null,
                'read_only_ends_at' => null,
                'days_left' => 0,
                'source' => 'unlimited_or_no_expiry',
                'message' => '',
            ];
        }

        $now = now();
        $graceDays = max(0, (int) config('sazeh.subscriptions.grace_days', 3));
        $readOnlyDays = max(0, (int) config('sazeh.subscriptions.read_only_days', 7));
        $graceEndsAt = $endsAt->copy()->addDays($graceDays);
        $readOnlyEndsAt = $graceEndsAt->copy()->addDays($readOnlyDays);

        if ($now->lessThanOrEqualTo($endsAt)) {
            return [
                'status' => 'active',
                'active' => true,
                'ends_at' => $endsAt,
                'grace_ends_at' => $graceEndsAt,
                'read_only_ends_at' => $readOnlyEndsAt,
                'days_left' => max(0, (int) $now->diffInDays($endsAt, false)),
                'source' => $source,
                'message' => '',
            ];
        }

        if ($graceDays > 0 && $now->lessThanOrEqualTo($graceEndsAt)) {
            $remGrace = max(0, (int) $now->diffInDays($graceEndsAt, false));
            return [
                'status' => 'grace',
                'active' => true,
                'ends_at' => $endsAt,
                'grace_ends_at' => $graceEndsAt,
                'read_only_ends_at' => $readOnlyEndsAt,
                'days_left' => $remGrace,
                'source' => $source,
                'message' => 'مهلت اشتراک به پایان رسیده و در دوره ارفاق هستید؛ لطفاً نسبت به تمدید اقدام کنید.',
            ];
        }

        if ($readOnlyDays > 0 && $now->lessThanOrEqualTo($readOnlyEndsAt)) {
            return [
                'status' => 'read_only',
                'active' => false,
                'ends_at' => $endsAt,
                'grace_ends_at' => $graceEndsAt,
                'read_only_ends_at' => $readOnlyEndsAt,
                'days_left' => 0,
                'source' => $source,
                'message' => 'اشتراک فضای کاری در حالت فقط‌خواندنی است؛ برای ثبت یا ویرایش اطلاعات، اشتراک را تمدید کنید.',
            ];
        }

        return [
            'status' => 'expired',
            'active' => false,
            'ends_at' => $endsAt,
            'grace_ends_at' => $graceEndsAt,
            'read_only_ends_at' => $readOnlyEndsAt,
            'days_left' => 0,
            'source' => $source,
            'message' => 'اشتراک فضای کاری منقضی شده است؛ لطفاً از بخش خرید و تمدید پنل اقدام کنید.',
        ];
    }

    /**
     * @return array<string, array{enabled:bool, limit_value:int, is_unlimited:bool, source:string}>
     */
    private function features(Workspace $ws): array
    {
        $wsId = (int) ($ws->getKey() ?? 0);
        $planId = (int) ($ws->plan_id ?? 0);
        if (isset($this->featureCache[$wsId]) && $this->featureCache[$wsId]['plan_id'] === $planId) {
            return $this->featureCache[$wsId]['features'];
        }

        $merged = [];

        try {
            if ($ws->plan_id && Schema::hasTable('core_plan_features')) {
                foreach (PlanFeature::where('plan_id', $ws->plan_id)->get() as $f) {
                    $merged[(string) $f->feature] = [
                        'enabled' => (bool) $f->enabled,
                        'limit_value' => (int) $f->limit_value,
                        'is_unlimited' => (bool) $f->is_unlimited,
                        'source' => 'plan',
                    ];
                }
            }
        } catch (\Throwable) {
        }

        try {
            if ($wsId > 0 && Schema::hasTable('core_workspace_features')) {
                $wsRows = DB::table('core_workspace_features')
                    ->where('workspace_id', $wsId)
                    ->get();
                foreach ($wsRows as $wf) {
                    $merged[(string) $wf->feature] = [
                        'enabled' => (bool) $wf->enabled,
                        'limit_value' => (int) ($wf->limit_value ?? 0),
                        'is_unlimited' => (bool) ($wf->is_unlimited ?? false),
                        'source' => 'workspace',
                    ];
                }
            }
        } catch (\Throwable) {
        }

        // یکسان‌سازی خودکار کلیدهای max_users و members برای سازگاری کامل با PlanSynchronizer و هسته
        if (isset($merged['max_users']) && (! isset($merged['members']) || $merged['max_users']['source'] === 'workspace')) {
            $merged['members'] = $merged['max_users'];
        } elseif (isset($merged['members']) && ! isset($merged['max_users'])) {
            $merged['max_users'] = $merged['members'];
        }

        $this->featureCache[$wsId] = ['plan_id' => $planId, 'features' => $merged];

        return $merged;
    }
}
