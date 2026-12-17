<?php

declare(strict_types=1);

namespace App\Modules\Plugins\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Sazeh\Core\Contracts\PlatformSettingsContract;
use Sazeh\Core\Plugins\DomainPluginRegistry;
use Sazeh\Core\Support\OperatingModeResolver;

/**
 * سرویس مدیریت امن محتوای صفحه معرفی اول سایت (/)، فایل میانی قابل تعویض و فوتر ارتباط با مالک.
 */
final class LandingContentService
{
    public const CACHE_KEY = 'sazeh:landing_config_v1';

    private const MAX_UPLOAD_BYTES = 524288; // 512 KB

    private const SLUG_PATTERN = '/^[a-z0-9][a-z0-9_-]{0,60}$/';

    private const BUILTIN_LABELS = [
        'default' => 'قالب پیش‌فرض معرفی (اصلی · دو ستونه)',
        'minimal' => 'قالب مینیمال و متمرکز (تک‌ستونه)',
        'plugin-focus' => 'قالب تمرکز بر معرفی افزونه فعال',
    ];

    /**
     * فهرست گزینه‌های مجاز برای فیلد انتخاب فایل بخش میانی در تنظیمات پلتفرم.
     *
     * @return array<string, string>
     */
    public static function availableBodyOptions(): array
    {
        $options = [
            'blade:default' => self::BUILTIN_LABELS['default'] . ' — resources/views/landing/default.blade.php',
            'blade:minimal' => self::BUILTIN_LABELS['minimal'] . ' — resources/views/landing/minimal.blade.php',
            'blade:plugin-focus' => self::BUILTIN_LABELS['plugin-focus'] . ' — resources/views/landing/plugin-focus.blade.php',
        ];

        $viewsDir = resource_path('views/landing');
        if (is_dir($viewsDir)) {
            $bladeFiles = glob($viewsDir . DIRECTORY_SEPARATOR . '*.blade.php') ?: [];
            sort($bladeFiles);
            foreach ($bladeFiles as $file) {
                $base = basename($file, '.blade.php');
                if (! preg_match(self::SLUG_PATTERN, $base)) {
                    continue;
                }
                $key = 'blade:' . $base;
                if (! array_key_exists($key, $options)) {
                    $options[$key] = 'فایل Blade سفارشی: ' . $base . '.blade.php';
                }
            }

            $htmlFiles = glob($viewsDir . DIRECTORY_SEPARATOR . '*.html') ?: [];
            sort($htmlFiles);
            foreach ($htmlFiles as $file) {
                $base = basename($file, '.html');
                if (! preg_match(self::SLUG_PATTERN, $base)) {
                    continue;
                }
                $options['html:' . $base] = 'فایل HTML در پوشه landing: ' . $base . '.html';
            }
        }

        $uploadDir = storage_path('app/landing');
        if (is_dir($uploadDir)) {
            $uploaded = glob($uploadDir . DIRECTORY_SEPARATOR . '*.html') ?: [];
            sort($uploaded);
            foreach ($uploaded as $file) {
                $base = basename($file, '.html');
                if (! preg_match(self::SLUG_PATTERN, $base)) {
                    continue;
                }
                $options['upload:' . $base] = 'فایل HTML آپلودشده: ' . $base . '.html';
            }
        }

        try {
            if (app()->bound(DomainPluginRegistry::class)) {
                /** @var DomainPluginRegistry $registry */
                $registry = app(DomainPluginRegistry::class);
                foreach ($registry->active() as $plugin) {
                    $pKey = strtolower(trim((string) $plugin->key()));
                    if (! preg_match('/^[a-z][a-z0-9_]{0,40}$/', $pKey)) {
                        continue;
                    }
                    $candidateView = 'plugin_' . $pKey . '::landing';
                    if (view()->exists($candidateView)) {
                        $title = method_exists($plugin, 'title') ? (string) $plugin->title() : $pKey;
                        $options['plugin:' . $pKey] = 'صفحه معرفی افزونه: ' . $title . ' (' . $candidateView . ')';
                    }
                }
            }
        } catch (\Throwable) {
        }

        $options['inline'] = 'محتوای HTML سفارشی مستقیم (کادر ویرایش همین صفحه)';

        return $options;
    }

