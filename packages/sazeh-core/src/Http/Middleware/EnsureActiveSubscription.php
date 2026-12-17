<?php

namespace Sazeh\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Sazeh\Core\Billing\EntitlementService;
use Sazeh\Core\Tenancy\CurrentContext;
use Symfony\Component\HttpFoundation\Response;

/**
 * میان‌افزار کنترل وضعیت اشتراک فضای کاری و دسترسی افزونه (sazeh.subscribed / sazeh.subscribed:{pluginKey}):
 *  - در پنل مدیریت پلتفرم و مسیرهای تمدید/پرداخت/کیف‌پول آزاد است تا خریدار همیشه بتواند تمدید کند.
 *  - در وضعیت plugin_inactive خطای 404 برمی‌گرداند تا پلاگین غیرفعال بدون حذف داده متوقف شود.
 *  - در وضعیت read_only فقط درخواست‌های خواندنی (GET/HEAD/OPTIONS) مجاز است.
 *  - در وضعیت‌های expired / no_plan / plan_missing_plugin به صفحه خرید/تمدید پنل هدایت می‌شود.
 */
class EnsureActiveSubscription
{
    public function __construct(
        private readonly CurrentContext $ctx,
        private readonly EntitlementService $entitlements,
    ) {
    }

    public function handle(Request $request, Closure $next, ?string $pluginKey = null): Response
    {
        $pluginKey = $pluginKey !== null ? trim($pluginKey) : null;
        if ($pluginKey === '') {
            $pluginKey = null;
        }

        if ($pluginKey !== null && class_exists(\Sazeh\Core\Plugins\PluginManifestService::class)) {
            try {
                if (app()->bound(\Sazeh\Core\Plugins\PluginManifestService::class)
                    && ! app(\Sazeh\Core\Plugins\PluginManifestService::class)->isActive($pluginKey)) {
                    $msg = 'این افزونه در حال حاضر توسط مدیر پلتفرم غیرفعال است.';
                    if ($request->expectsJson()) {
                        return response()->json(['ok' => false, 'code' => 'plugin_inactive', 'message' => $msg], 404);
                    }
                    abort(404, $msg);
                }
            } catch (\Throwable $e) {
                if ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) {
                    throw $e;
                }
            }
        }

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

        if ($pluginKey !== null && method_exists($this->entitlements, 'subscriptionAccess')) {
            $access = $this->entitlements->subscriptionAccess($workspace, $pluginKey);
            $request->attributes->set('sazeh_plugin_access', $access);

            if ($access['code'] === 'plugin_inactive') {
                if ($request->expectsJson()) {
                    return response()->json(['ok' => false, 'code' => 'plugin_inactive', 'message' => $access['message']], 404);
                }
                abort(404, $access['message']);
            }

            if ($access['code'] === 'plan_missing_plugin' || $access['code'] === 'no_plan') {
                if ($request->expectsJson()) {
                    return response()->json(['ok' => false, 'code' => $access['code'], 'message' => $access['message']], 403);
                }
                if (Route::has('panels.subscribe.index')) {
                    return redirect()->route('panels.subscribe.index')->with('error', $access['message']);
                }
                abort(403, $access['message']);
            }
        }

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
