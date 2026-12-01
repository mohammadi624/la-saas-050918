<?php

namespace App\Modules\PublicCustomer\Http\Middleware;

use App\Modules\PublicCustomer\Services\PublicCustomerService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class EnsurePublicCustomer
{
    public function __construct(
        private readonly PublicCustomerService $customers,
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (!$user) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'ابتدا وارد حساب کاربری خود شوید.'], 401);
            }

            return redirect()->guest(route('customer.login'));
        }

        if (method_exists($user, 'isActiveIdentity') && !$user->isActiveIdentity()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('customer.login')
                ->withErrors(['identifier' => 'حساب کاربری شما غیرفعال شده است. با پشتیبانی تماس بگیرید.']);
        }

        if (!$this->customers->canLoginAsPublicCustomer($user) && !$this->customers->hasSaaSPanelContext($user)) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'دسترسی مشتری عمومی برای این حساب فعال نیست.'], 403);
            }

            abort(403, 'دسترسی مشتری عمومی در حالت فعلی غیرفعال است یا وضعیت عضویت شما اجازه ورود نمی‌دهد.');
        }

        if (!$this->customers->isPublicCustomerEnabled()) {
            abort(403, 'بخش مشتریان عمومی در تنظیمات پلتفرم غیرفعال شده است.');
        }

        $account = $this->customers->ensureCustomerAccount((int) $user->getAuthIdentifier());
        $hasSaasContext = $this->customers->hasSaaSPanelContext($user);
        $panelsEnabled = $this->customers->isPanelsEnabled() && $this->customers->isMultiTenant();

        $request->attributes->set('sazeh_public_account', $account);
        View::share('sazehCustomerAccount', $account);
        View::share('sazehCustomerHasSaasContext', $hasSaasContext);
        View::share('sazehCustomerCanUpgrade', $panelsEnabled && !$hasSaasContext);
        View::share('sazehCustomerMenuItems', $this->customers->getCustomerMenuItems());

        return $next($request);
    }
}
