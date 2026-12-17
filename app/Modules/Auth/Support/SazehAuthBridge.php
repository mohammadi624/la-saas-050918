<?php

namespace App\Modules\Auth\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/**
 * پل تشخیص خودکار مسیرها، تنظیمات و تولید/تایید کد امنیتی (CAPTCHA) برای هسته Sazeh Core
 */
class SazehAuthBridge
{
    public static function resolveUiFont(?string $fontKey = null): array
    {
        $catalog = [
            'vazirmatn' => [
                'key' => 'vazirmatn',
                'label' => 'وزیرمتن (Vazirmatn)',
                'stack' => "'Vazirmatn', Tahoma, system-ui, sans-serif",
                'url' => 'https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css',
            ],
            'sahel' => [
                'key' => 'sahel',
                'label' => 'ساحل (Sahel)',
                'stack' => "'Sahel', 'Vazirmatn', Tahoma, system-ui, sans-serif",
                'url' => 'https://cdn.jsdelivr.net/gh/rastikerdar/sahel-font@v3.4.0/dist/font-face.css',
            ],
            'shabnam' => [
                'key' => 'shabnam',
                'label' => 'شبنم (Shabnam)',
                'stack' => "'Shabnam', 'Vazirmatn', Tahoma, system-ui, sans-serif",
                'url' => 'https://cdn.jsdelivr.net/gh/rastikerdar/shabnam-font@v5.0.1/dist/font-face.css',
            ],
        ];

        $raw = $fontKey !== null ? $fontKey : config('sazeh.ui_font', 'vazirmatn');
        $key = strtolower(trim((string) $raw, " \t\n\r\0\x0B\"\x27"));
        if (!isset($catalog[$key])) {
            $key = 'vazirmatn';
        }

        $chosen = $catalog[$key];
        $cssUrls = [$chosen['url']];
        if ($key !== 'vazirmatn') {
            $cssUrls[] = $catalog['vazirmatn']['url'];
        }

        return [
            'key' => $chosen['key'],
            'label' => $chosen['label'],
            'stack' => $chosen['stack'],
            'cssUrls' => $cssUrls,
            'catalog' => $catalog,
        ];
    }

    public static function resolveUiFontSizes(?array $generalRows = null): array
    {
        $defaults = [
            'h1' => 19.0,
            'h2' => 16.0,
            'h3' => 14.5,
            'menu' => 13.5,
            'submenu' => 13.0,
            'input' => 14.0,
            'body' => 14.0,
            'label' => 13.0,
            'btn' => 13.5,
            'sm' => 12.5,
        ];
        $cfg = config('sazeh.ui_font_sizes', []);
        $out = [];
        foreach ($defaults as $k => $def) {
            $raw = $generalRows['fs_' . $k] ?? ($cfg[$k] ?? $def);
            $val = is_numeric($raw) ? (float) $raw : $def;
            $out[$k] = round(max(10.5, min(28.0, $val)), 1);
        }
        return $out;
    }

    public static function normalizeDigits(string $value): string
    {
        $persian = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹','٠','١','٢','٣','٤','٥','٦','٧','٨','٩'];
        $latin   = ['0','1','2','3','4','5','6','7','8','9','0','1','2','3','4','5','6','7','8','9'];
        return str_replace($persian, $latin, $value);
    }

    public static function isCaptchaEnabled(): bool
    {
        $enabled = (bool) config('sazeh.login.captcha', true);

        try {
            if (Schema::hasTable('platform_settings')) {
                $val = DB::table('platform_settings')
                    ->where('scope', 'platform')
                    ->whereNull('scope_id')
                    ->where('group_name', 'auth')
                    ->where('setting_key', 'captcha_enabled')
                    ->value('setting_value');

                if ($val !== null) {
                    $enabled = filter_var($val, FILTER_VALIDATE_BOOLEAN);
                }
            }
        } catch (\Throwable) {
        }

        return $enabled;
    }

