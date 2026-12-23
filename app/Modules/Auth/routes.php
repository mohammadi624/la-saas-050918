<?php

use App\Modules\Auth\Http\Controllers\CaptchaController;
use App\Modules\Auth\Http\Controllers\PlatformOwnerAuthController;
use App\Modules\Auth\Support\PlatformOwnerAuthService;
use App\Modules\Auth\Http\Controllers\PasswordRecoveryController;
use App\Modules\Auth\Http\Controllers\RegistrationVerificationController;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->group(function () {
    Route::get('/auth/captcha', [CaptchaController::class, 'refresh'])->name('auth.captcha.refresh');
    Route::get('/auth/csrf-token', [CaptchaController::class, 'csrfToken'])->name('auth.csrf.token');
    Route::post('/register/verification/send', [RegistrationVerificationController::class, 'sendCode'])->name('auth.register.code.send');
    Route::get('/terms', [PasswordRecoveryController::class, 'showTerms'])->name('auth.terms');
    Route::get('/login/terms', [PasswordRecoveryController::class, 'showTerms'])->name('auth.login.terms');
    Route::get('/forgot-password', [PasswordRecoveryController::class, 'showForgotForm'])->name('auth.password.request');
    Route::post('/forgot-password/mobile/send', [PasswordRecoveryController::class, 'sendMobileCode'])->name('auth.password.mobile.send');
    Route::post('/forgot-password/mobile/verify', [PasswordRecoveryController::class, 'resetByMobile'])->name('auth.password.mobile.verify');
    Route::post('/forgot-password/email/send', [PasswordRecoveryController::class, 'sendEmailLink'])->name('auth.password.email.send');
    Route::post('/forgot-password/email/verify', [PasswordRecoveryController::class, 'resetByEmailCode'])->name('auth.password.email.verify');
    Route::get('/reset-password/{token}', [PasswordRecoveryController::class, 'showResetForm'])->name('auth.password.reset');
    Route::post('/reset-password', [PasswordRecoveryController::class, 'submitResetForm'])->name('auth.password.update');
});

// درگاه اختصاصی ورود مالک و تیم مدیریت پلتفرم (احراز هویت دوعاملی اجباری: رمز عبور + کد تایید)
Route::middleware('web')->group(function () {
    $ownerPrefix = class_exists(PlatformOwnerAuthService::class)
        ? PlatformOwnerAuthService::loginPrefix()
        : 'owner-portal';

    Route::prefix($ownerPrefix)->group(function () {
        Route::get('/', [PlatformOwnerAuthController::class, 'showPortal'])
            ->name('sazeh.platform.portal');
        Route::get('/plugins/{key}', [PlatformOwnerAuthController::class, 'showPluginDashboard'])
            ->where('key', '[a-zA-Z0-9_-]+')
            ->name('sazeh.platform.portal.plugin');
        Route::put('/plugins/{key}/settings', [PlatformOwnerAuthController::class, 'savePluginSettings'])
            ->where('key', '[a-zA-Z0-9_-]+')
            ->name('sazeh.platform.portal.plugin.settings');
        Route::post('/plugins/{key}/toggle', [PlatformOwnerAuthController::class, 'togglePluginFromPortal'])
            ->where('key', '[a-zA-Z0-9_-]+')
            ->name('sazeh.platform.portal.plugin.toggle');
        Route::get('/login', [PlatformOwnerAuthController::class, 'showLogin'])->name('sazeh.platform.login');
        Route::post('/login', [PlatformOwnerAuthController::class, 'verifyCredentials'])
            ->middleware('throttle:20,1')
            ->name('sazeh.platform.login.verify');
        Route::post('/login/verify-code', [PlatformOwnerAuthController::class, 'verifyCode'])
            ->middleware('throttle:20,1')
            ->name('sazeh.platform.login.code');
        Route::post('/login/resend', [PlatformOwnerAuthController::class, 'resendCode'])
            ->middleware('throttle:10,1')
            ->name('sazeh.platform.login.resend');
        Route::post('/login/cancel', [PlatformOwnerAuthController::class, 'cancelChallenge'])
            ->name('sazeh.platform.login.cancel');

        Route::get('/forgot-password', [PlatformOwnerAuthController::class, 'showForgotPassword'])
            ->name('sazeh.platform.password.request');
        Route::post('/forgot-password/send', [PlatformOwnerAuthController::class, 'sendRecoveryCode'])
            ->middleware('throttle:10,1')
            ->name('sazeh.platform.password.send');
        Route::post('/forgot-password/verify', [PlatformOwnerAuthController::class, 'resetPasswordWithCode'])
            ->middleware('throttle:20,1')
            ->name('sazeh.platform.password.reset');
        Route::post('/forgot-password/resend', [PlatformOwnerAuthController::class, 'resendRecoveryCode'])
            ->middleware('throttle:10,1')
            ->name('sazeh.platform.password.resend');
        Route::post('/forgot-password/cancel', [PlatformOwnerAuthController::class, 'cancelRecovery'])
            ->name('sazeh.platform.password.cancel');
    });
});
