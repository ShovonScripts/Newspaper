@extends('layouts.app')

@section('content')
    @if (!empty($isPreview))
        <div class="mt-4 px-4 py-2.5 rounded-md bg-amber-100 dark:bg-amber-900/30 border border-amber-400 dark:border-amber-700 text-amber-900 dark:text-amber-200 text-sm font-semibold flex flex-wrap items-center justify-between gap-2">
            <span>প্রিভিউ মোড — এই সংবাদটি এখনো সাধারণ পাঠকদের জন্য প্রকাশিত হয়নি।</span>
            <a href="{{ route('admin.articles.edit', $article) }}" class="underline font-bold">সম্পাদনায় ফিরে যান</a>
        </div>
    @endif

    @include('components.ad-slot', ['slotKey' => 'header_leaderboard', 'categoryId' => $article->category_id])

    @php
        $imgPath = $article->featuredImage?->path;
        $imgSrc = $imgPath
            ? "/img/resize/lead_lg/{$imgPath}"
            : '/images/placeholder-16x9.jpg';
        $imgSrcset = $imgPath
            ? "/img/resize/lead_lg/{$imgPath} 640w, /img/resize/hero_xl/{$imgPath} 960w"
            : null;
        $caption = $article->image_caption ?: $article->featuredImage?->caption;
        $publishedAt = $article->published_at ?? $article->created_at;
        $showUpdated = $publishedAt
            && $article->updated_at
            && $article->updated_at->gt($publishedAt->copy()->addMinutes(10));

        $plainWords = preg_split('/\s+/u', trim(strip_tags((string) $article->body_html))) ?: [];
        $wordCount = count(array_filter($plainWords, fn ($w) => $w !== ''));
        $readingMinutes = max(1, (int) ceil($wordCount / 180));

        // Split sanitized HTML after the 2nd paragraph to place inline ad slot cleanly.
        $bodyParts = preg_split('/(<\/p>)/i', $article->body_html, -1, PREG_SPLIT_DELIM_CAPTURE);
        $beforeAd = $article->body_html;
        $afterAd = '';
        if (is_array($bodyParts)) {
            $pCount = 0;
            $splitIndex = null;
            for ($i = 0; $i < count($bodyParts); $i++) {
                if (strtolower($bodyParts[$i]) === '</p>') {
                    $pCount++;
                    if ($pCount === 2) {
                        $splitIndex = $i;
                        break;
                    }
                }
            }
            if ($splitIndex !== null && count($bodyParts) > $splitIndex + 2) {
                $beforeAd = implode('', array_slice($bodyParts, 0, $splitIndex + 1));
                $afterAd = implode('', array_slice($bodyParts, $splitIndex + 1));
            }
        }

        $bottomRelated = $related->isNotEmpty()
            ? $related->take(3)
            : ($latestArticles ?? collect())->where('id', '!=', $article->id)->take(3);
    @endphp

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 py-6">
        {{-- Main Article Column --}}
        <div class="lg:col-span-8 min-w-0">
            {{-- Breadcrumb Navigation --}}
            <nav class="flex flex-wrap items-center gap-1.5 text-xs mb-3 text-ink-secondary" aria-label="ব্রেডক্রাম্ব">
                <a href="/" class="hover:text-crimson transition-colors">হোম</a>
                @if ($article->category)
                    <span>/</span>
                    <a href="/{{ $article->category->slug }}" class="font-bold text-crimson hover:underline">
                        {{ $article->category->name_bn }}
                    </a>
                @endif
                @if ($article->subcategory)
                    <span>/</span>
                    <a href="/{{ $article->category?->slug }}/{{ $article->subcategory->slug }}" class="font-semibold text-ink-secondary hover:text-crimson transition-colors">
                        {{ $article->subcategory->name_bn }}
                    </a>
                @endif
                @if ($article->district)
                    <a
                        href="/country-map?district={{ $article->district->slug }}"
                        class="ml-auto inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-muted border border-line text-[11px] font-medium text-ink hover:border-crimson hover:text-crimson transition-colors"
                    >
                        <svg class="w-3 h-3 text-crimson" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-6-5.686-6-10a6 6 0 1 1 12 0c0 4.314-6 10-6 10z"/>
                            <circle cx="12" cy="11" r="2"/>
                        </svg>
                        {{ $article->district->name_bn }}
                    </a>
                @endif
            </nav>

            @if (!empty($article->kicker))
                <p class="text-sm sm:text-base font-semibold text-crimson mb-1">{{ $article->kicker }}</p>
            @endif

            <h1 class="text-[26px] sm:text-[32px] lg:text-[34px] font-bold leading-[1.3] text-ink">
                {{ $article->title }}
            </h1>

            {{-- Byline, Publish Timestamp & Reading Time --}}
            <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-ink-secondary">
                <span class="font-bold text-ink">
                    @if ($article->author)
                        <a href="/author/{{ $article->author->slug }}" class="hover:text-crimson transition-colors">
                            {{ $article->reporter_name ?: ($article->author->name_bn ?: $article->author->name) }}
                        </a>
                    @else
                        {{ $article->reporter_name ?: 'ডেস্ক রিপোর্ট' }}
                    @endif
                </span>
                @if ($publishedAt)
                    <time datetime="{{ $publishedAt->utc()->toIso8601ZuluString() }}">
                        প্রকাশিত: {{ \App\Support\BanglaHelper::formatDateTimeBn($publishedAt) }}
                    </time>
                @endif
                @if ($showUpdated)
                    <time datetime="{{ $article->updated_at->utc()->toIso8601ZuluString() }}" class="text-xs">
                        আপডেট: {{ \App\Support\BanglaHelper::formatDateTimeBn($article->updated_at) }}
                    </time>
                @endif
                <span class="inline-flex items-center gap-1 text-xs">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/>
                        <path stroke-linecap="round" d="M12 7v5l3 2"/>
                    </svg>
                    পড়তে সময় লাগবে {{ \App\Support\BanglaHelper::toBnDigits($readingMinutes) }} মিনিট
                </span>
            </div>

            {{-- Interactive Toolbar Island (Share, Copy, Font Resize, Print, Progress Bar, 3s Dwell View Ping) --}}
            @php
                $toolbarProps = [
                    'articleId' => $article->id,
                    'title' => $article->title,
                    'url' => url($article->url),
                    'isPreview' => !empty($isPreview),
                ];
            @endphp
            <div
                data-island="ArticleToolbar"
                data-props='@json($toolbarProps, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS)'
            ></div>

            {{-- Featured 16:9 Image & Caption --}}
            <figure class="mt-2">
                <div class="aspect-video overflow-hidden rounded-md bg-muted">
                    <img
                        src="{{ $imgSrc }}"
                        @if ($imgSrcset)
                            srcset="{{ $imgSrcset }}"
                            sizes="(max-width: 1024px) 100vw, 820px"
                        @endif
                        alt="{{ $article->featuredImage?->alt_text ?: $article->title }}"
                        width="960"
                        height="540"
                        fetchpriority="high"
                        loading="eager"
                        class="w-full h-full object-cover"
                    >
                </div>
                @if (!empty($caption))
                    <figcaption class="mt-2 text-xs text-ink-secondary border-b border-line pb-2">
                        {{ $caption }}
                    </figcaption>
                @endif
            </figure>

            {{-- Article Body HTML --}}
            <article class="article-body mt-6 text-ink">
                {!! $beforeAd !!}
                @if ($afterAd !== '')
                    @include('components.ad-slot', ['slotKey' => 'article_inline_1', 'categoryId' => $article->category_id])
                    {!! $afterAd !!}
                @endif
            </article>

            @if (!empty($article->reporter_initials))
                <p class="mt-4 text-sm font-bold text-ink-secondary">{{ $article->reporter_initials }}</p>
            @endif

            {{-- Follow Channels Box --}}
            <div class="mt-8 p-4 rounded-lg bg-muted border border-line flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm font-bold text-ink">আপডেট পেতে ফলো করুন</p>
                <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                    @if (!empty($siteSettings['google_news_url']))
                        <a href="{{ $siteSettings['google_news_url'] }}" target="_blank" rel="noopener noreferrer" class="btn-tactile px-3 py-1.5 rounded-full bg-card border border-line text-ink hover:border-crimson hover:text-crimson transition-colors">
                            Google News
                        </a>
                    @endif
                    @if (!empty($siteSettings['whatsapp_url']))
                        <a href="{{ $siteSettings['whatsapp_url'] }}" target="_blank" rel="noopener noreferrer" class="btn-tactile px-3 py-1.5 rounded-full bg-[#25D366] text-white hover:opacity-90 transition-opacity">
                            WhatsApp
                        </a>
                    @endif
                    @if (!empty($siteSettings['messenger_url']))
                        <a href="{{ $siteSettings['messenger_url'] }}" target="_blank" rel="noopener noreferrer" class="btn-tactile px-3 py-1.5 rounded-full bg-[#0084FF] text-white hover:opacity-90 transition-opacity">
                            Messenger
                        </a>
                    @endif
                </div>
            </div>

            {{-- Topic Tags --}}
            @if ($article->tags->isNotEmpty())
                <div class="mt-6 flex flex-wrap items-center gap-2">
                    <span class="text-xs font-bold text-ink-secondary mr-1">বিষয়:</span>
                    @foreach ($article->tags as $tag)
                        <a
                            href="/topic/{{ $tag->slug }}"
                            class="px-3 py-1 rounded-full text-xs font-medium bg-muted border border-line text-ink hover:bg-crimson hover:text-white hover:border-crimson transition-colors"
                        >
                            {{ $tag->name_bn }}
                        </a>
                    @endforeach
                </div>
            @endif

            @include('components.ad-slot', ['slotKey' => 'article_bottom_banner', 'categoryId' => $article->category_id])

            {{-- Bottom Related Strip (especially helpful on mobile & long reads) --}}
            @if ($bottomRelated->isNotEmpty())
                <section class="mt-8 pt-6 border-t border-line no-print" aria-label="সম্পর্কিত আরও সংবাদ">
                    @include('components.section-header', [
                        'title' => 'সম্পর্কিত আরও সংবাদ',
                        'url' => $article->category ? "/{$article->category->slug}" : '/latest-news',
                    ])
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        @foreach ($bottomRelated as $relCard)
                            @include('components.article-card-vertical', ['article' => $relCard, 'showExcerpt' => false])
                        @endforeach
                    </div>
                </section>
            @endif
        </div>

        {{-- Sidebar Column --}}
        <aside class="lg:col-span-4 space-y-6">
            @include('components.ad-slot', ['slotKey' => 'article_sidebar_300x250', 'categoryId' => $article->category_id])

            @if ($related->isNotEmpty())
                <div class="border border-line rounded-md bg-card overflow-hidden">
                    <div class="px-4 py-2.5 bg-muted border-b border-line">
                        <h2 class="text-sm font-bold text-ink border-l-4 border-crimson pl-2.5">
                            এই ক্যাটাগরির আরও খবর
                        </h2>
                    </div>
                    <div class="max-h-[480px] overflow-y-auto editorial-scroll px-3 divide-y divide-line">
                        @foreach ($related as $rel)
                            @include('components.article-card-compact', ['article' => $rel])
                        @endforeach
                    </div>
                </div>
            @endif

            <div
                data-island="LatestPopularWidget"
                data-props='@json(["latest" => $latestSummaries, "popular" => $popularSummaries])'
            ></div>

            <div class="lg:sticky lg:top-16">
                @include('components.ad-slot', ['slotKey' => 'article_sidebar_sticky', 'categoryId' => $article->category_id])
            </div>
        </aside>
    </div>
@endsection
