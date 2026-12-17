<?php

namespace Sazeh\Core\Seo;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Sazeh\Core\Plugins\DomainPluginRegistry;
use Sazeh\Core\Support\OperatingModeResolver;

/**
 * رجیستری مرکزی تولید نقشه سایت (/sitemap.xml) برای هسته و تمام افزونه‌های دامنه
 */
final class SitemapRegistry
{
    /** @var array<string, callable(): array<int, array<string, mixed>>> */
    private array $providers = [];

    public function registerProvider(string $key, callable $callback): self
    {
        $cleanKey = trim($key);
        if ($cleanKey !== '') {
            $this->providers[$cleanKey] = $callback;
        }

        return $this;
    }

    /**
     * گردآوری یکتای URLهای عمومی هسته و افزونه‌های فعال
     *
     * @return array<int, array{loc:string, lastmod:?string, changefreq:string, priority:string}>
     */
    public function collect(): array
    {
        $items = [];
        $seen = [];

        $push = static function (string $loc, ?string $lastmod = null, string $changefreq = 'weekly', string $priority = '0.7') use (&$items, &$seen): void {
            $u = trim($loc);
            if ($u === '' || isset($seen[$u])) {
                return;
            }
            $seen[$u] = true;
            $items[] = [
                'loc' => $u,
                'lastmod' => $lastmod,
                'changefreq' => $changefreq,
                'priority' => $priority,
            ];
        };

        // ۱) صفحه اصلی سایت
        $push(url('/'), now()->toAtomString(), 'daily', '1.0');

        // ۲) صفحات عمومی هسته و قوانین/تماس
        foreach (['auth.terms', 'sazeh.terms'] as $termsRoute) {
            if (Route::has($termsRoute)) {
                $push(route($termsRoute), null, 'monthly', '0.4');
                break;
            }
        }
        if (Route::has('contact.public.platform')) {
            $push(route('contact.public.platform'), null, 'monthly', '0.6');
        }
        foreach (['panels.subscribe.index', 'panels.storefront', 'sazeh.panels.subscribe'] as $storeRoute) {
            if (Route::has($storeRoute)) {
                $push(route($storeRoute), null, 'weekly', '0.8');
                break;
            }
        }

        // صفحات تماس عمومی فضاهای کاری فعال در حالت چندمستاجری
        try {
            if (Route::has('contact.public.workspace')
                && Schema::hasTable('core_contact_pages')
                && Schema::hasTable('core_workspaces')
                && app()->bound(OperatingModeResolver::class)
                && app(OperatingModeResolver::class)->isMultiTenant()) {
                $rows = DB::table('core_contact_pages as cp')
                    ->join('core_workspaces as w', 'w.id', '=', 'cp.workspace_id')
                    ->where('cp.scope', 'workspace')
                    ->where('cp.is_enabled', 1)
                    ->where('w.status', 'active')
                    ->limit(300)
                    ->get(['w.slug', 'cp.updated_at']);
                foreach ($rows as $row) {
                    if (! empty($row->slug)) {
                        $lastmod = ! empty($row->updated_at) ? date(DATE_ATOM, strtotime((string) $row->updated_at)) : null;
                        $push(route('contact.public.workspace', ['slug' => $row->slug]), $lastmod, 'weekly', '0.6');
                    }
                }
            }
        } catch (\Throwable) {
        }

        // ۳) صفحه اصلی افزونه‌های دامنه فعال
        try {
            if (app()->bound(DomainPluginRegistry::class)) {
                foreach (app(DomainPluginRegistry::class)->active() as $plugin) {
                    $hr = trim((string) $plugin->homeRoute());
                    if ($hr !== '' && $hr !== 'sazeh.root.home' && Route::has($hr)) {
                        try {
                            $push(route($hr), null, 'daily', '0.9');
                        } catch (\Throwable) {
                        }
                    }
                }
            }
        } catch (\Throwable) {
        }

        // ۴) لینک‌های اختصاصی ثبت‌شده توسط افزونه‌ها (محصولات فروشگاه، آگهی‌های املاک و...)
        foreach ($this->providers as $callback) {
            try {
                $res = $callback();
                if (! is_iterable($res)) {
                    continue;
                }
                foreach ($res as $entry) {
                    if (is_string($entry)) {
                        $push($entry);
                    } elseif (is_array($entry) && ! empty($entry['loc'])) {
                        $push(
                            (string) $entry['loc'],
                            ! empty($entry['lastmod']) ? (string) $entry['lastmod'] : null,
                            (string) ($entry['changefreq'] ?? 'weekly'),
                            (string) ($entry['priority'] ?? '0.7')
                        );
                    }
                }
            } catch (\Throwable) {
            }
        }

        return $items;
    }
}
