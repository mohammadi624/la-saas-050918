<?php

namespace Sazeh\Core\Seo;

use Sazeh\Core\Contracts\PlatformSettingsContract;

/**
 * سرویس متمرکز مدیریت سئو، متاتگ‌ها، OpenGraph، Twitter Card، Canonical و JSON-LD در هسته سازه.
 */
final class SeoManager
{
    private ?string $title = null;
    private ?string $description = null;
    private ?string $keywords = null;
    private ?string $canonical = null;
    private ?string $image = null;
    private ?string $robots = null;
    private string $ogType = 'website';

    /** @var array<int, array<string, mixed>> */
    private array $schemas = [];

    public function __construct(
        private readonly PlatformSettingsContract $settings,
    ) {
    }

    public function setTitle(?string $title): self
    {
        $this->title = $title !== null ? trim($title) : null;

        return $this;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description !== null ? trim($description) : null;

        return $this;
    }

    public function setKeywords(?string $keywords): self
    {
        $this->keywords = $keywords !== null ? trim($keywords) : null;

        return $this;
    }

    public function setCanonical(?string $canonical): self
    {
        $this->canonical = $canonical !== null ? trim($canonical) : null;

        return $this;
    }

    public function setCanonicalIfEmpty(?string $canonical): self
    {
        if ($this->canonical === null || $this->canonical === '') {
            $this->setCanonical($canonical);
        }

        return $this;
    }

    public function setImage(?string $image): self
    {
        $this->image = $image !== null ? trim($image) : null;

        return $this;
    }

    public function setRobots(?string $robots): self
    {
        $this->robots = $robots !== null ? trim($robots) : null;

        return $this;
    }

    public function setOgType(string $ogType): self
    {
        $this->ogType = trim($ogType) !== '' ? trim($ogType) : 'website';

        return $this;
    }

    /** @param array<string, mixed> $schema */
    public function addSchema(array $schema): self
    {
        if ($schema !== []) {
            $this->schemas[] = $schema;
        }

        return $this;
    }

    public function siteName(): string
    {
        $name = trim((string) $this->settings->get('general', 'site_name', config('app.name', 'پلتفرم سازه')));

        return $name !== '' ? $name : 'پلتفرم سازه';
    }

    public function brandName(): string
    {
        $brand = trim((string) $this->settings->get('general', 'brand_name', $this->siteName()));

        return $brand !== '' ? $brand : $this->siteName();
    }

    public function allowsIndexing(): bool
    {
        return filter_var(
            $this->settings->get('storage', 'allow_indexing', true),
            FILTER_VALIDATE_BOOLEAN
        );
    }

    public function isPrivatePath(?string $path = null): bool
    {
        $clean = ltrim(strtolower((string) ($path ?? (request()?->path() ?? ''))), '/');
        if ($clean === '') {
            return false;
        }

        $prefixes = [
            trim(strtolower((string) config('sazeh.panels.platform.prefix', 'admin')), '/'),
            trim(strtolower((string) config('sazeh.panels.workspace.prefix', 'panel')), '/'),
            'c',
            'login',
            'register',
            'forgot-password',
            'reset-password',
            'password',
            'context',
            'account',
            'notifications',
            'wallet',
            'backup',
            'media',
            'panels/unified',
            'auth/',
            strtolower(class_exists(\App\Modules\Auth\Support\PlatformOwnerAuthService::class) ? \App\Modules\Auth\Support\PlatformOwnerAuthService::loginPrefix() : 'owner-portal'),
        ];

        foreach ($prefixes as $prefix) {
            if ($prefix === '') {
                continue;
            }
            $base = rtrim($prefix, '/');
            if ($clean === $base || str_starts_with($clean, $base . '/')) {
                return true;
            }
        }

        return false;
    }

    public function resolvedTitle(?string $override = null): string
    {
        $site = $this->siteName();
        $t = trim((string) ($override ?? $this->title ?? ''));
        if ($t === '' || $t === $site) {
            return $site;
        }

        return mb_substr($t, 0, 70) . ' | ' . $site;
    }

