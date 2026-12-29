@if (($galleries ?? collect())->isNotEmpty() || ! empty($activePoll))
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-6 py-6 border-b border-line" aria-label="ছবিঘর এবং অনলাইন জরিপ">
        {{-- Left: Photo Gallery (ছবিঘর) --}}
        <div class="{{ ! empty($activePoll) ? 'lg:col-span-8' : 'lg:col-span-12' }}">
            <div class="flex items-center justify-between mb-4 pb-2 border-b-2 border-crimson">
                <h3 class="text-lg font-bold text-ink inline-flex items-center gap-2">
                    <svg class="w-5 h-5 text-crimson" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 8a2 2 0 0 1 2-2h2l1.5-2h7L17 6h2a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8z" />
                        <circle cx="12" cy="13" r="3.5" />
                    </svg>
                    ছবিঘর
                </h3>
                <a href="/photo" class="text-xs font-bold text-crimson hover:underline">সব দেখুন →</a>
            </div>

            @if (($galleries ?? collect())->isNotEmpty())
                @php
                    $leadGallery = $galleries->first();
                    $sideGalleries = $galleries->slice(1, 4);
                @endphp
                <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                    {{-- Lead Featured Album --}}
                    <a href="{{ $leadGallery->url }}" class="md:col-span-7 group card-smooth block rounded-lg overflow-hidden border border-line bg-card">
                        <div class="relative aspect-video bg-muted overflow-hidden">
                            @if ($leadGallery->cover_path)
                                <img
                                    src="{{ url('/img/resize/lead_lg/'.ltrim($leadGallery->cover_path, '/')) }}"
                                    alt="{{ $leadGallery->title }}"
                                    width="640"
                                    height="360"
                                    loading="lazy"
                                    decoding="async"
                                    class="w-full h-full object-cover group-hover:scale-[1.03] transition-transform duration-300"
                                >
                            @else
                                <img src="/images/placeholder-16x9.jpg" alt="{{ $leadGallery->title }}" class="w-full h-full object-cover" loading="lazy">
                            @endif
                            <span class="absolute bottom-2.5 left-2.5 inline-flex items-center gap-1 px-2 py-0.5 rounded bg-black/75 text-white text-xs font-semibold">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8a2 2 0 0 1 2-2h2l1.5-2h7L17 6h2a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8z"/><circle cx="12" cy="13" r="3"/></svg>
                                {{ \App\Support\BanglaHelper::toBnDigits($leadGallery->items_count ?? $leadGallery->items->count()) }}টি ছবি
                            </span>
                        </div>
                        <div class="p-3.5">
                            @if ($leadGallery->category)
                                <span class="text-[11px] font-bold text-crimson">{{ $leadGallery->category->name_bn }}</span>
                            @endif
                            <h4 class="mt-0.5 text-base sm:text-lg font-bold text-ink leading-[1.38] group-hover:text-crimson transition-colors line-clamp-2">
                                {{ $leadGallery->title }}
                            </h4>
                        </div>
                    </a>

                    {{-- 4 Side Albums --}}
                    <div class="md:col-span-5 grid grid-cols-2 gap-3">
                        @foreach ($sideGalleries as $gal)
                            <a href="{{ $gal->url }}" class="group card-smooth block rounded-md overflow-hidden border border-line bg-card">
                                <div class="relative aspect-video bg-muted overflow-hidden">
                                    @if ($gal->cover_path)
                                        <img
                                            src="{{ url('/img/resize/card_md/'.ltrim($gal->cover_path, '/')) }}"
                                            alt="{{ $gal->title }}"
                                            width="320"
                                            height="180"
                                            loading="lazy"
                                            decoding="async"
                                            class="w-full h-full object-cover group-hover:scale-[1.04] transition-transform duration-300"
                                        >
                                    @else
                                        <img src="/images/placeholder-16x9.jpg" alt="{{ $gal->title }}" class="w-full h-full object-cover" loading="lazy">
                                    @endif
                                    <span class="absolute bottom-1.5 left-1.5 inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-black/75 text-white text-[10px] font-semibold">
                                        {{ \App\Support\BanglaHelper::toBnDigits($gal->items_count ?? $gal->items->count()) }} ছবি
                                    </span>
                                </div>
                                <h4 class="p-2 text-xs sm:text-[13px] font-semibold text-ink leading-[1.35] group-hover:text-crimson transition-colors line-clamp-2">
                                    {{ $gal->title }}
                                </h4>
                            </a>
                        @endforeach
                    </div>
                </div>
            @else
                <p class="py-8 text-center text-sm text-ink-secondary border border-line rounded-lg bg-card">এখনো কোনো ফটো গ্যালারি প্রকাশিত হয়নি।</p>
            @endif
        </div>

        {{-- Right: Live Online Poll (অনলাইন জরিপ) --}}
        @if (! empty($activePoll))
            @php
                $pollProps = [
                    'poll' => $activePoll,
                    'compact' => true,
                    'showArchiveLink' => true,
                ];
            @endphp
            <div class="lg:col-span-4">
                <div
                    class="h-full"
                    data-island="PollWidget"
                    data-props='@json($pollProps, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS)'
                >
                    {{-- SSR Fallback --}}
                    <div class="rounded-lg border border-line bg-card p-4 h-full">
                        <h3 class="text-base font-bold text-ink">অনলাইন জরিপ</h3>
                        <p class="mt-2 text-sm font-semibold text-ink">{{ $activePoll['question'] }}</p>
                        <p class="mt-2 text-xs text-ink-secondary">মোট ভোট: {{ $activePoll['total_votes_bn'] }}</p>
                    </div>
                </div>
            </div>
        @endif
    </section>
@endif
