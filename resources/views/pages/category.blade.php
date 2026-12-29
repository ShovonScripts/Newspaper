@extends('layouts.app')

@section('content')
    <div class="py-6">
        @include('components.ad-slot', ['slotKey' => 'category_top_banner', 'categoryId' => $category->id])

        @if ($activeSubcategory)
            <nav class="text-xs text-ink-secondary flex flex-wrap items-center gap-1.5 mb-3" aria-label="ব্রেডক্রাম্ব">
                <a href="/" class="hover:text-crimson">হোম</a>
                <span>/</span>
                <a href="/{{ $category->slug }}" class="hover:text-crimson">{{ $category->name_bn }}</a>
                <span>/</span>
                <span class="text-ink font-medium">{{ $activeSubcategory->name_bn }}</span>
            </nav>
        @endif

        <div class="section-heading flex flex-wrap items-end justify-between gap-3 mb-5">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-ink">
                    {{ $activeSubcategory ? $activeSubcategory->name_bn : $category->name_bn }}
                </h1>
                @if ($activeSubcategory)
                    <a href="/{{ $category->slug }}" class="text-xs text-crimson hover:underline">
                        {{ $category->name_bn }} বিভাগের সব খবর
                    </a>
                @endif
            </div>

            @if ($subcategories->isNotEmpty())
                <div class="flex flex-wrap items-center gap-2">
                    <a
                        href="/{{ $category->slug }}"
                        class="px-3 py-1 rounded-full text-xs font-medium border transition-colors {{ !$activeSubcategory ? 'bg-crimson text-white border-crimson' : 'bg-muted text-ink border-line hover:border-crimson' }}"
                    >
                        সব
                    </a>
                    @foreach ($subcategories as $sub)
                        <a
                            href="/{{ $category->slug }}/{{ $sub->slug }}"
                            class="px-3 py-1 rounded-full text-xs font-medium border transition-colors {{ $activeSubcategory?->id === $sub->id ? 'bg-crimson text-white border-crimson' : 'bg-muted text-ink border-line hover:border-crimson' }}"
                        >
                            {{ $sub->name_bn }}
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        @if ($articles->isNotEmpty())
            @php
                $items = $articles->getCollection();
                $featured = $articles->currentPage() === 1 ? $items->first() : null;
                $rest = $featured ? $items->slice(1) : $items;
            @endphp

            @if ($featured)
                @php
                    $featPath = $featured->featuredImage?->path;
                    $featImg = $featPath
                        ? "/img/resize/lead_lg/{$featPath}"
                        : '/images/placeholder-16x9.jpg';
                    $featSrcset = $featPath
                        ? "/img/resize/lead_lg/{$featPath} 640w, /img/resize/hero_xl/{$featPath} 960w"
                        : null;
                @endphp
                <article class="grid grid-cols-1 md:grid-cols-12 gap-5 pb-6 mb-6 border-b border-line group">
                    <a href="{{ $featured->url }}" class="md:col-span-6 block aspect-video overflow-hidden rounded-md bg-muted">
                        <img
                            src="{{ $featImg }}"
                            @if ($featSrcset)
                                srcset="{{ $featSrcset }}"
                                sizes="(max-width: 768px) 100vw, 620px"
                            @endif
                            alt="{{ $featured->featuredImage?->alt_text ?: $featured->title }}"
                            width="960"
                            height="540"
                            fetchpriority="high"
                            loading="eager"
                            class="w-full h-full object-cover group-hover:scale-[1.02] transition-transform duration-300"
                        >
                    </a>
                    <div class="md:col-span-6 flex flex-col justify-center">
                        @if (!empty($featured->kicker))
                            <span class="text-xs font-bold text-crimson mb-1">{{ $featured->kicker }}</span>
                        @endif
                        <h2 class="text-2xl sm:text-[26px] font-bold leading-[1.32] text-ink group-hover:text-crimson transition-colors">
                            <a href="{{ $featured->url }}">{{ $featured->title }}</a>
                        </h2>
                        @if (!empty($featured->excerpt))
                            <p class="mt-2.5 text-sm leading-[1.65] text-ink-secondary line-clamp-3">{{ $featured->excerpt }}</p>
                        @endif
                        @if ($featured->published_at)
                            <time class="mt-3 text-xs text-ink-secondary">{{ \App\Support\BanglaHelper::formatDateTimeBn($featured->published_at) }}</time>
                        @endif
                    </div>
                </article>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($rest as $article)
                    @include('components.article-card-vertical', ['article' => $article, 'showExcerpt' => true])
                @endforeach
            </div>

            @include('components.pagination', ['paginator' => $articles])
        @else
            <div class="py-12 text-center border border-line rounded-md bg-muted/40">
                <p class="text-sm text-ink-secondary">এই বিভাগে এখনো কোনো সংবাদ প্রকাশিত হয়নি।</p>
            </div>
        @endif
    </div>
@endsection
