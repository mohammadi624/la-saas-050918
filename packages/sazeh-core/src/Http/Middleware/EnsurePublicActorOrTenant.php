<?php

namespace Sazeh\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Sazeh\Core\Support\OperatingModeResolver;
use Symfony\Component\HttpFoundation\Response;

/**
 * تفکیک حساب مشتری/کاربر عمومی (ثبت‌نام موبایل بدون نیاز به خرید پنل) از اعضای پنل Workspace
 */
class EnsurePublicActorOrTenant
{
    public function __construct(
        private readonly OperatingModeResolver $modeResolver,
    ) {
    }

    public function handle(Request $request, Closure $next, string $scope = 'public_customer'): Response
    {
        if ($scope === 'public_customer') {
            if (!$this->modeResolver->allowsPublicCustomers()) {
                abort(403, 'ثبت‌نام و دسترسی مشتری عمومی در تنظیمات حالت بهره‌برداری غیرفعال است.');
            }
            // مشتریان عمومی بدون نیاز به Workspace یا اشتراک پنل به مسیرهای فروشگاه/سفارش/کیف‌پول دسترسی دارند
            return $next($request);
        }

        if ($scope === 'panels_admin' && !$this->modeResolver->isPanelsEnabled()) {
            abort(403, 'فروش پنل اشتراک در حالت بهره‌برداری فعلی پلتفرم غیرفعال شده است.');
        }

        return $next($request);
    }
}
