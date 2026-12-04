<?php

namespace App\Modules\Auth\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

/**
 * همگام‌سازی خودکار توکن CSRF در تب‌های باز / حافظه مرورگر (bfcache)
 * و جلوگیری از خطای 419 Page Expired در مسیرهای تغییر پنل (/context) و خروج (/logout).
 */
class RefreshCsrfAndHandleContext
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('POST')) {
            $path = trim($request->path(), '/');

            if (in_array($path, ['context', 'logout'], true) && $this->isStrictlySameOrigin($request)) {
                if ($path === 'context' && $request->user() === null) {
                    return redirect('/login')
                        ->with('status', 'نشست کاربری شما منقضی شده است؛ لطفاً دوباره وارد شوید.');
                }

                if ($request->hasSession()) {
                    $sessionToken = (string) $request->session()->token();
                    $sentToken = (string) ($request->input('_token') ?: $request->header('X-CSRF-TOKEN') ?: '');

                    if ($sessionToken !== '' && ($sentToken === '' || ! hash_equals($sessionToken, $sentToken))) {
                        $request->merge(['_token' => $sessionToken]);
                        $request->headers->set('X-CSRF-TOKEN', $sessionToken);
                    }
                }
            }
        }

        $response = $next($request);

        if ($this->shouldInjectCsrfSync($request, $response)) {
            $tokenUrl = Route::has('auth.csrf.token')
                ? route('auth.csrf.token')
                : url('/auth/csrf-token');

            $snippetTemplate = <<<'HTML'

<script>
(function () {
    var csrfUrl = __CSRF_TOKEN_URL__;
    function applyCsrfToken(token) {
        if (!token) return;
        var meta = document.querySelector('meta[name="csrf-token"]');
        if (meta) meta.setAttribute('content', token);
        document.querySelectorAll('input[name="_token"]').forEach(function (inp) {
            inp.value = token;
        });
        if (window.axios && window.axios.defaults && window.axios.defaults.headers && window.axios.defaults.headers.common) {
            window.axios.defaults.headers.common['X-CSRF-TOKEN'] = token;
        }
    }
    function refreshCsrfToken() {
        fetch(csrfUrl, {
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (data) {
            if (data && data.token) applyCsrfToken(data.token);
        })
        .catch(function () {});
    }
    window.addEventListener('pageshow', function (e) {
        if (e && e.persisted) refreshCsrfToken();
    });
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) refreshCsrfToken();
    });
})();
</script>
HTML;

            $script = str_replace(
                '__CSRF_TOKEN_URL__',
                json_encode($tokenUrl, JSON_UNESCAPED_SLASHES),
                $snippetTemplate
            );

            $content = $response->getContent();
            if (is_string($content) && stripos($content, '</body>') !== false) {
                $inject = '';
                if (! str_contains($content, 'refreshCsrfToken')) {
                    $inject .= $script;
                }
                if ($this->isAuthUiPage($request) && ! str_contains($content, 'sazehAuthUiEnhance')) {
                    $inject .= $this->buildAuthEnhancerScript();
                }
                if ($inject !== '') {
                    $pos = strripos($content, '</body>');
                    if ($pos !== false) {
                        $response->setContent(substr($content, 0, $pos) . $inject . substr($content, $pos));
                    }
                }
            }
        }

        return $response;
    }

    private function isAuthUiPage(Request $request): bool
    {
        $path = trim($request->path(), '/');
        $ownerPrefix = class_exists(\App\Modules\Auth\Support\PlatformOwnerAuthService::class)
            ? \App\Modules\Auth\Support\PlatformOwnerAuthService::loginPrefix()
            : 'owner-portal';

        if (in_array($path, [
            'login',
            'register',
            'customer/login',
            'customer/register',
            'forgot-password',
            $ownerPrefix . '/login',
            $ownerPrefix . '/forgot-password',
        ], true)) {
            return true;
        }

        return str_starts_with($path, 'reset-password') || str_starts_with($path, 'customer/security');
    }

    private function buildAuthEnhancerScript(): string
    {
        $forgotUrl = Route::has('auth.password.request')
            ? route('auth.password.request')
            : url('/forgot-password');

        $tpl = <<<'HTML'

<script>
(function sazehAuthUiEnhance() {
    var forgotUrl = __FORGOT_URL__;
    var openSvg = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>';
    var closedSvg = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" y1="2" x2="22" y2="22"/></svg>';

    function enhancePasswordInputs() {
        document.querySelectorAll('input[type="password"]').forEach(function (inp) {
            if (inp.dataset.sazehEyeAttached === '1') return;
            var parent = inp.parentElement;
            if (!parent) return;
            if (parent.querySelector('.eye-btn, .js-eye-toggle, #toggleLoginPassBtn, .sazeh-eye-btn')) {
                inp.dataset.sazehEyeAttached = '1';
                return;
            }
            var wrap = document.createElement('span');
            wrap.className = 'sazeh-pwd-wrap';
            wrap.style.cssText = 'position:relative;display:block;width:100%;';
            parent.insertBefore(wrap, inp);
            wrap.appendChild(inp);
            var existingPadLeft = parseInt(window.getComputedStyle(inp).paddingLeft || '12', 10);
            if (isNaN(existingPadLeft) || existingPadLeft < 40) {
                inp.style.paddingLeft = '42px';
            }
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'sazeh-eye-btn';
            btn.setAttribute('aria-label', 'نمایش یا مخفی‌کردن رمز عبور');
            btn.title = 'نمایش رمز عبور';
            btn.style.cssText = 'position:absolute;left:6px;top:50%;transform:translateY(-50%);width:32px;height:32px;border:0;border-radius:8px;background:transparent;color:#64748b;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;z-index:2;';
            btn.innerHTML = openSvg;
            btn.addEventListener('click', function () {
                var showing = inp.type === 'text';
                inp.type = showing ? 'password' : 'text';
                btn.innerHTML = showing ? openSvg : closedSvg;
                btn.title = showing ? 'نمایش رمز عبور' : 'مخفی‌کردن رمز عبور';
            });
            wrap.appendChild(btn);
            inp.dataset.sazehEyeAttached = '1';
        });
    }

    function enhanceForgotLinkOnLogin() {
        var path = (window.location.pathname || '').replace(/\/+$/, '');
        if (path !== '/login' && path !== '/customer/login') return;
        if (document.querySelector('a[href*="forgot-password"]')) return;
        var targetUrl = path === '/customer/login' ? (forgotUrl + '?from=customer') : forgotUrl;
        var passInp = document.querySelector('form input[type="password"]');
        var hostForm = passInp ? passInp.closest('form') : document.querySelector('main form, .card form, .auth-card form, .box form, form');
        if (!hostForm) return;
        var holder = document.createElement('div');
        holder.style.cssText = 'margin:10px 0 6px;text-align:center;font-size:12.5px;';
        var link = document.createElement('a');
        link.href = targetUrl;
        link.textContent = 'فراموشی رمز عبور؟ بازیابی رمز';
        link.style.cssText = 'color:#047857;font-weight:700;text-decoration:none;';
        holder.appendChild(link);
        hostForm.appendChild(holder);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            enhancePasswordInputs();
            enhanceForgotLinkOnLogin();
        });
    } else {
        enhancePasswordInputs();
        enhanceForgotLinkOnLogin();
    }
})();
</script>
HTML;

        return str_replace('__FORGOT_URL__', json_encode($forgotUrl, JSON_UNESCAPED_SLASHES), $tpl);
    }

    private function isStrictlySameOrigin(Request $request): bool
    {
        $fetchSite = strtolower((string) $request->header('Sec-Fetch-Site', ''));
        if ($fetchSite !== '' && $fetchSite !== 'same-origin') {
            return false;
        }

        $expectedHost = strtolower($request->getHttpHost());

        $origin = (string) $request->header('Origin', '');
        if ($origin !== '') {
            $parsed = parse_url($origin);
            if (! is_array($parsed) || empty($parsed['host'])) {
                return false;
            }
            $originHost = strtolower($parsed['host'] . (isset($parsed['port']) ? ':' . $parsed['port'] : ''));

            return $originHost === $expectedHost;
        }

        $referer = (string) $request->header('Referer', '');
        if ($referer !== '') {
            $parsed = parse_url($referer);
            if (! is_array($parsed) || empty($parsed['host'])) {
                return false;
            }
            $refHost = strtolower($parsed['host'] . (isset($parsed['port']) ? ':' . $parsed['port'] : ''));

            return $refHost === $expectedHost;
        }

        return $fetchSite === 'same-origin';
    }

    private function shouldInjectCsrfSync(Request $request, Response $response): bool
    {
        if (! $request->isMethod('GET') || $request->expectsJson() || $request->ajax()) {
            return false;
        }
        if ($response->isRedirection()) {
            return false;
        }
        $contentType = strtolower((string) $response->headers->get('Content-Type', ''));
        if ($contentType !== '' && ! str_contains($contentType, 'text/html')) {
            return false;
        }

        return true;
    }
}
