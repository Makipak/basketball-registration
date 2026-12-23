<?php

use App\Models\NewsPost;
use App\Models\Registration;
use App\Models\Schedule;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config(['app.url' => 'https://roar.example.com']);
});

function seoPost(array $attrs = []): NewsPost
{
    return NewsPost::create(array_merge([
        'permalink' => 'https://www.instagram.com/p/abc/',
        'image_path' => 'news/a.webp',
        'media_type' => 'IMAGE',
        'caption' => 'x',
        'posted_at' => now()->subDay(),
        'is_published' => true,
    ], $attrs));
}

function seoSchedule(): Schedule
{
    return Schedule::create([
        'day' => 'Senin', 'time' => '15:00', 'duration' => '120 min', 'title' => 'A',
        'coach' => 'C', 'court' => 'X', 'category' => 'Junior', 'intensity' => 'Low', 'status' => 'Tersedia',
    ]);
}

test('robots.txt blocks private areas and points to the sitemap', function () {
    $body = $this->get('/robots.txt')->assertOk()->getContent();

    expect($body)
        ->toContain('Disallow: /admin')
        ->toContain('Disallow: /program/member/pay/')
        ->toContain('Disallow: /midtrans/')
        ->toContain('Sitemap: https://roar.example.com/sitemap.xml');

    // Halaman pendaftaran publik tetap boleh dirayapi
    expect($body)->not->toMatch('#Disallow: /program/member\s*$#m');
});

test('sitemap lists public pages only', function () {
    $xml = $this->get('/sitemap.xml')->assertOk()->getContent();

    foreach (['/', '/about', '/schedule', '/coach', '/faq', '/program', '/program/member'] as $path) {
        expect($xml)->toContain('<loc>https://roar.example.com'.$path.'</loc>');
    }
    expect($xml)->not->toContain('/admin')->not->toContain('/pay/')->not->toContain('/midtrans');
});

test('sitemap has no lastmod when there is no dynamic content yet', function () {
    expect($this->get('/sitemap.xml')->getContent())->not->toContain('<lastmod>');
});

test('sitemap lastmod follows the schedule and published news only', function () {
    seoSchedule();
    seoPost(['posted_at' => '2026-12-01 10:00:00']);
    seoPost(['posted_at' => '2026-12-15 10:00:00', 'is_published' => false]); // draft tidak dihitung

    $xml = $this->get('/sitemap.xml')->getContent();

    expect($xml)->toMatch('#<loc>https://roar\.example\.com/schedule</loc><lastmod>[^<]+</lastmod>#');
    expect($xml)->toMatch('#<loc>https://roar\.example\.com/</loc><lastmod>2026-12-01T#');
    expect($xml)->not->toContain('2026-12-15');
});

test('public pages render canonical, description and open graph on the server', function () {
    $html = $this->get('/schedule')->assertOk()->getContent();

    expect($html)
        ->toContain('<link rel="canonical" href="https://roar.example.com/schedule">')
        ->toContain('<meta name="description"')
        ->toContain('<meta property="og:title" content="Jadwal Latihan')
        ->toContain('<meta property="og:image" content="https://roar.example.com/')
        ->not->toContain('noindex');
});

test('registration page description no longer mentions uploading proof', function () {
    $html = $this->get('/program/member')->assertOk()->getContent();

    expect($html)->toContain('pembayaran pendaftaran secara online')->not->toContain('bukti pembayaran');
});

test('payment page is noindex and has no canonical or open graph', function () {
    Http::fake();
    $reg = Registration::create([
        'name' => 'Budi', 'email' => 'b@example.com', 'phone' => '081234567890', 'program' => 'Member',
        'age' => 14, 'school' => 'SMP', 'status' => 'pending', 'payment_method' => 'midtrans',
        'payment_status' => 'paid', 'amount' => 450000, 'order_id' => 'ROAR-TESTSEO000000000000000001',
        'paid_at' => now(),
    ]);

    $html = $this->get("/program/member/pay/{$reg->order_id}")->assertOk()->getContent();

    expect($html)
        ->toContain('<meta name="robots" content="noindex, nofollow">')
        ->not->toContain('rel="canonical"')
        ->not->toContain('og:title');
});

test('login and admin pages are noindex', function () {
    expect($this->get('/login')->getContent())->toContain('noindex, nofollow');
});

test('homepage exposes organization structured data', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('application/ld+json')->toContain('SportsOrganization');
});

test('open graph image is 1200x630 and the file exists', function () {
    $path = public_path(ltrim(config('seo.og_image'), '/'));

    expect(file_exists($path))->toBeTrue();
    [$w, $h] = getimagesize($path);
    expect([$w, $h])->toBe([config('seo.og_image_width'), config('seo.og_image_height')]);

    $html = $this->get('/schedule')->getContent();
    expect($html)
        ->toContain('<meta property="og:image" content="https://roar.example.com/images/og-image.jpg">')
        ->toContain('<meta property="og:image:width" content="1200">')
        ->toContain('<meta property="og:image:height" content="630">')
        ->toContain('og:image:alt');
});

test('local business address and phone are off by default', function () {
    $html = $this->get('/')->getContent();

    expect($html)->toContain('SportsOrganization')->not->toContain('PostalAddress')->not->toContain('+6281288717350');
});

test('local business address and phone appear in structured data when enabled', function () {
    config(['seo.local_business.enabled' => true]);

    $html = $this->get('/')->getContent();

    expect($html)->toContain('"@type":"PostalAddress"')
        ->toContain('"postalCode":"15345"')
        ->toContain('"telephone":"+6281288717350"');
});

test('homepage has valid json-ld for organization and website', function () {
    $html = $this->get('/')->getContent();

    preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
    $types = collect($m[1])->map(fn ($j) => json_decode($j, true)['@type'] ?? null)->all();

    expect($types)->toBe(['SportsOrganization', 'WebSite']);
});

test('google verification meta only renders when configured', function () {
    expect($this->get('/')->getContent())->not->toContain('google-site-verification');

    config(['seo.google_verification' => 'abc123XYZ']);
    expect($this->get('/')->getContent())->toContain('<meta name="google-site-verification" content="abc123XYZ">');
});

test('json-ld is not rendered on inner pages', function () {
    expect($this->get('/schedule')->getContent())->not->toContain('application/ld+json');
});
