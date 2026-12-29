@php
    $currentPath = trim(request()->path(), '/');
    $firstSeg = $currentPath === '' ? '' : explode('/', $currentPath)[0];
    $isHome = $currentPath === '';
    $isLatest = $firstSeg === 'latest-news';
@endphp
<nav class="hidden lg:block sticky top-0 z-30 bg-nav-charcoal text-white shadow-sm" aria-label="প্রধান নেভিগেশন">
    <div class="max-w-[1280px] mx-auto px-4 xl:px-6">
        <ul class="flex items-center gap-0.5 h-11 text-[13px] xl:text-[14px] font-medium">
            <li>
                <a
                    href="/"
                    @if ($isHome) aria-current="page" @endif
                    class="relative inline-flex items-center justify-center px-2.5 xl:px-3 h-11 transition-colors {{ $isHome ? 'bg-white/10 text-white after:absolute after:inset-x-0 after:bottom-0 after:h-[3px] after:bg-crimson' : 'hover:bg-white/10' }}"
                    aria-label="হোম"
                >
                    <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 2 12h3v8h6v-6h2v6h6v-8h3L12 3z"/></svg>
                </a>
            </li>
            <li>
                <a
                    href="/latest-news"
                    @if ($isLatest) aria-current="page" @endif
                    class="relative inline-flex items-center px-2 xl:px-3 h-11 whitespace-nowrap transition-colors {{ $isLatest ? 'bg-white/10 text-white font-semibold after:absolute after:inset-x-0 after:bottom-0 after:h-[3px] after:bg-crimson' : 'hover:bg-white/10' }}"
                >সর্বশেষ</a>
            </li>

            @foreach (($navCategories['primary'] ?? collect()) as $cat)
                @php
                    $hasDropdown = $cat->children->isNotEmpty() || $cat->slug === 'country';
                    $isActiveCat = $firstSeg === $cat->slug || ($cat->slug === 'country' && $firstSeg === 'country-map');
                @endphp
                <li class="relative {{ $hasDropdown ? 'nav-dropdown' : '' }}">
                    <a
                        href="/{{ $cat->slug }}"
                        @if ($isActiveCat) aria-current="page" @endif
                        class="relative inline-flex items-center gap-1 px-2 xl:px-2.5 h-11 whitespace-nowrap transition-colors {{ $isActiveCat ? 'bg-white/10 text-white font-semibold after:absolute after:inset-x-0 after:bottom-0 after:h-[3px] after:bg-crimson' : 'hover:bg-white/10' }}"
                    >
                        <span>{{ $cat->name_bn }}</span>
                        @if ($hasDropdown)
                            <svg class="w-3 h-3 opacity-80" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
                        @endif
                    </a>

                    @if ($hasDropdown)
                        <div class="nav-dropdown-menu absolute left-0 top-full min-w-[180px] bg-card text-ink border border-line rounded-b-md shadow-lg py-1.5 z-50">
                            @if ($cat->slug === 'country')
                                <a href="/country-map" class="block px-4 py-2 text-sm hover:bg-muted hover:text-crimson transition-colors">জেলার খবর (ম্যাপ)</a>
                            @endif
                            @foreach ($cat->children as $child)
                                <a href="/{{ $cat->slug }}/{{ $child->slug }}" class="block px-4 py-2 text-sm hover:bg-muted hover:text-crimson transition-colors">
                                    {{ $child->name_bn }}
                                </a>
                            @endforeach
                        </div>
                    @endif
                </li>
            @endforeach

            {{-- More Dropdown --}}
            <li class="relative nav-dropdown ml-auto">
                <button type="button" class="inline-flex items-center gap-1 px-2.5 xl:px-3 h-11 whitespace-nowrap hover:bg-white/10 transition-colors cursor-pointer">
                    <span>অন্যান্য</span>
                    <svg class="w-3 h-3 opacity-80" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
                </button>
                <div class="nav-dropdown-menu absolute right-0 top-full w-[420px] bg-card text-ink border border-line rounded-b-md shadow-xl p-4 z-50">
                    <div class="grid grid-cols-2 gap-x-4 gap-y-1">
                        @foreach (($navCategories['more'] ?? collect()) as $moreCat)
                            <a href="/{{ $moreCat->slug }}" class="px-2.5 py-1.5 rounded text-sm hover:bg-muted hover:text-crimson transition-colors">
                                {{ $moreCat->name_bn }}
                            </a>
                        @endforeach
                    </div>
                    <div class="mt-3 pt-3 border-t border-line flex flex-wrap gap-2 text-xs">
                        <a href="/photo" class="px-2.5 py-1 rounded-full bg-muted hover:bg-crimson hover:text-white transition-colors">ছবিঘর</a>
                        <a href="/poll" class="px-2.5 py-1 rounded-full bg-muted hover:bg-crimson hover:text-white transition-colors">অনলাইন জরিপ</a>
                        <a href="/calendar" class="px-2.5 py-1 rounded-full bg-muted hover:bg-crimson hover:text-white transition-colors">ক্যালেন্ডার</a>
                        <a href="/archive" class="px-2.5 py-1 rounded-full bg-muted hover:bg-crimson hover:text-white transition-colors">আর্কাইভ</a>
                        <a href="/converter" class="px-2.5 py-1 rounded-full bg-muted hover:bg-crimson hover:text-white transition-colors">কনভার্টার</a>
                        <a href="/namaz-time" class="px-2.5 py-1 rounded-full bg-muted hover:bg-crimson hover:text-white transition-colors">নামাজের সময়সূচি</a>
                    </div>
                </div>
            </li>
        </ul>
    </div>
</nav>
