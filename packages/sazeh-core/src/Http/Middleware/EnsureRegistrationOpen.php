<?php
/*
|==========================================================================
| میدل‌ویر مسدودسازی مسیر /register هنگام بسته بودن ثبت‌نام (closed)
|==========================================================================
| مسیر فایل: packages/sazeh-core/src/Http/Middleware/EnsureRegistrationOpen.php
| نام مستعار در SazehCoreServiceProvider: 'sazeh.registration.open'
|--------------------------------------------------------------------------
*/

namespace Sazeh\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Sazeh\Core\Contracts\PlatformSettingsContract;
use Symfony\Component\HttpFoundation\Response;

class EnsureRegistrationOpen
{
    public function handle(Request $request, Closure $next): Response
    {
        $mode = $this->resolveRegistrationModeFromDatabase();

        // همگام‌سازی مقدار runtime برای Viewهایی مثل login.blade.php
        config(['sazeh.registration.mode' => $mode]);

        if ($mode === 'closed' || $mode !== 'public') {
            if (in_array($request->method(), ['GET', 'HEAD', 'POST'], true)) {
                Log::warning('Blocked direct /register access while registration.mode is closed', [
                    'method' => $request->method(),
                    'ip' => $request->ip(),
                    'path' => $request->path(),
                    'mode' => $mode,
                ]);

                if ($request->expectsJson()) {
                    return response()->json([
                        'ok' => false,
                        'code' => 'registration_closed',
                        'message' => 'ثبت‌نام عمومی در حال حاضر بسته است.',
                    ], Response::HTTP_FORBIDDEN);
                }

                abort(Response::HTTP_FORBIDDEN, 'ثبت‌نام عمومی در حال حاضر بسته است.');
            }
        }

        return $next($request);
    }

    /**
     * بررسی مقدار registration.mode مستقیم از دیتابیس (بدون وابستگی اجباری)
     */
    private function resolveRegistrationModeFromDatabase(): string
    {
        try {
            // 1) بررسی جدول platform_settings: کلید صریح registration.mode
            if (Schema::hasTable('platform_settings')) {
                $explicitMode = DB::table('platform_settings')
                    ->where('scope', 'platform')
                    ->whereNull('scope_id')
                    ->where('group_name', 'registration')
                    ->where('setting_key', 'mode')
                    ->value('setting_value');

                if (is_string($explicitMode) && $explicitMode !== '') {
                    return strtolower(trim($explicitMode)) === 'public' ? 'public' : 'closed';
                }

                // 2) بررسی جدول platform_settings: کلید auth.public_registration (سازگار با پنل تنظیمات)
                $publicReg = DB::table('platform_settings')
                    ->where('scope', 'platform')
                    ->whereNull('scope_id')
                    ->where('group_name', 'auth')
                    ->where('setting_key', 'public_registration')
                    ->value('setting_value');

                if ($publicReg !== null) {
                    return filter_var($publicReg, FILTER_VALIDATE_BOOLEAN) ? 'public' : 'closed';
                }
            }

            // 3) بررسی جدول core_settings برای کلید registration.mode
            if (Schema::hasTable('core_settings')) {
                $rawValue = DB::table('core_settings')
                    ->where('scope', 'platform')
                    ->where('key', 'registration.mode')
                    ->value('value');

                if ($rawValue !== null) {
                    $decoded = json_decode((string) $rawValue, true);
                    $modeValue = is_string($decoded) ? $decoded : (string) $rawValue;
                    $normalized = strtolower(trim($modeValue, " \t\n\r\0\x0B\"\'"));

                    if ($normalized !== '') {
                        return $normalized === 'public' ? 'public' : 'closed';
                    }
                }
            }
        } catch (\Throwable) {
            // در صورت خطای موقت دیتابیس، fallback به قرارداد یا config امن ('closed')
        }

        if (interface_exists(PlatformSettingsContract::class) && app()->bound(PlatformSettingsContract::class)) {
            return app(PlatformSettingsContract::class)->registrationMode();
        }

        return (string) config('sazeh.registration.mode', 'closed');
    }
}

/*
|--------------------------------------------------------------------------
| ثبت Middleware و اعمال روی مسیرهای GET و POST /register:
|--------------------------------------------------------------------------
|
| 1) در SazehCoreServiceProvider::boot():
|    $this->app['router']->aliasMiddleware('sazeh.registration.open', \Sazeh\Core\Http\Middleware\EnsureRegistrationOpen::class);
|
| 2) در packages/sazeh-core/routes/auth.php (یا routes/web.php):
|    Route::middleware(['web', 'guest', \Sazeh\Core\Http\Middleware\EnsureRegistrationOpen::class])
|        ->group(function () {
|            Route::get('/register', [RegisterController::class, 'show'])->name('sazeh.register');
|            Route::post('/register', [RegisterController::class, 'store'])->name('sazeh.register.store');
|        });
|
| نکته: در فایل تست لاراول نیز می‌توانید با تغییر auth.public_registration=0 یا registration.mode='closed'
| درخواست GET /register و POST /register را ارسال کرده و assertStatus(403) بگیرید.
*/
