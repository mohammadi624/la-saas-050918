<?php

namespace Sazeh\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Sazeh\Core\Billing\EntitlementService;
use Sazeh\Core\Tenancy\CurrentContext;
use Symfony\Component\HttpFoundation\Response;

/**
 * میان‌افزار کنترل وضعیت اشتراک فضای کاری (sazeh.subscribed):
 *  - در پنل مدیریت پلتفرم و مسیرهای تمدید/پرداخت/کیف‌پول آزاد است تا خریدار همیشه بتواند تمدید کند.
 *  - در وضعیت read_only فقط درخواست‌های خواندنی (GET/HEAD/OPTIONS) مجاز است.
 *  - در وضعیت expired درخواست مسدود شده و به صفحه تمدید هدایت می‌شود.
 */
class EnsureActiveSubscription
{
    public function __construct(
        private readonly CurrentContext $ctx,
        private readonly EntitlementService $entitlements,
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->ctx->has() || $this->ctx->isPlatform()) {
            return $next($request);
        }

        $workspace = $this->ctx->workspace();
        if (! $workspace) {
            return $next($request);
        }

        $routeName = (string) ($request->route()?->getName() ?? '');
        foreach ([
            'panels.subscribe.',
            'panels.payment.',
            'panels.unified.',
            'sazeh.wallet.',
            'sazeh.context.',
            'customer.',
        ] as $prefix) {
            if ($routeName !== '' && str_starts_with($routeName, $prefix)) {
                return $next($request);
            }
        }
        if (in_array($routeName, ['logout', 'sazeh.login', 'profile.edit', 'profile.update'], true)) {
            return $next($request);
        }

        $sub = $this->entitlements->subscriptionStatus($workspace);
        $request->attributes->set('sazeh_subscription_status', $sub);

        if ($sub['status'] === 'active' || $sub['status'] === 'grace') {
            return $next($request);
        }

        if ($sub['status'] === 'read_only' && in_array(strtoupper($request->method()), ['GET', 'HEAD', 'OPTIONS'], true)) {
            $request->attributes->set('sazeh_read_only', true);
            return $next($request);
        }

        $msg = $sub['message'] ?: 'اشتراک این فضای کاری فعال نیست؛ لطفاً نسبت به تمدید اقدام کنید.';

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => false,
                'code' => 'subscription_' . $sub['status'],
                'message' => $msg,
            ], 402);
        }

        if (Route::has('panels.subscribe.index')) {
            return redirect()->route('panels.subscribe.index')->with('error', $msg);
        }

        abort(402, $msg);
    }
}
