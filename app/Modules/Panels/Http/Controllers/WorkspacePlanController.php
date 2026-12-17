<?php

namespace App\Modules\Panels\Http\Controllers;

use App\Modules\Panels\Models\Panel;
use App\Modules\Panels\Models\PanelOrder;
use App\Modules\Panels\Models\PanelTransaction;
use App\Modules\Panels\Models\PaymentGatewaySetting;
use App\Modules\Panels\Services\GatewayManager;
use App\Modules\Panels\Services\SubscriptionCheckoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Sazeh\Core\Tenancy\CurrentContext;

class WorkspacePlanController extends Controller
{
    public function __construct(
        private readonly CurrentContext $ctx,
        private readonly GatewayManager $gateways,
        private readonly SubscriptionCheckoutService $checkoutService,
    ) {
    }

    public function index(Request $request): View
    {
        $workspace = $this->ctx->workspace();
        $workspaceId = (int) ($workspace?->getKey() ?? 0);

        $panels = Panel::active()->orderBy('sort')->orderBy('id')->get();
        $currentPlanId = $workspaceId > 0 && Schema::hasTable('core_workspaces')
            ? (int) DB::table('core_workspaces')->where('id', $workspaceId)->value('plan_id')
            : 0;

        $activePanel = $panels->firstWhere('core_plan_id', $currentPlanId);
        if (! $activePanel && $currentPlanId > 0) {
            $activePanel = Panel::where('core_plan_id', $currentPlanId)->first();
        }

        $activeOrder = $workspaceId > 0
            ? PanelOrder::with('panel')
                ->where('workspace_id', $workspaceId)
                ->where('status', 'paid')
                ->latest('id')
                ->first()
            : null;

        $capacitySummary = $this->checkoutService->workspaceCapacitySummary($workspaceId, $activePanel, $activeOrder);
        $purchaseConditions = $this->gateways->purchaseConditions();
        $profileStatus = $this->checkoutService->buyerProfileStatus($request->user(), $purchaseConditions);

        $orders = $workspaceId > 0
            ? PanelOrder::with(['panel', 'transactions'])
                ->where('workspace_id', $workspaceId)
                ->latest('id')
                ->limit(15)
                ->get()
            : collect();

        $walletBalance = 0;
        $uid = (int) ($request->user()?->getKey() ?? 0);
        if ($uid > 0 && class_exists(\Sazeh\Core\Services\WalletReferralService::class)) {
            try {
                $wSvc = app()->bound(\Sazeh\Core\Contracts\WalletReferralContract::class)
                    ? app(\Sazeh\Core\Contracts\WalletReferralContract::class)
                    : app(\Sazeh\Core\Services\WalletReferralService::class);
                if (method_exists($wSvc, 'getAvailableBalanceForUser')) {
                    $walletBalance = $wSvc->getAvailableBalanceForUser($uid);
                }
            } catch (\Throwable) {
            }
        }

        return view('panels::workspace.subscribe', [
            'workspace' => $workspace,
            'walletBalance' => $walletBalance,
            'panels' => $panels,
            'currentPlanId' => $currentPlanId,
            'activeOrder' => $activeOrder,
            'capacitySummary' => $capacitySummary,
            'purchaseConditions' => $purchaseConditions,
            'profileStatus' => $profileStatus,
            'orders' => $orders,
            'activeGateways' => $this->gateways->activeGateways(),
            'gatewayTitle' => $this->gateways->activeTitle(),
            'gatewayDriver' => $this->gateways->activeDriver(),
            'currency' => (string) $this->gateways->setting('currency', 'IRT'),
            'vatRate' => (float) $this->gateways->setting('vat_rate', 10),
            'taxMode' => (string) $this->gateways->setting('tax_mode', 'exclusive'),
        ]);
    }

