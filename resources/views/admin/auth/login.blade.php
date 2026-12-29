@php
    $brandSettings = [];
    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('site_settings')) {
            $brandSettings = \Illuminate\Support\Facades\Cache::remember(
                \App\Support\CacheKeys::SITE_SETTINGS,
                now()->addHours(24),
                fn (): array => \App\Models\SiteSetting::query()->pluck('value', 'key')->all()
            );
        }
    } catch (\Throwable) {
        $brandSettings = [];
    }
    $siteNameBn = $brandSettings['site_name_bn'] ?? config('news.brand.name_bn', 'বাংলা মেইল');
    $rawFavicon = ltrim((string) ($brandSettings['favicon_path'] ?? ''), '/');
    $faviconUrl = $rawFavicon !== '' && is_file(public_path($rawFavicon)) ? asset($rawFavicon) : null;
    $rawAccent = trim((string) ($brandSettings['brand_accent_color'] ?? ''));
    $brandAccent = preg_match('/^#[0-9A-Fa-f]{6}$/', $rawAccent) ? $rawAccent : null;
@endphp
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>অ্যাডমিন লগইন | {{ $siteNameBn }}</title>
    @if ($faviconUrl)
        <link rel="icon" href="{{ $faviconUrl }}">
    @endif
    @if ($brandAccent)
        <style>:root { --brand-crimson: {{ $brandAccent }}; --brand-crimson-hover: {{ $brandAccent }}; }</style>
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
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-muted text-ink flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-card border border-line rounded-2xl shadow-xl overflow-hidden">
        <div class="h-1.5 w-full bg-crimson"></div>
        <div class="p-8">
            <div class="text-center mb-6 space-y-2">
                <div class="flex justify-center">
                    @include('components.brand-logo', ['size' => 'md', 'settings' => $brandSettings])
                </div>
                <p class="text-xs font-semibold tracking-wide uppercase text-ink-secondary">সম্পাদকীয় নিউজরুম CMS</p>
            </div>

            @if ($errors->any())
                <div class="mb-4 px-3.5 py-2.5 rounded-lg bg-red-50 dark:bg-red-900/30 border border-red-300 dark:border-red-700 text-red-700 dark:text-red-200 text-xs">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('admin.login.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="block text-xs font-bold text-ink mb-1">ই-মেইল</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" class="w-full h-10 rounded-lg border border-line bg-surface px-3.5 text-sm text-ink focus:border-crimson focus:outline-none">
                </div>

                <div>
                    <label for="password" class="block text-xs font-bold text-ink mb-1">পাসওয়ার্ড</label>
                    <div class="relative">
                        <input id="password" type="password" name="password" required autocomplete="current-password" class="w-full h-10 rounded-lg border border-line bg-surface pl-3.5 pr-12 text-sm text-ink focus:border-crimson focus:outline-none">
                        <button
                            type="button"
                            onclick="const p=document.getElementById('password'); const s=p.type==='password'; p.type=s?'text':'password'; this.textContent=s?'লুকান':'দেখুন';"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[11px] font-semibold text-ink-secondary hover:text-crimson cursor-pointer"
                        >দেখুন</button>
                    </div>
                </div>

                <label class="flex items-center gap-2 text-xs text-ink-secondary cursor-pointer">
                    <input type="checkbox" name="remember" class="accent-crimson">
                    আমাকে মনে রাখুন
                </label>

                <button type="submit" class="btn-tactile w-full h-10 rounded-lg bg-crimson text-white text-sm font-bold hover:bg-crimson-hover transition-colors cursor-pointer">
                    নিউজরুমে প্রবেশ করুন
                </button>
            </form>

            <div class="mt-6 pt-4 border-t border-line flex items-center justify-between text-xs text-ink-secondary">
                <a href="/" class="hover:text-crimson transition-colors">← মূল ওয়েবসাইটে ফিরে যান</a>
                <button
                    type="button"
                    onclick="const n=!document.documentElement.classList.contains('dark'); document.documentElement.classList.toggle('dark',n); try{localStorage.setItem('theme',n?'dark':'light')}catch(e){}"
                    class="hover:text-crimson cursor-pointer"
                >◐ থিম</button>
            </div>
        </div>
    </div>
</body>
</html>
