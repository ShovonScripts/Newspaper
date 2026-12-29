@php
    $seoTitle = $seo['title'] ?? config('news.brand.name_bn', 'বাংলা মেইল');
    $seoDesc = $seo['description'] ?? '';
    $seoCanonical = $seo['canonical'] ?? url()->current();
    $og = $seo['og'] ?? [];
    $twitter = $seo['twitter'] ?? [];
    $jsonLdBlocks = $seo['json_ld'] ?? [];

    $drawerPayload = [
        'categories' => [
            'primary' => ($navCategories['primary'] ?? collect())->map(fn ($cat) => [
                'name_bn' => $cat->name_bn,
                'slug' => $cat->slug,
                'children' => $cat->children->map(fn ($c) => [
                    'name_bn' => $c->name_bn,
                    'slug' => $c->slug,
                ])->values()->all(),
            ])->values()->all(),
            'more' => ($navCategories['more'] ?? collect())->map(fn ($cat) => [
                'name_bn' => $cat->name_bn,
                'slug' => $cat->slug,
            ])->values()->all(),
        ],
        'pages' => ($footerPages ?? collect())->map(fn ($p) => [
            'slug' => $p->slug,
            'title_bn' => $p->title_bn,
        ])->values()->all(),
        'social' => [
            'facebook' => $siteSettings['fb_url'] ?? null,
            'youtube' => $siteSettings['youtube_url'] ?? null,
            'x' => $siteSettings['x_url'] ?? null,
            'linkedin' => $siteSettings['linkedin_url'] ?? null,
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="bn" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $seoTitle }}</title>
    <meta name="description" content="{{ $seoDesc }}">
    <link rel="canonical" href="{{ $seoCanonical }}">
    <link rel="alternate" type="application/rss+xml" title="{{ config('news.brand.name_bn', 'বাংলা মেইল') }} RSS" href="{{ url('/rss/rss.xml') }}">

    {{-- OpenGraph --}}
    <meta property="og:type" content="{{ $og['type'] ?? 'website' }}">
    <meta property="og:locale" content="{{ $og['locale'] ?? 'bn_BD' }}">
    <meta property="og:site_name" content="{{ $og['site_name'] ?? config('news.brand.name_bn', 'বাংলা মেইল') }}">
    <meta property="og:title" content="{{ $og['title'] ?? $seoTitle }}">
    <meta property="og:description" content="{{ $og['description'] ?? $seoDesc }}">
    <meta property="og:url" content="{{ $og['url'] ?? $seoCanonical }}">
    <meta property="og:image" content="{{ $og['image'] ?? url('/images/placeholder-16x9.jpg') }}">
    <meta property="og:image:width" content="{{ $og['image_width'] ?? 1200 }}">
    <meta property="og:image:height" content="{{ $og['image_height'] ?? 625 }}">

    {{-- Twitter Card --}}
    <meta name="twitter:card" content="{{ $twitter['card'] ?? 'summary_large_image' }}">
    <meta name="twitter:title" content="{{ $twitter['title'] ?? $seoTitle }}">
    <meta name="twitter:description" content="{{ $twitter['description'] ?? $seoDesc }}">
    <meta name="twitter:image" content="{{ $twitter['image'] ?? url('/images/placeholder-16x9.jpg') }}">

    {{-- JSON-LD Structured Data --}}
    @foreach ($jsonLdBlocks as $schema)
        <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
    @endforeach

    {{-- Zero-FOUC Dark Mode Init --}}
    <script>
        (function () {
            try {
                const saved = localStorage.getItem('theme');
                const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                if (saved === 'dark' || (!saved && prefersDark)) {
                    document.documentElement.classList.add('dark');
                }
            } catch (e) {}
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-surface text-ink pb-12">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-[9999] focus:bg-crimson focus:text-white focus:px-4 focus:py-2 focus:rounded">
        মূল কনটেন্টে যান
    </a>

    @include('components.header')
    @include('components.navbar')

    <main id="main-content" class="max-w-[1280px] mx-auto px-3 sm:px-4 lg:px-6">
        @yield('content')
    </main>

    @include('components.footer')

    {{-- Slide-out Navigation Drawer Island --}}
    <div data-island="NavDrawer" data-props='@json($drawerPayload)'></div>

    {{-- Fixed Bottom Breaking News Ticker Island --}}
    <div data-island="BreakingTicker" data-props='@json(["items" => $breakingNews ?? []])'></div>

    {{-- Floating Back To Top Button Island --}}
    <div data-island="BackToTop" data-props="{}"></div>
</body>
</html>
