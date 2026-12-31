@php
    $imgPath = $article->featuredImage?->path;
    $imgSrc = $imgPath
        ? "/img/resize/thumb_sm/{$imgPath}"
        : '/images/placeholder-16x9.jpg';
    $imgSrcset = $imgPath
        ? "/img/resize/thumb_sm/{$imgPath} 160w, /img/resize/card_md/{$imgPath} 400w"
        : null;
@endphp
<article class="group card-smooth py-2.5 border-b border-line last:border-b-0">
    <a href="{{ $article->url }}" class="flex items-start gap-3">
        <div class="w-[108px] shrink-0 aspect-video overflow-hidden rounded bg-muted">
            <img
                src="{{ $imgSrc }}"
                @if ($imgSrcset)
                    srcset="{{ $imgSrcset }}"
                    sizes="108px"
                @endif
                alt="{{ $article->featuredImage?->alt_text ?: $article->title }}"
                width="160"
                height="90"
                loading="lazy"
                decoding="async"
                class="w-full h-full object-cover group-hover:scale-[1.03] transition-transform duration-300"
            >
        </div>
        <div class="flex-1 min-w-0">
            <h3 class="text-[14px] leading-[1.45] font-semibold text-ink group-hover:text-crimson transition-colors line-clamp-3">
                {{ $article->title }}
            </h3>
        </div>
    </a>
</article>
