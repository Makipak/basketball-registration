<!DOCTYPE html>
<html lang="{{ config('seo.lang') }}" @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        {{-- SEO: dirender di server (lihat config/seo.php), jadi ada di HTML awal tanpa SSR --}}
        @php
            $seoCfg         = config('seo');
            $component      = $page['component'] ?? '';
            $seoMeta        = $seoCfg['pages'][$component] ?? [];
            $seoNoindex     = \Illuminate\Support\Str::startsWith($component, $seoCfg['noindex_prefixes']);
            $seoTitle       = $seoMeta['title'] ?? $seoCfg['site_name'];
            $seoDescription = $seoMeta['description'] ?? $seoCfg['description'];
            $seoBase        = rtrim(config('app.url'), '/');
            $seoUrl         = $seoBase . '/' . ltrim(request()->path(), '/');
            $seoOrg         = array_merge($seoCfg['organization'], ['url' => $seoBase . '/', 'logo' => $seoBase . '/Roar-P.webp']);
            if (! empty($seoCfg['local_business']['enabled'])) {
                $seoOrg['telephone'] = $seoCfg['local_business']['telephone'];
                $seoOrg['address']   = $seoCfg['local_business']['address'];
            }
            $seoSite        = ['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => $seoCfg['site_name'], 'url' => $seoBase . '/'];
            $seoJsonFlags   = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP;
        @endphp
        <meta name="description" content="{{ $seoDescription }}">
        @if (! empty($seoCfg['google_verification']))
            <meta name="google-site-verification" content="{{ $seoCfg['google_verification'] }}">
        @endif
        @if ($seoNoindex)
            <meta name="robots" content="noindex, nofollow">
        @else
            <link rel="canonical" href="{{ $seoUrl }}">
            <meta property="og:type" content="website">
            <meta property="og:locale" content="id_ID">
            <meta property="og:site_name" content="{{ $seoCfg['site_name'] }}">
            <meta property="og:title" content="{{ $seoTitle }}">
            <meta property="og:description" content="{{ $seoDescription }}">
            <meta property="og:url" content="{{ $seoUrl }}">
            <meta property="og:image" content="{{ $seoBase . $seoCfg['og_image'] }}">
            <meta property="og:image:width" content="{{ $seoCfg['og_image_width'] }}">
            <meta property="og:image:height" content="{{ $seoCfg['og_image_height'] }}">
            <meta property="og:image:alt" content="{{ $seoCfg['og_image_alt'] }}">
            <meta name="twitter:card" content="summary_large_image">
            <meta name="twitter:title" content="{{ $seoTitle }}">
            <meta name="twitter:description" content="{{ $seoDescription }}">
            <meta name="twitter:image" content="{{ $seoBase . $seoCfg['og_image'] }}">
            <meta name="twitter:image:alt" content="{{ $seoCfg['og_image_alt'] }}">
        @endif
        @if ($component === 'welcome')
            <script type="application/ld+json">{!! json_encode($seoOrg, $seoJsonFlags) !!}</script>
            <script type="application/ld+json">{!! json_encode($seoSite, $seoJsonFlags) !!}</script>
        @endif

        {{-- Inline script to detect system dark mode preference and apply it immediately --}}
        <script>
            (function() {
                const appearance = '{{ $appearance ?? "system" }}';

                if (appearance === 'system') {
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                    if (prefersDark) {
                        document.documentElement.classList.add('dark');
                    }
                }
            })();
        </script>

        {{-- Inline style to set the HTML background color based on our theme in app.css --}}
        <style>
            html {
                background-color: oklch(1 0 0);
            }

            html.dark {
                background-color: oklch(0.145 0 0);
            }
        </style>

        <link rel="icon" href="/favicon.ico?v=2" sizes="any">
        <link rel="icon" href="/favicon-192.png?v=2" type="image/png" sizes="192x192">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png?v=2">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />

 
        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        <x-inertia::head>
            <title>{{ $seoCfg['site_name'] }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
