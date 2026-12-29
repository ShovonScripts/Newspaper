@php
    $errSiteNameBn = config('news.brand.name_bn', 'বাংলা মেইল');
    $errSiteNameEn = config('news.brand.name_en', 'Bangla Mail');
    $errAccent = null;
    $errFavicon = null;
    try {
        $errSettings = \Illuminate\Support\Facades\Cache::get(\App\Support\CacheKeys::SITE_SETTINGS);
        if (is_array($errSettings)) {
            if (! empty($errSettings['site_name_bn'])) {
                $errSiteNameBn = $errSettings['site_name_bn'];
            }
            if (! empty($errSettings['site_name_en'])) {
                $errSiteNameEn = $errSettings['site_name_en'];
            }
            $rawAccent = trim((string) ($errSettings['brand_accent_color'] ?? ''));
            if (preg_match('/^#[0-9A-Fa-f]{6}$/', $rawAccent)) {
                $errAccent = $rawAccent;
            }
            $rawFav = ltrim((string) ($errSettings['favicon_path'] ?? ''), '/');
            if ($rawFav !== '' && is_file(public_path($rawFav))) {
                $errFavicon = asset($rawFav);
            }
        }
    } catch (\Throwable) {}

    $enParts = explode(' ', trim($errSiteNameEn) ?: 'Bangla Mail', 2);
    $codeEn = trim($__env->yieldContent('code_en', '404'));
    $codeBn = trim($__env->yieldContent('code_bn', '৪০৪'));
    $pageTitle = trim($__env->yieldContent('title', 'পৃষ্ঠাটি পাওয়া যায়নি'));
@endphp
<!DOCTYPE html>
<html lang="bn" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $codeBn }} — {{ $pageTitle }} | {{ $errSiteNameBn }}</title>
    @if ($errFavicon)
        <link rel="icon" href="{{ $errFavicon }}">
    @endif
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
    @if ($errAccent)
        <style>:root { --brand-crimson: {{ $errAccent }}; --brand-crimson-hover: {{ $errAccent }}; }</style>
    @endif
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-surface text-ink flex flex-col">
    {{-- Brand Masthead Strip --}}
    <header class="border-b border-line bg-card/80 backdrop-blur">
        <div class="max-w-[1040px] mx-auto px-4 h-16 flex items-center justify-between gap-4">
            <a href="/" class="inline-flex items-center gap-2 group" aria-label="{{ $errSiteNameBn }} হোমপেজ">
                <span class="font-serif text-2xl font-bold tracking-tight">
                    <span class="text-crimson">{{ $enParts[0] }}</span>@if (!empty($enParts[1]))<span class="text-ink"> {{ $enParts[1] }}</span>@endif
                </span>
            </a>
            <div class="flex items-center gap-2 text-xs">
                <a href="/latest-news" class="btn-tactile px-3 py-1.5 rounded-full border border-line bg-muted text-ink hover:border-crimson hover:text-crimson font-semibold">
                    সর্বশেষ খবর
                </a>
                <a href="/" class="btn-tactile px-3.5 py-1.5 rounded-full bg-crimson text-white font-bold hover:bg-crimson-hover">
                    প্রচ্ছদ
                </a>
            </div>
        </div>
    </header>

    {{-- Main Error Content --}}
    <main class="flex-1 flex items-center justify-center px-4 py-10 sm:py-16">
        <div class="w-full max-w-xl rounded-2xl border border-line bg-card shadow-sm overflow-hidden">
            <div class="h-1.5 w-full bg-gradient-to-r from-crimson via-rose-500 to-amber-500"></div>

            <div class="p-6 sm:p-10 text-center space-y-5">
                {{-- Status Badge & Visual Code --}}
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-crimson/10 text-crimson text-xs font-bold tracking-wide">
                    <span class="w-2 h-2 rounded-full bg-crimson"></span>
                    <span>HTTP {{ $codeEn }}</span>
                </div>

                <div class="flex flex-col items-center">
                    <div class="mb-2 text-crimson/90">
                        @yield('icon')
                    </div>
                    <p class="text-6xl sm:text-7xl font-extrabold tracking-tight text-crimson leading-none">
                        {{ $codeBn }}
                    </p>
                </div>

                <div class="space-y-2">
                    <h1 class="text-2xl sm:text-3xl font-bold text-ink leading-snug">
                        {{ $pageTitle }}
                    </h1>
                    <p class="text-sm sm:text-base text-ink-secondary leading-relaxed max-w-md mx-auto">
                        @yield('message')
                    </p>
                </div>

                @hasSection('extra')
                    <div class="pt-1">
                        @yield('extra')
                    </div>
                @endif

                {{-- Primary Recovery Actions --}}
                <div class="pt-2 flex flex-wrap items-center justify-center gap-2.5">
                    @yield('actions')
                </div>

                {{-- Quick Newspaper Navigation Pills --}}
                <div class="pt-5 border-t border-line">
                    <p class="text-[11px] font-semibold text-ink-secondary mb-2.5">জনপ্রিয় বিভাগসমূহ দেখুন</p>
                    <div class="flex flex-wrap items-center justify-center gap-1.5 text-xs">
                        <a href="/latest-news" class="btn-tactile px-3 py-1 rounded-full bg-muted border border-line text-ink hover:bg-crimson hover:text-white hover:border-crimson">সর্বশেষ</a>
                        <a href="/national" class="btn-tactile px-3 py-1 rounded-full bg-muted border border-line text-ink hover:bg-crimson hover:text-white hover:border-crimson">জাতীয়</a>
                        <a href="/politics" class="btn-tactile px-3 py-1 rounded-full bg-muted border border-line text-ink hover:bg-crimson hover:text-white hover:border-crimson">রাজনীতি</a>
                        <a href="/country-map" class="btn-tactile px-3 py-1 rounded-full bg-muted border border-line text-ink hover:bg-crimson hover:text-white hover:border-crimson">সারাদেশ</a>
                        <a href="/sports" class="btn-tactile px-3 py-1 rounded-full bg-muted border border-line text-ink hover:bg-crimson hover:text-white hover:border-crimson">স্পোর্টস</a>
                        <a href="/photo" class="btn-tactile px-3 py-1 rounded-full bg-muted border border-line text-ink hover:bg-crimson hover:text-white hover:border-crimson">ছবিঘর</a>
                        <a href="/archive" class="btn-tactile px-3 py-1 rounded-full bg-muted border border-line text-ink hover:bg-crimson hover:text-white hover:border-crimson">আর্কাইভ</a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer class="py-4 text-center text-xs text-ink-secondary border-t border-line bg-muted/40">
        © {{ \App\Support\BanglaHelper::toBnDigits(date('Y')) }} {{ $errSiteNameBn }}। সর্বস্বত্ব সংরক্ষিত।
    </footer>
</body>
</html>
