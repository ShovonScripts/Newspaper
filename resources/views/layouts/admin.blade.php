@php
    $user = auth()->user();
    $isManager = $user?->isEditorialManager() ?? false;
    $isSuper = $user?->hasRole('super_admin') ?? false;
    $adminBrand = $adminSiteSettings ?? [];
    $adminSiteNameBn = $adminBrand['site_name_bn'] ?? config('news.brand.name_bn', 'বাংলা মেইল');
    $adminSiteNameEn = trim((string) ($adminBrand['site_name_en'] ?? 'Bangla Mail'));
    $adminNameParts = explode(' ', $adminSiteNameEn !== '' ? $adminSiteNameEn : 'Bangla Mail', 2);
    $rawFavicon = ltrim((string) ($adminBrand['favicon_path'] ?? ''), '/');
    $adminFaviconUrl = $rawFavicon !== '' && is_file(public_path($rawFavicon)) ? asset($rawFavicon) : null;
    $rawAccent = trim((string) ($adminBrand['brand_accent_color'] ?? ''));
    $adminAccent = preg_match('/^#[0-9A-Fa-f]{6}$/', $rawAccent) ? $rawAccent : null;
@endphp
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'অ্যাডমিন প্যানেল') | {{ $adminSiteNameBn }}</title>
    @if ($adminFaviconUrl)
        <link rel="icon" href="{{ $adminFaviconUrl }}">
    @endif
    @if ($adminAccent)
        <style>:root { --brand-crimson: {{ $adminAccent }}; --brand-crimson-hover: {{ $adminAccent }}; }</style>
    @endif
    <script>
        (function () {
            try {
                if (localStorage.getItem('theme') === 'dark') {
                    document.documentElement.classList.add('dark');
                }
            } catch (e) {}
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/admin.js'])
</head>
<body class="bg-muted text-ink min-h-screen flex">
    {{-- Mobile Backdrop --}}
    <div id="admin-sidebar-backdrop" onclick="toggleAdminSidebar(false)" class="hidden fixed inset-0 bg-black/50 z-40 lg:hidden"></div>

    {{-- Sidebar --}}
    <aside id="admin-sidebar" class="fixed inset-y-0 left-0 z-50 w-64 shrink-0 bg-nav-charcoal text-white flex flex-col transform -translate-x-full lg:translate-x-0 lg:sticky lg:top-0 lg:h-screen transition-transform duration-200">
        <div class="h-14 px-5 border-b border-white/10 flex items-center justify-between">
            <a href="{{ route('admin.dashboard') }}" class="font-bold text-lg tracking-tight">
                <span class="text-crimson">{{ $adminNameParts[0] }}</span>@if (!empty($adminNameParts[1])) {{ $adminNameParts[1] }}@endif
                <span class="text-[10px] ml-1 px-1.5 py-0.5 rounded bg-white/10 font-normal">CMS</span>
            </a>
            <button type="button" onclick="toggleAdminSidebar(false)" class="lg:hidden text-white/70 hover:text-white cursor-pointer" aria-label="মেনু বন্ধ">✕</button>
        </div>

        <nav class="flex-1 overflow-y-auto py-4 px-3 space-y-1 text-sm editorial-scroll">
            <a href="{{ route('admin.dashboard') }}" class="block px-3 py-2 rounded {{ request()->routeIs('admin.dashboard') ? 'bg-crimson text-white font-semibold' : 'text-white/80 hover:bg-white/10' }}">
                ড্যাশবোর্ড
            </a>
            <a href="{{ route('admin.articles.index') }}" class="flex items-center justify-between px-3 py-2 rounded {{ request()->routeIs('admin.articles.index', 'admin.articles.create', 'admin.articles.edit') ? 'bg-crimson text-white font-semibold' : 'text-white/80 hover:bg-white/10' }}">
                <span>সংবাদসমূহ</span>
                @if (($adminDraftCount ?? 0) > 0)
                    <span class="text-[10px] px-1.5 py-0.5 rounded-full bg-amber-500 text-white font-bold">
                        {{ \App\Support\BanglaHelper::toBnDigits($adminDraftCount) }}
                    </span>
                @endif
            </a>
            @if ($isManager)
                <a href="{{ route('admin.articles.leads') }}" class="block px-3 py-2 rounded {{ request()->routeIs('admin.articles.leads') ? 'bg-crimson text-white font-semibold' : 'text-white/80 hover:bg-white/10' }}">
                    লিড অর্ডার (১–৮)
                </a>
                <a href="{{ route('admin.articles.breaking') }}" class="block px-3 py-2 rounded {{ request()->routeIs('admin.articles.breaking') ? 'bg-crimson text-white font-semibold' : 'text-white/80 hover:bg-white/10' }}">
                    ব্রেকিং ও বিশেষ
                </a>
            @endif
            <a href="{{ route('admin.media.index') }}" class="block px-3 py-2 rounded {{ request()->routeIs('admin.media.*') ? 'bg-crimson text-white font-semibold' : 'text-white/80 hover:bg-white/10' }}">
                মিডিয়া লাইব্রেরি
            </a>

            @if ($isManager)
                <div class="pt-3 mt-3 border-t border-white/10">
                    <p class="px-3 text-[11px] uppercase tracking-wider text-white/40 mb-1">কনটেন্ট ও সেকশন</p>
                    <a href="{{ route('admin.categories.index') }}" class="block px-3 py-2 rounded {{ request()->routeIs('admin.categories.*') ? 'bg-crimson text-white font-semibold' : 'text-white/80 hover:bg-white/10' }}">
                        বিভাগসমূহ
                    </a>
                    <a href="{{ route('admin.tags.index') }}" class="block px-3 py-2 rounded {{ request()->routeIs('admin.tags.*') ? 'bg-crimson text-white font-semibold' : 'text-white/80 hover:bg-white/10' }}">
                        টপিক / ট্যাগ
                    </a>
                    <a href="{{ route('admin.videos.index') }}" class="block px-3 py-2 rounded {{ request()->routeIs('admin.videos.*') ? 'bg-crimson text-white font-semibold' : 'text-white/80 hover:bg-white/10' }}">
                        মাল্টিমিডিয়া ভিডিও
                    </a>
                    <a href="{{ route('admin.galleries.index') }}" class="block px-3 py-2 rounded {{ request()->routeIs('admin.galleries.*') ? 'bg-crimson text-white font-semibold' : 'text-white/80 hover:bg-white/10' }}">
                        ছবিঘর (ফটো গ্যালারি)
                    </a>
                    <a href="{{ route('admin.polls.index') }}" class="block px-3 py-2 rounded {{ request()->routeIs('admin.polls.*') ? 'bg-crimson text-white font-semibold' : 'text-white/80 hover:bg-white/10' }}">
                        অনলাইন জরিপ
                    </a>
                    <a href="{{ route('admin.ads.index') }}" class="block px-3 py-2 rounded {{ request()->routeIs('admin.ads.*') ? 'bg-crimson text-white font-semibold' : 'text-white/80 hover:bg-white/10' }}">
                        বিজ্ঞাপন স্লট
                    </a>
                    <a href="{{ route('admin.pages.index') }}" class="block px-3 py-2 rounded {{ request()->routeIs('admin.pages.*') ? 'bg-crimson text-white font-semibold' : 'text-white/80 hover:bg-white/10' }}">
                        স্ট্যাটিক পেজ
                    </a>
                    <a href="{{ route('admin.seo.index') }}" class="flex items-center justify-between px-3 py-2 rounded {{ request()->routeIs('admin.seo.*') ? 'bg-crimson text-white font-semibold' : 'text-white/80 hover:bg-white/10' }}">
                        <span>SEO কমান্ড সেন্টার</span>
                        <span class="text-[9px] px-1.5 py-0.5 rounded bg-emerald-500/20 text-emerald-300 font-bold">PRO</span>
                    </a>
                </div>
            @endif

            <div class="pt-3 mt-3 border-t border-white/10">
                <p class="px-3 text-[11px] uppercase tracking-wider text-white/40 mb-1">অ্যাকাউন্ট ও সিস্টেম</p>
                <a href="{{ route('admin.profile.edit') }}" class="block px-3 py-2 rounded {{ request()->routeIs('admin.profile.*') ? 'bg-crimson text-white font-semibold' : 'text-white/80 hover:bg-white/10' }}">
                    আমার প্রোফাইল
                </a>
                @if ($isSuper)
                    <a href="{{ route('admin.users.index') }}" class="block px-3 py-2 rounded {{ request()->routeIs('admin.users.*') ? 'bg-crimson text-white font-semibold' : 'text-white/80 hover:bg-white/10' }}">
                        ব্যবহারকারী ও রোল
                    </a>
                    <a href="{{ route('admin.activity-logs.index') }}" class="block px-3 py-2 rounded {{ request()->routeIs('admin.activity-logs.*') ? 'bg-crimson text-white font-semibold' : 'text-white/80 hover:bg-white/10' }}">
                        অ্যাক্টিভিটি লগ
                    </a>
                    <a href="{{ route('admin.settings.index') }}" class="block px-3 py-2 rounded {{ request()->routeIs('admin.settings.*') ? 'bg-crimson text-white font-semibold' : 'text-white/80 hover:bg-white/10' }}">
                        সাইট সেটিংস
                    </a>
                @endif
            </div>
        </nav>

        <div class="p-3 border-t border-white/10 text-xs text-white/70 space-y-2">
            @if (($adminScheduledCount ?? 0) > 0)
                <p class="px-2 text-[11px] text-amber-300">শিডিউলড কিউ: {{ \App\Support\BanglaHelper::toBnDigits($adminScheduledCount) }}টি</p>
            @endif
            <a href="/" target="_blank" class="block text-center py-1.5 rounded bg-white/10 hover:bg-white/20 text-white transition-colors">
                সাইট দেখুন ↗
            </a>
        </div>
    </aside>

    {{-- Main Workspace --}}
    <div class="flex-1 min-w-0 flex flex-col">
        <header class="h-14 bg-card border-b border-line px-3 sm:px-6 flex items-center justify-between gap-3 sticky top-0 z-20">
            <div class="flex items-center gap-2.5 min-w-0">
                <button type="button" onclick="toggleAdminSidebar(true)" class="lg:hidden p-1.5 rounded border border-line text-ink hover:border-crimson cursor-pointer" aria-label="সাইডবার খুলুন">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <h1 class="text-sm sm:text-base font-bold text-ink truncate">@yield('header', 'ড্যাশবোর্ড')</h1>
            </div>

            <div class="flex items-center gap-2 sm:gap-3 text-xs">
                <form action="{{ route('admin.articles.index') }}" method="GET" class="hidden md:block">
                    <input type="search" name="q" placeholder="দ্রুত সংবাদ খুঁজুন..." class="h-8 w-44 rounded-full border border-line bg-muted px-3 text-xs text-ink focus:bg-surface">
                </form>

                <button type="button" onclick="toggleAdminTheme()" title="থিম পরিবর্তন" aria-label="থিম পরিবর্তন" class="w-8 h-8 rounded-full border border-line bg-muted flex items-center justify-center text-ink hover:border-crimson hover:text-crimson cursor-pointer">
                    ◐
                </button>

                @if ($isManager)
                    <form action="{{ route('admin.cache.clear') }}" method="POST" class="hidden sm:block">
                        @csrf
                        <button type="submit" class="px-2.5 py-1.5 rounded border border-line bg-muted hover:border-crimson hover:text-crimson transition-colors cursor-pointer">
                            ক্যাশ ক্লিয়ার
                        </button>
                    </form>
                @endif

                <a href="{{ route('admin.profile.edit') }}" class="hidden sm:inline text-ink-secondary hover:text-crimson">
                    {{ $user?->name_bn ?: $user?->name }}
                    <span class="ml-1 px-1.5 py-0.5 rounded bg-crimson/10 text-crimson font-semibold">{{ \App\Support\BanglaHelper::roleLabelBn($user?->role) }}</span>
                </a>

                <form action="{{ route('admin.logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="px-2.5 sm:px-3 py-1.5 rounded bg-nav-charcoal text-white hover:bg-crimson transition-colors cursor-pointer">
                        লগআউট
                    </button>
                </form>
            </div>
        </header>

        <main class="p-4 sm:p-6 flex-1 space-y-5">
            @if (session('success'))
                <div class="px-4 py-3 rounded-md bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-300 dark:border-emerald-700 text-emerald-800 dark:text-emerald-200 text-sm">
                    {{ session('success') }}
                </div>
            @endif
            @if (session('error'))
                <div class="px-4 py-3 rounded-md bg-red-50 dark:bg-red-900/30 border border-red-300 dark:border-red-700 text-red-800 dark:text-red-200 text-sm">
                    {{ session('error') }}
                </div>
            @endif
            @if ($errors->any())
                <div class="px-4 py-3 rounded-md bg-red-50 dark:bg-red-900/30 border border-red-300 dark:border-red-700 text-red-800 dark:text-red-200 text-sm">
                    <ul class="list-disc pl-5 space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <script>
        function toggleAdminSidebar(open) {
            const sb = document.getElementById('admin-sidebar');
            const bd = document.getElementById('admin-sidebar-backdrop');
            if (!sb || !bd) return;
            sb.classList.toggle('-translate-x-full', !open);
            bd.classList.toggle('hidden', !open);
        }
        function toggleAdminTheme() {
            const next = !document.documentElement.classList.contains('dark');
            document.documentElement.classList.toggle('dark', next);
            try { localStorage.setItem('theme', next ? 'dark' : 'light'); } catch (e) {}
        }
    </script>
</body>
</html>