    public static function issueCaptcha(): array
    {
        $alphabet = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
        $max = strlen($alphabet) - 1;
        $code = '';
        for ($i = 0; $i < 5; $i++) {
            $code .= $alphabet[random_int(0, $max)];
        }

        try {
            session()->forget('sazeh_otp_verified_captcha');
            session([
                'sazeh_login_captcha_hash' => Hash::make(strtolower($code)),
                'sazeh_login_captcha_at' => time(),
            ]);
        } catch (\Throwable) {
        }

        return [
            'svg' => self::renderCaptchaSvg($code),
        ];
    }

    public static function verifyCaptcha(?string $input): bool
    {
        $hash = session('sazeh_login_captcha_hash');
        $issuedAt = (int) session('sazeh_login_captcha_at', 0);
        session()->forget(['sazeh_login_captcha_hash', 'sazeh_login_captcha_at']);

        if (!is_string($hash) || $hash === '' || $issuedAt <= 0) {
            return false;
        }

        if ((time() - $issuedAt) > 600) {
            return false;
        }

        $clean = strtolower(preg_replace('/\s+/', '', self::normalizeDigits((string) $input)) ?? '');
        if ($clean === '') {
            return false;
        }

        return Hash::check($clean, $hash);
    }

    public static function renderCaptchaSvg(string $code): string
    {
        $palette = ['#0f172a', '#1e3a8a', '#1e293b', '#0f766e', '#334155'];
        $chars = str_split($code);

        $y1 = random_int(8, 34);
        $y2 = random_int(8, 34);
        $y3 = random_int(8, 34);
        $y4 = random_int(8, 34);

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="152" height="44" viewBox="0 0 152 44" role="img" aria-label="کد امنیتی">';
        $svg .= '<rect width="152" height="44" rx="8" fill="#f8fafc"/>';
        $svg .= '<path d="M0 15H152M0 30H152M38 0V44M76 0V44M114 0V44" stroke="#e2e8f0" stroke-width="0.8"/>';
        $svg .= '<path d="M4 ' . $y1 . ' Q 52 ' . $y2 . ', 98 ' . $y3 . ' T 148 ' . $y4 . '" fill="none" stroke="#94a3b8" stroke-width="1.35" stroke-dasharray="3 2" opacity="0.75"/>';
        $svg .= '<path d="M6 ' . (42 - $y2) . ' Q 64 ' . (42 - $y3) . ', 146 ' . (42 - $y1) . '" fill="none" stroke="#cbd5e1" stroke-width="1.2"/>';

        for ($d = 0; $d < 6; $d++) {
            $cx = random_int(10, 142);
            $cy = random_int(6, 38);
            $svg .= '<circle cx="' . $cx . '" cy="' . $cy . '" r="1.2" fill="#94a3b8" opacity="0.6"/>';
        }

        foreach ($chars as $idx => $ch) {
            $x = 20 + ($idx * 27) + random_int(-2, 2);
            $y = random_int(26, 31);
            $rot = random_int(-13, 13);
            $color = $palette[($idx + random_int(0, 4)) % count($palette)];
            $svg .= '<text x="' . $x . '" y="' . $y . '" fill="' . $color . '" font-family="ui-monospace, SFMono-Regular, Menlo, Consolas, monospace" font-size="22" font-weight="800" text-anchor="middle" transform="rotate(' . $rot . ' ' . $x . ' ' . $y . ')">' . htmlspecialchars($ch, ENT_QUOTES, 'UTF-8') . '</text>';
        }

        $svg .= '</svg>';
        return $svg;
    }

