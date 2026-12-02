<?php

namespace Sazeh\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Sazeh\Core\Seo\SeoManager;
use Symfony\Component\HttpFoundation\Response;

/**
 * اعمال خودکار هدر X-Robots-Tag: noindex, nofollow روی پنل‌ها، مسیرهای خصوصی و زمان غیرفعال بودن ایندکس سایت.
 */
final class ApplySeoHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        try {
            if (app()->bound(SeoManager::class)) {
                /** @var SeoManager $seo */
                $seo = app(SeoManager::class);
                if (! $seo->allowsIndexing() || $seo->isPrivatePath($request->path())) {
                    if (! $response->headers->has('X-Robots-Tag')) {
                        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
                    }
                }
            }
        } catch (\Throwable) {
        }

        return $response;
    }
}
