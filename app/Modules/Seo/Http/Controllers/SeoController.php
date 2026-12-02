<?php

namespace App\Modules\Seo\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Sazeh\Core\Contracts\PlatformSettingsContract;
use Sazeh\Core\Seo\SeoManager;
use Sazeh\Core\Seo\SitemapRegistry;

class SeoController extends Controller
{
    public function robots(SeoManager $seo, PlatformSettingsContract $settings): Response
    {
        if (! $seo->allowsIndexing()) {
            $body = "User-agent: *\nDisallow: /\n";

            return response($body, 200, [
                'Content-Type' => 'text/plain; charset=utf-8',
                'Cache-Control' => 'public, max-age=300',
            ]);
        }

        $platformPrefix = '/' . trim((string) config('sazeh.panels.platform.prefix', 'admin'), '/');
        $workspacePrefix = '/' . trim((string) config('sazeh.panels.workspace.prefix', 'panel'), '/');

        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: ' . $platformPrefix,
            'Disallow: ' . $workspacePrefix,
            'Disallow: /c/',
            'Disallow: /login',
            'Disallow: /register',
            'Disallow: /forgot-password',
            'Disallow: /reset-password',
            'Disallow: /context',
            'Disallow: /account',
            'Disallow: /notifications',
            'Disallow: /wallet',
            'Disallow: /backup',
            'Disallow: /media',
            'Disallow: /panels/unified',
        ];

        $autoSitemap = filter_var($settings->get('storage', 'auto_sitemap', true), FILTER_VALIDATE_BOOLEAN);
        if ($autoSitemap) {
            $lines[] = '';
            $lines[] = 'Sitemap: ' . url('/sitemap.xml');
        }

        return response(implode("\n", $lines) . "\n", 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'Cache-Control' => 'public, max-age=300',
        ]);
    }

    public function sitemap(SeoManager $seo, SitemapRegistry $sitemap, PlatformSettingsContract $settings): Response
    {
        $autoSitemap = filter_var($settings->get('storage', 'auto_sitemap', true), FILTER_VALIDATE_BOOLEAN);
        if (! $autoSitemap || ! $seo->allowsIndexing()) {
            abort(404);
        }

        $urls = $sitemap->collect();
        $xml = ['<?xml version="1.0" encoding="UTF-8"?>'];
        $xml[] = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

        foreach ($urls as $item) {
            $loc = htmlspecialchars((string) $item['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $xml[] = '  <url>';
            $xml[] = "    <loc>{$loc}</loc>";
            if (! empty($item['lastmod'])) {
                $lm = htmlspecialchars((string) $item['lastmod'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $xml[] = "    <lastmod>{$lm}</lastmod>";
            }
            $cf = htmlspecialchars((string) ($item['changefreq'] ?? 'weekly'), ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $pr = htmlspecialchars((string) ($item['priority'] ?? '0.7'), ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $xml[] = "    <changefreq>{$cf}</changefreq>";
            $xml[] = "    <priority>{$pr}</priority>";
            $xml[] = '  </url>';
        }

        $xml[] = '</urlset>';

        return response(implode("\n", $xml) . "\n", 200, [
            'Content-Type' => 'application/xml; charset=utf-8',
            'Cache-Control' => 'public, max-age=300',
        ]);
    }
}
