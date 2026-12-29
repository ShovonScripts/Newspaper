<header class="w-full bg-surface border-b border-line sticky top-0 z-40 lg:static">
    {{-- Desktop 3-Column Masthead --}}
    <div class="hidden lg:block max-w-[1280px] mx-auto px-6">
        <div class="grid grid-cols-12 items-center h-[124px] gap-4">
            {{-- Left: Menu trigger, Search & Date --}}
            <div class="col-span-4 flex flex-col gap-2">
                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        onclick="window.dispatchEvent(new CustomEvent('open-nav-drawer'))"
                        class="inline-flex items-center gap-1.5 text-sm font-semibold text-ink hover:text-crimson transition-colors cursor-pointer shrink-0"
                        aria-label="মেনু খুলুন"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                        <span>মেনু</span>
                    </button>

                    <div class="flex-1 min-w-0" data-island="SearchWidget" data-props='@json(["placeholder" => "অনুসন্ধান করুন..."])'>
                        <form action="/search" method="GET" class="relative">
                            <input
                                type="search"
                                name="q"
                                placeholder="অনুসন্ধান করুন..."
                                class="w-full h-9 rounded-full border border-line bg-muted pl-4 pr-9 text-sm text-ink placeholder:text-ink-secondary"
                            >
                        </form>
                    </div>
                </div>
                <p class="text-xs text-ink-secondary">{{ $todayBn }}, ঢাকা</p>
            </div>

            {{-- Center: Brand Masthead Logo --}}
            <div class="col-span-4 text-center">
                <a href="/" class="inline-flex flex-col items-center group" aria-label="{{ $siteSettings['site_name_bn'] ?? 'বাংলা মেইল' }} হোমপেজ">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 64" class="h-12 w-auto mx-auto" role="img" aria-label="{{ $siteSettings['site_name_bn'] ?? 'বাংলা মেইল' }}">
                        <rect x="0" y="54" width="320" height="3" fill="var(--brand-crimson)" rx="1.5"/>
                        <text x="160" y="42" text-anchor="middle" font-family="Georgia, 'Times New Roman', serif" font-size="40" font-weight="700" letter-spacing="-0.5">
                            <tspan fill="var(--brand-crimson)">Bangla</tspan><tspan class="fill-ink"> Mail</tspan>
                        </text>
                    </svg>
                    <span class="mt-1 text-[11px] tracking-wide text-ink-secondary">
                        {{ $siteSettings['tagline_bn'] ?? 'আজকের খবর, সর্বশেষ খবর, ব্রেকিং নিউজ' }}
                    </span>
                </a>
            </div>

            {{-- Right: Social Icons, Theme Toggle & Calendar --}}
            <div class="col-span-4 flex flex-col items-end gap-2">
                <div class="flex items-center gap-2">
                    @if (!empty($siteSettings['youtube_url']))
                        <a href="{{ $siteSettings['youtube_url'] }}" target="_blank" rel="noopener noreferrer" aria-label="YouTube" class="w-8 h-8 rounded-full border border-line flex items-center justify-center text-ink-secondary hover:text-crimson hover:border-crimson transition-colors">
                            <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M23.5 6.2a3 3 0 0 0-2.1-2.1C19.5 3.6 12 3.6 12 3.6s-7.5 0-9.4.5A3 3 0 0 0 .5 6.2 31 31 0 0 0 0 12a31 31 0 0 0 .5 5.8 3 3 0 0 0 2.1 2.1c1.9.5 9.4.5 9.4.5s7.5 0 9.4-.5a3 3 0 0 0 2.1-2.1A31 31 0 0 0 24 12a31 31 0 0 0-.5-5.8zM9.6 15.6V8.4l6.3 3.6-6.3 3.6z"/></svg>
                        </a>
                    @endif
                    @if (!empty($siteSettings['fb_url']))
                        <a href="{{ $siteSettings['fb_url'] }}" target="_blank" rel="noopener noreferrer" aria-label="Facebook" class="w-8 h-8 rounded-full border border-line flex items-center justify-center text-ink-secondary hover:text-crimson hover:border-crimson transition-colors">
                            <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M22 12a10 10 0 1 0-11.6 9.9v-7H7.9V12h2.5V9.8c0-2.5 1.5-3.9 3.8-3.9 1.1 0 2.2.2 2.2.2v2.4h-1.2c-1.2 0-1.6.8-1.6 1.5V12h2.7l-.4 2.9h-2.3v7A10 10 0 0 0 22 12z"/></svg>
                        </a>
                    @endif
                    @if (!empty($siteSettings['x_url']))
                        <a href="{{ $siteSettings['x_url'] }}" target="_blank" rel="noopener noreferrer" aria-label="X" class="w-8 h-8 rounded-full border border-line flex items-center justify-center text-ink-secondary hover:text-crimson hover:border-crimson transition-colors">
                            <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M18.2 2h3.4l-7.4 8.5L23 22h-6.8l-5.3-7-6.1 7H1.4l7.9-9.1L1 2h7l4.8 6.4L18.2 2zm-1.2 18h1.9L7.1 3.9H5.1L17 20z"/></svg>
                        </a>
                    @endif
                    @if (!empty($siteSettings['linkedin_url']))
                        <a href="{{ $siteSettings['linkedin_url'] }}" target="_blank" rel="noopener noreferrer" aria-label="LinkedIn" class="w-8 h-8 rounded-full border border-line flex items-center justify-center text-ink-secondary hover:text-crimson hover:border-crimson transition-colors">
                            <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.4 20.4h-3.6v-5.6c0-1.3 0-3-1.8-3s-2.1 1.4-2.1 2.9v5.7H9.3V9h3.4v1.6h.1c.5-.9 1.6-1.9 3.4-1.9 3.6 0 4.3 2.4 4.3 5.5v6.2zM5.3 7.4a2.1 2.1 0 1 1 0-4.2 2.1 2.1 0 0 1 0 4.2zM7.1 20.4H3.5V9h3.6v11.4z"/></svg>
                        </a>
                    @endif

                    <div data-island="ThemeToggle" data-props="{}"></div>
                </div>
                <div class="flex items-center gap-3 text-xs text-ink-secondary">
                    <a href="/namaz-time" class="hover:text-crimson transition-colors">নামাজের সময়সূচি</a>
                    <span class="text-line">|</span>
                    <a href="/calendar" class="hover:text-crimson transition-colors inline-flex items-center gap-1">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="3" y="4" width="18" height="18" rx="2"/>
                            <path d="M16 2v4M8 2v4M3 10h18"/>
                        </svg>
                        ক্যালেন্ডার
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Mobile / Tablet Compact Sticky Header --}}
    <div class="lg:hidden bg-surface/95 backdrop-blur px-3 h-14 flex items-center justify-between gap-2">
        <button
            type="button"
            onclick="window.dispatchEvent(new CustomEvent('open-nav-drawer'))"
            class="inline-flex items-center gap-1.5 px-2 py-1.5 rounded-md text-ink hover:text-crimson cursor-pointer"
            aria-label="মেনু খুলুন"
        >
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
            <span class="text-sm font-semibold">মেনু</span>
        </button>

        <a href="/" class="shrink-0" aria-label="{{ $siteSettings['site_name_bn'] ?? 'বাংলা মেইল' }} হোমপেজ">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 64" class="h-8 w-auto" role="img" aria-label="{{ $siteSettings['site_name_bn'] ?? 'বাংলা মেইল' }}">
                <rect x="0" y="54" width="320" height="3" fill="var(--brand-crimson)" rx="1.5"/>
                <text x="160" y="42" text-anchor="middle" font-family="Georgia, 'Times New Roman', serif" font-size="40" font-weight="700" letter-spacing="-0.5">
                    <tspan fill="var(--brand-crimson)">Bangla</tspan><tspan class="fill-ink"> Mail</tspan>
                </text>
            </svg>
        </a>

        <div class="flex items-center gap-1">
            <div data-island="ThemeToggle" data-props="{}"></div>
            <a href="/search" class="w-8 h-8 rounded-full flex items-center justify-center text-ink hover:text-crimson" aria-label="অনুসন্ধান">
                <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"/>
                    <path stroke-linecap="round" d="m21 21-4.3-4.3"/>
                </svg>
            </a>
        </div>
    </div>
</header>