    public static function resolveContract(): array
    {
        $loginAction = Route::has('sazeh.login.password') ? route('sazeh.login.password') : url('/login');
        $loginIdentifierName = 'login';
        $otpSendAction = Route::has('sazeh.login.otp') ? route('sazeh.login.otp') : null;
        $otpVerifyAction = Route::has('sazeh.login.otp.verify') ? route('sazeh.login.otp.verify') : null;
        $otpSingleAction = null;
        $otpIdentifierName = 'mobile';

        // ۱) بررسی مسیرهای ثبت‌شده در روتر لاراول (فقط مسیرهای /login برای جلوگیری از تداخل با OTP پنل‌ها)
        if (!$otpSendAction || !$otpVerifyAction) {
            foreach (Route::getRoutes() as $route) {
                $methods = $route->methods();
                if (!in_array('POST', $methods, true)) {
                    continue;
                }
                $uri = '/' . ltrim((string) $route->uri(), '/');
                $name = strtolower((string) ($route->getName() ?? ''));

                if (!str_starts_with($uri, '/login') && !str_starts_with($name, 'sazeh.login')) {
                    continue;
                }

                if ($uri === '/login' && !$loginAction) {
                    $loginAction = url($uri);
                }

                if (str_contains($uri, 'otp')) {
                    if (!$otpVerifyAction && (str_contains($uri, 'verify') || str_contains($name, 'verify'))) {
                        $otpVerifyAction = url($uri);
                    } elseif (!$otpSendAction && (str_contains($uri, 'send') || str_contains($uri, 'request') || str_contains($name, 'send') || $uri === '/login/otp')) {
                        $otpSendAction = url($uri);
                    } elseif (!$otpSingleAction) {
                        $otpSingleAction = url($uri);
                    }
                }
            }
        }

        // ۲) خواندن نام فیلد و اکشن اصلی از ویو پیش‌فرض پکیج sazeh-core (در صورت وجود)
        $candidateViews = [
            base_path('packages/sazeh-core/resources/views/auth/login.blade.php'),
            base_path('packages/sazeh-core/resources/views/login.blade.php'),
            base_path('resources/views/auth/login.blade.php'),
        ];

        foreach ($candidateViews as $file) {
            if (!is_file($file)) {
                continue;
            }
            $raw = @file_get_contents($file);
            if (!is_string($raw) || $raw === '') {
                continue;
            }
            if (preg_match('/name=["\x27](email|username|identifier|login)["\x27]/', $raw, $m)) {
                $loginIdentifierName = $m[1];
            }
            if (preg_match('/name=["\x27](mobile|phone|cellphone)["\x27]/', $raw, $m)) {
                $otpIdentifierName = $m[1];
            }
            break;
        }

        $loginMethod = strtolower(trim((string) config('sazeh.login.method', 'mobile_otp'), " \t\n\r\0\x0B\"'"));
        $allowOtp = (bool) config('sazeh.login.otp', true);
        $allowPassword = (bool) config('sazeh.login.password', true);
        $allowRegister = config('sazeh.registration.mode', 'closed') === 'public';
        $captchaEnabled = (bool) config('sazeh.login.captcha', true);
        $passwordMin = 10;

        $siteName = (string) config('app.name', 'پلتفرم جامع SaaS');
        $loginSiteTitle = '';
        $logoUrl = '';
        $showLeftPanel = true;
        $leftImageUrl = '';
        $rightVisual = 'none';
        $rightImageUrl = '';
        $colorTheme = 'cobalt';
        $showTerms = true;
        $termsTitle = 'قوانین و شرایط استفاده از فروشگاه و پلتفرم';
        $generalRows = [];
        $termsText = "۱. ورود به حساب کاربری و ثبت سفارش به منزله مطالعه و پذیرش کامل قوانین و شرایط فعلی فروشگاه است.
۲. حفظ محرمانگی رمز عبور، کد پیامکی (OTP) و اطلاعات حساب کاربری بر عهده کاربر است.
۳. کلیه خدمات، اشتراک‌ها و سفارش‌های ثبت‌شده مطابق تعرفه و مشخصات درج‌شده در پنل ارائه می‌شوند.
۴. در صورت بروز هرگونه خطا یا نیاز به پشتیبانی، تیم پاسخگویی از طریق صفحه ارتباط با ما در دسترس است.";

        try {
            if (Schema::hasTable('platform_settings')) {
                $generalRows = DB::table('platform_settings')
                    ->where('scope', 'platform')
                    ->whereNull('scope_id')
                    ->where('group_name', 'general')
                    ->pluck('setting_value', 'setting_key');

                if (isset($generalRows['site_name']) && trim((string) $generalRows['site_name']) !== '') {
                    $siteName = trim((string) $generalRows['site_name']);
                }

                $rows = DB::table('platform_settings')
                    ->where('scope', 'platform')
                    ->whereNull('scope_id')
                    ->whereIn('group_name', ['auth', 'security'])
                    ->pluck('setting_value', 'setting_key');

                if (isset($rows['public_registration'])) {
                    $allowRegister = filter_var($rows['public_registration'], FILTER_VALIDATE_BOOLEAN);
                }
                if (isset($rows['login_method'])) {
                    $loginMethod = strtolower(trim((string) $rows['login_method'], " \t\n\r\0\x0B\"'"));
                    $isMixed = in_array($loginMethod, ['mixed', 'both', 'all'], true);
                    $allowOtp = str_contains($loginMethod, 'otp') || $isMixed;
                    $allowPassword = str_contains($loginMethod, 'password') || $isMixed;
                    if (!$allowOtp && !$allowPassword) {
                        $allowPassword = true;
                    }
                }
                if (isset($rows['captcha_enabled'])) {
                    $captchaEnabled = filter_var($rows['captcha_enabled'], FILTER_VALIDATE_BOOLEAN);
                }
                $rawPasswordMin = $rows['password_min'] ?? ($rows['min_password_length'] ?? null);
                if ($rawPasswordMin !== null) {
                    $cleanedMin = trim((string) $rawPasswordMin, " \t\n\r\0\x0B\"\x27");
                    if (is_numeric($cleanedMin)) {
                        $passwordMin = max(4, min(64, (int) $cleanedMin));
                    }
                }
                if (isset($rows['login_site_title'])) {
                    $loginSiteTitle = trim((string) $rows['login_site_title']);
                }
                if (isset($rows['login_logo_url'])) {
                    $logoUrl = trim((string) $rows['login_logo_url']);
                }
                if (isset($rows['login_show_left_panel'])) {
                    $showLeftPanel = filter_var($rows['login_show_left_panel'], FILTER_VALIDATE_BOOLEAN);
                }
                if (isset($rows['login_left_image_url'])) {
                    $leftImageUrl = trim((string) $rows['login_left_image_url']);
                }
                if (isset($rows['login_right_visual']) && trim((string) $rows['login_right_visual']) !== '') {
                    $rightVisual = trim((string) $rows['login_right_visual']);
                }
                if (isset($rows['login_right_image_url'])) {
                    $rightImageUrl = trim((string) $rows['login_right_image_url']);
                }
                if (isset($rows['login_color_theme']) && in_array($rows['login_color_theme'], ['owner', 'buyer', 'user', 'cobalt', 'emerald', 'indigo', 'ocean'], true)) {
                    $colorTheme = (string) $rows['login_color_theme'];
                }
                if (isset($rows['login_show_terms'])) {
                    $showTerms = filter_var($rows['login_show_terms'], FILTER_VALIDATE_BOOLEAN);
                }
                if (isset($rows['login_terms_title']) && trim((string) $rows['login_terms_title']) !== '') {
                    $termsTitle = trim((string) $rows['login_terms_title']);
                }
                if (isset($rows['login_terms_text']) && trim((string) $rows['login_terms_text']) !== '') {
                    $termsText = trim((string) $rows['login_terms_text']);
                }
            }
        } catch (\Throwable) {
        }

        if ($loginSiteTitle !== '') {
            $siteName = $loginSiteTitle;
        }

        $registerUrl = Route::has('sazeh.register')
            ? route('sazeh.register')
            : (Route::has('register') ? route('register') : url('/register'));

        $captchaRefreshUrl = Route::has('auth.captcha.refresh')
            ? route('auth.captcha.refresh')
            : url('/auth/captcha');

        $termsUrl = Route::has('auth.terms')
            ? route('auth.terms')
            : url('/terms');

        $themePalette = null;
        if (in_array($colorTheme, ['owner', 'buyer', 'user'], true)) {
            $normHex = static function ($v, string $fb): string {
                $v = trim((string) $v);
                if (preg_match('/^#?([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $v, $m)) {
                    $h = $m[1];
                    if (strlen($h) === 3) {
                        $h = $h[0].$h[0].$h[1].$h[1].$h[2].$h[2];
                    }
                    return '#' . strtolower($h);
                }
                return $fb;
            };
            $mixHex = static function (string $hexA, string $hexB, float $w): string {
                $a = ltrim($hexA, '#');
                $b = ltrim($hexB, '#');
                $r1 = hexdec(substr($a, 0, 2)); $g1 = hexdec(substr($a, 2, 2)); $b1 = hexdec(substr($a, 4, 2));
                $r2 = hexdec(substr($b, 0, 2)); $g2 = hexdec(substr($b, 2, 2)); $b2 = hexdec(substr($b, 4, 2));
                return sprintf('#%02x%02x%02x',
                    (int) round($r1 * (1 - $w) + $r2 * $w),
                    (int) round($g1 * (1 - $w) + $g2 * $w),
                    (int) round($b1 * (1 - $w) + $b2 * $w)
                );
            };
            if ($colorTheme === 'buyer') {
                $rawPri = $generalRows['buyer_primary_color'] ?? config('sazeh.panels.workspace.color', '#0f766e');
                $rawSide = $generalRows['buyer_sidebar_color'] ?? config('sazeh.panels.workspace.sidebar', '#0c2b2a');
                $pri = $normHex($rawPri, '#0f766e');
                $side = $normHex($rawSide, '#0c2b2a');
            } elseif ($colorTheme === 'user') {
                $rawPri = $generalRows['user_primary_color'] ?? config('sazeh.panels.user.color', '#6d28d9');
                $rawSide = $generalRows['user_sidebar_color'] ?? config('sazeh.panels.user.sidebar', '#1e1b4b');
                $pri = $normHex($rawPri, '#6d28d9');
                $side = $normHex($rawSide, '#1e1b4b');
            } else {
                $rawPri = $generalRows['owner_primary_color'] ?? ($generalRows['primary_color'] ?? config('sazeh.panels.platform.color', '#3157c8'));
                $rawSide = $generalRows['owner_sidebar_color'] ?? config('sazeh.panels.platform.sidebar', '#141d3b');
                $pri = $normHex($rawPri, '#3157c8');
                $side = $normHex($rawSide, '#141d3b');
            }
            $ah = ltrim($pri, '#');
            $r = hexdec(substr($ah, 0, 2)); $g = hexdec(substr($ah, 2, 2)); $b = hexdec(substr($ah, 4, 2));
            $soft = $mixHex($pri, '#ffffff', 0.91);
            $themePalette = [
                'accent' => $pri,
                'accentHover' => $mixHex($pri, '#000000', 0.18),
                'accentRing' => "rgba({$r}, {$g}, {$b}, 0.16)",
                'accentSoft' => $soft,
                'soft' => $soft,
                'accentSoftBorder' => $mixHex($pri, '#ffffff', 0.72),
                'btnBg' => $mixHex($pri, '#0f172a', 0.20),
                'btnHover' => $mixHex($pri, '#020617', 0.34),
                'paneBg' => 'linear-gradient(155deg, ' . $mixHex($side, '#020617', 0.35) . ' 0%, ' . $side . ' 55%, ' . $mixHex($side, $pri, 0.28) . ' 100%)',
                'idxColor' => $mixHex($pri, '#ffffff', 0.45),
            ];
        }

        $uiFontMeta = self::resolveUiFont($generalRows['ui_font_family'] ?? null);
        $uiFontSizes = self::resolveUiFontSizes(is_array($generalRows) ? $generalRows : ($generalRows instanceof \Illuminate\Support\Collection ? $generalRows->all() : []));

        return [
            'uiFontKey' => $uiFontMeta['key'],
            'uiFontStack' => $uiFontMeta['stack'],
            'uiFontCssUrls' => $uiFontMeta['cssUrls'],
            'uiFontSizes' => $uiFontSizes,
            'loginAction' => $loginAction,
            'loginIdentifierName' => $loginIdentifierName,
            'otpSendAction' => $otpSendAction ?? $otpSingleAction ?? url('/login/otp'),
            'otpVerifyAction' => $otpVerifyAction ?? $otpSingleAction ?? url('/login/otp/verify'),
            'otpIdentifierName' => $otpIdentifierName,
            'loginMethod' => $loginMethod,
            'allowOtp' => $allowOtp,
            'allowPassword' => $allowPassword,
            'allowRegister' => $allowRegister,
            'captchaEnabled' => $captchaEnabled,
            'captchaRefreshUrl' => $captchaRefreshUrl,
            'registerUrl' => $registerUrl,
            'termsUrl' => $termsUrl,
            'passwordMin' => $passwordMin,
            'siteName' => $siteName,
            'logoUrl' => $logoUrl,
            'showLeftPanel' => $showLeftPanel,
            'leftImageUrl' => $leftImageUrl,
            'rightVisual' => $rightVisual,
            'rightImageUrl' => $rightImageUrl,
            'colorTheme' => $colorTheme,
            'themePalette' => $themePalette,
            'showTerms' => $showTerms,
            'termsTitle' => $termsTitle,
            'termsText' => $termsText,
        ];
    }

    public static function isPublicRegistrationEnabled(): bool
    {
        $allowRegister = config('sazeh.registration.mode', 'closed') === 'public';

        try {
            if (Schema::hasTable('platform_settings')) {
                $val = DB::table('platform_settings')
                    ->where('scope', 'platform')
                    ->whereNull('scope_id')
                    ->where('group_name', 'auth')
                    ->where('setting_key', 'public_registration')
                    ->value('setting_value');

                if ($val !== null) {
                    $allowRegister = filter_var($val, FILTER_VALIDATE_BOOLEAN);
                }
            }
        } catch (\Throwable) {
        }

        return $allowRegister;
    }

    public static function resolveRegisterContract(): array
    {
        $registerAction = Route::has('sazeh.register.store')
            ? route('sazeh.register.store')
            : (Route::has('register') ? route('register') : url('/register'));

        $loginUrl = Route::has('login') ? route('login') : url('/login');
        $sendCodeUrl = Route::has('auth.register.code.send')
            ? route('auth.register.code.send')
            : url('/register/verification/send');

        $nameField = 'name';
        $mobileField = 'mobile';
        $emailField = 'email';
        $emailRequired = false;
        $coreEmailRequired = false;
        $businessField = 'business_name';
        $hasBusinessField = true;

        $candidateViews = [
            base_path('packages/sazeh-core/resources/views/auth/register.blade.php'),
            base_path('packages/sazeh-core/resources/views/register.blade.php'),
            base_path('resources/views/auth/register.blade.php'),
        ];

        foreach ($candidateViews as $file) {
            if (!is_file($file)) {
                continue;
            }
            $raw = @file_get_contents($file);
            if (!is_string($raw) || $raw === '') {
                continue;
            }

            if (preg_match('/name=["\x27](full_name|fullname|name)["\x27]/', $raw, $m)) {
                $nameField = $m[1];
            }
            if (preg_match('/name=["\x27]mobile["\x27]/', $raw)) {
                $mobileField = 'mobile';
            } elseif (preg_match('/name=["\x27](phone_number|cellphone|phone)["\x27]/', $raw, $m)) {
                $mobileField = $m[1];
            }
            if (preg_match('/<input[^>]*name=["\x27]email["\x27][^>]*required/i', $raw)
                && !str_contains($raw, 'ایمیل (اختیاری)')) {
                $coreEmailRequired = true;
            }

            if (preg_match('/name=["\x27](tenant_name|business_name|workspace_name|company_name|site_name|store_name|shop_name|organization_name|panel_name|tenant|company|business|workspace)["\x27]/', $raw, $m)) {
                $businessField = $m[1];
                $hasBusinessField = true;
            } elseif (preg_match_all('/name=["\x27]([a-zA-Z0-9_]+)["\x27]/', $raw, $allMatches)) {
                $ignored = ['_token', '_method', $nameField, $mobileField, 'email', 'password', 'password_confirmation', 'captcha_code', 'verification_code', 'terms'];
                foreach ($allMatches[1] as $detected) {
                    if (!in_array($detected, $ignored, true)) {
                        $businessField = $detected;
                        $hasBusinessField = true;
                        break;
                    }
                }
            }
            break;
        }

        // تکمیل تشخیص از کنترلر اصلی ثبت‌نام در صورت وجود
        $controllerFiles = array_merge(
            glob(base_path('packages/sazeh-core/src/**/RegisterController.php')) ?: [],
            glob(base_path('packages/sazeh-core/src/*/*/RegisterController.php')) ?: [],
            [
                base_path('packages/sazeh-core/src/Http/Controllers/Auth/RegisterController.php'),
                base_path('packages/sazeh-core/src/Http/Controllers/RegisterController.php'),
                app_path('Http/Controllers/Auth/RegisterController.php'),
            ]
        );

        foreach ($controllerFiles as $ctrl) {
            if (!is_string($ctrl) || !is_file($ctrl)) {
                continue;
            }
            $raw = @file_get_contents($ctrl);
            if (!is_string($raw) || $raw === '') {
                continue;
            }
            if (preg_match('/["\x27](tenant_name|business_name|workspace_name|company_name|site_name|store_name|shop_name|organization_name|panel_name)["\x27]\s*=>/', $raw, $m)) {
                $businessField = $m[1];
                $hasBusinessField = true;
            }
            if (preg_match('/["\x27]mobile["\x27]\s*=>/', $raw)) {
                $mobileField = 'mobile';
            } elseif (preg_match('/["\x27](phone_number|cellphone|phone)["\x27]\s*=>/', $raw, $m)) {
                $mobileField = $m[1];
            }
            if (preg_match('/["\x27]name["\x27]\s*=>/', $raw)) {
                $nameField = 'name';
            } elseif (preg_match('/["\x27](full_name|fullname)["\x27]\s*=>/', $raw, $m)) {
                $nameField = $m[1];
            }
            if (preg_match('/["\x27]email["\x27]\s*=>[^;\n]*required/', $raw)) {
                $coreEmailRequired = true;
            }
            break;
        }

        $defaultLabels = [
            'mobile' => 'شماره موبایل',
            'phone' => 'تلفن ثابت',
            'email' => 'ایمیل',
            'first_name' => 'نام',
            'last_name' => 'نام خانوادگی',
            'full_name' => 'نام و نام خانوادگی',
            'name' => 'نام و نام خانوادگی',
            'username' => 'نام کاربری',
            'password' => 'رمز عبور',
            'password_confirmation' => 'تکرار رمز عبور',
            'company_name' => 'نام شرکت / کسب‌وکار',
            'business_name' => 'نام کسب‌وکار / سایت شما',
            'national_code' => 'شناسه ملی / کد ملی',
            'address' => 'آدرس',
            'postal_code' => 'کد پستی',
            'city' => 'شهر',
            'province' => 'استان',
            'referral_code' => 'کد معرف',
        ];

        $policies = [];
        $hasDbPolicies = false;

        try {
            $rows = null;
            if (class_exists('Saas\\PlatformConfig\\Models\\RegistrationFieldPolicy')) {
                $modelClass = 'Saas\\PlatformConfig\\Models\\RegistrationFieldPolicy';
                $rows = $modelClass::query()->orderBy('sort_order')->get();
            } elseif (Schema::hasTable('registration_field_policies')) {
                $rows = DB::table('registration_field_policies')->orderBy('sort_order')->get();
            } elseif (Schema::hasTable('registration_fields')) {
                $rows = DB::table('registration_fields')->orderBy('sort_order')->get();
            }

            if ($rows !== null && count($rows) > 0) {
                $hasDbPolicies = true;
                foreach ($rows as $row) {
                    $key = trim((string) ($row->field_key ?? $row->field_name ?? ''));
                    if ($key === '') {
                        continue;
                    }
                    $rawState = $row->state ?? 'optional';
                    $state = $rawState instanceof \BackedEnum ? (string) $rawState->value : strtolower(trim((string) $rawState));
                    if (!in_array($state, ['required', 'optional', 'hidden'], true)) {
                        $state = 'optional';
                    }
                    $label = trim((string) ($row->field_label ?? $row->label ?? $row->title ?? ''));
                    if ($label === '') {
                        $label = $defaultLabels[$key] ?? $key;
                    }
                    $policies[] = [
                        'key' => $key,
                        'label' => $label,
                        'state' => $state,
                        'sort_order' => (int) ($row->sort_order ?? 0),
                    ];
                }
            }
        } catch (\Throwable) {
        }

        if (!$hasDbPolicies || count($policies) === 0) {
            $policies = [
                ['key' => 'first_name', 'label' => 'نام', 'state' => 'required', 'sort_order' => 1],
                ['key' => 'last_name', 'label' => 'نام خانوادگی', 'state' => 'required', 'sort_order' => 2],
                ['key' => 'company_name', 'label' => 'نام شرکت / کسب‌وکار', 'state' => $hasBusinessField ? 'required' : 'hidden', 'sort_order' => 3],
                ['key' => 'mobile', 'label' => 'شماره موبایل', 'state' => 'required', 'sort_order' => 4],
                ['key' => 'email', 'label' => 'ایمیل', 'state' => $coreEmailRequired ? 'required' : 'optional', 'sort_order' => 5],
                ['key' => 'password', 'label' => 'رمز عبور', 'state' => 'required', 'sort_order' => 6],
                ['key' => 'password_confirmation', 'label' => 'تکرار رمز عبور', 'state' => 'required', 'sort_order' => 7],
                ['key' => 'referral_code', 'label' => 'کد معرف', 'state' => 'optional', 'sort_order' => 8],
            ];
        } else {
            $hasRefInPolicies = false;
            $maxSortOrder = 0;
            foreach ($policies as $pol) {
                $maxSortOrder = max($maxSortOrder, (int) ($pol['sort_order'] ?? 0));
                if (($pol['key'] ?? '') === 'referral_code') {
                    $hasRefInPolicies = true;
                }
            }
            if (!$hasRefInPolicies) {
                $policies[] = ['key' => 'referral_code', 'label' => 'کد معرف', 'state' => 'optional', 'sort_order' => $maxSortOrder + 1];
            }
        }

        // اگر سیستم معرف در تنظیمات کیف‌پول پلتفرم غیرفعال شده باشد، کد معرف در ثبت‌نام نمایش داده نشود
        $referralSystemEnabled = true;
        try {
            if (Schema::hasTable('platform_settings')) {
                $refSetting = DB::table('platform_settings')
                    ->where('scope', 'platform')
                    ->whereNull('scope_id')
                    ->where('group_name', 'wallet_referral')
                    ->where('setting_key', 'referral_enabled')
                    ->value('setting_value');
                if ($refSetting !== null) {
                    $referralSystemEnabled = filter_var($refSetting, FILTER_VALIDATE_BOOLEAN);
                }
            }
        } catch (\Throwable) {
        }
        if (!$referralSystemEnabled) {
            foreach ($policies as $idx => $pol) {
                if (($pol['key'] ?? '') === 'referral_code') {
                    $policies[$idx]['state'] = 'hidden';
                }
            }
        }

        $policyMap = [];
        foreach ($policies as $pol) {
            $policyMap[$pol['key']] = $pol['state'];
        }

        $emailRequired = ($policyMap['email'] ?? ($coreEmailRequired ? 'required' : 'optional')) === 'required';

        return [
            'registerAction' => $registerAction,
            'loginUrl' => $loginUrl,
            'sendCodeUrl' => $sendCodeUrl,
            'nameField' => $nameField,
            'mobileField' => $mobileField,
            'emailField' => $emailField,
            'emailRequired' => $emailRequired,
            'coreEmailRequired' => $coreEmailRequired,
            'businessField' => $businessField,
            'hasBusinessField' => $hasBusinessField,
            'policies' => $policies,
            'policyMap' => $policyMap,
            'hasDbPolicies' => $hasDbPolicies,
        ];
    }
}