    public function completeProfile(Request $request): JsonResponse|RedirectResponse
    {
        $conditions = $this->gateways->purchaseConditions();
        $data = $request->validate([
            'first_name' => ['required', 'string', 'min:2', 'max:80'],
            'last_name' => ['required', 'string', 'min:2', 'max:80'],
            'mobile' => [$conditions['require_mobile'] ? 'required' : 'nullable', 'string', 'min:10', 'max:20'],
            'national_code' => [$conditions['require_national_code'] ? 'required' : 'nullable', 'string', 'min:10', 'max:12'],
        ], [
            'first_name.required' => 'لطفاً نام خود را وارد کنید.',
            'last_name.required' => 'لطفاً نام خانوادگی خود را وارد کنید.',
            'mobile.required' => 'شماره موبایل الزامی است.',
            'national_code.required' => 'کد ملی ۱۰ رقمی الزامی است.',
        ]);

        $res = $this->checkoutService->updateBuyerProfile($request->user(), $data);
        $updatedUser = $res['user'] ?? $request->user()->fresh();
        $profileStatus = $this->checkoutService->buyerProfileStatus($updatedUser, $conditions);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => $res['ok'] && $profileStatus['complete'],
                'message' => $profileStatus['complete']
                    ? $res['message']
                    : 'لطفاً موارد ناقص را کامل کنید: ' . implode('، ', $profileStatus['missing']),
                'profile_status' => $profileStatus,
            ], $profileStatus['complete'] ? 200 : 422);
        }

        return back()->with($profileStatus['complete'] ? 'success' : 'error', $res['message']);
    }

    public function sendPurchaseOtp(Request $request): JsonResponse
    {
        $workspace = $this->ctx->workspace();
        if (! $workspace) {
            return response()->json(['ok' => false, 'message' => 'فضای کاری فعال یافت نشد.'], 422);
        }

        $conditions = $this->gateways->purchaseConditions();
        $profileStatus = $this->checkoutService->buyerProfileStatus($request->user(), $conditions);
        if (! $profileStatus['complete']) {
            return response()->json([
                'ok' => false,
                'code' => 'incomplete_profile',
                'message' => 'ابتدا مشخصات فردی خود را کامل کنید: ' . implode('، ', $profileStatus['missing']),
                'profile_status' => $profileStatus,
            ], 422);
        }

        $res = $this->checkoutService->sendPurchaseOtp((int) $workspace->getKey(), $request->user(), $conditions);

        return response()->json($res, ($res['ok'] ?? false) ? 200 : 429);
    }

    public function verifyPurchaseOtp(Request $request): JsonResponse
    {
        $workspace = $this->ctx->workspace();
        if (! $workspace) {
            return response()->json(['ok' => false, 'message' => 'فضای کاری فعال یافت نشد.'], 422);
        }

        $data = $request->validate([
            'code' => ['required', 'string', 'min:4', 'max:10'],
        ]);

        $conditions = $this->gateways->purchaseConditions();
        $res = $this->checkoutService->verifyPurchaseOtp(
            (int) $workspace->getKey(),
            (int) $request->user()->getKey(),
            (string) $data['code'],
            $conditions
        );

        return response()->json($res, ($res['ok'] ?? false) ? 200 : 422);
    }

    public function previewPromo(Request $request): JsonResponse
    {
        $data = $request->validate([
            'panel_id' => ['required', 'integer', 'exists:panel_definitions,id'],
            'months_count' => ['nullable', 'integer', 'min:1', 'max:36'],
            'promo_code' => ['nullable', 'string', 'max:64'],
            'addons' => ['nullable', 'array'],
            'addons.*' => ['nullable', 'integer', 'min:0', 'max:10000'],
        ]);

        $panel = Panel::findOrFail((int) $data['panel_id']);
        $res = $this->checkoutService->previewPromoDiscount(
            $panel,
            (int) ($data['months_count'] ?? 1),
            $data['addons'] ?? [],
            $data['promo_code'] ?? null
        );

        return response()->json($res);
    }

    public function checkout(Request $request, Panel $panel): RedirectResponse
    {
        if (! $panel->is_active) {
            return back()->with('error', 'این پنل در حال حاضر غیرفعال است.');
        }

        $data = $request->validate([
            'months_count' => ['nullable', 'integer', 'min:1', 'max:36'],
            'billing_cycle' => ['nullable', 'in:monthly,yearly'],
            'promo_code' => ['nullable', 'string', 'max:64'],
            'gateway_driver' => ['nullable', 'string', 'max:40'],
            'addons' => ['nullable', 'array'],
            'addons.*' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'accepted_terms' => ['nullable'],
            'purchase_otp_token' => ['nullable', 'string', 'max:100'],
            'use_wallet' => ['nullable', 'boolean'],
        ]);

        $workspace = $this->ctx->workspace();
        if (! $workspace) {
            return back()->with('error', 'فضای کاری فعال یافت نشد.');
        }

        $workspaceId = (int) $workspace->getKey();
        $user = $request->user();
        $userId = (int) $user->getKey();
        $conditions = $this->gateways->purchaseConditions();

        // ۱) کنترل تکمیل مشخصات فردی خریدار (نام، نام خانوادگی، موبایل...)
        $profileStatus = $this->checkoutService->buyerProfileStatus($user, $conditions);
        if (! $profileStatus['complete']) {
            return back()->with('error', 'پیش از خرید پنل، تکمیل مشخصات فردی (' . implode('، ', $profileStatus['missing']) . ') الزامی است.');
        }

        // ۲) کنترل پذیرش قوانین و شرایط خرید پنل
        if (! empty($conditions['require_terms_acceptance']) && ! $request->boolean('accepted_terms')) {
            return back()->with('error', 'برای خرید پنل باید شرایط و قوانین خرید را مطالعه و تایید کنید.');
        }

        // ۳) کنترل تایید کد یک‌بارمصرف (OTP) هنگام خرید
        if (! empty($conditions['require_purchase_otp'])) {
            $token = (string) ($data['purchase_otp_token'] ?? '');
            if (! $this->checkoutService->consumePurchaseOtpToken($workspaceId, $userId, $token)) {
                return back()->with('error', 'تایید کد یک‌بارمصرف (OTP) برای این خرید الزامی یا منقضی شده است.');
            }
        }

        $billingCycle = (string) ($data['billing_cycle'] ?? 'monthly');
        $monthsCount = isset($data['months_count']) && (int) $data['months_count'] > 0
            ? (int) $data['months_count']
            : ($billingCycle === 'yearly' ? 12 : 1);

        $res = $this->checkoutService->startCheckout(
            workspaceId: $workspaceId,
            userId: $userId,
            panel: $panel,
            billingCycle: $billingCycle,
            promoCode: $data['promo_code'] ?? null,
            gatewayDriver: $data['gateway_driver'] ?? null,
            customerMeta: [
                'email' => $user->email ?? null,
                'mobile' => $user->mobile ?? null,
            ],
            selectedAddonsInput: $data['addons'] ?? [],
            monthsCount: $monthsCount,
            useWallet: $request->boolean('use_wallet')
        );

        if (! $res['ok'] || empty($res['redirect_url'])) {
            return back()->with('error', $res['message'] ?? 'خطا در شروع فرآیند پرداخت.');
        }

        if ($res['message']) {
            return redirect()->to($res['redirect_url'])->with('success', $res['message']);
        }

        return redirect()->away($res['redirect_url']);
    }

    public function retryOrder(Request $request, PanelOrder $order): RedirectResponse
    {
        $workspace = $this->ctx->workspace();
        if (! $workspace) {
            return back()->with('error', 'فضای کاری فعال یافت نشد.');
        }

        $conditions = $this->gateways->purchaseConditions();
        $profileStatus = $this->checkoutService->buyerProfileStatus($request->user(), $conditions);
        if (! $profileStatus['complete']) {
            return back()->with('error', 'ابتدا مشخصات فردی خود را تکمیل کنید: ' . implode('، ', $profileStatus['missing']));
        }

        $res = $this->checkoutService->retryOrder(
            $order,
            (int) $workspace->getKey(),
            (int) $request->user()->getKey(),
            [
                'email' => $request->user()->email ?? null,
                'mobile' => $request->user()->mobile ?? null,
            ]
        );

        if (! ($res['ok'] ?? false) || empty($res['redirect_url'])) {
            return back()->with('error', $res['message'] ?? 'امکان پرداخت مجدد این سفارش وجود ندارد.');
        }

        if (! empty($res['message'])) {
            return redirect()->to($res['redirect_url'])->with('success', $res['message']);
        }

        return redirect()->away($res['redirect_url']);
    }

    public function showInvoice(Request $request, PanelOrder $order): View
    {
        $workspace = $this->ctx->workspace();
        abort_unless($workspace && (int) $order->workspace_id === (int) $workspace->getKey(), 403);

        $order->load(['panel', 'transactions']);
        $buyer = Schema::hasTable('users')
            ? DB::table('users')->where('id', $order->user_id)->first()
            : $request->user();

        return view('panels::workspace.invoice', [
            'order' => $order,
            'workspace' => $workspace,
            'buyer' => $buyer,
            'brandName' => (string) ($this->gateways->setting('brand_name', config('app.name', 'پلتفرم SaaS')) ?: config('app.name')),
            'currency' => (string) ($order->currency ?: $this->gateways->setting('currency', 'IRT')),
        ]);
    }

    public function showMellatRedirect(Request $request, PanelTransaction $transaction): View
    {
        abort_unless((int) $transaction->user_id === (int) $request->user()->getKey(), 403);

        $refId = (string) ($request->query('ref') ?: $transaction->authority);
        abort_if($refId === '', 404);

        return view('panels::workspace.mellat-redirect', [
            'refId' => $refId,
            'transaction' => $transaction,
        ]);
    }

    public function showSandbox(Request $request, PanelTransaction $transaction): View|RedirectResponse
    {
        abort_unless((int) $transaction->user_id === (int) $request->user()->getKey(), 403);

        if ($transaction->status === 'verified') {
            return redirect()
                ->route('panels.orders.invoice', ['order' => $transaction->order_id])
                ->with('info', 'این تراکنش قبلاً با موفقیت پرداخت شده است.');
        }

        if ($transaction->status === 'failed') {
            return redirect()
                ->route('panels.subscribe.index')
                ->with('error', 'این تراکنش منقضی یا ناموفق شده است. لطفاً سفارش جدیدی ثبت کنید.');
        }

        $order = $transaction->order()->with('panel')->firstOrFail();
        $sandboxRow = Schema::hasTable('payment_gateways')
            ? PaymentGatewaySetting::where('driver', 'sandbox')->first()
            : null;

        return view('panels::workspace.sandbox-gateway', [
            'transaction' => $transaction,
            'order' => $order,
            'gatewayTitle' => $sandboxRow?->title ?: $this->gateways->activeTitle(),
            'merchantId' => $sandboxRow?->merchant_id ?: 'SANDBOX-LOCAL',
            'currency' => (string) $this->gateways->setting('currency', 'IRT'),
        ]);
    }

    public function completeSandbox(Request $request, PanelTransaction $transaction): RedirectResponse
    {
        abort_unless((int) $transaction->user_id === (int) $request->user()->getKey(), 403);

        if ($transaction->status === 'verified') {
            return redirect()
                ->route('panels.orders.invoice', ['order' => $transaction->order_id])
                ->with('info', 'این تراکنش قبلاً تایید و اعمال شده است.');
        }

        if ($transaction->status === 'failed') {
            return redirect()
                ->route('panels.subscribe.index')
                ->with('error', 'این تراکنش قبلاً ناموفق ثبت شده است.');
        }

        $action = $request->input('action') === 'cancel' ? 'NOK' : 'OK';
        $result = $this->checkoutService->verifyAndActivate($transaction, ['Status' => $action]);

        return redirect()
            ->route('panels.subscribe.index')
            ->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function callback(Request $request): RedirectResponse
    {
        $txId = (int) $request->query('tx', 0);
        $sig = (string) $request->query('sig', '');
        $authority = (string) ($request->query('Authority') ?? $request->query('authority') ?? $request->query('trackId') ?? $request->query('token') ?? $request->input('Token') ?? $request->input('RefId') ?? '');

        $transaction = $txId > 0
            ? PanelTransaction::find($txId)
            : ($authority !== '' ? PanelTransaction::where('authority', $authority)->latest('id')->first() : null);

        if (! $transaction) {
            return redirect()->route('panels.subscribe.index')->with('error', 'تراکنش مورد نظر یافت نشد.');
        }

        $authUser = $request->user();
        if ($authUser) {
            abort_unless((int) $transaction->user_id === (int) $authUser->getKey(), 403);
        } elseif (! $this->checkoutService->verifyCallbackSignature($transaction, $sig) && $authority === '') {
            abort(403, 'امضای بازگشت تراکنش نامعتبر است.');
        }

        $result = $this->checkoutService->verifyAndActivate($transaction, $request->all());

        return redirect()
            ->route('panels.subscribe.index')
            ->with($result['ok'] ? 'success' : 'error', $result['message']);
    }
}
