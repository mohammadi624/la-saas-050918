<?php

namespace App\Modules\Panels\Http\Controllers;

use App\Modules\Panels\Models\PaymentGatewaySetting;
use App\Modules\Panels\Services\GatewayManager;
use App\Modules\Panels\Services\UnifiedCheckoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class UnifiedCheckoutController extends Controller
{
    public function __construct(
        private readonly UnifiedCheckoutService $checkout,
        private readonly GatewayManager $gateways,
    ) {
    }

    public function showSandbox(Request $request, string $uuid): View
    {
        $this->checkout->ensureSchema();
        $tx = DB::table('core_payable_transactions')->where('uuid', $uuid)->first();
        abort_if(! $tx, 404);

        $sig = (string) $request->query('sig', '');
        $user = $request->user();
        $userOwnsTx = $user && ! empty($tx->user_id) && (int) $user->getKey() === (int) $tx->user_id;
        abort_unless($userOwnsTx || $this->checkout->verifySignature($uuid, $sig), 403);

        $sandboxRow = Schema::hasTable('payment_gateways')
            ? PaymentGatewaySetting::where('driver', 'sandbox')->first()
            : null;

        return view('panels::workspace.unified-sandbox', [
            'tx' => $tx,
            'sig' => $sig !== '' ? $sig : $this->checkout->signUuid($uuid),
            'gatewayTitle' => $sandboxRow?->title ?: $this->gateways->activeTitle(),
            'merchantId' => $sandboxRow?->merchant_id ?: 'SANDBOX-LOCAL',
            'currency' => (string) $this->gateways->setting('currency', 'IRT'),
        ]);
    }

    public function completeSandbox(Request $request, string $uuid): RedirectResponse
    {
        $this->checkout->ensureSchema();
        $tx = DB::table('core_payable_transactions')->where('uuid', $uuid)->first();
        abort_if(! $tx, 404);

        $sig = (string) ($request->input('sig') ?? $request->query('sig') ?? '');
        $user = $request->user();
        $userOwnsTx = $user && ! empty($tx->user_id) && (int) $user->getKey() === (int) $tx->user_id;
        abort_unless($userOwnsTx || $this->checkout->verifySignature($uuid, $sig), 403);

        $action = $request->input('action') === 'cancel' ? 'NOK' : 'OK';
        $res = $this->checkout->verifyCallback($uuid, ['Status' => $action]);

        return redirect()
            ->to($this->resolveReturnUrl($res['transaction'] ?? $tx))
            ->with(($res['ok'] ?? false) ? 'success' : 'error', $res['message']);
    }

    public function showMellatRedirect(Request $request, string $uuid): View
    {
        $this->checkout->ensureSchema();
        $tx = DB::table('core_payable_transactions')->where('uuid', $uuid)->first();
        abort_if(! $tx, 404);

        $sig = (string) ($request->query('sig') ?? '');
        $user = $request->user();
        $userOwnsTx = $user && ! empty($tx->user_id) && (int) $user->getKey() === (int) $tx->user_id;
        abort_unless($userOwnsTx || $this->checkout->verifySignature($uuid, $sig), 403);

        $refId = trim((string) ($request->query('ref') ?: ($tx->authority ?? '')));
        abort_if($refId === '', 404);

        return view('panels::workspace.mellat-redirect', [
            'refId' => $refId,
            'transaction' => $tx,
        ]);
    }

    public function callback(Request $request): RedirectResponse
    {
        $this->checkout->ensureSchema();
        $uuid = trim((string) ($request->query('uuid') ?? $request->input('uuid') ?? ''));
        $sig = trim((string) ($request->query('sig') ?? $request->input('sig') ?? ''));
        $authority = trim((string) (
            $request->query('Authority')
            ?? $request->query('authority')
            ?? $request->query('trackId')
            ?? $request->query('token')
            ?? $request->input('Authority')
            ?? $request->input('authority')
            ?? $request->input('trackId')
            ?? $request->input('token')
            ?? $request->input('Token')
            ?? $request->input('RefId')
            ?? $request->input('RefNum')
            ?? $request->input('id')
            ?? $request->input('trans_id')
            ?? ''
        ));

        $tx = $uuid !== ''
            ? DB::table('core_payable_transactions')->where('uuid', $uuid)->first()
            : ($authority !== '' ? DB::table('core_payable_transactions')->where('authority', $authority)->orderByDesc('id')->first() : null);

        if (! $tx) {
            return redirect('/')->with('error', 'تراکنش مورد نظر یافت نشد.');
        }

        $user = $request->user();
        $userOwnsTx = $user && ! empty($tx->user_id) && (int) $user->getKey() === (int) $tx->user_id;
        if (! $userOwnsTx && ! $this->checkout->verifySignature((string) $tx->uuid, $sig) && $authority === '') {
            abort(403, 'امضای بازگشت تراکنش نامعتبر است.');
        }

        $res = $this->checkout->verifyCallback((string) $tx->uuid, $request->all());

        return redirect()
            ->to($this->resolveReturnUrl($res['transaction'] ?? $tx))
            ->with(($res['ok'] ?? false) ? 'success' : 'error', $res['message']);
    }

    private function resolveReturnUrl(?object $tx): string
    {
        $meta = ($tx && ! empty($tx->meta)) ? json_decode((string) $tx->meta, true) : [];
        $candidate = is_array($meta) ? trim((string) ($meta['return_url'] ?? '')) : '';
        if ($candidate !== '' && str_starts_with($candidate, '/') && ! str_starts_with($candidate, '//')) {
            return $candidate;
        }

        return '/';
    }
}
