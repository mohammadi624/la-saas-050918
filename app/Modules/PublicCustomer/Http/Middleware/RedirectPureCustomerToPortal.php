<?php

namespace App\Modules\PublicCustomer\Http\Middleware;

use App\Modules\PublicCustomer\Services\PublicCustomerService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Sazeh\Core\Tenancy\CurrentContext;
use Symfony\Component\HttpFoundation\Response;

class RedirectPureCustomerToPortal
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && Route::has('customer.wallet')) {
            $ctx = app()->bound(CurrentContext::class) ? app(CurrentContext::class) : null;
            $hasCtx = $ctx ? $ctx->available($user)->where('ok', true)->isNotEmpty() : false;
            if (!$hasCtx) {
                $cust = app()->bound(PublicCustomerService::class) ? app(PublicCustomerService::class) : null;
                if ($cust && $cust->canLoginAsPublicCustomer($user)) {
                    return redirect()->route('customer.wallet');
                }
            }
        }

        return $next($request);
    }
}
