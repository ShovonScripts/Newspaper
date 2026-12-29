@php
    $imgSrc = $article->featuredImage?->path
        ? "/img/resize/thumb_sm/{$article->featuredImage->path}"
        : '/images/placeholder-16x9.jpg';
@endphp
<article class="group card-smooth py-2.5 border-b border-line last:border-b-0">
    <a href="{{ $article->url }}" class="flex items-start gap-3">
        <div class="w-[108px] shrink-0 aspect-video overflow-hidden rounded bg-muted">
            <img
                src="{{ $imgSrc }}"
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
