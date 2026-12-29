@php
    $hero = $leads->first();
    $subLeads = $leads->slice(1, 2);
    $leftLeads = $leads->slice(3, 5);
    $specialList = $specialArticles->take(8);
    $extraSpecial = $specialArticles->slice(8, 2);
@endphp

@if ($hero)
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-5 py-5 border-b border-line" aria-label="প্রধান সংবাদ">
        {{-- Left Column: 5 Compact Stories --}}
        <div class="lg:col-span-3 order-2 lg:order-1 lg:border-r lg:border-line lg:pr-5">
            @foreach ($leftLeads as $article)
                @include('components.article-card-compact', ['article' => $article])
            @endforeach
        </div>

        {{-- Center Column: Large Overlay Hero + 2 Vertical Cards --}}
        <div class="lg:col-span-6 order-1 lg:order-2 flex flex-col gap-5">
            @php
                $heroPath = $hero->featuredImage?->path;
                $heroImg = $heroPath
                    ? "/img/resize/lead_lg/{$heroPath}"
                    : '/images/placeholder-16x9.jpg';
                $heroSrcset = $heroPath
                    ? "/img/resize/lead_lg/{$heroPath} 640w, /img/resize/hero_xl/{$heroPath} 960w"
                    : null;
            @endphp
            <article class="relative group card-smooth overflow-hidden rounded-md bg-nav-charcoal aspect-video">
                <a href="{{ $hero->url }}" class="block w-full h-full">
                    <img
                        src="{{ $heroImg }}"
                        @if ($heroSrcset)
                            srcset="{{ $heroSrcset }}"
                            sizes="(max-width: 1024px) 100vw, 620px"
                        @endif
                        alt="{{ $hero->featuredImage?->alt_text ?: $hero->title }}"
                        width="960"
                        height="540"
                        fetchpriority="high"
                        loading="eager"
                        class="w-full h-full object-cover group-hover:scale-[1.02] transition-transform duration-500"
                    >
                    <div class="absolute inset-0 bg-gradient-to-t from-black/85 via-black/30 to-transparent"></div>
                    <div class="absolute inset-x-0 bottom-0 p-4 sm:p-5">
                        <div class="flex flex-wrap items-center gap-2 mb-2">
                            @if (!empty($hero->kicker))
                                <span class="inline-block px-2 py-0.5 text-xs font-semibold bg-crimson text-white rounded-sm">
                                    {{ $hero->kicker }}
                                </span>
                            @elseif ($hero->category)
                                <span class="inline-block px-2 py-0.5 text-[11px] font-semibold bg-crimson text-white rounded-sm">
                                    {{ $hero->category->name_bn }}
                                </span>
                            @endif
                            @if ($hero->published_at)
                                <time datetime="{{ $hero->published_at->utc()->toIso8601ZuluString() }}" class="text-[11px] text-white/80">
                                    {{ \App\Support\BanglaHelper::relativeTimeBn($hero->published_at) }}
                                </time>
                            @endif
                        </div>
                        <h1 class="text-[21px] sm:text-[26px] lg:text-[28px] font-bold leading-[1.3] text-white group-hover:text-amber-200 transition-colors">
                            {{ $hero->title }}
                        </h1>
                    </div>
                </a>
            </article>

            @if ($subLeads->isNotEmpty())
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1 border-t border-line sm:border-t-0 sm:pt-0">
                    @foreach ($subLeads as $article)
                        @include('components.article-card-vertical', ['article' => $article, 'showExcerpt' => false])
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Right Column: Cream Special Highlight Box --}}
        <div class="lg:col-span-3 order-3 lg:border-l lg:border-line lg:pl-5 flex flex-col gap-4">
            @if ($specialList->isNotEmpty())
                <div class="rounded-md bg-special-cream border border-amber-200/80 dark:border-amber-900/40 overflow-hidden">
                    <div class="px-3.5 py-2.5 bg-crimson text-white flex items-center justify-between">
                        <h2 class="text-sm font-bold tracking-wide">{{ $specialTitle }}</h2>
                        <span class="text-[11px] opacity-90">বিশেষ আয়োজন</span>
                    </div>
                    <ul class="max-h-[340px] overflow-y-auto editorial-scroll divide-y divide-amber-200/60 dark:divide-amber-900/30">
                        @foreach ($specialList as $sp)
                            <li>
                                <a href="{{ $sp->url }}" class="block px-3.5 py-2.5 text-[13.5px] leading-[1.45] font-medium text-ink hover:text-crimson transition-colors">
                                    {{ $sp->title }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($extraSpecial->isNotEmpty())
                <div>
                    @foreach ($extraSpecial as $article)
                        @include('components.article-card-compact', ['article' => $article])
                    @endforeach
                </div>
            @endif

            @include('components.ad-slot', ['slotKey' => 'home_hero_sidebar'])
        </div>
    </section>
@endif
