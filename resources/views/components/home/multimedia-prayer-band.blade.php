@if (($videos ?? collect())->isNotEmpty() || $prayerTimes)
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-6 py-6 border-b border-line" aria-label="মাল্টিমিডিয়া এবং নামাজের সময়সূচি">
        {{-- Left: Mail Multimedia --}}
        <div class="lg:col-span-8">
            <div class="rounded-lg bg-nav-charcoal text-white p-5">
                <div class="flex items-center justify-between mb-4 pb-2 border-b border-white/15">
                    <h3 class="text-lg font-bold inline-flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-crimson"></span>
                        মেইল মাল্টিমিডিয়া
                    </h3>
                    <span class="text-xs text-white/70">ভিডিও গ্যালারি</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                    @foreach (($videos ?? collect())->take(6) as $video)
                        <a
                            href="https://www.youtube.com/watch?v={{ $video->youtube_id }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="group card-smooth block"
                        >
                            <div class="relative aspect-video rounded overflow-hidden bg-black/40">
                                <img
                                    src="{{ $video->youtube_thumbnail }}"
                                    alt="{{ $video->title }}"
                                    width="480"
                                    height="270"
                                    loading="lazy"
                                    decoding="async"
                                    class="w-full h-full object-cover group-hover:scale-[1.04] transition-transform duration-300"
                                >
                                <div class="absolute inset-0 bg-black/25 flex items-center justify-center">
                                    <span class="w-11 h-11 rounded-full bg-crimson/95 text-white flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform">
                                        <svg class="w-5 h-5 fill-current ml-0.5" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                                    </span>
                                </div>
                            </div>
                            <h4 class="mt-2 text-sm leading-[1.4] font-medium text-white/95 group-hover:text-amber-200 transition-colors line-clamp-2">
                                {{ $video->title }}
                            </h4>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Right: Prayer Time Widget --}}
        <div class="lg:col-span-4">
            @if ($prayerTimes)
                <div
                    data-island="PrayerTimeWidget"
                    data-props='@json(["initial" => $prayerTimes, "compact" => true])'
                >
                    <div class="border border-line rounded-lg bg-card p-4">
                        <h3 class="text-base font-bold text-ink">নামাজের সময়সূচি</h3>
                        <p class="text-xs text-ink-secondary mt-1">{{ $prayerTimes['hijri_bn'] }} | {{ $prayerTimes['date_bn'] }}</p>
                    </div>
                </div>
            @endif
        </div>
    </section>
@endif