    /**
     * ذخیره امن فایل HTML آپلودشده توسط مدیر پلتفرم در storage/app/landing/.
     * هرگز اجازه آپلود فایل PHP یا Blade از طریق مرورگر داده نمی‌شود.
     *
     * @throws \InvalidArgumentException
     */
    public function storeUploadedHtml(UploadedFile $file): string
    {
        if (! $file->isValid()) {
            throw new \InvalidArgumentException('فایل آپلودشده معتبر نیست.');
        }

        $ext = strtolower(trim((string) $file->getClientOriginalExtension()));
        if (! in_array($ext, ['html', 'htm'], true)) {
            throw new \InvalidArgumentException('تنها آپلود فایل‌های با پسوند .html یا .htm مجاز است.');
        }

        $size = (int) ($file->getSize() ?? 0);
        if ($size <= 0 || $size > self::MAX_UPLOAD_BYTES) {
            throw new \InvalidArgumentException('حجم فایل HTML باید بین ۱ بایت تا ۵۱۲ کیلوبایت باشد.');
        }

        $raw = @file_get_contents($file->getRealPath() ?: '');
        if (! is_string($raw) || trim($raw) === '') {
            throw new \InvalidArgumentException('فایل HTML خالی یا غیرقابل خواندن است.');
        }

        if (str_contains($raw, "\0")) {
            throw new \InvalidArgumentException('فایل باینری مجاز نیست؛ لطفاً فایل متنی HTML با رمزگذاری UTF-8 بارگذاری کنید.');
        }

        $origName = pathinfo((string) $file->getClientOriginalName(), PATHINFO_FILENAME);
        $slug = Str::slug($origName, '-');
        $slug = strtolower(preg_replace('/[^a-z0-9_-]/', '', $slug) ?: '');
        if ($slug === '' || ! preg_match(self::SLUG_PATTERN, $slug)) {
            $slug = 'custom-' . date('Ymd-His');
        }
        $slug = substr($slug, 0, 50);

        $dir = storage_path('app/landing');
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $realDir = realpath($dir);
        if ($realDir === false) {
            throw new \InvalidArgumentException('امکان ایجاد پوشه ذخیره فایل لندینگ وجود ندارد.');
        }

        $target = $realDir . DIRECTORY_SEPARATOR . $slug . '.html';
        if (! str_starts_with($target, $realDir . DIRECTORY_SEPARATOR)) {
            throw new \InvalidArgumentException('مسیر فایل نامعتبر است.');
        }

        $clean = $this->extractBodyFragment($raw);
        $clean = $this->sanitizeHtml($clean);
        @file_put_contents($target, $clean, LOCK_EX);

        return 'upload:' . $slug;
    }

    /**
     * بررسی معتبر بودن کلید فایل میانی انتخاب‌شده.
     */
    public function normalizeBodyKey(string $raw): string
    {
        $val = trim($raw);
        if ($val === '' || $val === 'inline') {
            return $val === '' ? 'blade:default' : 'inline';
        }
        if (preg_match('/^(blade|html|upload):([a-z0-9][a-z0-9_-]{0,60})$/', $val)) {
            return $val;
        }
        if (preg_match('/^plugin:([a-z][a-z0-9_]{0,40})$/', $val)) {
            return $val;
        }
        return 'blade:default';
    }

    /**
     * تعیین ایمن منبع بخش میانی با کنترل دقیق مسیر (بدون امکان Path Traversal).
     *
     * @return array{mode: 'blade'|'html', view?: string, html?: string, sourceLabel: string, key: string}
     */
    public function resolveBody(string $selectedKey, string $inlineHtml = ''): array
    {
        $key = $this->normalizeBodyKey($selectedKey);

        if ($key === 'inline') {
            $cleaned = $this->sanitizeHtml($this->extractBodyFragment($inlineHtml));
            if (trim($cleaned) !== '') {
                return [
                    'mode' => 'html',
                    'html' => $cleaned,
                    'sourceLabel' => 'HTML سفارشی تنظیمات',
                    'key' => 'inline',
                ];
            }
            $key = 'blade:default';
        }

        if (str_starts_with($key, 'plugin:')) {
            $pKey = substr($key, 7);
            $viewName = 'plugin_' . $pKey . '::landing';
            if (preg_match('/^[a-z][a-z0-9_]{0,40}$/', $pKey) && view()->exists($viewName)) {
                return [
                    'mode' => 'blade',
                    'view' => $viewName,
                    'sourceLabel' => $viewName,
                    'key' => $key,
                ];
            }
        }

        if (str_starts_with($key, 'blade:')) {
            $slug = substr($key, 6);
            $baseDir = resource_path('views/landing');
            $resolved = $this->confinedRealPath($baseDir, $slug . '.blade.php');
            if ($resolved !== null && view()->exists('landing.' . $slug)) {
                return [
                    'mode' => 'blade',
                    'view' => 'landing.' . $slug,
                    'sourceLabel' => 'resources/views/landing/' . $slug . '.blade.php',
                    'key' => $key,
                ];
            }
        }

        if (str_starts_with($key, 'html:')) {
            $slug = substr($key, 5);
            $resolved = $this->confinedRealPath(resource_path('views/landing'), $slug . '.html');
            if ($resolved !== null) {
                $raw = (string) (@file_get_contents($resolved) ?: '');
                return [
                    'mode' => 'html',
                    'html' => $this->sanitizeHtml($this->extractBodyFragment($raw)),
                    'sourceLabel' => 'resources/views/landing/' . $slug . '.html',
                    'key' => $key,
                ];
            }
        }

        if (str_starts_with($key, 'upload:')) {
            $slug = substr($key, 7);
            $resolved = $this->confinedRealPath(storage_path('app/landing'), $slug . '.html');
            if ($resolved !== null) {
                $raw = (string) (@file_get_contents($resolved) ?: '');
                return [
                    'mode' => 'html',
                    'html' => $this->sanitizeHtml($this->extractBodyFragment($raw)),
                    'sourceLabel' => 'storage/app/landing/' . $slug . '.html',
                    'key' => $key,
                ];
            }
        }

        if (view()->exists('landing.default')) {
            return [
                'mode' => 'blade',
                'view' => 'landing.default',
                'sourceLabel' => 'resources/views/landing/default.blade.php',
                'key' => 'blade:default',
            ];
        }

        return [
            'mode' => 'html',
            'html' => '',
            'sourceLabel' => 'built-in-fallback',
            'key' => 'blade:default',
        ];
    }

