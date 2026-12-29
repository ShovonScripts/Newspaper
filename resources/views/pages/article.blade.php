@extends('layouts.app')

@section('content')
    @if (!empty($isPreview))
        <div class="mt-4 px-4 py-2.5 rounded-md bg-amber-100 border border-amber-400 text-amber-900 text-sm font-semibold flex flex-wrap items-center justify-between gap-2">
            <span>প্রিভিউ মোড — এই সংবাদটি এখনো সাধারণ পাঠকদের জন্য প্রকাশিত হয়নি।</span>
            <a href="{{ route('admin.articles.edit', $article) }}" class="underline font-bold">সম্পাদনায় ফিরে যান</a>
        </div>
    @endif

    @include('components.ad-slot', ['slotKey' => 'header_leaderboard', 'categoryId' => $article->category_id])

    @php
        $imgSrc = $article->featuredImage?->path
            ? "/img/resize/lead_lg/{$article->featuredImage->path}"
            : '/images/placeholder-16x9.jpg';
        $caption = $article->image_caption ?: $article->featuredImage?->caption;
        $publishedAt = $article->published_at ?? $article->created_at;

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
    @endphp

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 py-6">
        {{-- Main Article Column --}}
        <div class="lg:col-span-8 min-w-0">
            {{-- Category Eyebrow --}}
            <div class="flex flex-wrap items-center gap-2 text-xs mb-2">
                @if ($article->category)
                    <a href="/{{ $article->category->slug }}" class="font-bold text-crimson hover:underline">
                        {{ $article->category->name_bn }}
                    </a>
                @endif
                @if ($article->subcategory)
                    <span class="text-ink-secondary">/</span>
                    <a href="/{{ $article->category?->slug }}/{{ $article->subcategory->slug }}" class="font-semibold text-ink-secondary hover:text-crimson">
                        {{ $article->subcategory->name_bn }}
                    </a>
                @endif
            </div>

            @if (!empty($article->kicker))
                <p class="text-sm sm:text-base font-semibold text-crimson mb-1">{{ $article->kicker }}</p>
            @endif

            <h1 class="text-[26px] sm:text-[32px] lg:text-[34px] font-bold leading-[1.3] text-ink">
                {{ $article->title }}
            </h1>

            {{-- Byline & Publish Timestamp --}}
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
            </div>

            {{-- Interactive Toolbar Island (Share, Copy, Font Resize, Print, 3s Dwell View Ping) --}}
            <div
                data-island="ArticleToolbar"
                data-props='@json(["articleId" => $article->id, "title" => $article->title, "url" => url($article->url)])'
            ></div>

            {{-- Featured 16:9 Image & Caption --}}
            <figure class="mt-2">
                <div class="aspect-video overflow-hidden rounded-md bg-muted">
                    <img
                        src="{{ $imgSrc }}"
                        alt="{{ $article->featuredImage?->alt_text ?: $article->title }}"
                        width="640"
                        height="360"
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
                        <a href="{{ $siteSettings['google_news_url'] }}" target="_blank" rel="noopener noreferrer" class="px-3 py-1.5 rounded-full bg-card border border-line text-ink hover:border-crimson hover:text-crimson transition-colors">
                            Google News
                        </a>
                    @endif
                    @if (!empty($siteSettings['whatsapp_url']))
                        <a href="{{ $siteSettings['whatsapp_url'] }}" target="_blank" rel="noopener noreferrer" class="px-3 py-1.5 rounded-full bg-[#25D366] text-white hover:opacity-90 transition-opacity">
                            WhatsApp
                        </a>
                    @endif
                    @if (!empty($siteSettings['messenger_url']))
                        <a href="{{ $siteSettings['messenger_url'] }}" target="_blank" rel="noopener noreferrer" class="px-3 py-1.5 rounded-full bg-[#0084FF] text-white hover:opacity-90 transition-opacity">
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
