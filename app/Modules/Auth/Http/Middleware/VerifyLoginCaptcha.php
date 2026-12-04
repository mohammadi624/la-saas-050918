<?php

namespace App\Modules\Auth\Http\Middleware;

use App\Modules\Auth\Support\SazehAuthBridge;
use Closure;
use Illuminate\Http\Request;

class VerifyLoginCaptcha
{
    public function handle(Request $request, Closure $next)
    {
        if (!$request->isMethod('POST')) {
            return $next($request);
        }

        $path = trim($request->path(), '/');
        $isOtpSend = ($path === 'login/otp/send')
            || ($path === 'login/otp' && !$request->filled('code'))
            || ($path === 'customer/login/otp' && !$request->filled('code'));

        $ownerPrefix = class_exists(\App\Modules\Auth\Support\PlatformOwnerAuthService::class)
            ? \App\Modules\Auth\Support\PlatformOwnerAuthService::loginPrefix()
            : 'owner-portal';
        $ownerLoginPath = $ownerPrefix . '/login';
        $ownerRecoverySendPath = $ownerPrefix . '/forgot-password/send';

        $requiresCaptcha = in_array($path, [
            'login',
            'register',
            'customer/login',
            'customer/register',
            'forgot-password/mobile/send',
            'forgot-password/email/send',
            $ownerLoginPath,
            $ownerRecoverySendPath,
        ], true) || $isOtpSend;

        if (!$requiresCaptcha || !SazehAuthBridge::isCaptchaEnabled()) {
            return $next($request);
        }

        if (in_array($path, ['register', 'customer/register'], true) && !SazehAuthBridge::isPublicRegistrationEnabled()) {
            return $next($request);
        }

        $code = (string) $request->input('captcha_code', '');
        $cleanCode = strtolower(preg_replace('/\s+/', '', SazehAuthBridge::normalizeDigits($code)) ?? '');

        $captchaOk = false;
        if ($isOtpSend && $cleanCode !== '') {
            $verifiedOtpCaptcha = session('sazeh_otp_verified_captcha');
            if (is_array($verifiedOtpCaptcha)
                && !empty($verifiedOtpCaptcha['hash'])
                && ((time() - (int) ($verifiedOtpCaptcha['at'] ?? 0)) <= 600)
                && \Illuminate\Support\Facades\Hash::check($cleanCode, (string) $verifiedOtpCaptcha['hash'])
                && !session()->has('sazeh_login_captcha_hash')) {
                $captchaOk = true;
            }
        }

        if (!$captchaOk) {
            $captchaOk = SazehAuthBridge::verifyCaptcha($code);
            if ($captchaOk && $isOtpSend && $cleanCode !== '') {
                session([
                    'sazeh_otp_verified_captcha' => [
                        'hash' => \Illuminate\Support\Facades\Hash::make($cleanCode),
                        'at' => time(),
                    ],
                ]);
            } elseif (!$captchaOk && $isOtpSend) {
                session()->forget('sazeh_otp_verified_captcha');
            }
        }

        if (!$captchaOk) {
            $message = 'کد امنیتی صحیح نیست یا منقضی شده است.';

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => $message,
                    'errors' => ['captcha_code' => [$message]],
                ], 422);
            }

            $redirect = back()
                ->withInput($request->except(['password', 'password_confirmation', 'captcha_code']))
                ->withErrors(['captcha_code' => $message]);

            if ($path === 'forgot-password/email/send') {
                $redirect->with('recovery_channel', 'email');
            } elseif ($path === 'forgot-password/mobile/send') {
                $redirect->with('recovery_channel', 'mobile');
            }

            return $redirect;
        }

        return $next($request);
    }
}