    /**
     * اگر کاربر یک فایل HTML کامل (دارای <body>) آپلود کرده باشد، تنها بدنه آن استخراج می‌شود.
     */
    private function extractBodyFragment(string $raw): string
    {
        if (preg_match('/<body\b[^>]*>(.*)<\/body>/is', $raw, $m)) {
            return trim($m[1]);
        }
        return trim($raw);
    }

    /**
     * پاکسازی امن HTML برای جلوگیری از XSS و اجرای کد ناامن.
     */
    public function sanitizeHtml(string $html): string
    {
        $html = preg_replace('/<\?(?:php|=)?[\s\S]*?\?>/i', '', $html) ?? '';
        $html = trim($html);
        if ($html === '') {
            return '';
        }

        $blockedTags = [
            'script', 'iframe', 'object', 'embed', 'applet', 'base',
            'meta', 'link', 'noscript', 'frame', 'frameset', 'template',
            'form', 'input', 'textarea', 'select',
        ];

        if (class_exists(\DOMDocument::class)) {
            $prevErrors = libxml_use_internal_errors(true);
            try {
                $doc = new \DOMDocument('1.0', 'UTF-8');
                $wrapped = '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body><div id="__sazeh_root__">'
                    . mb_encode_numericentity($html, [0x80, 0x10FFFF, 0, ~0], 'UTF-8')
                    . '</div></body></html>';
                $doc->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);

                foreach ($blockedTags as $tag) {
                    $nodes = $doc->getElementsByTagName($tag);
                    while ($nodes->length > 0) {
                        $node = $nodes->item(0);
                        if ($node && $node->parentNode) {
                            $node->parentNode->removeChild($node);
                        }
                    }
                }

                $all = $doc->getElementsByTagName('*');
                foreach ($all as $el) {
                    if (! $el->hasAttributes()) {
                        continue;
                    }
                    $toRemove = [];
                    foreach ($el->attributes as $attr) {
                        $name = strtolower($attr->nodeName);
                        $value = trim($attr->nodeValue);
                        if (str_starts_with($name, 'on') || $name === 'srcdoc' || $name === 'formaction') {
                            $toRemove[] = $attr->nodeName;
                            continue;
                        }
                        if (in_array($name, ['href', 'src', 'xlink:href', 'poster', 'action'], true)) {
                            $norm = preg_replace('/[\x00-\x20]+/', '', strtolower($value)) ?? '';
                            if (preg_match('/^(javascript|vbscript|data):/i', $norm)) {
                                if (! preg_match('/^data:image\/(png|jpe?g|webp|gif);base64,/i', $norm)) {
                                    $toRemove[] = $attr->nodeName;
                                }
                            }
                        }
                        if ($name === 'style') {
                            $lowStyle = preg_replace('/\/\*.*?\*\//s', '', strtolower($value)) ?? '';
                            if (preg_match('/expression\s*\(|javascript\s*:|vbscript\s*:|@import|behavior\s*:/i', $lowStyle)) {
                                $toRemove[] = $attr->nodeName;
                            }
                        }
                    }
                    foreach ($toRemove as $rm) {
                        $el->removeAttribute($rm);
                    }
                    if (strtolower($el->tagName) === 'a' && strtolower($el->getAttribute('target')) === '_blank') {
                        $el->setAttribute('rel', 'noopener noreferrer');
                    }
                }

                $root = $doc->getElementById('__sazeh_root__');
                if ($root !== null) {
                    $out = '';
                    foreach ($root->childNodes as $child) {
                        $out .= $doc->saveHTML($child);
                    }
                    return trim($out);
                }
            } catch (\Throwable) {
            } finally {
                libxml_clear_errors();
                libxml_use_internal_errors($prevErrors);
            }
        }

