<?php

namespace App\Plugins\RealEstate\Http\Controllers;

use App\Modules\Panels\Services\UnifiedCheckoutService;
use App\Plugins\RealEstate\Models\SamplePayableItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Sazeh\Core\Billing\EntitlementService;
use Sazeh\Core\Context\CurrentContext;
use Sazeh\Core\Contracts\PlatformSettingsContract;

class RealEstateController extends Controller
{
    public function home(PlatformSettingsContract $settings): View
    {
        $enabled = filter_var($settings->get('plugin_real_estate', 'enabled', true), FILTER_VALIDATE_BOOLEAN);

        return view('plugin_real_estate::home', [
            'title' => 'سامانه املاک هوشمند',
            'enabled' => $enabled,
        ]);
    }

    public function workspace(CurrentContext $ctx, EntitlementService $entitlements): View
    {
        $ws = $ctx->workspace();
        $quota = $ws ? $entitlements->quota($ws, 'real_estate_max_items', 20) : 20;
        $subStatus = $ws ? $entitlements->subscriptionStatus($ws) : ['status' => 'active', 'days_left' => null];

        return view('plugin_real_estate::workspace', [
            'title' => 'سامانه املاک هوشمند',
            'workspace' => $ws,
            'quota' => $quota,
            'subStatus' => $subStatus,
        ]);
    }

    public function createSampleCheckout(
        Request $request,
        CurrentContext $ctx,
        EntitlementService $entitlements,
        UnifiedCheckoutService $checkout,
        PlatformSettingsContract $settings
    ): RedirectResponse {
        $ws = $ctx->workspace();
        if ($ws && ! $entitlements->withinQuota($ws, 'real_estate_max_items', 0, 1)) {
            return back()->with('error', 'سهمیه پلن شما برای سامانه املاک هوشمند پر شده است.');
        }

        $fee = max(1000, (int) $settings->get('plugin_real_estate', 'featured_fee_minor', 50000));
        $payable = new SamplePayableItem(
            id: 'sample-' . time(),
            workspaceId: $ws?->getKey(),
            userId: $request->user()?->getKey(),
            amountMinor: $fee,
            title: 'تراکنش نمونه سامانه املاک هوشمند'
        );

        $init = $checkout->initiatePayment($payable, [
            'use_wallet' => $request->boolean('use_wallet'),
            'coupon_code' => (string) $request->input('coupon_code', ''),
        ]);

        if (! empty($init['redirect_url'])) {
            return redirect()->to((string) $init['redirect_url']);
        }

        return back()->with(! empty($init['ok']) ? 'success' : 'error', (string) ($init['message'] ?? 'انجام شد.'));
    }
}