@php
    $imgPath = $article->featuredImage?->path;
    $imgSrc = $imgPath
        ? "/img/resize/card_md/{$imgPath}"
        : '/images/placeholder-16x9.jpg';
    $imgSrcset = $imgPath
        ? "/img/resize/thumb_sm/{$imgPath} 160w, /img/resize/card_md/{$imgPath} 400w, /img/resize/lead_lg/{$imgPath} 640w"
        : null;
    $showExcerpt = $showExcerpt ?? false;
    $showTime = $showTime ?? true;
    $publishedAt = $article->published_at ?? $article->created_at;
@endphp
<article class="group card-smooth flex flex-col">
    <a href="{{ $article->url }}" class="block overflow-hidden rounded bg-muted aspect-video">
        <img
            src="{{ $imgSrc }}"
            @if ($imgSrcset)
                srcset="{{ $imgSrcset }}"
                sizes="(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 300px"
            @endif
            alt="{{ $article->featuredImage?->alt_text ?: $article->title }}"
            width="400"
            height="225"
            loading="lazy"
            decoding="async"
            class="w-full h-full object-cover group-hover:scale-[1.03] transition-transform duration-300"
        >
    </a>
    <div class="pt-2.5 flex-1 flex flex-col">
        @if (!empty($article->kicker))
            <span class="text-xs font-semibold text-crimson mb-0.5">{{ $article->kicker }}</span>
        @endif
        <h3 class="text-[16px] leading-[1.4] font-bold text-ink group-hover:text-crimson transition-colors line-clamp-2">
            <a href="{{ $article->url }}">{{ $article->title }}</a>
        </h3>
        @if ($showExcerpt && !empty($article->excerpt))
            <p class="mt-1.5 text-[13.5px] leading-[1.55] text-ink-secondary line-clamp-2">{{ $article->excerpt }}</p>
        @endif
        @if ($showTime && $publishedAt)
            <time datetime="{{ $publishedAt->utc()->toIso8601ZuluString() }}" class="mt-auto pt-2 text-[11.5px] text-ink-secondary">
                {{ \App\Support\BanglaHelper::relativeTimeBn($publishedAt) }}
            </time>
        @endif
    </div>
</article>
