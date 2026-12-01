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

                    if ($sessionToken !== '' && ($sentToken === '' || !hash_equals($sessionToken, $sentToken))) {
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
            if (is_string($content) && stripos($content, '</body>') !== false && !str_contains($content, 'refreshCsrfToken')) {
                $pos = strripos($content, '</body>');
                if ($pos !== false) {
                    $response->setContent(substr($content, 0, $pos) . $script . substr($content, $pos));
                }
            }
        }

        return $response;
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
            if (!is_array($parsed) || empty($parsed['host'])) {
                return false;
            }
            $originHost = strtolower($parsed['host'] . (isset($parsed['port']) ? ':' . $parsed['port'] : ''));
            return $originHost === $expectedHost;
        }

        $referer = (string) $request->header('Referer', '');
        if ($referer !== '') {
            $parsed = parse_url($referer);
            if (!is_array($parsed) || empty($parsed['host'])) {
                return false;
            }
            $refHost = strtolower($parsed['host'] . (isset($parsed['port']) ? ':' . $parsed['port'] : ''));
            return $refHost === $expectedHost;
        }

        return $fetchSite === 'same-origin';
    }

    private function shouldInjectCsrfSync(Request $request, Response $response): bool
    {
        if (!$request->isMethod('GET') || $request->expectsJson() || $request->ajax()) {
            return false;
        }
        if ($response->isRedirection()) {
            return false;
        }
        $contentType = strtolower((string) $response->headers->get('Content-Type', ''));
        if ($contentType !== '' && !str_contains($contentType, 'text/html')) {
            return false;
        }
        return true;
    }
}