        // Fallback regex sanitization if DOMDocument is unavailable
        foreach ($blockedTags as $tag) {
            $html = preg_replace('/<' . $tag . '\b[^>]*>[\s\S]*?<\/' . $tag . '>/i', '', $html) ?? $html;
            $html = preg_replace('/<' . $tag . '\b[^>]*\/?>/i', '', $html) ?? $html;
        }
        $html = preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html) ?? $html;
        $html = preg_replace('/(href|src)\s*=\s*(["\'])\s*(?:javascript|vbscript|data):[^"\']*\2/i', '$1="#"', $html) ?? $html;

        return trim($html);
    }

    /**
     * نرمال‌سازی و اعتبارسنجی امن لینک‌ها (از جمله @username پیام‌رسان‌ها).
     */
    public function safeUrl(string $raw, string $platform = ''): string
    {
        $val = trim($raw);
        if ($val === '') {
            return '';
        }

        $handle = ltrim($val, '@');
        $isBareHandle = ! str_contains($val, '://')
            && ! str_starts_with($val, '/')
            && ! str_starts_with($val, '#')
            && ! str_starts_with(strtolower($val), 'mailto:')
            && ! str_starts_with(strtolower($val), 'tel:');

        if ($isBareHandle) {
            $val = match ($platform) {
                'bale' => 'https://ble.ir/' . rawurlencode($handle),
                'telegram' => 'https://t.me/' . rawurlencode($handle),
                'eitaa' => 'https://eitaa.com/' . rawurlencode($handle),
                'rubika' => 'https://rubika.ir/' . rawurlencode($handle),
                'instagram' => 'https://instagram.com/' . rawurlencode($handle),
                'soroush' => 'https://splus.ir/' . rawurlencode($handle),
                'igap' => 'https://igap.net/' . rawurlencode($handle),
                'whatsapp' => $this->normalizeWhatsappUrl($val),
                'email' => filter_var($val, FILTER_VALIDATE_EMAIL) ? 'mailto:' . $val : '',
                'phone' => $this->normalizeTelUrl($val),
                default => preg_match('/^[a-z0-9.-]+\.[a-z]{2,}(\/.*)?$/i', $val) ? 'https://' . $val : '',
            };
        }

        if ($val === '') {
            return '';
        }

        if (str_starts_with($val, '#') && preg_match('/^#[a-zA-Z0-9_-]{1,80}$/', $val)) {
            return $val;
        }

        if (str_starts_with($val, '/') && ! str_starts_with($val, '//')) {
            return $val;
        }

        $scheme = strtolower((string) parse_url($val, PHP_URL_SCHEME));
        if (! in_array($scheme, ['https', 'http', 'mailto', 'tel'], true)) {
            return '';
        }

        return $val;
    }

    public function safeHexColor(string $raw, string $fallback = '#0369a1'): string
    {
        $v = trim($raw);
        if (preg_match('/^#?([0-9a-fA-F]{6})$/', $v, $m)) {
            return '#' . strtolower($m[1]);
        }
        if (preg_match('/^#?([0-9a-fA-F]{3})$/', $v, $m)) {
            $h = $m[1];
            return '#' . strtolower($h[0] . $h[0] . $h[1] . $h[1] . $h[2] . $h[2]);
        }
        return $fallback;
    }

    /**
     * آیا صفحه معرفی باید حتی با وجود homeRoute افزونه، روی مسیر ریشه (/) نمایش داده شود؟
     */
    public function shouldOverridePluginHome(PlatformSettingsContract $settings): bool
    {
        try {
            return filter_var(
                $settings->get('landing', 'override_plugin_home', false),
                FILTER_VALIDATE_BOOLEAN
            );
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * گردآوری کل داده‌های مورد نیاز برای رندر plugins::landing و قالب میانی.
     *
     * @return array<string, mixed>
     */
    public function buildViewData(
        PlatformSettingsContract $settings,
        OperatingModeResolver $operatingMode,
        DomainPluginRegistry $registry
    ): array {
        $rows = $this->readLandingSettingsCached($settings);
        $get = static fn (string $k, mixed $default = ''): string => trim((string) ($rows[$k] ?? $default));
        $getBool = static fn (string $k, bool $default = true): bool => array_key_exists($k, $rows)
            ? filter_var($rows[$k], FILTER_VALIDATE_BOOLEAN)
            : $default;

        $siteName = trim((string) $settings->get('general', 'site_name', config('app.name', 'پلتفرم سازه')));
        if ($siteName === '') {
            $siteName = 'پلتفرم سازه';
        }

        $fontInfo = $this->resolveActiveFont($settings);

        $defaultPrimary = (string) ($settings->get('general', 'owner_primary_color', '')
            ?: $settings->get('general', 'primary_color', '')
            ?: config('sazeh.panels.platform.color', '#0369a1'));
        $primaryColor = $this->safeHexColor($get('accent_color', $defaultPrimary), $this->safeHexColor($defaultPrimary, '#0369a1'));

        $activePluginsRaw = [];
        try {
            $activePluginsRaw = $registry->active();
        } catch (\Throwable) {
        }

        $activePlugins = [];
        foreach ($activePluginsRaw as $plugin) {
            if (! is_object($plugin)) {
                continue;
            }
            $pKey = method_exists($plugin, 'key') ? (string) $plugin->key() : '';
            $pTitle = method_exists($plugin, 'title') ? (string) $plugin->title() : $pKey;
            $pDesc = method_exists($plugin, 'description') ? (string) $plugin->description() : '';
            $pVer = method_exists($plugin, 'version') ? (string) $plugin->version() : '';
            $pHomeRoute = method_exists($plugin, 'homeRoute') ? trim((string) $plugin->homeRoute()) : '';
            $pHomeUrl = ($pHomeRoute !== '' && $pHomeRoute !== 'sazeh.root.home' && Route::has($pHomeRoute))
                ? route($pHomeRoute)
                : '';
            $activePlugins[] = [
                'key' => $pKey,
                'title' => $pTitle !== '' ? $pTitle : $pKey,
                'description' => $pDesc,
                'version' => $pVer,
                'home_url' => $pHomeUrl,
            ];
        }

        $firstPlugin = $activePlugins[0] ?? null;

        $logoUrl = $this->safeUrl($get('logo_url', (string) $settings->get('general', 'site_logo', '')));
        $heroImage = $this->safeUrl($get('hero_image', ''));

        $loginUrl = Route::has('sazeh.login') ? route('sazeh.login') : url('/login');
        $registerUrl = Route::has('sazeh.register') ? route('sazeh.register') : (Route::has('register') ? route('register') : '');
        $dashboardUrl = Route::has('sazeh.context')
            ? route('sazeh.context')
            : (Route::has('sazeh.dashboard') ? route('sazeh.dashboard') : url('/context'));

        $customerLoginUrl = ($operatingMode->allowsPublicCustomers() && Route::has('customer.login'))
            ? route('customer.login')
            : '';

        $subscribeRoute = Route::has('panels.subscribe.index')
            ? 'panels.subscribe.index'
            : (Route::has('sazeh.panels.subscribe')
                ? 'sazeh.panels.subscribe'
                : (Route::has('panels.storefront') ? 'panels.storefront' : null));
        $subscribeUrl = ($operatingMode->isPanelsEnabled() && $subscribeRoute) ? route($subscribeRoute) : '';

        $contactPageUrl = '';
        foreach (['contact.platform.public', 'sazeh.contact.public', 'contact.public'] as $cRoute) {
            if (Route::has($cRoute)) {
                $contactPageUrl = route($cRoute);
                break;
            }
        }

        $defaultHeroTitle = $firstPlugin !== null
            ? $firstPlugin['title']
            : 'سامانه یکپارچه مدیریت و ارائه خدمات آنلاین ' . $siteName;
        $defaultHeroSubtitle = ($firstPlugin !== null && $firstPlugin['description'] !== '')
            ? $firstPlugin['description']
            : 'زیرساخت منظم، امن و ماژولار برای راه‌اندازی سریع فضای کاری، مدیریت تیم و نقش‌ها، کنترل دسترسی دقیق و پرداخت آنلاین در یک پنل یکپارچه.';

        $ctaPrimaryUrl = $this->safeUrl($get('cta_primary_url', '')) ?: ($subscribeUrl ?: $loginUrl);
        $ctaPrimaryLabel = $get('cta_primary_label', '') ?: ($subscribeUrl ? 'شروع و مشاهده پلن‌ها' : 'ورود به حساب کاربری');
        $ctaSecondaryUrl = $this->safeUrl($get('cta_secondary_url', '')) ?: ($firstPlugin['home_url'] ?? '') ?: '#features';
        $ctaSecondaryLabel = $get('cta_secondary_label', '') ?: (($firstPlugin && $firstPlugin['home_url'] !== '') ? 'ورود به بخش عمومی افزونه' : 'مشاهده قابلیت‌ها');

        $features = [
            [
                'num' => '۰۱',
                'title' => $get('feature_1_title', 'معماری ماژولار و قابل توسعه'),
                'desc' => $get('feature_1_desc', 'افزونه‌های تخصصی بدون وابستگی و با دیتابیس مشترک یا اختصاصی به‌سادگی فعال و مدیریت می‌شوند.'),
                'span' => 2,
            ],
            [
                'num' => '۰۲',
                'title' => $get('feature_2_title', 'نقش‌ها و دسترسی‌های دقیق'),
                'desc' => $get('feature_2_desc', 'تفکیک کامل سطح دسترسی مالک، تیم هر فضای کاری و کاربران با صفحه شروع اختصاصی هر نقش.'),
                'span' => 1,
            ],
            [
                'num' => '۰۳',
                'title' => $get('feature_3_title', 'ورود امن با رمز و کد پیامکی'),
                'desc' => $get('feature_3_desc', 'احراز هویت دوحالته، تایید پیامکی، لاگ امنیتی و محافظت کامل از نشست کاربران.'),
                'span' => 1,
            ],
            [
                'num' => '۰۴',
                'title' => $get('feature_4_title', 'اشتراک، کیف پول و درگاه یکپارچه'),
                'desc' => $get('feature_4_desc', 'مدیریت خودکار دوره‌های اشتراک، سهمیه فضا و کاربران، کد تخفیف و اتصال به درگاه‌های بانکی.'),
                'span' => 2,
            ],
        ];

        $contactFallback = $getBool('sync_contact_module', true)
            ? $this->readPlatformContactFallback()
            : ['page' => null, 'items' => []];
        $pageFb = $contactFallback['page'];

        $contact = [
            'owner_name' => $get('owner_name', $siteName),
            'phone' => $get('contact_phone', ''),
            'phone_href' => $this->safeUrl($get('contact_phone', ''), 'phone'),
            'mobile' => $get('contact_mobile', ''),
            'mobile_href' => $this->safeUrl($get('contact_mobile', ''), 'phone'),
            'email' => $get('contact_email', ''),
            'email_href' => $this->safeUrl($get('contact_email', ''), 'email'),
            'address' => $get('contact_address', is_object($pageFb) ? trim((string) ($pageFb->address ?? '')) : ''),
            'working_hours' => $get('working_hours', is_object($pageFb) ? trim((string) ($pageFb->working_hours ?? '')) : ''),
        ];

        $socials = [];
        $socialDefs = [
            'bale' => ['label' => 'بله', 'key' => 'social_bale', 'color' => '#10b981'],
            'telegram' => ['label' => 'تلگرام', 'key' => 'social_telegram', 'color' => '#38bdf8'],
            'eitaa' => ['label' => 'ایتا', 'key' => 'social_eitaa', 'color' => '#fb923c'],
            'rubika' => ['label' => 'روبیکا', 'key' => 'social_rubika', 'color' => '#a78bfa'],
            'whatsapp' => ['label' => 'واتساپ', 'key' => 'social_whatsapp', 'color' => '#4ade80'],
            'instagram' => ['label' => 'اینستاگرام', 'key' => 'social_instagram', 'color' => '#f472b6'],
        ];
        $seenUrls = [];
        foreach ($socialDefs as $pKey => $meta) {
            $rawVal = $get($meta['key'], '');
            if ($rawVal === '') {
                continue;
            }
            $url = $this->safeUrl($rawVal, $pKey);
            if ($url === '') {
                continue;
            }
            $seenUrls[strtolower($url)] = true;
            $socials[] = [
                'platform' => $pKey,
                'label' => $meta['label'],
                'url' => $url,
                'handle' => $this->displayHandle($rawVal, $url),
                'color' => $meta['color'],
            ];
        }

        $customUrl = $this->safeUrl($get('social_custom_url', ''));
        if ($customUrl !== '') {
            $seenUrls[strtolower($customUrl)] = true;
            $socials[] = [
                'platform' => 'link',
                'label' => $get('social_custom_label', 'شبکه اجتماعی'),
                'url' => $customUrl,
                'handle' => $this->displayHandle($get('social_custom_url', ''), $customUrl),
                'color' => '#94a3b8',
            ];
        }

        foreach ($contactFallback['items'] as $item) {
            $kind = (string) ($item->kind ?? '');
            if ($kind === 'phone' && $contact['phone'] === '' && ! empty($item->phone)) {
                $pStr = trim((string) $item->phone);
                $contact['phone'] = $pStr;
                $contact['phone_href'] = $this->safeUrl($pStr, 'phone');
                continue;
            }
            if ($kind === 'messenger' && ! empty($item->url)) {
                $pKey = strtolower(trim((string) ($item->platform_key ?? 'link')));
                $u = $this->safeUrl((string) $item->url, $pKey);
                if ($u === '' || isset($seenUrls[strtolower($u)])) {
                    continue;
                }
                $seenUrls[strtolower($u)] = true;
                $socials[] = [
                    'platform' => array_key_exists($pKey, $socialDefs) ? $pKey : 'link',
                    'label' => trim((string) ($item->label ?? '')) ?: ($socialDefs[$pKey]['label'] ?? 'پیام‌رسان'),
                    'url' => $u,
                    'handle' => $this->displayHandle((string) $item->url, $u),
                    'color' => $socialDefs[$pKey]['color'] ?? '#94a3b8',
                ];
            }
        }

        $showPlans = $getBool('show_plans_section', true) && $operatingMode->isPanelsEnabled();
        $plans = $showPlans ? $this->readPublicPlansSummary() : [];

        $body = $this->resolveBody($get('body_file', 'blade:default'), $get('custom_body_html', ''));

        $isAuthenticated = false;
        $userDisplayName = '';
        try {
            if (Auth::check()) {
                $isAuthenticated = true;
                $u = Auth::user();
                $userDisplayName = trim((string) ($u->name ?? $u->mobile ?? ''));
            }
        } catch (\Throwable) {
        }

        $defaultCopyright = '© ' . $this->persianYear() . ' ' . $siteName . '. تمامی حقوق محفوظ است.';

        return [
            'siteName' => $siteName,
            'logoUrl' => $logoUrl,
            'heroImage' => $heroImage,
            'primaryColor' => $primaryColor,
            'fontKey' => $fontInfo['key'],
            'fontFamily' => $fontInfo['family'],
            'fontUrl' => $fontInfo['url'],
            'operatingMode' => $operatingMode->mode(),
            'allowsPublicCustomers' => $operatingMode->allowsPublicCustomers(),
            'panelsEnabled' => $operatingMode->isPanelsEnabled(),
            'activePlugins' => $activePlugins,
            'firstPlugin' => $firstPlugin,
            'isAuthenticated' => $isAuthenticated,
            'userDisplayName' => $userDisplayName,
            'loginUrl' => $loginUrl,
            'loginButtonLabel' => $get('login_button_label', 'ورود به حساب'),
            'registerUrl' => $registerUrl,
            'dashboardUrl' => $dashboardUrl,
            'customerLoginUrl' => $customerLoginUrl,
            'subscribeUrl' => $subscribeUrl,
            'contactPageUrl' => $contactPageUrl,
            'heroKicker' => $get('hero_kicker', $firstPlugin ? 'معرفی افزونه فعال' : 'پلتفرم جامع و افزونه‌پذیر'),
            'heroTitle' => $get('hero_title', $defaultHeroTitle),
            'heroSubtitle' => $get('hero_subtitle', $defaultHeroSubtitle),
            'ctaPrimaryLabel' => $ctaPrimaryLabel,
            'ctaPrimaryUrl' => $ctaPrimaryUrl,
            'ctaSecondaryLabel' => $ctaSecondaryLabel,
            'ctaSecondaryUrl' => $ctaSecondaryUrl,
            'features' => $features,
            'plans' => $plans,
            'showPlans' => $showPlans && $plans !== [],
            'body' => $body,
            'footerAbout' => $get('footer_about', 'پاسخگویی سریع، پشتیبانی مستقیم و ارائه خدمات یکپارچه برای تیم‌ها و کسب‌وکارها.'),
            'footerCopyright' => $get('footer_copyright', $defaultCopyright),
            'contact' => $contact,
            'socials' => $socials,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function readLandingSettingsCached(PlatformSettingsContract $settings): array
    {
        $useCache = ! app()->runningUnitTests();
        if ($useCache) {
            try {
                $cached = Cache::get(self::CACHE_KEY);
                if (is_array($cached)) {
                    return $cached;
                }
            } catch (\Throwable) {
            }
        }

        $rows = [];
        try {
            if (Schema::hasTable('platform_settings')) {
                $rows = DB::table('platform_settings')
                    ->where('scope', 'platform')
                    ->whereNull('scope_id')
                    ->where('group_name', 'landing')
                    ->pluck('setting_value', 'setting_key')
                    ->all();
            }
        } catch (\Throwable) {
            $rows = [];
        }

        if ($useCache) {
            try {
                Cache::put(self::CACHE_KEY, $rows, 300);
            } catch (\Throwable) {
            }
        }

        return $rows;
    }

    /**
     * @return array{key: string, family: string, url: string}
     */
    private function resolveActiveFont(PlatformSettingsContract $settings): array
    {
        $key = strtolower(trim((string) $settings->get('general', 'ui_font_family', config('sazeh.ui_font', 'vazirmatn')), " \t\n\r\0\x0B\"\x27"));
        if (! in_array($key, ['vazirmatn', 'sahel', 'shabnam'], true)) {
            $key = 'vazirmatn';
        }
        $families = [
            'vazirmatn' => "'Vazirmatn', Tahoma, system-ui, sans-serif",
            'sahel' => "'Sahel', 'Vazirmatn', Tahoma, system-ui, sans-serif",
            'shabnam' => "'Shabnam', 'Vazirmatn', Tahoma, system-ui, sans-serif",
        ];
        $cdns = [
            'vazirmatn' => 'https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css',
            'sahel' => 'https://cdn.jsdelivr.net/gh/rastikerdar/sahel-font@v3.4.0/dist/font-face.css',
            'shabnam' => 'https://cdn.jsdelivr.net/gh/rastikerdar/shabnam-font@v5.0.1/dist/font-face.css',
        ];
        $localRel = 'fonts/' . $key . '/font-face.css';
        $url = is_file(public_path($localRel)) ? asset($localRel) : $cdns[$key];

        return [
            'key' => $key,
            'family' => $families[$key],
            'url' => $url,
        ];
    }

    /**
     * @return array{page: ?object, items: array<int, object>}
     */
    private function readPlatformContactFallback(): array
    {
        try {
            if (! Schema::hasTable('core_contact_pages')) {
                return ['page' => null, 'items' => []];
            }
            $page = DB::table('core_contact_pages')
                ->where('scope', 'platform')
                ->where('is_enabled', 1)
                ->first();
            if (! $page || ! Schema::hasTable('core_contact_items')) {
                return ['page' => $page, 'items' => []];
            }
            $items = DB::table('core_contact_items')
                ->where('contact_page_id', (int) $page->id)
                ->where('is_active', 1)
                ->orderBy('sort_order')
                ->limit(10)
                ->get()
                ->all();
            return ['page' => $page, 'items' => $items];
        } catch (\Throwable) {
            return ['page' => null, 'items' => []];
        }
    }

    /**
     * @return array<int, array{title: string, description: string, price: int, max_users: int, storage_mb: int}>
     */
    private function readPublicPlansSummary(): array
    {
        try {
            if (! Schema::hasTable('panel_definitions')) {
                return [];
            }
            $q = DB::table('panel_definitions');
            if (Schema::hasColumn('panel_definitions', 'deleted_at')) {
                $q->whereNull('deleted_at');
            }
            if (Schema::hasColumn('panel_definitions', 'is_active')) {
                $q->where('is_active', 1);
            }
            if (Schema::hasColumn('panel_definitions', 'sort')) {
                $q->orderBy('sort');
            } elseif (Schema::hasColumn('panel_definitions', 'sort_order')) {
                $q->orderBy('sort_order');
            } else {
                $q->orderBy('id');
            }
            $rows = $q->limit(3)->get();
            $out = [];
            foreach ($rows as $r) {
                $title = trim((string) ($r->title ?? $r->name ?? ''));
                if ($title === '') {
                    continue;
                }
                $price = (int) ($r->price_monthly ?? $r->monthly_price ?? $r->price ?? 0);
                $out[] = [
                    'title' => $title,
                    'description' => trim((string) ($r->summary ?? $r->description ?? '')),
                    'price' => $price,
                    'max_users' => (int) ($r->base_users ?? $r->max_users ?? 0),
                    'storage_mb' => (int) ($r->storage_mb ?? 0),
                ];
            }
            return $out;
        } catch (\Throwable) {
            return [];
        }
    }

    private function confinedRealPath(string $baseDir, string $fileName): ?string
    {
        if (str_contains($fileName, '/') || str_contains($fileName, '\\') || str_contains($fileName, '..') || str_contains($fileName, "\0")) {
            return null;
        }
        $realBase = realpath($baseDir);
        if ($realBase === false) {
            return null;
        }
        $candidate = realpath($realBase . DIRECTORY_SEPARATOR . $fileName);
        if ($candidate === false || ! is_file($candidate)) {
            return null;
        }
        if (! str_starts_with($candidate, $realBase . DIRECTORY_SEPARATOR)) {
            return null;
        }
        return $candidate;
    }

    private function normalizeWhatsappUrl(string $raw): string
    {
        $digits = preg_replace('/[^0-9]/', '', $raw) ?? '';
        if ($digits === '') {
            return '';
        }
        if (str_starts_with($digits, '09') && strlen($digits) === 11) {
            $digits = '98' . substr($digits, 1);
        } elseif (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }
        return strlen($digits) >= 8 ? 'https://wa.me/' . $digits : '';
    }

    private function normalizeTelUrl(string $raw): string
    {
        $clean = preg_replace('/[^0-9+]/', '', $raw) ?? '';
        return $clean !== '' ? 'tel:' . $clean : '';
    }

    private function displayHandle(string $raw, string $url): string
    {
        $t = trim($raw);
        if (str_starts_with($t, '@')) {
            return $t;
        }
        $path = trim((string) parse_url($url, PHP_URL_PATH), '/');
        if ($path !== '' && ! str_contains($path, '/')) {
            return '@' . urldecode($path);
        }
        return (string) (parse_url($url, PHP_URL_HOST) ?: $t);
    }

    private function persianYear(): string
    {
        $gy = (int) date('Y');
        $gm = (int) date('n');
        $jy = $gy - ($gm < 3 ? 622 : 621);
        $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        return str_replace($en, $fa, (string) $jy);
    }
}
