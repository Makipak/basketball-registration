<?php

namespace App\Http\Controllers;

use App\Models\NewsPost;
use App\Models\Schedule;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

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
            'Disallow: /program/member/pay/',
            'Disallow: /midtrans/',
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

        // lastmod hanya untuk halaman yang isinya dinamis dan tanggalnya bisa dipercaya
        $lastmod = [
            '/' => NewsPost::where('is_published', true)->max('posted_at'),
            '/schedule' => Schedule::max('updated_at'),
        ];

        $urls = collect(config('seo.sitemap'))
            ->map(function (string $path) use ($base, $lastmod) {
                $mod = ! empty($lastmod[$path])
                    ? '<lastmod>'.Carbon::parse($lastmod[$path])->toAtomString().'</lastmod>'
                    : '';

                return '  <url><loc>'.e($base.$path).'</loc>'.$mod.'</url>';
            })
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