    public function resolvedDescription(?string $override = null): string
    {
        $desc = trim((string) ($override ?? $this->description ?? ''));
        if ($desc === '') {
            $desc = trim((string) $this->settings->get('general', 'default_meta', ''));
        }
        $clean = trim(preg_replace('/\s+/u', ' ', strip_tags($desc)) ?? '');

        return mb_substr($clean, 0, 165);
    }

    public function resolvedKeywords(?string $override = null): string
    {
        $kw = trim((string) ($override ?? $this->keywords ?? ''));
        if ($kw === '') {
            $kw = trim((string) $this->settings->get('storage', 'seo_keywords', ''));
        }

        return mb_substr($kw, 0, 250);
    }

    public function resolvedCanonical(?string $override = null): string
    {
        $url = trim((string) ($override ?? $this->canonical ?? ''));
        if ($url !== '') {
            return $url;
        }

        try {
            return request()?->url() ?: url('/');
        } catch (\Throwable) {
            return url('/');
        }
    }

    public function resolvedImage(?string $override = null): string
    {
        $img = trim((string) ($override ?? $this->image ?? ''));
        if ($img === '') {
            $img = trim((string) $this->settings->get('storage', 'seo_default_image', ''));
        }
        if ($img === '') {
            $img = trim((string) $this->settings->get('general', 'login_logo', ''));
        }
        if ($img !== '' && str_starts_with($img, '/')) {
            return url($img);
        }

        return $img;
    }

    public function resolvedRobots(?string $override = null): string
    {
        $explicit = trim((string) ($override ?? $this->robots ?? ''));
        if ($explicit !== '') {
            return $explicit;
        }

        if (! $this->allowsIndexing() || $this->isPrivatePath()) {
            return 'noindex, nofollow';
        }

        return 'index, follow, max-image-preview:large, max-snippet:-1';
    }

    /**
     * تولید اسکیمای JSON-LD استاندارد صفحه (WebSite + Organization + اسکیماهای اختصاصی افزونه‌ها)
     *
     * @return array<int, array<string, mixed>>
     */
    public function resolvedSchemas(?string $titleOverride = null, ?string $descOverride = null): array
    {
        if ($this->schemas !== []) {
            return $this->schemas;
        }

        $rootUrl = url('/');
        $img = $this->resolvedImage();
        $desc = $this->resolvedDescription($descOverride);

        $org = [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $this->brandName(),
            'url' => $rootUrl,
        ];
        if ($img !== '') {
            $org['logo'] = $img;
        }

        $website = [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => $this->siteName(),
            'url' => $rootUrl,
        ];
        if ($desc !== '') {
            $website['description'] = $desc;
        }

        return [$org, $website];
    }

    public function localeCode(): string
    {
        $loc = strtolower(trim((string) $this->settings->get('general', 'default_locale', 'fa')));

        return match ($loc) {
            'en' => 'en_US',
            'ar' => 'ar_SA',
            default => 'fa_IR',
        };
    }

    /**
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    public function metaPayload(array $overrides = []): array
    {
        $title = $this->resolvedTitle($overrides['seoTitle'] ?? null);
        $description = $this->resolvedDescription($overrides['seoDescription'] ?? null);
        $canonical = $this->resolvedCanonical($overrides['seoCanonical'] ?? null);
        $image = $this->resolvedImage($overrides['seoImage'] ?? null);
        $robots = $this->resolvedRobots($overrides['seoRobots'] ?? null);
        $keywords = $this->resolvedKeywords($overrides['seoKeywords'] ?? null);
        $ogType = trim((string) ($overrides['seoOgType'] ?? $this->ogType));
        $schemas = isset($overrides['seoSchema']) && is_array($overrides['seoSchema'])
            ? [$overrides['seoSchema']]
            : $this->resolvedSchemas($overrides['seoTitle'] ?? null, $overrides['seoDescription'] ?? null);

        return [
            'siteName' => $this->siteName(),
            'title' => $title,
            'description' => $description,
            'keywords' => $keywords,
            'canonical' => $canonical,
            'image' => $image,
            'robots' => $robots,
            'ogType' => $ogType !== '' ? $ogType : 'website',
            'locale' => $this->localeCode(),
            'schemas' => $schemas,
        ];
    }
}
