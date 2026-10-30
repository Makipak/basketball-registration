<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

class SeoController extends Controller
{
    /**
     * robots.txt dinamis supaya baris Sitemap memakai APP_URL (bukan domain hardcode).
     */
    public function robots(): Response
    {
        $base = rtrim(config('app.url'), '/');

        $lines = [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /login',
            'Disallow: /dashboard',
            'Disallow: /settings',
            'Disallow: /forgot-password',
            'Disallow: /reset-password',
            'Disallow: /two-factor-challenge',
            '',
            "Sitemap: {$base}/sitemap.xml",
        ];

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type'  => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    /**
     * sitemap.xml untuk halaman publik (daftar path ada di config/seo.php).
     */
    public function sitemap(): Response
    {
        $base = rtrim(config('app.url'), '/');

        $urls = collect(config('seo.sitemap'))
            ->map(fn (string $path) => '  <url><loc>'.e($base.$path).'</loc></url>')
            ->implode("\n");

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n"
            .$urls."\n"
            ."</urlset>\n";

        return response($xml, 200, [
            'Content-Type'  => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
