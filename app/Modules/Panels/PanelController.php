<?php

namespace App\Modules\Panels;

use App\Modules\Panels\Models\Panel;
use App\Modules\Panels\Services\GatewayManager;
use App\Modules\Panels\Services\PlanSynchronizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Sazeh\Core\Audit\AuditLogger;

class PanelController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly PlanSynchronizer $synchronizer,
        private readonly GatewayManager $gateways,
    ) {
    }

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));
        $status = $request->query('status');

        $panels = Panel::query()
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('title', 'like', "%{$q}%")->orWhere('code', 'like', "%{$q}%")))
            ->when($status === 'active', fn ($w) => $w->where('is_active', true))
            ->when($status === 'inactive', fn ($w) => $w->where('is_active', false))
            ->orderBy('sort')->orderBy('id')
            ->paginate(20)->withQueryString();

        $panelStats = collect();
        $paidOrdersCount = 0;
        $totalRevenue = 0;
        $recentOrders = collect();
        $workspaceTitles = [];
        $buyerNames = [];
        $panelUsage = $this->batchPanelUsage($panels->getCollection());

        if (Schema::hasTable('panel_orders')) {
            $panelStats = DB::table('panel_orders')
                ->where('status', 'paid')
                ->selectRaw('panel_definition_id, COUNT(*) as orders_count, COALESCE(SUM(total_amount), 0) as revenue_sum')
                ->groupBy('panel_definition_id')
                ->get()
                ->keyBy('panel_definition_id');

            $paidOrdersCount = (int) $panelStats->sum('orders_count');
            $totalRevenue = (int) $panelStats->sum('revenue_sum');

            $recentOrders = \App\Modules\Panels\Models\PanelOrder::with(['panel', 'transactions'])
                ->latest('id')
                ->limit(15)
                ->get();

            $wsIds = $recentOrders->pluck('workspace_id')->filter()->unique()->values()->all();
            if (! empty($wsIds) && Schema::hasTable('core_workspaces')) {
                $workspaceTitles = DB::table('core_workspaces')
                    ->whereIn('id', $wsIds)
                    ->pluck('name', 'id')
                    ->all();
            }

            $uIds = $recentOrders->pluck('user_id')->filter()->unique()->values()->all();
            if (! empty($uIds) && Schema::hasTable('users')) {
                $uRows = DB::table('users')->whereIn('id', $uIds)->get();
                foreach ($uRows as $ur) {
                    $fn = trim((string) ($ur->first_name ?? ''));
                    $ln = trim((string) ($ur->last_name ?? ''));
                    $full = trim($fn . ' ' . $ln);
                    if ($full === '') {
                        $full = trim((string) ($ur->name ?? $ur->mobile ?? $ur->email ?? ('کاربر #' . $ur->id)));
                    }
                    $buyerNames[(int) $ur->id] = $full;
                }
            }
        }

        return view('panels::index', [
            'panels' => $panels,
            'q' => $q,
            'status' => $status,
            'canManage' => $request->user()->can('panels.manage'),
            'counts' => ['all' => Panel::count(), 'active' => Panel::active()->count()],
            'currency' => (string) $this->gateways->setting('currency', 'IRT'),
            'panelStats' => $panelStats,
            'panelUsage' => $panelUsage,
            'paidOrdersCount' => $paidOrdersCount,
            'totalRevenue' => $totalRevenue,
            'recentOrders' => $recentOrders,
            'workspaceTitles' => $workspaceTitles,
            'buyerNames' => $buyerNames,
        ]);
    }

    public function create(): View
    {
        return view('panels::form', [
            'panel' => new Panel([
                'is_active' => true,
                'users_unlimited' => false,
                'max_users' => 5,
                'storage_mb' => 250,
                'price_monthly' => 0,
                'price_yearly' => 0,
                'sort' => max(1, (int) Panel::max('sort') + 1),
                'features' => [],
                'addon_features' => [],
                'month_discounts' => \App\Modules\Panels\Models\PanelRules::defaultMonthDiscounts(),
            ]),
            'currency' => (string) $this->gateways->setting('currency', 'IRT'),
            'domainPlugins' => PlanSynchronizer::availableDomainPlugins(),
            'panelPluginState' => ['plugins' => [], 'features' => []],
        ]);
    }

    public function store(PanelRequest $request): RedirectResponse
    {
        if (class_exists(\App\Modules\Media\Services\MediaService::class)) {
            app(\App\Modules\Media\Services\MediaService::class)->ensureSchema();
        }

        $data = $request->validated();
        unset($data['storage_unlimited']);

        if (! Schema::hasColumn('panel_definitions', 'addon_features')) {
            unset($data['addon_features']);
        }
        if (! Schema::hasColumn('panel_definitions', 'month_discounts')) {
            unset($data['month_discounts']);
        }
        if (! Schema::hasColumn('panel_definitions', 'storage_mb')) {
            unset($data['storage_mb']);
        }

        $panel = new Panel($data);
        $panel->forceFill(['created_by' => $request->user()->getKey(), 'updated_by' => $request->user()->getKey()])->save();
        $corePlanId = $this->synchronizer->syncPanel($panel);
        if ($request->boolean('domain_plugins_present')) {
            $this->synchronizer->syncPluginEntitlements(
                $corePlanId,
                (array) $request->input('domain_plugins', []),
                (array) $request->input('plugin_features', []),
                $panel->code
            );
        }
        $this->audit->log('panel.created', $panel, ['code' => $panel->code, 'core_plan_id' => $corePlanId]);

        return redirect()->route('panels.index')->with('success', "پنل «{$panel->title}» ساخته و با هسته همگام‌سازی شد.");
    }

    public function edit(Panel $panel): View
    {
        return view('panels::form', [
            'panel' => $panel,
            'currency' => (string) $this->gateways->setting('currency', 'IRT'),
            'domainPlugins' => PlanSynchronizer::availableDomainPlugins(),
            'panelPluginState' => PlanSynchronizer::readPanelPlugins((int) ($panel->core_plan_id ?? 0)),
        ]);
    }

    public function update(PanelRequest $request, Panel $panel): RedirectResponse
    {
        if (class_exists(\App\Modules\Media\Services\MediaService::class)) {
            app(\App\Modules\Media\Services\MediaService::class)->ensureSchema();
        }

        $data = $request->validated();
        unset($data['storage_unlimited']);

        if (! Schema::hasColumn('panel_definitions', 'addon_features')) {
            unset($data['addon_features']);
        }
        if (! Schema::hasColumn('panel_definitions', 'month_discounts')) {
            unset($data['month_discounts']);
        }
        if (! Schema::hasColumn('panel_definitions', 'storage_mb')) {
            unset($data['storage_mb']);
        }

        $panel->fill($data);
        $changed = array_keys($panel->getDirty());
        $panel->forceFill(['updated_by' => $request->user()->getKey()])->save();
        $corePlanId = $this->synchronizer->syncPanel($panel);
        if ($request->boolean('domain_plugins_present')) {
            $this->synchronizer->syncPluginEntitlements(
                $corePlanId,
                (array) $request->input('domain_plugins', []),
                (array) $request->input('plugin_features', []),
                $panel->code
            );
        }
        $this->audit->log('panel.updated', $panel, ['fields' => $changed, 'core_plan_id' => $corePlanId]);

        return redirect()->route('panels.index')->with('success', "پنل «{$panel->title}» ذخیره و همگام‌سازی شد.");
    }

    public function toggle(Request $request, Panel $panel): RedirectResponse
    {
        $usage = $this->panelUsageSummary($panel);
        $panel->forceFill(['is_active' => ! $panel->is_active, 'updated_by' => $request->user()->getKey()])->save();
        $this->synchronizer->syncPanel($panel);
        $this->audit->log('panel.toggled', $panel, [
            'active' => $panel->is_active,
            'active_subscribers' => $usage['active_subscribers'],
        ]);

        if (! $panel->is_active && $usage['active_subscribers'] > 0) {
            return back()->with(
                'success',
                "پنل «{$panel->title}» غیرفعال شد. فروش و تمدید جدید متوقف گردید، اما {$usage['active_subscribers']} فضای کاری دارای اشتراک فعال تا پایان دوره جاری خود بدون اختلال به سرویس دسترسی دارند."
            );
        }

        return back()->with('success', $panel->is_active ? 'پنل فعال شد و برای خریداران قابل انتخاب است.' : 'پنل غیرفعال شد.');
    }

    public function destroy(Panel $panel): RedirectResponse
    {
        $usage = $this->panelUsageSummary($panel);

        if ($usage['active_subscribers'] > 0) {
            return back()->with(
                'error',
                "امکان حذف پنل «{$panel->title}» وجود ندارد؛ در حال حاضر {$usage['active_subscribers']} فضای کاری دارای اشتراک فعال و منقضی‌نشده روی این پنل هستند. ابتدا پنل را «غیرفعال» کنید تا فروش جدید متوقف شود و پس از پایان دوره اشتراک‌ها یا تغییر پلن مشتریان اقدام به حذف نمایید."
            );
        }

        if ($usage['pending_orders'] > 0) {
            return back()->with(
                'error',
                "امکان حذف پنل «{$panel->title}» وجود ندارد؛ {$usage['pending_orders']} سفارش در انتظار پرداخت طی ۲۴ ساعت اخیر برای این پنل ثبت شده است."
            );
        }

        $title = $panel->title;
        $code = $panel->code;
        $this->synchronizer->deactivateDeletedPanel($panel);

        if ($usage['total_orders'] > 0) {
            $panel->delete();
            $this->audit->log('panel.deleted', $panel, ['code' => $code, 'mode' => 'soft', 'historical_orders' => $usage['total_orders']]);

            return redirect()->route('panels.index')->with(
                'success',
                "پنل «{$title}» (بدون اشتراک فعال جاری) حذف و بایگانی شد؛ سابقه فاکتورهای قبلی همچنان محفوظ ماند."
            );
        }

        $panel->forceDelete();
        $this->audit->log('panel.deleted', $panel, ['code' => $code, 'mode' => 'force']);

        return redirect()->route('panels.index')->with('success', "پنل «{$title}» به‌طور کامل حذف شد.");
    }

    /**
     * @param \Illuminate\Support\Collection<int, Panel> $panels
     * @return array<int, array{active_subscribers:int, pending_orders:int, total_orders:int, can_delete:bool}>
     */
    private function batchPanelUsage($panels): array
    {
        $result = [];
        foreach ($panels as $p) {
            $result[(int) $p->getKey()] = $this->panelUsageSummary($p);
        }

        return $result;
    }

    /**
     * @return array{active_subscribers:int, pending_orders:int, total_orders:int, can_delete:bool}
     */
    private function panelUsageSummary(Panel $panel): array
    {
        $panelId = (int) $panel->getKey();
        $corePlanId = (int) ($panel->core_plan_id ?? 0);
        $now = now();

        $totalOrders = 0;
        $pendingOrders = 0;
        $activeWorkspaceIds = [];

        if (Schema::hasTable('panel_orders')) {
            $totalOrders = (int) DB::table('panel_orders')
                ->where('panel_definition_id', $panelId)
                ->count();

            $pendingOrders = (int) DB::table('panel_orders')
                ->where('panel_definition_id', $panelId)
                ->where('status', 'pending')
                ->where('created_at', '>=', $now->copy()->subHours(24))
                ->count();

            // فضاهایی که آخرین سفارش پرداخت‌شده فعال و منقضی‌نشده‌شان متعلق به این پنل است
            $paidCandidateWsIds = DB::table('panel_orders')
                ->where('panel_definition_id', $panelId)
                ->where('status', 'paid')
                ->where(function ($q) use ($now) {
                    $q->whereNull('ends_at')->orWhere('ends_at', '>', $now);
                })
                ->distinct()
                ->pluck('workspace_id')
                ->all();

            foreach ($paidCandidateWsIds as $wsId) {
                $latestPaid = DB::table('panel_orders')
                    ->where('workspace_id', $wsId)
                    ->where('status', 'paid')
                    ->orderByDesc('id')
                    ->first(['panel_definition_id', 'ends_at']);

                if ($latestPaid && (int) $latestPaid->panel_definition_id === $panelId) {
                    $notExpired = $latestPaid->ends_at === null || strtotime((string) $latestPaid->ends_at) > $now->timestamp;
                    if ($notExpired) {
                        $activeWorkspaceIds[(int) $wsId] = true;
                    }
                }
            }
        }

        // بررسی فضاهایی که مستقیماً روی core_plan_id این پنل هستند و اشتراک منقضی‌شده ندارند
        if ($corePlanId > 0 && Schema::hasTable('core_workspaces')) {
            $wsOnPlan = DB::table('core_workspaces')
                ->where('plan_id', $corePlanId)
                ->pluck('id')
                ->all();

            foreach ($wsOnPlan as $wsId) {
                $latestPaid = Schema::hasTable('panel_orders')
                    ? DB::table('panel_orders')
                        ->where('workspace_id', $wsId)
                        ->where('panel_definition_id', $panelId)
                        ->where('status', 'paid')
                        ->orderByDesc('id')
                        ->first(['ends_at'])
                    : null;

                if (! $latestPaid || $latestPaid->ends_at === null || strtotime((string) $latestPaid->ends_at) > $now->timestamp) {
                    $activeWorkspaceIds[(int) $wsId] = true;
                }
            }
        }

        $activeSubscribers = count($activeWorkspaceIds);

        return [
            'active_subscribers' => $activeSubscribers,
            'pending_orders' => $pendingOrders,
            'total_orders' => $totalOrders,
            'can_delete' => $activeSubscribers === 0 && $pendingOrders === 0,
        ];
    }
}
