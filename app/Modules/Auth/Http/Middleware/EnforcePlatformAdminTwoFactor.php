<?php

namespace App\Modules\Auth\Http\Middleware;

use App\Modules\Auth\Support\PlatformOwnerAuthService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Sazeh\Core\Tenancy\CurrentContext;

/**
 * گارد سخت‌گیرانه پنل مدیریت:
 * - مهمان‌های مسیر /admin/* را مستقیم به درگاه اختصاصی ورود مالک هدایت می‌کند.
 * - کاربران مالک/ادمین بدون نشست تاییدشده دوعاملی (رمز + کد تایید) را از دسترسی به پنل مدیریت منع می‌کند.
 */
class EnforcePlatformAdminTwoFactor
{
    public function handle(Request $request, Closure $next)
    {
        if (! PlatformOwnerAuthService::shouldEnforceSeparateLogin()) {
            return $next($request);
        }

        $adminPrefix = trim((string) config('sazeh.panels.platform.prefix', 'admin'), '/');
        $path = trim($request->path(), '/');
        $isAdminPath = $adminPrefix !== '' && ($path === $adminPrefix || str_starts_with($path, $adminPrefix . '/'));

        $ctx = app()->bound(CurrentContext::class) ? app(CurrentContext::class) : null;
        $isPlatformContext = $ctx && $ctx->has() && $ctx->panel() === 'platform';

        if (! $isAdminPath && ! $isPlatformContext) {
            return $next($request);
        }

        $loginUrl = Route::has('sazeh.platform.login')
            ? route('sazeh.platform.login')
            : url('/' . PlatformOwnerAuthService::loginPrefix() . '/login');

        if (! Auth::check()) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'احراز هویت مدیریت الزامی است.'], 401);
            }
            if ($request->isMethod('GET') && $request->hasSession()) {
                $request->session()->put('url.intended', $request->fullUrl());
            }

            return redirect()->to($loginUrl);
        }

        $user = Auth::user();
        $isPlatformUser = PlatformOwnerAuthService::hasPlatformPanelAccess($user);

        // اگر کاربر عادی بدون دسترسی پلتفرم است، کنترل RBAC عادی سازه (302 یا 403) پاسخ دهد
        if (! $isPlatformUser && ! $isPlatformContext) {
            return $next($request);
        }

        if ($user && $isPlatformUser && ! PlatformOwnerAuthService::hasValidTwoFactorSession($request, $user)) {
            PlatformOwnerAuthService::clearTwoFactorSession($request);
            if ($ctx) {
                $ctx->forget();
            }
            try {
                Auth::logout();
            } catch (\Throwable) {
                if (method_exists(Auth::guard(), 'forgetUser')) {
                    Auth::guard()->forgetUser();
                }
            }
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'برای دسترسی به پنل مدیریت، ورود دوعاملی (رمز عبور + کد تایید) از درگاه اختصاصی الزامی است.',
                ], 403);
            }

            return redirect()
                ->to($loginUrl)
                ->withErrors(['identifier' => 'برای ورود به پنل مالک، احراز هویت دوعاملی (رمز عبور + کد تایید) از این درگاه الزامی است.']);
        }

        return $next($request);
    }
}
