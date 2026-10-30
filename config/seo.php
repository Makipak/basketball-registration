<?php

/*
|--------------------------------------------------------------------------
| SEO
|--------------------------------------------------------------------------
|
| Dipakai oleh resources/views/app.blade.php (meta description, Open Graph,
| canonical, noindex) dan SeoController (robots.txt + sitemap.xml).
| Meta dirender di sisi server, jadi sudah ada di HTML awal (crawler & preview
| link WhatsApp/Instagram/Facebook tidak perlu menjalankan JavaScript).
|
| Key di 'pages' = nama komponen Inertia (Inertia::render('...')).
|
*/

return [

    'site_name' => 'Roar Basketball',

    // Bahasa utama konten (atribut <html lang>)
    'lang' => 'id',

    // Fallback bila halaman tidak terdaftar di 'pages'
    'description' => 'Roar Basketball: program latihan basket, jadwal, pelatih, dan pendaftaran member online.',

    // Gambar Open Graph (path dari root domain). Idealnya 1200x630.
    'og_image' => '/images/home/slide-1.webp',

    'instagram' => 'https://www.instagram.com/roarbasketball_championship/',

    // Komponen yang diawali string ini mendapat <meta name="robots" content="noindex, nofollow">
    'noindex_prefixes' => ['Admin/', 'auth/', 'settings/', 'dashboard'],

    // Path publik yang masuk sitemap.xml
    'sitemap' => ['/', '/about', '/schedule', '/coach', '/faq', '/program', '/program/member'],

    // Structured data (JSON-LD) untuk halaman beranda; url & logo ditambahkan di Blade dari APP_URL
    'organization' => [
        '@context' => 'https://schema.org',
        '@type'    => 'SportsOrganization',
        'name'     => 'Roar Basketball',
        'sameAs'   => ['https://www.instagram.com/roarbasketball_championship/'],
    ],

    'pages' => [
        'welcome' => [
            'title'       => 'Roar Basketball — Program Latihan & Pendaftaran Member',
            'description' => 'Roar Basketball: program latihan basket Junior Elite, Pro Prospect, dan Private Camp, jadwal latihan, pelatih, serta pendaftaran member online.',
        ],
        'About' => [
            'title'       => 'Tentang Roar Basketball',
            'description' => 'Kenali Roar Basketball: profil, galeri latihan dan pertandingan, serta lokasi latihan di Ancol Hoops, Jakarta.',
        ],
        'Schedule' => [
            'title'       => 'Jadwal Latihan — Roar Basketball',
            'description' => 'Jadwal latihan Roar Basketball per hari untuk kategori Junior, Pro, dan Private, lengkap dengan pelatih, lapangan, dan ketersediaan kelas.',
        ],
        'Coach' => [
            'title'       => 'Pelatih — Roar Basketball',
            'description' => 'Kenali tim pelatih Roar Basketball.',
        ],
        'Faq' => [
            'title'       => 'FAQ — Roar Basketball',
            'description' => 'Jawaban atas pertanyaan yang sering diajukan seputar program, pendaftaran, dan latihan di Roar Basketball.',
        ],
        'Program' => [
            'title'       => 'Program Latihan — Roar Basketball',
            'description' => 'Pilihan program Roar Basketball: Junior Elite, Pro Prospect, dan Private Camp beserta biayanya.',
        ],
        'program/Member' => [
            'title'       => 'Daftar Member — Roar Basketball',
            'description' => 'Daftar jadi member Roar Basketball: isi data pemain dan unggah bukti pembayaran secara online.',
        ],
    ],

];
