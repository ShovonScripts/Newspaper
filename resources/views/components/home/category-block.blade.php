@php
    $category = $block['category'];
    $articles = $block['articles'];
    $layout = $category->home_layout;
@endphp

<section class="py-6 border-b border-line" aria-label="{{ $category->name_bn }}">
    @if ($layout === 'two_col_sidebar')
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-8">
                @include('components.section-header', ['title' => $category->name_bn, 'url' => "/{$category->slug}"])
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    @foreach ($articles->take(6) as $article)
                        @include('components.article-card-vertical', ['article' => $article, 'showExcerpt' => false])
                    @endforeach
                </div>
            </div>

            <aside class="lg:col-span-4">
                <div
                    data-island="LatestPopularWidget"
                    data-props='@json(["latest" => $latestSummaries, "popular" => $popularSummaries])'
                >
                    <div class="border border-line rounded-md overflow-hidden bg-card">
                        <div class="grid grid-cols-2 text-sm font-bold text-center">
                            <span class="py-2.5 bg-nav-charcoal text-white">সর্বশেষ</span>
                            <span class="py-2.5 bg-muted text-ink">জনপ্রিয়</span>
                        </div>
                        <ul class="divide-y divide-line">
                            @foreach (array_slice($latestSummaries, 0, 5) as $idx => $item)
                                <li class="p-3 text-sm">
                                    <a href="{{ $item['url'] }}" class="hover:text-crimson">{{ $item['title'] }}</a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </aside>
        </div>
    @elseif ($layout === 'asymmetric_grid')
        @include('components.section-header', ['title' => $category->name_bn, 'url' => "/{$category->slug}"])
        @php
            $main = $articles->first();
            $midFour = $articles->slice(1, 4);
            $bottomRow = $articles->slice(5, 4);
        @endphp
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            @if ($main)
                <div class="lg:col-span-5">
                    @php
                        $mainImg = $main->featuredImage?->path
                            ? "/img/resize/lead_lg/{$main->featuredImage->path}"
                            : '/images/placeholder-16x9.jpg';
                    @endphp
                    <article class="group">
                        <a href="{{ $main->url }}" class="block aspect-video overflow-hidden rounded bg-muted">
                            <img
                                src="{{ $mainImg }}"
                                alt="{{ $main->featuredImage?->alt_text ?: $main->title }}"
                                width="640"
                                height="360"
                                loading="lazy"
                                decoding="async"
                                class="w-full h-full object-cover group-hover:scale-[1.03] transition-transform duration-300"
                            >
                        </a>
                        <h3 class="mt-3 text-[21px] leading-[1.35] font-bold text-ink group-hover:text-crimson transition-colors">
                            <a href="{{ $main->url }}">{{ $main->title }}</a>
                        </h3>
                        @if (!empty($main->excerpt))
                            <p class="mt-2 text-sm leading-[1.6] text-ink-secondary line-clamp-3">{{ $main->excerpt }}</p>
                        @endif
                    </article>
                </div>
            @endif

            <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-2 gap-4">
                @foreach ($midFour as $article)
                    @include('components.article-card-vertical', ['article' => $article, 'showExcerpt' => false])
                @endforeach
            </div>
        </div>

        @if ($bottomRow->isNotEmpty())
            <div class="mt-5 pt-4 border-t border-line grid grid-cols-1 md:grid-cols-2 gap-x-6">
                @foreach ($bottomRow as $article)
                    @include('components.article-card-compact', ['article' => $article])
                @endforeach
            </div>
        @endif
    @elseif ($layout === 'four_col_row')
        @include('components.section-header', ['title' => $category->name_bn, 'url' => "/{$category->slug}"])
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            @foreach ($articles->take(4) as $article)
                @include('components.article-card-vertical', ['article' => $article, 'showExcerpt' => false])
            @endforeach
        </div>
    @else
        @include('components.section-header', ['title' => $category->name_bn, 'url' => "/{$category->slug}"])
        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6">
            @foreach ($articles->take(4) as $article)
                @include('components.article-card-compact', ['article' => $article])
            @endforeach
        </div>
    @endif
</section>
