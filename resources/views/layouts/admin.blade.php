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

    $bellInitialTotal = (int) ($adminDraftCount ?? 0) + (int) ($adminScheduledCount ?? 0);
    $commandPaletteProps = [
        'searchUrl' => route('admin.command.search'),
        'notificationsUrl' => route('admin.notifications'),
        'seoUrl' => route('admin.seo.index'),
        'articlesUrl' => route('admin.articles.index'),
        'calendarUrl' => route('admin.calendar.index'),
        'isManager' => $isManager,
        'initialBadge' => $bellInitialTotal,
        'initialBadgeBn' => \App\Support\BanglaHelper::toBnDigits($bellInitialTotal),
    ];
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
    <div id="admin-sidebar-backdrop" onclick="toggleAdminSidebar(false)" class="hidden fixed inset-0 bg-black/50 backdrop-blur-[1px] z-40 lg:hidden"></div>

    {{-- Sidebar --}}
    <aside id="admin-sidebar" class="fixed inset-y-0 left-0 z-50 w-64 shrink-0 bg-nav-charcoal text-white flex flex-col transform -translate-x-full lg:translate-x-0 lg:sticky lg:top-0 lg:h-screen transition-transform duration-200 border-r border-white/5">
        <div class="h-14 px-5 border-b border-white/10 flex items-center justify-between">
            <a href="{{ route('admin.dashboard') }}" class="font-bold text-lg tracking-tight flex items-center gap-1.5">
                <span class="text-crimson">{{ $adminNameParts[0] }}</span>@if (!empty($adminNameParts[1]))<span>{{ $adminNameParts[1] }}</span>@endif
                <span class="text-[9.5px] px-1.5 py-0.5 rounded bg-white/10 font-semibold tracking-wider">CMS</span>
            </a>
            <button type="button" onclick="toggleAdminSidebar(false)" class="lg:hidden text-white/70 hover:text-white cursor-pointer" aria-label="মেনু বন্ধ">✕</button>
        </div>

        <nav class="flex-1 overflow-y-auto py-3.5 px-3 space-y-1 text-[13.5px] editorial-scroll">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('admin.dashboard') ? 'bg-crimson text-white font-semibold shadow-xs' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z"/></svg>
                <span>ড্যাশবোর্ড</span>
            </a>

            <a href="{{ route('admin.articles.index') }}" class="flex items-center justify-between px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('admin.articles.index', 'admin.articles.create', 'admin.articles.edit') ? 'bg-crimson text-white font-semibold shadow-xs' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                <span class="flex items-center gap-2.5">
                    <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 7.5h1.5m-1.5 3h1.5m-7.5 3h7.5m-7.5 3h7.5m3-9h3.375c.621 0 1.125.504 1.125 1.125V18a2.25 2.25 0 0 1-2.25 2.25M16.5 7.5V18a2.25 2.25 0 0 0 2.25 2.25M16.5 7.5V4.875c0-.621-.504-1.125-1.125-1.125H4.125C3.504 3.75 3 4.254 3 4.875V18a2.25 2.25 0 0 0 2.25 2.25h13.5"/></svg>
                    <span>সংবাদসমূহ</span>
                </span>
                @if (($adminDraftCount ?? 0) > 0)
                    <span class="text-[10px] px-1.5 py-0.5 rounded-full bg-amber-500 text-white font-bold">
                        {{ \App\Support\BanglaHelper::toBnDigits($adminDraftCount) }}
                    </span>
                @endif
            </a>

            <a href="{{ route('admin.calendar.index') }}" class="flex items-center justify-between px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('admin.calendar.*') ? 'bg-crimson text-white font-semibold shadow-xs' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                <span class="flex items-center gap-2.5">
                    <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5"/></svg>
                    <span>প্রকাশনা ক্যালেন্ডার</span>
                </span>
                @if (($adminScheduledCount ?? 0) > 0)
                    <span class="text-[10px] px-1.5 py-0.5 rounded-full bg-blue-500 text-white font-bold">
                        {{ \App\Support\BanglaHelper::toBnDigits($adminScheduledCount) }}
                    </span>
                @endif
            </a>

            @if ($isManager)
                <a href="{{ route('admin.articles.leads') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('admin.articles.leads') ? 'bg-crimson text-white font-semibold shadow-xs' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                    <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 12h16.5m-16.5 3.75h16.5M3.75 19.5h16.5M5.625 4.5h12.75a1.875 1.875 0 0 1 0 3.75H5.625a1.875 1.875 0 0 1 0-3.75Z"/></svg>
                    <span>লিড অর্ডার (১–৮)</span>
                </a>
                <a href="{{ route('admin.articles.breaking') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('admin.articles.breaking') ? 'bg-crimson text-white font-semibold shadow-xs' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                    <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m3.75 13.5 10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75Z"/></svg>
                    <span>ব্রেকিং ও বিশেষ</span>
                </a>
            @endif

            <a href="{{ route('admin.media.index') }}" class="flex items-center justify-between px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('admin.media.*') ? 'bg-crimson text-white font-semibold shadow-xs' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                <span class="flex items-center gap-2.5">
                    <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Z"/></svg>
                    <span>মিডিয়া স্টুডিও</span>
                </span>
                <span class="text-[9px] px-1.5 py-0.5 rounded bg-sky-500/20 text-sky-300 font-bold">PRO</span>
            </a>

            @if ($isManager)
                <div class="pt-3 mt-3 border-t border-white/10">
                    <p class="px-3 text-[10.5px] uppercase tracking-wider text-white/40 mb-1.5 font-semibold">কনটেন্ট ও গ্রোথ</p>
                    <a href="{{ route('admin.analytics.index') }}" class="flex items-center justify-between px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('admin.analytics.*') ? 'bg-crimson text-white font-semibold shadow-xs' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                        <span class="flex items-center gap-2.5">
                            <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z"/></svg>
                            <span>অ্যানালিটিক্স</span>
                        </span>
                        <span class="text-[9px] px-1.5 py-0.5 rounded bg-purple-500/20 text-purple-300 font-bold">PRO</span>
                    </a>
                    <a href="{{ route('admin.seo.index') }}" class="flex items-center justify-between px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('admin.seo.*') ? 'bg-crimson text-white font-semibold shadow-xs' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                        <span class="flex items-center gap-2.5">
                            <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18 9 11.25l4.306 4.306a11.95 11.95 0 0 1 5.814-5.518l2.74-1.22m0 0-5.94-2.281m5.94 2.28-2.28 5.941"/></svg>
                            <span>SEO কমান্ড সেন্টার</span>
                        </span>
                        <span class="text-[9px] px-1.5 py-0.5 rounded bg-emerald-500/20 text-emerald-300 font-bold">PRO</span>
                    </a>
                    <a href="{{ route('admin.categories.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('admin.categories.*') ? 'bg-crimson text-white font-semibold shadow-xs' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75V12A2.25 2.25 0 0 1 4.5 9.75h15A2.25 2.25 0 0 1 21.75 12v.75m-8.69-6.44-2.12-2.12a1.5 1.5 0 0 0-1.061-.44H4.5A2.25 2.25 0 0 0 2.25 6v12a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9a2.25 2.25 0 0 0-2.25-2.25h-5.379a1.5 1.5 0 0 1-1.06-.44Z"/></svg>
                        <span>বিভাগসমূহ</span>
                    </a>
                    <a href="{{ route('admin.tags.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('admin.tags.*') ? 'bg-crimson text-white font-semibold shadow-xs' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 0 0 3 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 0 0 5.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 0 0 9.568 3Z"/></svg>
                        <span>টপিক / ট্যাগ</span>
                    </a>
                    <a href="{{ route('admin.videos.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('admin.videos.*') ? 'bg-crimson text-white font-semibold shadow-xs' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m15.75 10.5 4.72-4.72a.75.75 0 0 1 1.28.53v11.38a.75.75 0 0 1-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 0 0 2.25-2.25v-9a2.25 2.25 0 0 0-2.25-2.25h-9A2.25 2.25 0 0 0 2.25 7.5v9a2.25 2.25 0 0 0 2.25 2.25Z"/></svg>
                        <span>মাল্টিমিডিয়া ভিডিও</span>
                    </a>
                    <a href="{{ route('admin.galleries.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('admin.galleries.*') ? 'bg-crimson text-white font-semibold shadow-xs' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z"/></svg>
                        <span>ছবিঘর (ফটো গ্যালারি)</span>
                    </a>
                    <a href="{{ route('admin.polls.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('admin.polls.*') ? 'bg-crimson text-white font-semibold shadow-xs' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6a7.5 7.5 0 1 0 7.5 7.5h-7.5V6Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 10.5H21A7.5 7.5 0 0 0 13.5 3v7.5Z"/></svg>
                        <span>অনলাইন জরিপ</span>
                    </a>
                    <a href="{{ route('admin.ads.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('admin.ads.*') ? 'bg-crimson text-white font-semibold shadow-xs' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.34 15.84c-.688-.06-1.386-.09-2.09-.09H7.5a4.5 4.5 0 1 1 0-9h.75c.704 0 1.402-.03 2.09-.09m0 9.18c.253.962.584 1.892.985 2.783.247.55.06 1.21-.463 1.511l-.657.38c-.551.318-1.26.117-1.527-.461a20.845 20.845 0 0 1-1.44-4.282m3.102.069a18.03 18.03 0 0 1-.59-4.59c0-1.586.205-3.124.59-4.59m0 9.18a23.848 23.848 0 0 1 8.835 2.535M10.34 6.66a23.847 23.847 0 0 0 8.835-2.535"/></svg>
                        <span>বিজ্ঞাপন স্লট</span>
                    </a>
                    <a href="{{ route('admin.pages.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('admin.pages.*') ? 'bg-crimson text-white font-semibold shadow-xs' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"/></svg>
                        <span>স্ট্যাটিক পেজ</span>
                    </a>
                </div>
            @endif

            <div class="pt-3 mt-3 border-t border-white/10">
                <p class="px-3 text-[10.5px] uppercase tracking-wider text-white/40 mb-1.5 font-semibold">অ্যাকাউন্ট ও সিস্টেম</p>
                <a href="{{ route('admin.profile.edit') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('admin.profile.*') ? 'bg-crimson text-white font-semibold shadow-xs' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                    <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"/></svg>
                    <span>আমার প্রোফাইল</span>
                </a>
                @if ($isSuper)
                    <a href="{{ route('admin.users.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('admin.users.*') ? 'bg-crimson text-white font-semibold shadow-xs' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Z"/></svg>
                        <span>ব্যবহারকারী ও রোল</span>
                    </a>
                    <a href="{{ route('admin.activity-logs.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('admin.activity-logs.*') ? 'bg-crimson text-white font-semibold shadow-xs' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                        <span>অ্যাক্টিভিটি লগ</span>
                    </a>
                    <a href="{{ route('admin.settings.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('admin.settings.*') ? 'bg-crimson text-white font-semibold shadow-xs' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                        <span>সাইট সেটিংস</span>
                    </a>
                @endif
            </div>
        </nav>

        <div class="p-3 border-t border-white/10 text-xs text-white/70 space-y-2">
            @if (($adminScheduledCount ?? 0) > 0)
                <a href="{{ route('admin.calendar.index') }}" class="block px-2 py-1 rounded bg-white/5 hover:bg-white/10 text-[11px] text-amber-300 transition-colors">
                    🕒 শিডিউলড কিউ: {{ \App\Support\BanglaHelper::toBnDigits($adminScheduledCount) }}টি
                </a>
            @endif
            <a href="/" target="_blank" class="block text-center py-1.5 rounded-lg bg-white/10 hover:bg-crimson text-white font-semibold transition-colors">
                মূল সাইট দেখুন ↗
            </a>
        </div>
    </aside>

    {{-- Main Workspace --}}
    <div class="flex-1 min-w-0 flex flex-col">
        <header class="h-14 bg-card/95 backdrop-blur-xs border-b border-line px-3 sm:px-6 flex items-center justify-between gap-2 sm:gap-3 sticky top-0 z-30">
            <div class="flex items-center gap-2.5 min-w-0">
                <button type="button" onclick="toggleAdminSidebar(true)" class="lg:hidden p-1.5 rounded border border-line text-ink hover:border-crimson cursor-pointer" aria-label="সাইডবার খুলুন">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <h1 class="text-sm sm:text-base font-bold text-ink truncate">@yield('header', 'ড্যাশবোর্ড')</h1>
            </div>

            <div class="flex items-center gap-2 text-xs">
                {{-- Quick Write CTA --}}
                <a href="{{ route('admin.articles.create') }}" class="btn-tactile hidden sm:inline-flex items-center gap-1 h-8 px-3 rounded-full bg-crimson text-white font-bold hover:bg-crimson-hover transition-colors">
                    <span>+ নতুন সংবাদ</span>
                </a>

                {{-- Global Command Palette (Ctrl+K) & Live Notification Bell --}}
                <div data-admin-island="AdminCommandPalette" data-props='@json($commandPaletteProps, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS)'></div>

                <button type="button" onclick="toggleAdminTheme()" title="থিম পরিবর্তন" aria-label="থিম পরিবর্তন" class="w-8 h-8 rounded-full border border-line bg-muted flex items-center justify-center text-ink hover:border-crimson hover:text-crimson transition-colors cursor-pointer">
                    ◐
                </button>

                @if ($isManager)
                    <form action="{{ route('admin.cache.clear') }}" method="POST" class="hidden xl:block">
                        @csrf
                        <button type="submit" class="h-8 px-2.5 rounded-full border border-line bg-muted hover:border-crimson hover:text-crimson transition-colors cursor-pointer">
                            ক্যাশ ক্লিয়ার
                        </button>
                    </form>
                @endif

                <a href="{{ route('admin.profile.edit') }}" class="hidden md:inline-flex items-center gap-1.5 text-ink-secondary hover:text-crimson">
                    <span class="truncate max-w-[120px] font-medium">{{ $user?->name_bn ?: $user?->name }}</span>
                    <span class="px-1.5 py-0.5 rounded bg-crimson/10 text-crimson font-semibold">{{ \App\Support\BanglaHelper::roleLabelBn($user?->role) }}</span>
                </a>

                <form action="{{ route('admin.logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="h-8 px-2.5 sm:px-3 rounded-full bg-nav-charcoal text-white hover:bg-crimson transition-colors cursor-pointer font-semibold">
                        লগআউট
                    </button>
                </form>
            </div>
        </header>

        <main class="p-4 sm:p-6 flex-1 space-y-5">
            @if (session('success'))
                <div class="px-4 py-3 rounded-lg bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-300 dark:border-emerald-700 text-emerald-800 dark:text-emerald-200 text-sm flex items-center justify-between gap-2">
                    <span>✓ {{ session('success') }}</span>
                    <button type="button" onclick="this.parentElement.remove()" class="text-xs opacity-70 hover:opacity-100 cursor-pointer">✕</button>
                </div>
            @endif
            @if (session('error'))
                <div class="px-4 py-3 rounded-lg bg-red-50 dark:bg-red-900/30 border border-red-300 dark:border-red-700 text-red-800 dark:text-red-200 text-sm flex items-center justify-between gap-2">
                    <span>⚠ {{ session('error') }}</span>
                    <button type="button" onclick="this.parentElement.remove()" class="text-xs opacity-70 hover:opacity-100 cursor-pointer">✕</button>
                </div>
            @endif
            @if ($errors->any())
                <div class="px-4 py-3 rounded-lg bg-red-50 dark:bg-red-900/30 border border-red-300 dark:border-red-700 text-red-800 dark:text-red-200 text-sm">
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
