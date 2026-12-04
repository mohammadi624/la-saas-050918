<?php

namespace Saas\PlatformConfig;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Saas\PlatformConfig\Adapters\PlatformSettingsAdapter;
use Saas\PlatformConfig\Services\BillingCalculatorService;
use Saas\PlatformConfig\Services\RegistrationPolicyService;
use Saas\PlatformConfig\Services\SettingsService;
use Sazeh\Core\Contracts\PlatformSettingsContract;

class PlatformConfigServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/platform-config.php', 'platform-config');

        $this->app->singleton(SettingsService::class);
        $this->app->singleton(RegistrationPolicyService::class);
        $this->app->singleton(BillingCalculatorService::class);

        // گام ۱: پیاده‌سازی قرارداد هسته در ماژول تنظیمات (Dependency Inversion)
        if (interface_exists(PlatformSettingsContract::class)) {
            $this->app->singleton(PlatformSettingsContract::class, PlatformSettingsAdapter::class);
        }

        // هسته پایلوت: ثبت خودکار سرویس کیف پول/معرف و تعیین‌کننده حالت بهره‌برداری
        if (interface_exists(\Sazeh\Core\Contracts\WalletReferralContract::class)
            && class_exists(\Sazeh\Core\Services\WalletReferralService::class)) {
            $this->app->singleton(
                \Sazeh\Core\Contracts\WalletReferralContract::class,
                \Sazeh\Core\Services\WalletReferralService::class
            );
        }
        if (class_exists(\Sazeh\Core\Support\OperatingModeResolver::class)) {
            $this->app->singleton(\Sazeh\Core\Support\OperatingModeResolver::class);
        }

        if (file_exists(base_path('app/Modules/PublicCustomer/Services/PublicCustomerService.php'))
            && !class_exists(\App\Modules\PublicCustomer\Services\PublicCustomerService::class)) {
            require_once base_path('app/Modules/PublicCustomer/Services/PublicCustomerService.php');
        }
        if (class_exists(\App\Modules\PublicCustomer\Services\PublicCustomerService::class)) {
            $this->app->singleton(\App\Modules\PublicCustomer\Services\PublicCustomerService::class);
        }

        if (file_exists(base_path('app/Modules/Media/Services/MediaService.php'))
            && !class_exists(\App\Modules\Media\Services\MediaService::class)) {
            require_once base_path('app/Modules/Media/Services/MediaService.php');
        }
        if (class_exists(\App\Modules\Media\Services\MediaService::class)) {
            $this->app->singleton(\App\Modules\Media\Services\MediaService::class);
        }

        foreach ([
            'packages/sazeh-core/src/Tenancy/Concerns/BelongsToWorkspace.php' => \Sazeh\Core\Tenancy\Concerns\BelongsToWorkspace::class,
            'packages/sazeh-core/src/Contracts/ManifestAwarePluginContract.php' => \Sazeh\Core\Contracts\ManifestAwarePluginContract::class,
            'packages/sazeh-core/src/Events/EventBusService.php' => \Sazeh\Core\Events\EventBusService::class,
            'packages/sazeh-core/src/Support/FeatureFlagService.php' => \Sazeh\Core\Support\FeatureFlagService::class,
            'app/Modules/Licensing/Services/LicenseManagerService.php' => \App\Modules\Licensing\Services\LicenseManagerService::class,
            'app/Modules/Licensing/Http/Controllers/AdminLicenseController.php' => \App\Modules\Licensing\Http\Controllers\AdminLicenseController::class,
            'app/Modules/Api/Http/Controllers/ApiV1Controller.php' => \App\Modules\Api\Http\Controllers\ApiV1Controller::class,
            'packages/sazeh-core/src/Plugins/DomainPluginRegistry.php' => \Sazeh\Core\Plugins\DomainPluginRegistry::class,
            'packages/sazeh-core/src/Http/Middleware/EnsureActiveSubscription.php' => \Sazeh\Core\Http\Middleware\EnsureActiveSubscription::class,
            'app/Modules/Panels/Services/CouponService.php' => \App\Modules\Panels\Services\CouponService::class,
            'app/Modules/Panels/Services/UnifiedCheckoutService.php' => \App\Modules\Panels\Services\UnifiedCheckoutService::class,
            'packages/sazeh-core/src/Seo/SeoManager.php' => \Sazeh\Core\Seo\SeoManager::class,
            'packages/sazeh-core/src/Seo/SitemapRegistry.php' => \Sazeh\Core\Seo\SitemapRegistry::class,
            'packages/sazeh-core/src/Http/Middleware/ApplySeoHeaders.php' => \Sazeh\Core\Http\Middleware\ApplySeoHeaders::class,
            'app/Modules/Seo/Http/Controllers/SeoController.php' => \App\Modules\Seo\Http\Controllers\SeoController::class,
            'packages/sazeh-core/src/Plugins/PluginManifestService.php' => \Sazeh\Core\Plugins\PluginManifestService::class,
            'packages/sazeh-core/src/Plugins/HomeResolverService.php' => \Sazeh\Core\Plugins\HomeResolverService::class,
            'app/Modules/Plugins/Http/Controllers/HomeController.php' => \App\Modules\Plugins\Http\Controllers\HomeController::class,
            'app/Modules/Notifications/Services/SmsManager.php' => \App\Modules\Notifications\Services\SmsManager::class,
            'app/Modules/Notifications/Services/NotificationService.php' => \App\Modules\Notifications\Services\NotificationService::class,
            'app/Modules/Notifications/Http/Controllers/NotificationCenterController.php' => \App\Modules\Notifications\Http\Controllers\NotificationCenterController::class,
            'app/Modules/Notifications/Console/CheckExpiringSubscriptionsCommand.php' => \App\Modules\Notifications\Console\CheckExpiringSubscriptionsCommand::class,
            'app/Modules/Plugins/Http/Controllers/AdminPluginsController.php' => \App\Modules\Plugins\Http\Controllers\AdminPluginsController::class,
            'app/Modules/Plugins/Console/MakePluginCommand.php' => \App\Modules\Plugins\Console\MakePluginCommand::class,
        ] as $rel => $cls) {
            $file = base_path($rel);
            if (file_exists($file) && ! class_exists($cls) && ! interface_exists($cls) && ! trait_exists($cls)) {
                require_once $file;
            }
        }
        if (class_exists(\Sazeh\Core\Plugins\DomainPluginRegistry::class)
            && ! $this->app->bound(\Sazeh\Core\Plugins\DomainPluginRegistry::class)) {
            $this->app->singleton(\Sazeh\Core\Plugins\DomainPluginRegistry::class);
        }
        if (class_exists(\App\Modules\Panels\Services\CouponService::class)) {
            $this->app->singleton(\App\Modules\Panels\Services\CouponService::class);
        }
        if (class_exists(\App\Modules\Panels\Services\UnifiedCheckoutService::class)) {
            $this->app->singleton(\App\Modules\Panels\Services\UnifiedCheckoutService::class);
        }
        if (class_exists(\Sazeh\Core\Events\EventBusService::class)
            && ! $this->app->bound(\Sazeh\Core\Events\EventBusService::class)) {
            $this->app->singleton(\Sazeh\Core\Events\EventBusService::class);
        }
        if (class_exists(\Sazeh\Core\Support\FeatureFlagService::class)
            && ! $this->app->bound(\Sazeh\Core\Support\FeatureFlagService::class)) {
            $this->app->singleton(\Sazeh\Core\Support\FeatureFlagService::class);
        }
        if (class_exists(\App\Modules\Licensing\Services\LicenseManagerService::class)
            && ! $this->app->bound(\App\Modules\Licensing\Services\LicenseManagerService::class)) {
            $this->app->singleton(\App\Modules\Licensing\Services\LicenseManagerService::class);
        }
        if (class_exists(\Sazeh\Core\Plugins\PluginManifestService::class)
            && ! $this->app->bound(\Sazeh\Core\Plugins\PluginManifestService::class)) {
            $this->app->singleton(\Sazeh\Core\Plugins\PluginManifestService::class);
        }
        if (class_exists(\Sazeh\Core\Seo\SitemapRegistry::class)
            && ! $this->app->bound(\Sazeh\Core\Seo\SitemapRegistry::class)) {
            $this->app->singleton(\Sazeh\Core\Seo\SitemapRegistry::class);
        }
        if (class_exists(\Sazeh\Core\Seo\SeoManager::class)
            && ! $this->app->bound(\Sazeh\Core\Seo\SeoManager::class)) {
            $this->app->scoped(\Sazeh\Core\Seo\SeoManager::class);
        }
        if (class_exists(\Sazeh\Core\Plugins\HomeResolverService::class)
            && ! $this->app->bound(\Sazeh\Core\Plugins\HomeResolverService::class)) {
            $this->app->singleton(\Sazeh\Core\Plugins\HomeResolverService::class);
        }
        if (class_exists(\App\Modules\Notifications\Services\SmsManager::class)) {
            $this->app->singleton(\App\Modules\Notifications\Services\SmsManager::class);
            if (interface_exists(\Sazeh\Core\Sms\SmsGateway::class)) {
                $this->app->singleton(
                    \Sazeh\Core\Sms\SmsGateway::class,
                    \App\Modules\Notifications\Services\SmsManager::class
                );
            }
        }
        if (class_exists(\App\Modules\Notifications\Services\NotificationService::class)) {
            $this->app->singleton(\App\Modules\Notifications\Services\NotificationService::class);
        }

        $this->discoverLocalPlugins();
        $this->appendPilotModulesConfig();
    }

    public function boot(): void
    {
        $this->ensurePilotCoreConfigGroups();
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
        $this->loadRoutesFrom(__DIR__ . '/../routes/admin.php');
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'platform-config');
        $moduleViews = base_path('app/Modules/platform-settings/resources/views');
        if (is_dir($moduleViews)) {
            try {
                $viewFactory = $this->app->make('view');
                if (method_exists($viewFactory, 'prependNamespace')) {
                    $viewFactory->prependNamespace('platform-config', $moduleViews);
                }
            } catch (\Throwable) {
            }
        }
        $this->ensureReferralRegistrationPolicy();
        $this->bootContactModule();
        $this->bootAuthModule();
        $this->bootPublicCustomerModule();
        $this->bootWalletModule();
        $this->bootBackupModule();
        $this->bootMediaModule();
        $this->bootPilotFoundation();
        $this->syncPilotModuleMenusToCoreMenuItems();

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/platform-config.php' => config_path('platform-config.php'),
            ], 'platform-config-config');

            $this->publishes([
                __DIR__ . '/../database/migrations' => database_path('migrations'),
            ], 'platform-config-migrations');

            $this->publishes([
                __DIR__ . '/../resources/views' => resource_path('views/vendor/platform-config'),
            ], 'platform-config-views');
        }

        $this->syncSazehAuthConfig();
    }

    private function bootAuthModule(): void
    {
        $bridgeFile = base_path('app/Modules/Auth/Support/SazehAuthBridge.php');
        if (file_exists($bridgeFile) && !class_exists(\App\Modules\Auth\Support\SazehAuthBridge::class)) {
            require_once $bridgeFile;
        }

        $captchaControllerFile = base_path('app/Modules/Auth/Http/Controllers/CaptchaController.php');
        if (file_exists($captchaControllerFile) && !class_exists(\App\Modules\Auth\Http\Controllers\CaptchaController::class)) {
            require_once $captchaControllerFile;
        }

        $captchaMiddlewareFile = base_path('app/Modules/Auth/Http/Middleware/VerifyLoginCaptcha.php');
        if (file_exists($captchaMiddlewareFile) && !class_exists(\App\Modules\Auth\Http\Middleware\VerifyLoginCaptcha::class)) {
            require_once $captchaMiddlewareFile;
        }

        $csrfMiddlewareFile = base_path('app/Modules/Auth/Http/Middleware/RefreshCsrfAndHandleContext.php');
        if (file_exists($csrfMiddlewareFile) && !class_exists(\App\Modules\Auth\Http\Middleware\RefreshCsrfAndHandleContext::class)) {
            require_once $csrfMiddlewareFile;
        }

        $controllerFile = base_path('app/Modules/Auth/Http/Controllers/PasswordRecoveryController.php');
        if (file_exists($controllerFile) && !class_exists(\App\Modules\Auth\Http\Controllers\PasswordRecoveryController::class)) {
            require_once $controllerFile;
        }

        $regControllerFile = base_path('app/Modules/Auth/Http/Controllers/RegistrationVerificationController.php');
        if (file_exists($regControllerFile) && !class_exists(\App\Modules\Auth\Http\Controllers\RegistrationVerificationController::class)) {
            require_once $regControllerFile;
        }

        $regOtpMiddlewareFile = base_path('app/Modules/Auth/Http/Middleware/VerifyRegistrationCode.php');
        if (file_exists($regOtpMiddlewareFile) && !class_exists(\App\Modules\Auth\Http\Middleware\VerifyRegistrationCode::class)) {
            require_once $regOtpMiddlewareFile;
        }
        $platformOwnerServiceFile = base_path('app/Modules/Auth/Support/PlatformOwnerAuthService.php');
        if (file_exists($platformOwnerServiceFile) && !class_exists(\App\Modules\Auth\Support\PlatformOwnerAuthService::class)) {
            require_once $platformOwnerServiceFile;
        }
        $platformOwnerControllerFile = base_path('app/Modules/Auth/Http/Controllers/PlatformOwnerAuthController.php');
        if (file_exists($platformOwnerControllerFile) && !class_exists(\App\Modules\Auth\Http\Controllers\PlatformOwnerAuthController::class)) {
            require_once $platformOwnerControllerFile;
        }
        $platformOwner2faMwFile = base_path('app/Modules/Auth/Http/Middleware/EnforcePlatformAdminTwoFactor.php');
        if (file_exists($platformOwner2faMwFile) && !class_exists(\App\Modules\Auth\Http\Middleware\EnforcePlatformAdminTwoFactor::class)) {
            require_once $platformOwner2faMwFile;
        }

        try {
            if ($this->app->bound('router')) {
                $router = $this->app['router'];
                if (class_exists(\App\Modules\Auth\Http\Middleware\RefreshCsrfAndHandleContext::class) && method_exists($router, 'getMiddlewareGroups')) {
                    $csrfMw = \App\Modules\Auth\Http\Middleware\RefreshCsrfAndHandleContext::class;
                    $groups = $router->getMiddlewareGroups();
                    $webGroup = $groups['web'] ?? [];
                    if (is_array($webGroup) && !in_array($csrfMw, $webGroup, true)) {
                        $inserted = false;
                        $updated = [];
                        foreach ($webGroup as $mw) {
                            if (is_string($mw) && (str_contains($mw, 'ValidateCsrfToken') || str_contains($mw, 'VerifyCsrfToken'))) {
                                $updated[] = $csrfMw;
                                $inserted = true;
                            }
                            $updated[] = $mw;
                        }
                        if (!$inserted) {
                            $updated[] = $csrfMw;
                        }
                        $router->middlewareGroup('web', $updated);
                    }
                }
                if (class_exists(\App\Modules\Auth\Http\Middleware\VerifyLoginCaptcha::class)) {
                    $router->pushMiddlewareToGroup(
                        'web',
                        \App\Modules\Auth\Http\Middleware\VerifyLoginCaptcha::class
                    );
                }
                if (class_exists(\App\Modules\Auth\Http\Middleware\VerifyRegistrationCode::class)) {
                    $router->pushMiddlewareToGroup(
                        'web',
                        \App\Modules\Auth\Http\Middleware\VerifyRegistrationCode::class
                    );
                }
                if (class_exists(\App\Modules\Auth\Http\Middleware\EnforcePlatformAdminTwoFactor::class)) {
                    $twoFactorMw = \App\Modules\Auth\Http\Middleware\EnforcePlatformAdminTwoFactor::class;
                    $router->pushMiddlewareToGroup('web', $twoFactorMw);
                    if (method_exists($router, 'prependMiddlewareToGroup')) {
                        $router->prependMiddlewareToGroup('sazeh', $twoFactorMw);
                    } else {
                        $router->pushMiddlewareToGroup('sazeh', $twoFactorMw);
                    }
                }
            }
        } catch (\Throwable) {
        }

        try {
            $handler = $this->app->make(\Illuminate\Contracts\Debug\ExceptionHandler::class);
            if (is_object($handler) && method_exists($handler, 'renderable')) {
                $handler->renderable(function (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e, \Illuminate\Http\Request $request) {
                    if ($e->getStatusCode() !== 419) {
                        return null;
                    }
                    if ($request->expectsJson()) {
                        return response()->json([
                            'ok' => false,
                            'message' => 'نشست امنیتی منقضی شده است؛ لطفاً صفحه را تازه‌سازی کنید.',
                        ], 419);
                    }
                    $path = trim($request->path(), '/');
                    if ($path === 'logout') {
                        try {
                            \Illuminate\Support\Facades\Auth::logout();
                            if ($request->hasSession()) {
                                $request->session()->invalidate();
                                $request->session()->regenerateToken();
                            }
                        } catch (\Throwable) {
                        }
                        return redirect('/login')->with('status', 'با موفقیت خارج شدید.');
                    }
                    if ($path === 'context' && !\Illuminate\Support\Facades\Auth::check()) {
                        return redirect('/login')->with('status', 'نشست شما منقضی شده است؛ لطفاً دوباره وارد شوید.');
                    }
                    return redirect()->back()->with('status', 'توکن امنیتی صفحه به‌روزرسانی شد؛ لطفاً مجدداً اقدام کنید.');
                });
            }
        } catch (\Throwable) {
        }

        $sazehCoreViews = base_path('packages/sazeh-core/resources/views');
        if (is_dir($sazehCoreViews)) {
            try {
                $viewFactory = $this->app->make('view');
                if (method_exists($viewFactory, 'prependNamespace')) {
                    $viewFactory->prependNamespace('sazeh', $sazehCoreViews);
                }
            } catch (\Throwable) {
            }
        }

        $authViews = base_path('app/Modules/Auth/views');
        if (is_dir($authViews)) {
            $this->loadViewsFrom($authViews, 'sazeh-auth');
            try {
                $viewFactory = $this->app->make('view');
                if (method_exists($viewFactory, 'prependNamespace')) {
                    $viewFactory->prependNamespace('sazeh', $authViews);
                }
                $finder = $viewFactory->getFinder();
                if (method_exists($finder, 'prependLocation')) {
                    $finder->prependLocation($authViews);
                }
            } catch (\Throwable) {
            }
        }

        $authRoutes = base_path('app/Modules/Auth/routes.php');
        if (file_exists($authRoutes) && !\Illuminate\Support\Facades\Route::has('auth.password.request')) {
            $this->loadRoutesFrom($authRoutes);
        }
    }

    private function ensureReferralRegistrationPolicy(): void
    {
        if ($this->app->runningInConsole() && !$this->app->runningUnitTests()) {
            return;
        }
        try {
            if (Schema::hasTable('registration_field_policies')) {
                $exists = \Illuminate\Support\Facades\DB::table('registration_field_policies')
                    ->where('field_key', 'referral_code')
                    ->exists();
                if (!$exists) {
                    $maxSort = (int) (\Illuminate\Support\Facades\DB::table('registration_field_policies')->max('sort_order') ?? 11);
                    \Illuminate\Support\Facades\DB::table('registration_field_policies')->insert([
                        'field_key' => 'referral_code',
                        'field_label' => 'کد معرف',
                        'state' => 'optional',
                        'sort_order' => $maxSort + 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        } catch (\Throwable) {
        }
    }

    private function bootPublicCustomerModule(): void
    {
        foreach ([
            'app/Modules/PublicCustomer/Services/PublicCustomerService.php' => \App\Modules\PublicCustomer\Services\PublicCustomerService::class,
            'app/Modules/PublicCustomer/Http/Middleware/EnsurePublicCustomer.php' => \App\Modules\PublicCustomer\Http\Middleware\EnsurePublicCustomer::class,
            'app/Modules/PublicCustomer/Http/Middleware/RedirectPureCustomerToPortal.php' => \App\Modules\PublicCustomer\Http\Middleware\RedirectPureCustomerToPortal::class,
            'app/Modules/PublicCustomer/Http/Controllers/CustomerAuthController.php' => \App\Modules\PublicCustomer\Http\Controllers\CustomerAuthController::class,
            'app/Modules/PublicCustomer/Http/Controllers/CustomerPortalController.php' => \App\Modules\PublicCustomer\Http\Controllers\CustomerPortalController::class,
            'app/Modules/PublicCustomer/Http/Controllers/AdminPublicCustomerController.php' => \App\Modules\PublicCustomer\Http\Controllers\AdminPublicCustomerController::class,
        ] as $rel => $cls) {
            $file = base_path($rel);
            if (file_exists($file) && !class_exists($cls)) {
                require_once $file;
            }
        }

        if (class_exists(\App\Modules\PublicCustomer\Services\PublicCustomerService::class)
            && !$this->app->bound(\App\Modules\PublicCustomer\Services\PublicCustomerService::class)) {
            $this->app->singleton(\App\Modules\PublicCustomer\Services\PublicCustomerService::class);
        }

        try {
            if ($this->app->bound('router') && class_exists(\App\Modules\PublicCustomer\Http\Middleware\EnsurePublicCustomer::class)) {
                $this->app['router']->aliasMiddleware(
                    'sazeh.public_customer',
                    \App\Modules\PublicCustomer\Http\Middleware\EnsurePublicCustomer::class
                );
            }
        } catch (\Throwable) {
        }

        $customerViews = base_path('app/Modules/PublicCustomer/views');
        if (is_dir($customerViews)) {
            $this->loadViewsFrom($customerViews, 'public-customer');
        }

        $customerRoutes = base_path('app/Modules/PublicCustomer/routes.php');
        if (file_exists($customerRoutes) && !\Illuminate\Support\Facades\Route::has('customer.dashboard')) {
            $this->loadRoutesFrom($customerRoutes);
        }
    }

    private function bootBackupModule(): void
    {
        foreach ([
            'app/Modules/Backup/Services/BackupService.php' => \App\Modules\Backup\Services\BackupService::class,
            'app/Modules/Backup/Console/SazehBackupCommand.php' => \App\Modules\Backup\Console\SazehBackupCommand::class,
            'app/Modules/Backup/Http/Controllers/BackupController.php' => \App\Modules\Backup\Http\Controllers\BackupController::class,
            'app/Modules/Backup/Http/Controllers/AdminBackupController.php' => \App\Modules\Backup\Http\Controllers\AdminBackupController::class,
        ] as $rel => $cls) {
            $file = base_path($rel);
            if (file_exists($file) && !class_exists($cls)) {
                require_once $file;
            }
        }

        if (class_exists(\App\Modules\Backup\Services\BackupService::class) && !$this->app->bound(\App\Modules\Backup\Services\BackupService::class)) {
            $this->app->singleton(\App\Modules\Backup\Services\BackupService::class);
        }

        $backupViews = base_path('app/Modules/Backup/views');
        if (is_dir($backupViews)) {
            $this->loadViewsFrom($backupViews, 'backup');
        }

        $backupRoutes = base_path('app/Modules/Backup/routes.php');
        if (file_exists($backupRoutes) && !\Illuminate\Support\Facades\Route::has('sazeh.backup.index')) {
            $this->loadRoutesFrom($backupRoutes);
        }

        if ($this->app->runningInConsole() && class_exists(\App\Modules\Backup\Console\SazehBackupCommand::class)) {
            $this->commands([\App\Modules\Backup\Console\SazehBackupCommand::class]);
        }
    }

    private function bootMediaModule(): void
    {
        foreach ([
            'app/Modules/Media/Services/MediaService.php' => \App\Modules\Media\Services\MediaService::class,
            'app/Modules/Media/Jobs/ProcessMediaUploadJob.php' => \App\Modules\Media\Jobs\ProcessMediaUploadJob::class,
            'app/Modules/Backup/Jobs/RunScheduledBackupJob.php' => \App\Modules\Backup\Jobs\RunScheduledBackupJob::class,
            'app/Modules/Media/Console/SazehVerifyCommand.php' => \App\Modules\Media\Console\SazehVerifyCommand::class,
            'app/Modules/Media/Http/Controllers/MediaController.php' => \App\Modules\Media\Http\Controllers\MediaController::class,
            'app/Modules/Media/Http/Controllers/AdminMediaController.php' => \App\Modules\Media\Http\Controllers\AdminMediaController::class,
        ] as $rel => $cls) {
            $file = base_path($rel);
            if (file_exists($file) && !class_exists($cls)) {
                require_once $file;
            }
        }

        if (class_exists(\App\Modules\Media\Services\MediaService::class) && !$this->app->bound(\App\Modules\Media\Services\MediaService::class)) {
            $this->app->singleton(\App\Modules\Media\Services\MediaService::class);
        }

        $mediaViews = base_path('app/Modules/Media/views');
        if (is_dir($mediaViews)) {
            $this->loadViewsFrom($mediaViews, 'media');
        }

        $mediaRoutes = base_path('app/Modules/Media/routes.php');
        if (file_exists($mediaRoutes) && !\Illuminate\Support\Facades\Route::has('sazeh.media.index')) {
            $this->loadRoutesFrom($mediaRoutes);
        }

        if ($this->app->runningInConsole() && class_exists(\App\Modules\Media\Console\SazehVerifyCommand::class)) {
            $this->commands([\App\Modules\Media\Console\SazehVerifyCommand::class]);
        }

        // همگام‌سازی خودکار فیلد «سهمیه فضای ذخیره‌سازی پایه (storage_mb)» هنگام ذخیره یا ویرایش پنل
        if (class_exists(\App\Modules\Panels\Models\Panel::class)) {
            \App\Modules\Panels\Models\Panel::saved(function ($panelModel): void {
                try {
                    $req = request();
                    if (!$req || (!$req->has('storage_mb') && !$req->has('storage_unlimited'))) {
                        return;
                    }

                    if (class_exists(\App\Modules\Media\Services\MediaService::class)) {
                        app(\App\Modules\Media\Services\MediaService::class)->ensureSchema();
                    }

                    $isUnlimited = $req->boolean('storage_unlimited');
                    $rawLatin = strtr((string) $req->input('storage_mb', ''), [
                        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
                        '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
                        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
                        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
                    ]);
                    $rawMb = str_replace([',', '٬', '،', ' '], '', trim($rawLatin));
                    $storageMb = $isUnlimited
                        ? 0
                        : ($rawMb === '' ? null : (ctype_digit($rawMb) ? max(0, (int) $rawMb) : null));

                    $now = now();
                    if (Schema::hasTable('panel_definitions') && Schema::hasColumn('panel_definitions', 'storage_mb')) {
                        \Illuminate\Support\Facades\DB::table('panel_definitions')
                            ->where('id', $panelModel->getKey())
                            ->update([
                                'storage_mb' => $storageMb,
                                'updated_at' => $now,
                            ]);
                    }

                    $corePlanId = !empty($panelModel->core_plan_id) ? (int) $panelModel->core_plan_id : null;
                    if (Schema::hasTable('core_plans') && Schema::hasColumn('core_plans', 'storage_mb')) {
                        $planQ = \Illuminate\Support\Facades\DB::table('core_plans');
                        $codeCol = Schema::hasColumn('core_plans', 'key') ? 'key' : 'code';
                        if ($corePlanId) {
                            $planQ->where('id', $corePlanId);
                        } else {
                            $planQ->where($codeCol, (string) ($panelModel->code ?? ''));
                        }
                        $planQ->update(['storage_mb' => $storageMb, 'updated_at' => $now]);
                    }

                    if (Schema::hasTable('ps_plans') && Schema::hasColumn('ps_plans', 'storage_mb')) {
                        \Illuminate\Support\Facades\DB::table('ps_plans')
                            ->where('code', (string) ($panelModel->code ?? ''))
                            ->update(['storage_mb' => $storageMb, 'updated_at' => $now]);
                    }

                    // به‌روزرسانی سهمیه فضاهای کاری متصل به این پلن (در صورتی که سهمیه دستی جداگانه نداشته باشند)
                    if ($corePlanId && $storageMb !== null && Schema::hasTable('core_workspaces') && Schema::hasTable('core_workspace_features')) {
                        $workspaces = \Illuminate\Support\Facades\DB::table('core_workspaces')
                            ->where('plan_id', $corePlanId)
                            ->get(['id', 'settings']);
                        foreach ($workspaces as $ws) {
                            $wsSet = !empty($ws->settings) ? json_decode((string) $ws->settings, true) : [];
                            if (is_array($wsSet) && !empty($wsSet['storage_quota_manual'])) {
                                continue;
                            }
                            $extraMb = 0;
                            if ($storageMb > 0 && Schema::hasTable('panel_orders')) {
                                $lastOrd = \Illuminate\Support\Facades\DB::table('panel_orders')
                                    ->where('workspace_id', $ws->id)
                                    ->where('status', 'paid')
                                    ->orderByDesc('id')
                                    ->first(['meta', 'selected_addons']);
                                if ($lastOrd) {
                                    $meta = !empty($lastOrd->meta) ? json_decode((string) $lastOrd->meta, true) : [];
                                    $addons = $meta['selected_addons'] ?? ($meta['addons'] ?? []);
                                    if (is_array($addons) && class_exists(\App\Modules\Media\Services\MediaService::class)) {
                                        foreach ($addons as $ad) {
                                            if (is_array($ad) && ($ad['key'] ?? '') === 'extra-storage') {
                                                $extraMb += \App\Modules\Media\Services\MediaService::parseExtraStorageAddonMb($ad);
                                            }
                                        }
                                    }
                                }
                            }
                            $effectiveMb = $storageMb === 0 ? 0 : ($storageMb + $extraMb);
                            \Illuminate\Support\Facades\DB::table('core_workspace_features')->updateOrInsert(
                                ['workspace_id' => $ws->id, 'feature' => 'storage_mb'],
                                [
                                    'enabled' => 1,
                                    'limit_value' => $effectiveMb,
                                    'is_unlimited' => $effectiveMb === 0 ? 1 : 0,
                                ]
                            );
                        }
                    }
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Panel storage_mb sync failed: ' . $e->getMessage(), [
                        'panel_id' => $panelModel->getKey(),
                    ]);
                }
            });
        }
    }

    private function bootWalletModule(): void
    {
        $walletViews = base_path('app/Modules/Wallet/views');
        if (is_dir($walletViews)) {
            $this->loadViewsFrom($walletViews, 'wallet');
        }

        foreach ([
            'app/Modules/Wallet/Http/Controllers/WalletController.php' => \App\Modules\Wallet\Http\Controllers\WalletController::class,
            'app/Modules/Wallet/Http/Controllers/AdminWalletReportController.php' => \App\Modules\Wallet\Http\Controllers\AdminWalletReportController::class,
        ] as $rel => $cls) {
            $file = base_path($rel);
            if (file_exists($file) && !class_exists($cls)) {
                require_once $file;
            }
        }

        $walletRoutes = base_path('app/Modules/Wallet/routes.php');
        if (file_exists($walletRoutes) && !\Illuminate\Support\Facades\Route::has('sazeh.wallet.index')) {
            $this->loadRoutesFrom($walletRoutes);
        }
    }

    private function pilotModuleMap(): array
    {
        return [
            'contact' => [
                'file' => 'app/Modules/Contact/ContactModule.php',
                'class' => \App\Modules\Contact\ContactModule::class,
            ],
            'public-customer' => [
                'file' => 'app/Modules/PublicCustomer/PublicCustomerModule.php',
                'class' => \App\Modules\PublicCustomer\PublicCustomerModule::class,
            ],
            'wallet' => [
                'file' => 'app/Modules/Wallet/WalletModule.php',
                'class' => \App\Modules\Wallet\WalletModule::class,
            ],
            'backup' => [
                'file' => 'app/Modules/Backup/BackupModule.php',
                'class' => \App\Modules\Backup\BackupModule::class,
            ],
            'media' => [
                'file' => 'app/Modules/Media/MediaModule.php',
                'class' => \App\Modules\Media\MediaModule::class,
            ],
            'coupons' => [
                'file' => 'app/Modules/Panels/CouponsModule.php',
                'class' => \App\Modules\Panels\CouponsModule::class,
            ],
            'plugins' => [
                'file' => 'app/Modules/Plugins/PluginsModule.php',
                'class' => \App\Modules\Plugins\PluginsModule::class,
            ],
            'notifications' => [
                'file' => 'app/Modules/Notifications/NotificationsModule.php',
                'class' => \App\Modules\Notifications\NotificationsModule::class,
            ],
            'licensing' => [
                'file' => 'app/Modules/Licensing/LicensingModule.php',
                'class' => \App\Modules\Licensing\LicensingModule::class,
            ],
        ];
    }

    private function appendPilotModulesConfig(): void
    {
        $modules = config('sazeh.modules', []);
        $changed = false;

        foreach ($this->pilotModuleMap() as $info) {
            $file = base_path($info['file']);
            $cls = $info['class'];
            if (file_exists($file) && !class_exists($cls)) {
                require_once $file;
            }
            if (class_exists($cls) && is_array($modules) && !in_array($cls, $modules, true)) {
                $modules[] = $cls;
                $changed = true;
            }
        }

        if ($changed) {
            config(['sazeh.modules' => $modules]);
        }
    }

    private function bootContactModule(): void
    {
        $this->appendPilotModulesConfig();

        $contactViews = base_path('app/Modules/Contact/views');
        if (is_dir($contactViews)) {
            $this->loadViewsFrom($contactViews, 'contact');
        }

        $contactRoutes = base_path('app/Modules/Contact/routes.php');
        if (file_exists($contactRoutes) && !\Illuminate\Support\Facades\Route::has('contact.platform.manage')) {
            $this->loadRoutesFrom($contactRoutes);
        }

        foreach ($this->pilotModuleMap() as $key => $info) {
            if (class_exists($info['class'])) {
                $this->registerModuleInSazehRegistry($info['class'], $key);
            }
        }
    }

    private function registerModuleInSazehRegistry(string $moduleClass, string $moduleKey): void
    {
        if (!class_exists($moduleClass)) {
            return;
        }

        $moduleObj = new $moduleClass();

        $candidates = [
            'Sazeh\\Core\\Modules\\ModuleRegistry',
            'Sazeh\\Core\\Modules\\ModuleManager',
            'Sazeh\\Core\\Support\\ModuleRegistry',
            'Sazeh\\Core\\ModuleRegistry',
            'Sazeh\\Core\\ModuleManager',
        ];

        foreach ($this->app->getBindings() as $abstract => $binding) {
            if (is_string($abstract) && str_starts_with($abstract, 'Sazeh\\Core\\') && !in_array($abstract, $candidates, true)) {
                $candidates[] = $abstract;
            }
        }

        foreach ($candidates as $abstract) {
            if (!$this->app->bound($abstract)) {
                continue;
            }

            try {
                $instance = $this->app->make($abstract);
                if (!is_object($instance)) {
                    continue;
                }

                $looksLikeRegistry = method_exists($instance, 'all')
                    || method_exists($instance, 'pages')
                    || method_exists($instance, 'modules')
                    || str_contains(strtolower(get_class($instance)), 'module');

                if (!$looksLikeRegistry) {
                    continue;
                }

                $already = false;
                foreach (['all', 'modules'] as $getter) {
                    if (method_exists($instance, $getter)) {
                        $items = $instance->{$getter}();
                        if (is_iterable($items)) {
                            foreach ($items as $mod) {
                                if (is_object($mod) && method_exists($mod, 'key') && $mod->key() === $moduleKey) {
                                    $already = true;
                                    break 2;
                                }
                            }
                        }
                    }
                }
                if ($already) {
                    continue;
                }

                $registered = false;
                foreach (['register', 'add', 'push', 'registerModule', 'addModule'] as $method) {
                    if (method_exists($instance, $method)) {
                        try {
                            $instance->{$method}($moduleObj);
                            $registered = true;
                            break;
                        } catch (\Throwable) {
                            try {
                                $instance->{$method}($moduleClass);
                                $registered = true;
                                break;
                            } catch (\Throwable) {
                            }
                        }
                    }
                }

                if (!$registered) {
                    $ref = new \ReflectionObject($instance);
                    foreach (['modules', 'items', 'registered'] as $propName) {
                        if ($ref->hasProperty($propName)) {
                            $prop = $ref->getProperty($propName);
                            $prop->setAccessible(true);
                            $val = $prop->getValue($instance);
                            if (is_array($val)) {
                                $val[$moduleKey] = $moduleObj;
                                $prop->setValue($instance, $val);
                                $registered = true;
                                break;
                            }
                        }
                    }
                }
            } catch (\Throwable) {
            }
        }
    }


    private function discoverLocalPlugins(): void
    {
        try {
            $pluginsRoot = base_path('app/Plugins');
            if (! is_dir($pluginsRoot)) {
                return;
            }

            foreach (glob($pluginsRoot . '/*', GLOB_ONLYDIR) ?: [] as $dir) {
                $folder = basename($dir);
                if ($folder === '' || str_starts_with($folder, '.')) {
                    continue;
                }

                $providerPath = $dir . '/' . $folder . 'ServiceProvider.php';
                $providerClass = 'App\\Plugins\\' . $folder . '\\' . $folder . 'ServiceProvider';
                if (file_exists($providerPath)) {
                    if (! class_exists($providerClass)) {
                        require_once $providerPath;
                    }
                    if (class_exists($providerClass) && is_subclass_of($providerClass, ServiceProvider::class)) {
                        $this->app->register($providerClass);
                        continue;
                    }
                }

                $pluginPath = $dir . '/' . $folder . 'Plugin.php';
                $pluginClass = 'App\\Plugins\\' . $folder . '\\' . $folder . 'Plugin';
                if (file_exists($pluginPath)) {
                    if (! class_exists($pluginClass)) {
                        require_once $pluginPath;
                    }
                    if (class_exists($pluginClass) && $this->app->bound(\Sazeh\Core\Plugins\DomainPluginRegistry::class)) {
                        $this->app->make(\Sazeh\Core\Plugins\DomainPluginRegistry::class)->register($pluginClass);
                    }
                }
            }
        } catch (\Throwable) {
        }
    }

    public static function syncPluginsToPlatformConfig(): void
    {
        try {
            if (! app()->bound(\Sazeh\Core\Plugins\DomainPluginRegistry::class)) {
                return;
            }
            /** @var \Sazeh\Core\Plugins\DomainPluginRegistry $registry */
            $registry = app(\Sazeh\Core\Plugins\DomainPluginRegistry::class);
            $groups = config('platform-config.groups', []);
            if (! is_array($groups)) {
                $groups = [];
            }

            // پاکسازی تب تنظیمات افزونه‌هایی که غیرفعال شده‌اند
            foreach (array_keys($groups) as $gk) {
                if (str_starts_with((string) $gk, 'plugin_')) {
                    unset($groups[$gk]);
                }
            }

            foreach ($registry->allSettingsSchemas() as $pluginKey => $schema) {
                $safeKey = 'plugin_' . preg_replace('/[^a-zA-Z0-9_]/', '_', (string) $pluginKey);
                if (is_array($schema) && ! empty($schema['fields']) && is_array($schema['fields'])) {
                    $groups[$safeKey] = [
                        'label' => (string) ($schema['label'] ?? ('افزونه: ' . $pluginKey)),
                        'description' => (string) ($schema['description'] ?? ('تنظیمات افزونه ' . $pluginKey)),
                        'icon' => (string) ($schema['icon'] ?? 'box'),
                        'fields' => $schema['fields'],
                    ];
                }
            }

            if (isset($groups['operating_mode']['fields']['active_home_module']['options'])
                && is_array($groups['operating_mode']['fields']['active_home_module']['options'])) {
                $baseOpts = array_filter(
                    $groups['operating_mode']['fields']['active_home_module']['options'],
                    static fn ($v, $k) => ! str_starts_with((string) $k, 'plugin:'),
                    ARRAY_FILTER_USE_BOTH
                );
                foreach ($registry->active() as $pluginKey => $plugin) {
                    if ($plugin->homeRoute() !== null && trim((string) $plugin->homeRoute()) !== '') {
                        $schema = $plugin->settingsSchema();
                        $label = (string) ($schema['label'] ?? ('افزونه: ' . $pluginKey));
                        $baseOpts['plugin:' . $pluginKey] = $label;
                    }
                }
                $groups['operating_mode']['fields']['active_home_module']['options'] = $baseOpts;
            }

            config(['platform-config.groups' => $groups]);
        } catch (\Throwable) {
        }
    }

    private function bootPilotFoundation(): void
    {
        foreach ([
            'packages/sazeh-core/src/Plugins/DomainPluginRegistry.php' => \Sazeh\Core\Plugins\DomainPluginRegistry::class,
            'packages/sazeh-core/src/Seo/SeoManager.php' => \Sazeh\Core\Seo\SeoManager::class,
            'packages/sazeh-core/src/Seo/SitemapRegistry.php' => \Sazeh\Core\Seo\SitemapRegistry::class,
            'packages/sazeh-core/src/Http/Middleware/ApplySeoHeaders.php' => \Sazeh\Core\Http\Middleware\ApplySeoHeaders::class,
            'app/Modules/Seo/Http/Controllers/SeoController.php' => \App\Modules\Seo\Http\Controllers\SeoController::class,
            'packages/sazeh-core/src/Plugins/PluginManifestService.php' => \Sazeh\Core\Plugins\PluginManifestService::class,
            'packages/sazeh-core/src/Plugins/HomeResolverService.php' => \Sazeh\Core\Plugins\HomeResolverService::class,
            'app/Modules/Plugins/Http/Controllers/HomeController.php' => \App\Modules\Plugins\Http\Controllers\HomeController::class,
            'packages/sazeh-core/src/Http/Middleware/EnsureActiveSubscription.php' => \Sazeh\Core\Http\Middleware\EnsureActiveSubscription::class,
            'app/Modules/Panels/Services/CouponService.php' => \App\Modules\Panels\Services\CouponService::class,
            'app/Modules/Panels/Services/UnifiedCheckoutService.php' => \App\Modules\Panels\Services\UnifiedCheckoutService::class,
            'app/Modules/Panels/Http/Controllers/CouponController.php' => \App\Modules\Panels\Http\Controllers\CouponController::class,
            'app/Modules/Panels/Http/Controllers/UnifiedCheckoutController.php' => \App\Modules\Panels\Http\Controllers\UnifiedCheckoutController::class,
            'app/Modules/Wallet/Console/ReleaseMaturedCommissionsCommand.php' => \App\Modules\Wallet\Console\ReleaseMaturedCommissionsCommand::class,
            'app/Modules/Notifications/Services/SmsManager.php' => \App\Modules\Notifications\Services\SmsManager::class,
            'app/Modules/Notifications/Services/NotificationService.php' => \App\Modules\Notifications\Services\NotificationService::class,
            'app/Modules/Notifications/Http/Controllers/NotificationCenterController.php' => \App\Modules\Notifications\Http\Controllers\NotificationCenterController::class,
            'app/Modules/Notifications/Console/CheckExpiringSubscriptionsCommand.php' => \App\Modules\Notifications\Console\CheckExpiringSubscriptionsCommand::class,
            'app/Modules/Plugins/Http/Controllers/AdminPluginsController.php' => \App\Modules\Plugins\Http\Controllers\AdminPluginsController::class,
            'app/Modules/Plugins/Console/MakePluginCommand.php' => \App\Modules\Plugins\Console\MakePluginCommand::class,
        ] as $rel => $cls) {
            $file = base_path($rel);
            if (file_exists($file) && ! class_exists($cls)) {
                require_once $file;
            }
        }

        // تضمین اتصال قرارداد SmsGateway هسته به SmsManager (حتی اگر SazehServiceProvider دیرتر register شده باشد)
        if (class_exists(\App\Modules\Notifications\Services\SmsManager::class)) {
            $this->app->singleton(\App\Modules\Notifications\Services\SmsManager::class);
            if (interface_exists(\Sazeh\Core\Sms\SmsGateway::class)) {
                $this->app->singleton(
                    \Sazeh\Core\Sms\SmsGateway::class,
                    \App\Modules\Notifications\Services\SmsManager::class
                );
            }
        }
        if (class_exists(\App\Modules\Notifications\Services\NotificationService::class)
            && ! $this->app->bound(\App\Modules\Notifications\Services\NotificationService::class)) {
            $this->app->singleton(\App\Modules\Notifications\Services\NotificationService::class);
        }
        if (class_exists(\Sazeh\Core\Plugins\PluginManifestService::class)
            && ! $this->app->bound(\Sazeh\Core\Plugins\PluginManifestService::class)) {
            $this->app->singleton(\Sazeh\Core\Plugins\PluginManifestService::class);
        }
        if (class_exists(\Sazeh\Core\Seo\SitemapRegistry::class)
            && ! $this->app->bound(\Sazeh\Core\Seo\SitemapRegistry::class)) {
            $this->app->singleton(\Sazeh\Core\Seo\SitemapRegistry::class);
        }
        if (class_exists(\Sazeh\Core\Seo\SeoManager::class)
            && ! $this->app->bound(\Sazeh\Core\Seo\SeoManager::class)) {
            $this->app->scoped(\Sazeh\Core\Seo\SeoManager::class);
        }
        if (class_exists(\Sazeh\Core\Plugins\HomeResolverService::class)
            && ! $this->app->bound(\Sazeh\Core\Plugins\HomeResolverService::class)) {
            $this->app->singleton(\Sazeh\Core\Plugins\HomeResolverService::class);
        }

        try {
            if ($this->app->bound('router') && class_exists(\Sazeh\Core\Http\Middleware\EnsureActiveSubscription::class)) {
                $this->app['router']->aliasMiddleware(
                    'sazeh.subscribed',
                    \Sazeh\Core\Http\Middleware\EnsureActiveSubscription::class
                );
            }
            if (class_exists(\Sazeh\Core\Http\Middleware\ApplySeoHeaders::class)) {
                $seoMw = \Sazeh\Core\Http\Middleware\ApplySeoHeaders::class;
                if ($this->app->bound('router')) {
                    $this->app['router']->pushMiddlewareToGroup('web', $seoMw);
                }
                $attachToKernel = static function ($kernel) use ($seoMw): void {
                    if (is_object($kernel)) {
                        if (method_exists($kernel, 'appendMiddlewareToGroup')) {
                            $kernel->appendMiddlewareToGroup('web', $seoMw);
                        }
                        if (method_exists($kernel, 'pushMiddleware')) {
                            $kernel->pushMiddleware($seoMw);
                        }
                    }
                };
                $this->app->afterResolving(\Illuminate\Contracts\Http\Kernel::class, $attachToKernel);
                if ($this->app->resolved(\Illuminate\Contracts\Http\Kernel::class)) {
                    $attachToKernel($this->app->make(\Illuminate\Contracts\Http\Kernel::class));
                }
            }
        } catch (\Throwable) {
        }

        $panelViews = base_path('app/Modules/Panels/views');
        if (is_dir($panelViews)) {
            $this->loadViewsFrom($panelViews, 'panels');
        }
        $notificationViews = base_path('app/Modules/Notifications/views');
        if (is_dir($notificationViews)) {
            $this->loadViewsFrom($notificationViews, 'notifications');
        }
        $pluginViews = base_path('app/Modules/Plugins/views');
        if (is_dir($pluginViews)) {
            $this->loadViewsFrom($pluginViews, 'plugins');
        }

        $foundationRoutes = base_path('app/Modules/Panels/routes_core_foundation.php');
        if (file_exists($foundationRoutes) && ! \Illuminate\Support\Facades\Route::has('admin.coupons.index')) {
            $this->loadRoutesFrom($foundationRoutes);
        }
        $notificationRoutes = base_path('app/Modules/Notifications/routes.php');
        if (file_exists($notificationRoutes) && ! \Illuminate\Support\Facades\Route::has('admin.notifications.index')) {
            $this->loadRoutesFrom($notificationRoutes);
        }
        $pluginRoutes = base_path('app/Modules/Plugins/routes.php');
        if (file_exists($pluginRoutes) && ! \Illuminate\Support\Facades\Route::has('admin.plugins.index')) {
            $this->loadRoutesFrom($pluginRoutes);
        }
        $seoRoutes = base_path('app/Modules/Seo/routes.php');
        if (file_exists($seoRoutes) && ! \Illuminate\Support\Facades\Route::has('sazeh.seo.robots')) {
            $this->loadRoutesFrom($seoRoutes);
        }
        $licensingViews = base_path('app/Modules/Licensing/views');
        if (is_dir($licensingViews)) {
            $this->loadViewsFrom($licensingViews, 'licensing');
        }
        $licensingRoutes = base_path('app/Modules/Licensing/routes.php');
        if (file_exists($licensingRoutes) && ! \Illuminate\Support\Facades\Route::has('admin.license.index')) {
            $this->loadRoutesFrom($licensingRoutes);
        }
        $apiRoutes = base_path('app/Modules/Api/routes.php');
        if (file_exists($apiRoutes) && ! \Illuminate\Support\Facades\Route::has('api.v1.health')) {
            $this->loadRoutesFrom($apiRoutes);
        }

        if ($this->app->runningInConsole()) {
            $consoleCmds = [];
            foreach ([
                \App\Modules\Wallet\Console\ReleaseMaturedCommissionsCommand::class,
                \App\Modules\Notifications\Console\CheckExpiringSubscriptionsCommand::class,
                \App\Modules\Plugins\Console\MakePluginCommand::class,
            ] as $cmdClass) {
                if (class_exists($cmdClass)) {
                    $consoleCmds[] = $cmdClass;
                }
            }
            if ($consoleCmds !== []) {
                $this->commands($consoleCmds);
            }
        }

        try {
            if (class_exists(\Illuminate\Console\Scheduling\Schedule::class)) {
                $this->callAfterResolving(\Illuminate\Console\Scheduling\Schedule::class, function ($schedule): void {
                    if (method_exists($schedule, 'command')) {
                        $schedule->command('sazeh:commissions:release')->hourly()->withoutOverlapping();
                        $schedule->command('sazeh:subscriptions:notify-expiring --days=3')->dailyAt('09:30')->withoutOverlapping();
                        $schedule->command('sazeh:backup --format=zip --cleanup')->dailyAt('03:00')->withoutOverlapping();
                    }
                });
            }
        } catch (\Throwable) {
        }

        // اتصال رویدادهای پرداخت/استرداد هسته به مرکز اعلان‌ها
        static $pilotListenersRegistered = false;
        if (! $pilotListenersRegistered && class_exists(\Illuminate\Support\Facades\Event::class)) {
            $pilotListenersRegistered = true;

            \Illuminate\Support\Facades\Event::listen('sazeh.payable.paid', function ($tx, $payable = null, $refId = ''): void {
                try {
                    $userId = (int) ($tx->user_id ?? 0);
                    if ($userId <= 0 || ! app()->bound(\App\Modules\Notifications\Services\NotificationService::class)) {
                        return;
                    }
                    $wsId = ! empty($tx->workspace_id) ? (int) $tx->workspace_id : null;
                    $desc = trim((string) ($tx->description ?? ($tx->payable_type ?? 'تراکنش')));
                    $paid = (int) (($tx->gateway_amount_minor ?? 0) + ($tx->wallet_used_minor ?? 0));
                    $ref = trim((string) ($refId ?: ($tx->ref_id ?? ($tx->uuid ?? ''))));

                    $sendNotify = static function () use ($userId, $desc, $paid, $ref, $wsId): void {
                        app(\App\Modules\Notifications\Services\NotificationService::class)->notifyUser(
                            $userId,
                            'payment.succeeded',
                            'تایید پرداخت موفق',
                            "پرداخت «{$desc}» به مبلغ " . number_format($paid) . " تومان با موفقیت ثبت شد. کد پیگیری: {$ref}",
                            ['workspace_id' => $wsId, 'channels' => ['in_app', 'sms']]
                        );
                    };

                    $idemKey = trim((string) ($tx->uuid ?? $ref));
                    if ($idemKey !== '' && class_exists(\Sazeh\Core\Events\EventBusService::class) && app()->bound(\Sazeh\Core\Events\EventBusService::class)) {
                        app(\Sazeh\Core\Events\EventBusService::class)->consumeOnce(
                            'payment.succeeded',
                            'notifications.payment_paid',
                            $idemKey,
                            $sendNotify,
                            ['tx_uuid' => $idemKey, 'user_id' => $userId]
                        );
                    } else {
                        $sendNotify();
                    }
                } catch (\Throwable) {
                }
            });

            \Illuminate\Support\Facades\Event::listen('sazeh.payable.refunded', function ($tx, $reason = ''): void {
                try {
                    $userId = (int) ($tx->user_id ?? 0);
                    if ($userId <= 0 || ! app()->bound(\App\Modules\Notifications\Services\NotificationService::class)) {
                        return;
                    }
                    $wsId = ! empty($tx->workspace_id) ? (int) $tx->workspace_id : null;
                    $desc = trim((string) ($tx->description ?? ($tx->payable_type ?? 'تراکنش')));
                    $refunded = (int) (($tx->gateway_amount_minor ?? 0) + ($tx->wallet_used_minor ?? 0));

                    app(\App\Modules\Notifications\Services\NotificationService::class)->notifyUser(
                        $userId,
                        'payment.refunded',
                        'بازگشت وجه به کیف پول',
                        "مبلغ " . number_format($refunded) . " تومان بابت «{$desc}» به کیف پول شما بازگردانده شد.",
                        ['workspace_id' => $wsId, 'channels' => ['in_app', 'sms']]
                    );
                } catch (\Throwable) {
                }
            });
        }

        // همگام‌سازی خودکار رجیستری با core_plugin_manifests و تزریق زنده تب تنظیمات + روت ریشه (/)
        $this->app->booted(function (): void {
            try {
                if (! ($this->app->runningInConsole() && ! $this->app->runningUnitTests())
                    && $this->app->bound(\Sazeh\Core\Plugins\PluginManifestService::class)
                    && $this->app->bound(\Sazeh\Core\Plugins\DomainPluginRegistry::class)
                    && Schema::hasTable('core_workspaces')) {
                    $this->app->make(\Sazeh\Core\Plugins\PluginManifestService::class)->syncFromRegistry(
                        $this->app->make(\Sazeh\Core\Plugins\DomainPluginRegistry::class)
                    );
                }
            } catch (\Throwable) {
            }

            self::syncPluginsToPlatformConfig();

            try {
                if (! $this->app->routesAreCached()
                    && class_exists(\App\Modules\Plugins\Http\Controllers\HomeController::class)) {
                    $enableDynamicHome = true;
                    if (Schema::hasTable('platform_settings') && $this->app->bound(SettingsService::class)) {
                        $enableDynamicHome = filter_var(
                            $this->app->make(SettingsService::class)->get('operating_mode', 'enable_dynamic_home', true),
                            FILTER_VALIDATE_BOOLEAN
                        );
                    }
                    if ($enableDynamicHome) {
                        \Illuminate\Support\Facades\Route::middleware(['web'])
                            ->get('/', [\App\Modules\Plugins\Http\Controllers\HomeController::class, 'index'])
                            ->name('sazeh.root.home');
                        $routes = \Illuminate\Support\Facades\Route::getRoutes();
                        if (method_exists($routes, 'refreshNameLookups')) {
                            $routes->refreshNameLookups();
                        }
                    }
                }
            } catch (\Throwable) {
            }
        });
        self::syncPluginsToPlatformConfig();
    }

    private function syncPilotModuleMenusToCoreMenuItems(): void
    {
        static $syncedInRequest = false;
        if ($syncedInRequest || ($this->app->runningInConsole() && !$this->app->runningUnitTests())) {
            return;
        }
        $syncedInRequest = true;

        try {
            if (!Schema::hasTable('core_menu_items')) {
                return;
            }

            $now = now();

            // پاکسازی خودکار آیتم‌های منسوخ‌شده مثل site-settings.index پس از مهاجرت به admin.platform-config.index
            if (!\Illuminate\Support\Facades\Route::has('site-settings.index')
                && \Illuminate\Support\Facades\Route::has('admin.platform-config.index')) {
                $obsoleteItems = \Illuminate\Support\Facades\DB::table('core_menu_items')
                    ->where('route', 'site-settings.index')
                    ->whereNull('deleted_at')
                    ->get(['id', 'parent_id']);

                if ($obsoleteItems->isNotEmpty()) {
                    $obsoleteIds = $obsoleteItems->pluck('id')->all();
                    foreach ($obsoleteItems as $obs) {
                        \Illuminate\Support\Facades\DB::table('core_menu_items')
                            ->where('parent_id', $obs->id)
                            ->whereNull('deleted_at')
                            ->update([
                                'parent_id' => $obs->parent_id,
                                'updated_at' => $now,
                            ]);
                    }
                    \Illuminate\Support\Facades\DB::table('core_menu_items')
                        ->whereIn('id', $obsoleteIds)
                        ->update([
                            'is_active' => 0,
                            'deleted_at' => $now,
                            'updated_at' => $now,
                        ]);
                    if (Schema::hasTable('core_menu_item_role')) {
                        \Illuminate\Support\Facades\DB::table('core_menu_item_role')
                            ->whereIn('menu_item_id', $obsoleteIds)
                            ->delete();
                    }
                }

                if (Schema::hasTable('core_permissions') && Schema::hasColumn('core_permissions', 'orphaned_at')) {
                    \Illuminate\Support\Facades\DB::table('core_permissions')
                        ->where('module', 'site-settings')
                        ->whereNull('orphaned_at')
                        ->update([
                            'orphaned_at' => $now,
                            'updated_at' => $now,
                        ]);
                }
            }

            $existingKeys = \Illuminate\Support\Facades\DB::table('core_menu_items')
                ->whereNotNull('key')
                ->pluck('key')
                ->all();
            $existingSet = array_flip(array_map('strval', $existingKeys));

            $defaults = [
                [
                    'panel' => 'platform', 'key' => 'p.wallet', 'title' => 'کیف پول و معرف',
                    'icon' => 'card', 'route' => 'sazeh.wallet.index', 'permission' => null, 'sort' => 70, 'module' => 'wallet',
                ],
                [
                    'panel' => 'platform', 'key' => 'p.wallet-reports', 'title' => 'گزارش معرف و تسویه',
                    'icon' => 'chart', 'route' => 'admin.wallet-reports.index', 'permission' => 'platform-config.view', 'sort' => 71, 'module' => 'wallet',
                ],
                [
                    'panel' => 'platform', 'key' => 'p.backup', 'title' => 'پشتیبان‌گیری اطلاعات من',
                    'icon' => 'folder', 'route' => 'sazeh.backup.index', 'permission' => null, 'sort' => 72, 'module' => 'backup',
                ],
                [
                    'panel' => 'platform', 'key' => 'p.admin-backups', 'title' => 'پشتیبان‌گیری کامل سایت',
                    'icon' => 'box', 'route' => 'admin.backups.index', 'permission' => 'platform-config.view', 'sort' => 73, 'module' => 'backup',
                ],
                [
                    'panel' => 'platform', 'key' => 'p.public-customers', 'title' => 'مشتریان عمومی',
                    'icon' => 'users', 'route' => 'admin.public-customers.index', 'permission' => 'platform-config.view', 'sort' => 74, 'module' => 'public-customer',
                ],
                [
                    'panel' => 'workspace', 'key' => 'w.wallet', 'title' => 'کیف پول و معرف',
                    'icon' => 'card', 'route' => 'sazeh.wallet.index', 'permission' => null, 'sort' => 75, 'module' => 'wallet',
                ],
                [
                    'panel' => 'workspace', 'key' => 'w.backup', 'title' => 'پشتیبان‌گیری اطلاعات من',
                    'icon' => 'folder', 'route' => 'sazeh.backup.index', 'permission' => null, 'sort' => 76, 'module' => 'backup',
                ],
                [
                    'panel' => 'platform', 'key' => 'p.media', 'title' => 'مدیریت فایل و رسانه',
                    'icon' => 'folder', 'route' => 'sazeh.media.index', 'permission' => null, 'sort' => 75, 'module' => 'media',
                ],
                [
                    'panel' => 'platform', 'key' => 'p.admin-media', 'title' => 'مدیریت فایل‌ها، سهمیه و صف',
                    'icon' => 'box', 'route' => 'admin.media.index', 'permission' => 'platform-config.view', 'sort' => 76, 'module' => 'media',
                ],
                [
                    'panel' => 'workspace', 'key' => 'w.media', 'title' => 'مدیریت فایل و رسانه',
                    'icon' => 'folder', 'route' => 'sazeh.media.index', 'permission' => null, 'sort' => 77, 'module' => 'media',
                ],
                [
                    'panel' => 'platform', 'key' => 'p.coupons', 'title' => 'کدهای تخفیف',
                    'icon' => 'card', 'route' => 'admin.coupons.index', 'permission' => 'panels.manage', 'sort' => 42, 'module' => 'panels',
                ],
                [
                    'panel' => 'platform', 'key' => 'p.license', 'title' => 'مدیریت لایسنس',
                    'icon' => 'key', 'route' => 'admin.license.index', 'permission' => 'platform-config.view', 'sort' => 44, 'module' => 'licensing',
                ],
                [
                    'panel' => 'platform', 'key' => 'p.plugins', 'title' => 'افزونه‌های دامنه',
                    'icon' => 'box', 'route' => 'admin.plugins.index', 'permission' => 'platform-config.view', 'sort' => 43, 'module' => 'plugins',
                ],
                [
                    'panel' => 'platform', 'key' => 'p.notifications', 'title' => 'اعلان‌ها و پیامک',
                    'icon' => 'bell', 'route' => 'admin.notifications.index', 'permission' => 'platform-config.view', 'sort' => 78, 'module' => 'notifications',
                ],
                [
                    'panel' => 'workspace', 'key' => 'w.notifications', 'title' => 'صندوق اعلان‌ها',
                    'icon' => 'bell', 'route' => 'sazeh.notifications.index', 'permission' => null, 'sort' => 79, 'module' => 'notifications',
                ],
            ];

            foreach ($defaults as $row) {
                if (isset($existingSet[$row['key']])) {
                    continue;
                }
                \Illuminate\Support\Facades\DB::table('core_menu_items')->insert([
                    'panel' => $row['panel'],
                    'key' => $row['key'],
                    'parent_id' => null,
                    'title' => $row['title'],
                    'icon' => $row['icon'],
                    'type' => 'page',
                    'route' => $row['route'],
                    'url' => null,
                    'html_page_id' => null,
                    'permission' => $row['permission'],
                    'new_tab' => 0,
                    'is_active' => 1,
                    'is_system' => 0,
                    'sort' => $row['sort'],
                    'module' => $row['module'],
                    'created_at' => $now,
                    'updated_at' => $now,
                    'deleted_at' => null,
                ]);
            }
        } catch (\Throwable) {
        }
    }

    private function ensurePilotCoreConfigGroups(): void
    {
        $groups = config('platform-config.groups', []);
        if (!isset($groups['operating_mode'])) {
            $groups['operating_mode'] = [
                'label' => '۱۳. حالت بهره‌برداری پلتفرم',
                'description' => 'تعیین حالت تک‌نفره، مجموعه‌ای، SaaS یا مارکت‌پلیس و تفکیک مشتریان عمومی',
                'fields' => [
                    'tenancy_mode' => [
                        'label' => 'حالت بهره‌برداری هسته (Operating Mode)',
                        'type' => 'select',
                        'default' => 'saas_multi_tenant',
                        'options' => [
                            'single_owner' => 'تک‌نفره (بدون فروش پنل)',
                            'single_team' => 'تک‌مجموعه و تیم (۱ فضا + کاربران)',
                            'saas_multi_tenant' => 'پلتفرم SaaS (خریدار پنل + کاربرانشان)',
                            'marketplace' => 'مارکت‌پلیس / تجمیع‌کننده (دیجی‌کالا / ترب)',
                        ],
                    ],
                    'active_home_module' => [
                        'label' => 'ارائه‌دهنده صفحه اصلی (/)',
                        'type' => 'select',
                        'default' => 'auto_discovered_plugin',
                        'options' => [
                            'auto_discovered_plugin' => 'خودکار بر اساس افزونه دامنه فعال',
                            'core_landing' => 'صفحه معرفی پیش‌فرض پلتفرم',
                            'panels_storefront' => 'ویترین معرفی و خرید پنل‌ها',
                        ],
                    ],
                    'panels_enabled' => ['label' => 'فعال‌بودن فروش پنل اشتراک (Panels)', 'type' => 'boolean', 'default' => true],
                    'allow_public_customers' => ['label' => 'ثبت‌نام مشتری عمومی با موبایل بدون نیاز به پنل', 'type' => 'boolean', 'default' => true],
                    'default_registration_account_type' => [
                        'label' => 'نوع حساب پیش‌فرض در ثبت‌نام عمومی (/register)',
                        'type' => 'select',
                        'default' => 'ask_user',
                        'options' => [
                            'ask_user' => 'انتخاب توسط کاربر (مشتری عمومی یا صاحب پنل SaaS)',
                            'public_customer' => 'ثبت‌نام مستقیم به‌عنوان مشتری/خریدار عمومی (بدون پنل)',
                            'workspace_owner' => 'ثبت‌نام مستقیم به‌عنوان مالک پنل کسب‌وکار (SaaS)',
                        ],
                    ],
                    'enable_dynamic_home' => ['label' => 'اتصال خودکار صفحه اول سایت (/) به افزونه دامنه فعال', 'type' => 'boolean', 'default' => true],
                    'marketplace_commission_percent' => ['label' => 'کمیسیون پیش‌فرض مارکت‌پلیس (٪)', 'type' => 'number', 'default' => 8],
                ],
            ];
        }
        if (isset($groups['operating_mode']['fields']) && is_array($groups['operating_mode']['fields'])
            && !isset($groups['operating_mode']['fields']['enable_dynamic_home'])) {
            $groups['operating_mode']['fields']['enable_dynamic_home'] = [
                'label' => 'اتصال خودکار صفحه اول سایت (/) به افزونه دامنه فعال',
                'type' => 'boolean',
                'default' => true,
            ];
        }
        if (isset($groups['operating_mode']['fields']) && is_array($groups['operating_mode']['fields'])
            && !isset($groups['operating_mode']['fields']['default_registration_account_type'])) {
            $groups['operating_mode']['fields']['default_registration_account_type'] = [
                'label' => 'نوع حساب پیش‌فرض در ثبت‌نام عمومی (/register)',
                'type' => 'select',
                'default' => 'ask_user',
                'options' => [
                    'ask_user' => 'انتخاب توسط کاربر (مشتری عمومی یا صاحب پنل SaaS)',
                    'public_customer' => 'ثبت‌نام مستقیم به‌عنوان مشتری/خریدار عمومی (بدون پنل)',
                    'workspace_owner' => 'ثبت‌نام مستقیم به‌عنوان مالک پنل کسب‌وکار (SaaS)',
                ],
            ];
        }
        if (!isset($groups['media_queue'])) {
            $groups['media_queue'] = [
                'label' => '۱۵. رسانه، سهمیه فضا و صف پردازش (Queue)',
                'description' => 'تنظیم سهمیه پیش‌فرض آپلود هر فضای کاری، فرمت‌های مجاز، ساخت خودکار بندانگشتی و پردازش پس‌زمینه',
                'fields' => [
                    'media_default_quota_mb' => [
                        'label' => 'سهمیه پیش‌فرض فضای ذخیره‌سازی هر فضای کاری (مگابایت)',
                        'type' => 'number',
                        'default' => 250,
                        'description' => 'مقدار ۰ به معنای نامحدود است. امکان تغییر سهمیه تک‌تک فضاها در /admin/media نیز وجود دارد.',
                        'validation' => ['nullable', 'integer', 'min:0', 'max:1048576'],
                    ],
                    'media_max_file_size_mb' => [
                        'label' => 'حداکثر حجم هر فایل در هر آپلود (مگابایت)',
                        'type' => 'number',
                        'default' => 10,
                        'validation' => ['nullable', 'integer', 'min:1', 'max:512'],
                    ],
                    'media_allowed_extensions' => [
                        'label' => 'پسوندهای مجاز آپلود (جداشده با ویرگول)',
                        'type' => 'text',
                        'default' => 'jpg,jpeg,png,webp,gif,svg,pdf,docx,xlsx,zip',
                    ],
                    'media_image_max_width' => [
                        'label' => 'حداکثر عرض مرجع تصاویر (پیکسل)',
                        'type' => 'number',
                        'default' => 1920,
                    ],
                    'media_generate_thumbnails' => [
                        'label' => 'تولید خودکار تصویر بندانگشتی (Thumbnail)',
                        'type' => 'boolean',
                        'default' => true,
                    ],
                    'queue_enabled_for_media' => [
                        'label' => 'استفاده از Laravel Queue برای پردازش فایل‌ها',
                        'type' => 'boolean',
                        'default' => true,
                    ],
                ],
            ];
        }
        if (!isset($groups['wallet_referral'])) {
            $groups['wallet_referral'] = [
                'label' => '۱۴. کیف پول، معرف و تسویه',
                'description' => 'کیف پول عمومی، کد معرف، محاسبه پورسانت و درخواست تسویه شبا',
                'fields' => [
                    'wallet_enabled' => ['label' => 'فعال‌سازی کیف پول عمومی پلتفرم', 'type' => 'boolean', 'default' => true],
                    'referral_enabled' => ['label' => 'فعال‌سازی سیستم کد معرف و پورسانت', 'type' => 'boolean', 'default' => true],
                    'referral_commission_type' => [
                        'label' => 'نوع پورسانت معرف',
                        'type' => 'select',
                        'default' => 'percent',
                        'options' => ['percent' => 'درصدی (٪)', 'fixed' => 'مبلغ ثابت (تومان)'],
                    ],
                    'referral_commission_value' => ['label' => 'مقدار پورسانت معرف', 'type' => 'number', 'default' => 5],
                    'referral_min_purchase_amount' => [
                        'label' => 'حداقل مبلغ خرید برای تعلق پورسانت معرف (تومان)',
                        'type' => 'number',
                        'default' => 0,
                        'description' => 'حداقل خرید معرف: اگر مبلغ خرید کمتر از این مقدار باشد پورسانتی تعلق نمی‌گیرد (۰ = بدون محدودیت).',
                        'validation' => ['nullable', 'integer', 'min:0'],
                    ],
                    'referral_scope' => [
                        'label' => 'محدوده شمول پورسانت معرف',
                        'type' => 'select',
                        'default' => 'all_orders',
                        'options' => [
                            'first_order' => 'فقط اولین پرداخت کاربر معرفی‌شده',
                            'all_orders' => 'تمام سفارش‌ها و خدمات',
                            'panel_purchase_only' => 'فقط خرید/تمدید پنل',
                        ],
                    ],
                    'referral_release_mode' => [
                        'label' => 'زمان آزادسازی پورسانت در کیف پول',
                        'type' => 'select',
                        'default' => 'after_order_completion',
                        'options' => [
                            'instant_on_paid' => 'بلافاصله پس از پرداخت موفق',
                            'after_order_completion' => 'پس از تکمیل خدمت یا تحویل سفارش',
                        ],
                    ],
                    'referral_hold_days' => [
                        'label' => 'دوره انتظار آزادسازی پورسانت معرف پس از خرید (روز)',
                        'type' => 'number',
                        'default' => 0,
                        'description' => 'تعداد روزی که پورسانت پس از خرید اشتراک شخص معرفی‌شده در حالت معلق می‌ماند و سپس به‌طور خودکار به موجودی قابل برداشت اضافه می‌شود (۰ = بدون انتظار روزانه).',
                        'validation' => ['nullable', 'integer', 'min:0', 'max:365'],
                    ],
                    'min_payout_amount' => ['label' => 'حداقل مبلغ درخواست تسویه (تومان)', 'type' => 'number', 'default' => 200000],
                    'require_iban_for_payout' => ['label' => 'الزام شماره شبا ۲۴ رقمی (IR) برای تسویه', 'type' => 'boolean', 'default' => true],
                ],
            ];
        }
        if (isset($groups['maintenance']['fields']) && is_array($groups['maintenance']['fields'])) {
            if (!isset($groups['maintenance']['fields']['backup_include_files'])) {
                $groups['maintenance']['fields']['backup_include_files'] = [
                    'label' => 'شامل فایل‌های آپلودشده در بکاپ ZIP',
                    'type' => 'boolean',
                    'default' => true,
                ];
            }
            if (!isset($groups['maintenance']['fields']['backup_include_code'])) {
                $groups['maintenance']['fields']['backup_include_code'] = [
                    'label' => 'شامل سورس کد برنامه در بکاپ ZIP (بدون vendor و .env)',
                    'type' => 'boolean',
                    'default' => false,
                ];
            }
        }
        if (isset($groups['wallet_referral']['fields']) && is_array($groups['wallet_referral']['fields'])) {
            if (!isset($groups['wallet_referral']['fields']['referral_min_purchase_amount'])) {
                $updatedWrFields = [];
                foreach ($groups['wallet_referral']['fields'] as $wk => $wm) {
                    $updatedWrFields[$wk] = $wm;
                    if ($wk === 'referral_commission_value') {
                        $updatedWrFields['referral_min_purchase_amount'] = [
                            'label' => 'حداقل مبلغ خرید برای تعلق پورسانت معرف (تومان)',
                            'type' => 'number',
                            'default' => 0,
                            'description' => 'حداقل خرید معرف: اگر مبلغ خرید کمتر از این مقدار باشد پورسانتی تعلق نمی‌گیرد (۰ = بدون محدودیت).',
                            'validation' => ['nullable', 'integer', 'min:0'],
                        ];
                    }
                }
                if (!isset($updatedWrFields['referral_min_purchase_amount'])) {
                    $updatedWrFields['referral_min_purchase_amount'] = [
                        'label' => 'حداقل مبلغ خرید برای تعلق پورسانت معرف (تومان)',
                        'type' => 'number',
                        'default' => 0,
                        'description' => 'حداقل خرید معرف: اگر مبلغ خرید کمتر از این مقدار باشد پورسانتی تعلق نمی‌گیرد (۰ = بدون محدودیت).',
                        'validation' => ['nullable', 'integer', 'min:0'],
                    ];
                }
                $groups['wallet_referral']['fields'] = $updatedWrFields;
            }
            if (!isset($groups['wallet_referral']['fields']['referral_hold_days'])) {
                $updatedHoldFields = [];
                foreach ($groups['wallet_referral']['fields'] as $wk => $wm) {
                    $updatedHoldFields[$wk] = $wm;
                    if ($wk === 'referral_release_mode') {
                        $updatedHoldFields['referral_hold_days'] = [
                            'label' => 'دوره انتظار آزادسازی پورسانت معرف پس از خرید (روز)',
                            'type' => 'number',
                            'default' => 0,
                            'description' => 'تعداد روزی که پورسانت پس از خرید اشتراک شخص معرفی‌شده در حالت معلق می‌ماند و سپس به‌طور خودکار به موجودی قابل برداشت اضافه می‌شود (۰ = بدون انتظار روزانه).',
                            'validation' => ['nullable', 'integer', 'min:0', 'max:365'],
                        ];
                    }
                }
                if (!isset($updatedHoldFields['referral_hold_days'])) {
                    $updatedHoldFields['referral_hold_days'] = [
                        'label' => 'دوره انتظار آزادسازی پورسانت معرف پس از خرید (روز)',
                        'type' => 'number',
                        'default' => 0,
                        'description' => 'تعداد روزی که پورسانت پس از خرید اشتراک شخص معرفی‌شده در حالت معلق می‌ماند و سپس به‌طور خودکار به موجودی قابل برداشت اضافه می‌شود (۰ = بدون انتظار روزانه).',
                        'validation' => ['nullable', 'integer', 'min:0', 'max:365'],
                    ];
                }
                $groups['wallet_referral']['fields'] = $updatedHoldFields;
            }
        }
        $loginCustomizationFields = [
            'captcha_enabled' => [
                'label' => 'کد امنیتی (CAPTCHA) در زمان ورود و بازیابی',
                'type' => 'boolean',
                'default' => true,
            ],
            'login_site_title' => [
                'label' => 'عنوان سایت در صفحه ورود',
                'type' => 'text',
                'default' => 'پلتفرم جامع SaaS',
                'description' => 'عنوان نمایش‌داده‌شده کنار آرم سایت در صفحه /login و صفحه قوانین.',
            ],
            'login_logo_url' => [
                'label' => 'آرم یا لوگوی سایت (صفحه ورود)',
                'type' => 'image',
                'default' => '',
                'description' => 'آپلود تصویر لوگو یا درج آدرس؛ در صورت خالی بودن لوگوی سپر نمایش داده می‌شود.',
            ],
            'login_show_left_panel' => [
                'label' => 'نمایش تصویر و پنل معرفی سمت چپ',
                'type' => 'boolean',
                'default' => true,
                'description' => 'با غیرفعال کردن، پنل سمت چپ مخفی و فرم ورود تک‌ستونه می‌شود.',
            ],
            'login_left_image_url' => [
                'label' => 'تصویر پنل سمت چپ (اختیاری)',
                'type' => 'image',
                'default' => '',
                'description' => 'تصویر پس‌زمینه اختصاصی برای ستون سمت چپ صفحه ورود.',
            ],
            'login_right_visual' => [
                'label' => 'تصویر سمت راست (بالای فرم ورود)',
                'type' => 'select',
                'default' => 'none',
                'options' => [
                    'none' => 'بدون تصویر سمت راست (فقط فرم)',
                    'storefront_banner' => 'تصویر ویترین فروشگاه و داشبورد',
                    'workspace_portal' => 'تصویر پورتال مدیریت و تیم',
                    'custom' => 'تصویر دلخواه (آپلودشده / لینک اختصاصی)',
                ],
            ],
            'login_right_image_url' => [
                'label' => 'آپلود / لینک تصویر دلخواه سمت راست',
                'type' => 'image',
                'default' => '',
            ],
            'login_color_theme' => [
                'label' => 'رنگ‌بندی نوشته‌ها و تم صفحه ورود',
                'type' => 'select',
                'default' => 'cobalt',
                'options' => [
                    'owner' => 'هماهنگ با رنگ مالک سایت (پلتفرم)',
                    'buyer' => 'هماهنگ با رنگ خریدار اشتراک',
                    'user' => 'هماهنگ با رنگ بخش کاربر (اعضا)',
                    'cobalt' => 'آبی کُبالت و سرمه‌ای با خوانایی بالا (پیشنهادی)',
                    'emerald' => 'سبز زمردی و ذغالی روشن',
                    'indigo' => 'نیلی سلطنتی و کنتراست بالا',
                    'ocean' => 'اقیانوسی مدرن و خوانا',
                ],
            ],
            'login_show_terms' => [
                'label' => 'نمایش «با ورود، قوانین و شرایط فروشگاه را می‌پذیرید»',
                'type' => 'boolean',
                'default' => true,
            ],
            'login_terms_title' => [
                'label' => 'عنوان صفحه قوانین و شرایط',
                'type' => 'text',
                'default' => 'قوانین و شرایط استفاده از فروشگاه و پلتفرم',
            ],
            'login_terms_text' => [
                'label' => 'متن کامل قوانین و شرایط فروشگاه (قابل ویرایش)',
                'type' => 'textarea',
                'default' => "۱. ورود به حساب کاربری و ثبت سفارش به منزله مطالعه و پذیرش کامل قوانین و شرایط فعلی فروشگاه است.
۲. حفظ محرمانگی رمز عبور، کد پیامکی (OTP) و اطلاعات حساب کاربری بر عهده کاربر است.
۳. کلیه خدمات، اشتراک‌ها و سفارش‌های ثبت‌شده مطابق تعرفه و مشخصات درج‌شده در پنل ارائه می‌شوند.
۴. در صورت بروز هرگونه خطا یا نیاز به پشتیبانی، تیم پاسخگویی از طریق صفحه ارتباط با ما در دسترس است.",
            ],
        ];
        $roleColorFields = [
            'ui_font_family' => [
                'label' => 'فونت کاربری کل پروژه (۳ فونت فارسی)',
                'type' => 'select',
                'default' => 'vazirmatn',
                'options' => [
                    'vazirmatn' => 'وزیرمتن (Vazirmatn) — خوانا و استاندارد',
                    'sahel' => 'ساحل (Sahel) — نرم و مدرن',
                    'shabnam' => 'شبنم (Shabnam) — شفاف و منظم',
                ],
                'description' => 'فونت پیش‌فرض تمامی پنل‌ها (مالک، خریدار، کاربر)، منوها، ورودی‌ها و صفحات عمومی.',
            ],
            'fs_h1' => ['label' => 'اندازه عنوان اصلی صفحات (px)', 'type' => 'float', 'default' => 19, 'validation' => ['nullable', 'numeric', 'min:14', 'max:28']],
            'fs_h2' => ['label' => 'اندازه عنوان بخش‌ها و کارت‌ها (px)', 'type' => 'float', 'default' => 16, 'validation' => ['nullable', 'numeric', 'min:13', 'max:24']],
            'fs_h3' => ['label' => 'اندازه زیرعنوان‌ها (px)', 'type' => 'float', 'default' => 14.5, 'validation' => ['nullable', 'numeric', 'min:12', 'max:20']],
            'fs_menu' => ['label' => 'اندازه منوهای اصلی سایدبار (px)', 'type' => 'float', 'default' => 13.5, 'validation' => ['nullable', 'numeric', 'min:11', 'max:18']],
            'fs_submenu' => ['label' => 'اندازه زیرمنوها و نوار بالا (px)', 'type' => 'float', 'default' => 13, 'validation' => ['nullable', 'numeric', 'min:11', 'max:17']],
            'fs_input' => ['label' => 'اندازه فیلدهای ورودی (px)', 'type' => 'float', 'default' => 14, 'validation' => ['nullable', 'numeric', 'min:11', 'max:18']],
            'fs_body' => ['label' => 'اندازه متن پایه و جداول (px)', 'type' => 'float', 'default' => 14, 'validation' => ['nullable', 'numeric', 'min:11', 'max:18']],
            'fs_label' => ['label' => 'اندازه برچسب فیلدها (px)', 'type' => 'float', 'default' => 13, 'validation' => ['nullable', 'numeric', 'min:11', 'max:17']],
            'fs_btn' => ['label' => 'اندازه دکمه‌ها (px)', 'type' => 'float', 'default' => 13.5, 'validation' => ['nullable', 'numeric', 'min:11', 'max:18']],
            'fs_sm' => ['label' => 'اندازه متن راهنما و بج‌ها (px)', 'type' => 'float', 'default' => 12.5, 'validation' => ['nullable', 'numeric', 'min:10.5', 'max:16']],
            'owner_primary_color' => [
                'label' => 'رنگ اصلی بخش‌های مالک سایت',
                'type' => 'color',
                'default' => '#3157c8',
                'description' => 'رنگ دکمه‌ها، لینک‌ها، تب‌های فعال و المان‌های کل صفحات مالک سایت (/admin).',
            ],
            'owner_sidebar_color' => [
                'label' => 'رنگ منوی کناری و هدرهای تیره مالک',
                'type' => 'color',
                'default' => '#141d3b',
                'description' => 'پس‌زمینه منوی کناری، نوارهای تیره و بنرهای بخش مالک سایت.',
            ],
            'buyer_primary_color' => [
                'label' => 'رنگ اصلی بخش‌های خریدار اشتراک',
                'type' => 'color',
                'default' => '#0f766e',
                'description' => 'رنگ دکمه‌ها، پلن‌های انتخابی، کارت‌ها و المان‌های کل صفحات خریدار (/panel).',
            ],
            'buyer_sidebar_color' => [
                'label' => 'رنگ منوی کناری و هدرهای تیره خریدار',
                'type' => 'color',
                'default' => '#0c2b2a',
                'description' => 'پس‌زمینه منوی کناری، درگاه و بنرهای تیره بخش خریدار اشتراک.',
            ],
            'user_primary_color' => [
                'label' => 'رنگ اصلی بخش‌های کاربر (اعضای زیرمجموعه)',
                'type' => 'color',
                'default' => '#6d28d9',
                'description' => 'رنگ دکمه‌ها، لینک‌ها و المان‌های صفحه امنیت حساب و پنل کاربران عضو.',
            ],
            'user_sidebar_color' => [
                'label' => 'رنگ منوی کناری و هدرهای تیره کاربر',
                'type' => 'color',
                'default' => '#1e1b4b',
                'description' => 'پس‌زمینه منوی کناری و هدرهای تیره برای کاربران عضو و زیرمجموعه‌ها.',
            ],
        ];
        if (isset($groups['general']['fields']) && is_array($groups['general']['fields'])) {
            $newGeneralFields = [];
            foreach ($groups['general']['fields'] as $gk => $gm) {
                $newGeneralFields[$gk] = $gm;
                if ($gk === 'primary_color') {
                    foreach ($roleColorFields as $rck => $rcm) {
                        if (!isset($groups['general']['fields'][$rck])) {
                            $newGeneralFields[$rck] = $rcm;
                        }
                    }
                }
            }
            foreach ($roleColorFields as $rck => $rcm) {
                if (!isset($newGeneralFields[$rck])) {
                    $newGeneralFields[$rck] = $rcm;
                }
            }
            $groups['general']['fields'] = $newGeneralFields;
        }
        if (isset($groups['auth']['fields']) && is_array($groups['auth']['fields'])) {
            foreach ($loginCustomizationFields as $fk => $fMeta) {
                if (!isset($groups['auth']['fields'][$fk])) {
                    $groups['auth']['fields'][$fk] = $fMeta;
                }
            }
        }
        if (isset($groups['security']['fields']['password_min'])) {
            $groups['security']['fields']['password_min']['validation'] = ['nullable', 'integer', 'min:4', 'max:64'];
        }
        if (isset($groups['notifications']['fields']) && is_array($groups['notifications']['fields'])) {
            $nfFields = $groups['notifications']['fields'];
            if (isset($nfFields['sms_provider'])) {
                $nfFields['sms_provider']['options'] = [
                    'log' => 'حالت شبیه‌ساز لاگ (توسعه بدون هزینه)',
                    'kavenegar' => 'کاوه‌نگار (Kavenegar)',
                    'melipayamak' => 'ملی‌پیامک (Melipayamak)',
                    'mellipayamak' => 'ملی‌پیامک (کلید سازگار قبلی)',
                    'ippanel' => 'فرازاس‌ام‌اس / IPPanel Edge',
                    'custom_http' => 'وب‌سرویس اختصاصی (Custom HTTPS)',
                ];
                if (! isset($nfFields['sms_provider']['default'])) {
                    $nfFields['sms_provider']['default'] = 'log';
                }
            }
            if (! isset($nfFields['sms_pattern_code'])) {
                $nfFields['sms_pattern_code'] = [
                    'label' => 'کد الگوی OTP/خدماتی (Pattern / Template)',
                    'type' => 'text',
                    'default' => '',
                    'description' => 'در صورت نیاز به ارسال سریع روی خط خدماتی (Lookup/Pattern) نام یا کد الگو را وارد کنید.',
                ];
            }
            if (! isset($nfFields['sms_custom_endpoint'])) {
                $nfFields['sms_custom_endpoint'] = [
                    'label' => 'نشانی وب‌سرویس اختصاصی پیامک (فقط HTTPS)',
                    'type' => 'text',
                    'default' => '',
                    'description' => 'تنها زمانی استفاده می‌شود که ارائه‌دهنده پیامک روی «وب‌سرویس اختصاصی» تنظیم شده باشد.',
                ];
            }
            $groups['notifications']['fields'] = $nfFields;
        }
        if (isset($groups['storage']['fields']) && is_array($groups['storage']['fields'])) {
            if (! isset($groups['storage']['fields']['seo_keywords'])) {
                $groups['storage']['fields']['seo_keywords'] = [
                    'label' => 'کلمات کلیدی پیش‌فرض (Meta Keywords)',
                    'type' => 'text',
                    'default' => '',
                    'description' => 'کلمات کلیدی اصلی سایت جداشده با ویرگول برای صفحات عمومی.',
                ];
            }
            if (! isset($groups['storage']['fields']['seo_default_image'])) {
                $groups['storage']['fields']['seo_default_image'] = [
                    'label' => 'تصویر پیش‌فرض اشتراک‌گذاری (OG Image URL)',
                    'type' => 'text',
                    'default' => '',
                    'description' => 'نشانی تصویر استاندارد (1200x630) برای نمایش در پیش‌نمایش شبکه‌های اجتماعی.',
                ];
            }
        }
        config(['platform-config.groups' => $groups]);
    }

    private function syncSazehAuthConfig(): void
    {
        if ($this->app->runningInConsole() && !$this->app->runningUnitTests()) {
            return;
        }

        try {
            if (!Schema::hasTable('platform_settings')) {
                return;
            }

            /** @var SettingsService $settings */
            $settings = $this->app->make(SettingsService::class);

            $publicRegistration = $settings->get('auth', 'public_registration', null);
            if ($publicRegistration !== null) {
                $isPublic = filter_var($publicRegistration, FILTER_VALIDATE_BOOLEAN);
                config([
                    'sazeh.registration.mode' => $isPublic ? 'public' : 'closed',
                ]);
            }

            $loginMethod = $settings->get('auth', 'login_method', null);
            if ($loginMethod !== null) {
                $method = strtolower(trim((string) $loginMethod, " \t\n\r\0\x0B\"'"));
                $isMixed = in_array($method, ['mixed', 'both', 'all'], true);
                $allowOtp = str_contains($method, 'otp') || $isMixed;
                $allowPassword = str_contains($method, 'password') || $isMixed;
                if (!$allowOtp && !$allowPassword) {
                    $allowPassword = true;
                }
                config([
                    'sazeh.login.otp' => $allowOtp,
                    'sazeh.login.password' => $allowPassword,
                    'sazeh.login.method' => $method,
                ]);
            }

            $captchaEnabled = $settings->get('auth', 'captcha_enabled', null);
            if ($captchaEnabled !== null) {
                config([
                    'sazeh.login.captcha' => filter_var($captchaEnabled, FILTER_VALIDATE_BOOLEAN),
                ]);
            }

            $tenancyMode = $settings->get('operating_mode', 'tenancy_mode', null);
            if (is_string($tenancyMode) && $tenancyMode !== '') {
                config(['sazeh.operating_mode' => $tenancyMode]);
            }

            $siteName = $settings->get('general', 'site_name', null);
            if (is_string($siteName) && $siteName !== '') {
                config(['app.name' => $siteName]);
            }

            $uiFont = strtolower(trim((string) $settings->get('general', 'ui_font_family', 'vazirmatn'), " \t\n\r\0\x0B\"\x27"));
            if (!in_array($uiFont, ['vazirmatn', 'sahel', 'shabnam'], true)) {
                $uiFont = 'vazirmatn';
            }
            config(['sazeh.ui_font' => $uiFont]);

            $fsDefaults = [
                'h1' => 19.0, 'h2' => 16.0, 'h3' => 14.5,
                'menu' => 13.5, 'submenu' => 13.0, 'input' => 14.0,
                'body' => 14.0, 'label' => 13.0, 'btn' => 13.5, 'sm' => 12.5,
            ];
            $fsSizes = [];
            foreach ($fsDefaults as $fk => $fDef) {
                $rawFs = $settings->get('general', 'fs_' . $fk, null);
                $numFs = is_numeric($rawFs) ? (float) $rawFs : $fDef;
                $fsSizes[$fk] = round(max(10.5, min(28.0, $numFs)), 1);
            }
            config(['sazeh.ui_font_sizes' => $fsSizes]);

            $normHex = static function ($v): ?string {
                $v = trim((string) $v, " \t\n\r\0\x0B\"'");
                if (preg_match('/^#?([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $v, $m)) {
                    $h = $m[1];
                    if (strlen($h) === 3) {
                        $h = $h[0].$h[0].$h[1].$h[1].$h[2].$h[2];
                    }
                    return '#' . strtolower($h);
                }
                return null;
            };
            $ownerPri = $normHex($settings->get('general', 'owner_primary_color', null))
                ?? $normHex($settings->get('general', 'primary_color', null));
            $ownerSide = $normHex($settings->get('general', 'owner_sidebar_color', null));
            $buyerPri = $normHex($settings->get('general', 'buyer_primary_color', null));
            $buyerSide = $normHex($settings->get('general', 'buyer_sidebar_color', null));
            $userPri = $normHex($settings->get('general', 'user_primary_color', null));
            $userSide = $normHex($settings->get('general', 'user_sidebar_color', null));

            if ($ownerPri !== null) {
                config(['sazeh.panels.platform.color' => $ownerPri]);
            }
            if ($ownerSide !== null) {
                config(['sazeh.panels.platform.sidebar' => $ownerSide]);
            }
            if ($buyerPri !== null) {
                config(['sazeh.panels.workspace.color' => $buyerPri]);
            }
            if ($buyerSide !== null) {
                config(['sazeh.panels.workspace.sidebar' => $buyerSide]);
            }
            if ($userPri !== null) {
                config(['sazeh.panels.user.color' => $userPri]);
            }
            if ($userSide !== null) {
                config(['sazeh.panels.user.sidebar' => $userSide]);
            }

            $sessionLifetime = $settings->get('security', 'session_lifetime', null);
            if (is_numeric($sessionLifetime) && (int) $sessionLifetime > 0) {
                config(['session.lifetime' => (int) $sessionLifetime]);
            }

            $smsEnabledCfg = filter_var($settings->get('notifications', 'sms_enabled', true), FILTER_VALIDATE_BOOLEAN);
            $smsProviderCfg = strtolower(trim((string) $settings->get('notifications', 'sms_provider', 'log')));
            if ($smsProviderCfg === 'mellipayamak') {
                $smsProviderCfg = 'melipayamak';
            }
            $smsApiKeyCfg = trim((string) $settings->get('notifications', 'sms_api_key', ''));
            $smsEndpointCfg = trim((string) $settings->get('notifications', 'sms_custom_endpoint', ''));
            $smsUsesLog = ! $smsEnabledCfg
                || $smsProviderCfg === ''
                || $smsProviderCfg === 'log'
                || ($smsProviderCfg === 'custom_http' ? $smsEndpointCfg === '' : $smsApiKeyCfg === '');
            config([
                'sazeh.sms.driver' => $smsUsesLog ? 'log' : $smsProviderCfg,
            ]);

            $smtpHost = trim((string) $settings->get('notifications', 'smtp_host', ''));
            if (! $this->app->runningUnitTests() && $smtpHost !== '' && $smtpHost !== 'smtp.example.com') {
                config([
                    'mail.default' => 'smtp',
                    'mail.mailers.smtp.host' => $smtpHost,
                    'mail.mailers.smtp.port' => (int) $settings->get('notifications', 'smtp_port', 587),
                    'mail.mailers.smtp.username' => (string) $settings->get('notifications', 'smtp_user', ''),
                    'mail.mailers.smtp.password' => (string) $settings->get('notifications', 'smtp_password', ''),
                ]);
                $mailFrom = trim((string) $settings->get('notifications', 'mail_from', ''));
                if ($mailFrom !== '' && $mailFrom !== 'no-reply@example.com') {
                    config(['mail.from.address' => $mailFrom]);
                }
            }

            $passwordMin = $settings->get('security', 'password_min', null);
            if (!is_numeric($passwordMin)) {
                $passwordMin = $settings->get('security', 'password_min_length', null);
            }
            if (!is_numeric($passwordMin)) {
                $dbMinRow = \Illuminate\Support\Facades\DB::table('platform_settings')
                    ->where('scope', 'platform')
                    ->whereNull('scope_id')
                    ->where('group_name', 'security')
                    ->whereIn('setting_key', ['password_min', 'password_min_length'])
                    ->pluck('setting_value', 'setting_key')
                    ->all();
                $passwordMin = $dbMinRow['password_min'] ?? ($dbMinRow['password_min_length'] ?? null);
            }
            if (is_numeric($passwordMin) && (int) $passwordMin >= 4) {
                $minLen = max(4, min(64, (int) $passwordMin));
                config([
                    'sazeh.security.password_min' => $minLen,
                    'sazeh.password_min' => $minLen,
                    'auth.password_min' => $minLen,
                ]);
            }
        } catch (\Throwable) {
            // نادیده‌گرفتن خطا هنگام اجرای دستورات اولیه یا نبود جدول
        }
    }
}
