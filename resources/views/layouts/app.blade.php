@php
    $activeSiteNameBn = $siteSettings['site_name_bn'] ?? config('news.brand.name_bn', 'বাংলা মেইল');
    $activeSiteNameEn = $siteSettings['site_name_en'] ?? 'Bangla Mail';
    $seoTitle = $seo['title'] ?? $activeSiteNameBn;
    $seoDesc = $seo['description'] ?? '';
    $seoKeywords = trim((string) ($seo['keywords'] ?? ''));
    $seoCanonical = $seo['canonical'] ?? url()->current();
    $seoRobots = $seo['robots'] ?? \App\Services\SeoSchemaService::DEFAULT_ROBOTS;
    $og = $seo['og'] ?? [];
    $articleMeta = $seo['article_meta'] ?? [];
    $twitter = $seo['twitter'] ?? [];
    $jsonLdBlocks = $seo['json_ld'] ?? [];

    $googleVerify = trim((string) ($siteSettings['seo_google_verification'] ?? ''));
    $bingVerify = trim((string) ($siteSettings['seo_bing_verification'] ?? ''));
    $yandexVerify = trim((string) ($siteSettings['seo_yandex_verification'] ?? ''));
    $fbAppId = trim((string) ($siteSettings['seo_fb_app_id'] ?? ''));
    $twitterHandle = trim((string) ($siteSettings['seo_twitter_handle'] ?? ''));
    $geoRegion = trim((string) ($siteSettings['seo_geo_region'] ?? 'BD')) ?: 'BD';
    $geoPlacename = trim((string) ($siteSettings['seo_geo_placename'] ?? 'Dhaka, Bangladesh')) ?: 'Dhaka, Bangladesh';

    $rawFavicon = ltrim((string) ($siteSettings['favicon_path'] ?? ''), '/');
    $faviconUrl = $rawFavicon !== '' && is_file(public_path($rawFavicon)) ? asset($rawFavicon) : null;

    $rawAccent = trim((string) ($siteSettings['brand_accent_color'] ?? ''));
    $brandAccent = preg_match('/^#[0-9A-Fa-f]{6}$/', $rawAccent) ? $rawAccent : null;

    $rawGa4 = trim((string) ($siteSettings['ga4_id'] ?? ''));
    $ga4Id = preg_match('/^G-[A-Z0-9]{4,20}$/', $rawGa4) ? $rawGa4 : null;

    $rawGtm = trim((string) ($siteSettings['gtm_id'] ?? ''));
    $gtmId = preg_match('/^GTM-[A-Z0-9]{4,20}$/', $rawGtm) ? $rawGtm : null;

    $rawPixel = trim((string) ($siteSettings['meta_pixel_id'] ?? ''));
    $metaPixelId = preg_match('/^[0-9]{5,20}$/', $rawPixel) ? $rawPixel : null;

    $drawerPayload = [
        'brandNameEn' => $activeSiteNameEn,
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
<html lang="bn" prefix="og: https://ogp.me/ns# article: https://ogp.me/ns/article#" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $seoTitle }}</title>
    <meta name="description" content="{{ $seoDesc }}">
    @if ($seoKeywords !== '')
        <meta name="keywords" content="{{ $seoKeywords }}">
    @endif
    <meta name="robots" content="{{ $seoRobots }}">
    <meta name="googlebot" content="{{ $seoRobots }}">
    <meta name="geo.region" content="{{ $geoRegion }}">
    <meta name="geo.placename" content="{{ $geoPlacename }}">
    @if ($googleVerify !== '' && preg_match('/^[A-Za-z0-9_-]{8,120}$/', $googleVerify))
        <meta name="google-site-verification" content="{{ $googleVerify }}">
    @endif
    @if ($bingVerify !== '' && preg_match('/^[A-Za-z0-9_-]{8,120}$/', $bingVerify))
        <meta name="msvalidate.01" content="{{ $bingVerify }}">
    @endif
    @if ($yandexVerify !== '' && preg_match('/^[A-Za-z0-9_-]{8,120}$/', $yandexVerify))
        <meta name="yandex-verification" content="{{ $yandexVerify }}">
    @endif
    <meta name="theme-color" content="{{ $brandAccent ?? '#D31C23' }}" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#12151B" media="(prefers-color-scheme: dark)">
    <link rel="canonical" href="{{ $seoCanonical }}">
    <link rel="alternate" hreflang="bn-BD" href="{{ $seoCanonical }}">
    <link rel="alternate" hreflang="x-default" href="{{ $seoCanonical }}">
    @if (isset($articles) && $articles instanceof \Illuminate\Contracts\Pagination\Paginator)
        @if ($articles->previousPageUrl())
            <link rel="prev" href="{{ $articles->previousPageUrl() }}">
        @endif
        @if ($articles->nextPageUrl())
            <link rel="next" href="{{ $articles->nextPageUrl() }}">
        @endif
    @endif
    @if ($faviconUrl)
        <link rel="icon" href="{{ $faviconUrl }}">
    @endif
    <link rel="alternate" type="application/rss+xml" title="{{ $activeSiteNameBn }} RSS" href="{{ url('/rss/rss.xml') }}">

    {{-- OpenGraph --}}
    @if ($fbAppId !== '' && preg_match('/^[0-9]{5,30}$/', $fbAppId))
        <meta property="fb:app_id" content="{{ $fbAppId }}">
    @endif
    <meta property="og:type" content="{{ $og['type'] ?? 'website' }}">
    <meta property="og:locale" content="{{ $og['locale'] ?? 'bn_BD' }}">
    <meta property="og:site_name" content="{{ $og['site_name'] ?? $activeSiteNameBn }}">
    <meta property="og:title" content="{{ $og['title'] ?? $seoTitle }}">
    <meta property="og:description" content="{{ $og['description'] ?? $seoDesc }}">
    <meta property="og:url" content="{{ $og['url'] ?? $seoCanonical }}">
    <meta property="og:image" content="{{ $og['image'] ?? url('/images/placeholder-16x9.jpg') }}">
    <meta property="og:image:width" content="{{ $og['image_width'] ?? 1200 }}">
    <meta property="og:image:height" content="{{ $og['image_height'] ?? 625 }}">
    @if (!empty($articleMeta['published_time']))
        <meta property="article:published_time" content="{{ $articleMeta['published_time'] }}">
    @endif
    @if (!empty($articleMeta['modified_time']))
        <meta property="article:modified_time" content="{{ $articleMeta['modified_time'] }}">
    @endif
    @if (!empty($articleMeta['section']))
        <meta property="article:section" content="{{ $articleMeta['section'] }}">
    @endif
    @foreach (($articleMeta['tags'] ?? []) as $metaTag)
        <meta property="article:tag" content="{{ $metaTag }}">
    @endforeach

    {{-- Twitter Card --}}
    <meta name="twitter:card" content="{{ $twitter['card'] ?? 'summary_large_image' }}">
    @if ($twitterHandle !== '' && preg_match('/^@?[A-Za-z0-9_]{1,30}$/', $twitterHandle))
        <meta name="twitter:site" content="{{ str_starts_with($twitterHandle, '@') ? $twitterHandle : '@'.$twitterHandle }}">
    @endif
    <meta name="twitter:title" content="{{ $twitter['title'] ?? $seoTitle }}">
    <meta name="twitter:description" content="{{ $twitter['description'] ?? $seoDesc }}">
    <meta name="twitter:image" content="{{ $twitter['image'] ?? url('/images/placeholder-16x9.jpg') }}">

    {{-- JSON-LD Structured Data (JSON_HEX_TAG prevents </script> breakout XSS) --}}
    @foreach ($jsonLdBlocks as $schema)
        <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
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

    @if ($brandAccent)
        <style>:root { --brand-crimson: {{ $brandAccent }}; --brand-crimson-hover: {{ $brandAccent }}; }</style>
    @endif

    @if ($ga4Id)
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ $ga4Id }}"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
            gtag('config', @json($ga4Id));
        </script>
    @endif

    @if ($gtmId)
        <script>
            (function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
            new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
            j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
            'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
            })(window,document,'script','dataLayer',@json($gtmId));
        </script>
    @endif

    @if ($metaPixelId)
        <script>
            !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?
            n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;
            n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;
            t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,
            document,'script','https://connect.facebook.net/en_US/fbevents.js');
            fbq('init', @json($metaPixelId));
            fbq('track', 'PageView');
        </script>
    @endif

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

    @php
        $serializeOverlayAd = function ($slot): ?array {
            if (! $slot) {
                return null;
            }
            return [
                'id' => $slot->id,
                'label' => $slot->label,
                'headline' => $slot->headline,
                'sponsor_name' => $slot->sponsor_name,
                'cta_text' => $slot->cta_text,
                'device' => $slot->device,
                'is_dismissible' => (bool) $slot->is_dismissible,
                'image_url' => $slot->image_path ? Storage::disk('public')->url($slot->image_path) : null,
                'mobile_image_url' => $slot->mobile_image_path ? Storage::disk('public')->url($slot->mobile_image_path) : null,
                'click_url' => $slot->target_url ? route('ad.click', $slot->id) : null,
            ];
        };
        $stickyOverlay = $serializeOverlayAd(($activeAds ?? [])['site_sticky_bottom'] ?? null);
        $popupOverlay = $serializeOverlayAd(($activeAds ?? [])['site_popup_modal'] ?? null);
    @endphp
    @if ($stickyOverlay || $popupOverlay)
        <div
            data-island="FloatingAdOverlay"
            data-props='@json(["stickyAd" => $stickyOverlay, "popupAd" => $popupOverlay], JSON_UNESCAPED_UNICODE | JSON_HEX_APOS)'
        ></div>
    @endif
</body>
</html>
