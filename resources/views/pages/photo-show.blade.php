@extends('layouts.app')

@section('content')
    @php
        $lightboxProps = [
            'items' => $lightboxItems,
            'galleryTitle' => $gallery->title,
        ];
    @endphp
    <article class="py-5 space-y-6">
        {{-- Breadcrumb --}}
        <nav class="text-xs text-ink-secondary flex flex-wrap items-center gap-1.5" aria-label="ব্রেডক্রাম্ব">
            <a href="/" class="hover:text-crimson">হোম</a>
            <span>/</span>
            <a href="/photo" class="hover:text-crimson">ছবিঘর</a>
            @if ($gallery->category)
                <span>/</span>
                <a href="/photo?category={{ $gallery->category->slug }}" class="hover:text-crimson">{{ $gallery->category->name_bn }}</a>
            @endif
        </nav>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            {{-- Main Gallery Content --}}
            <div class="lg:col-span-8 space-y-5">
                <header class="space-y-2 pb-4 border-b border-line">
                    @if ($gallery->category)
                        <span class="inline-block text-xs font-bold text-crimson">{{ $gallery->category->name_bn }}</span>
                    @endif
                    <h1 class="text-2xl sm:text-3xl font-bold text-ink leading-[1.3]">{{ $gallery->title }}</h1>
                    @if ($gallery->description)
                        <div class="article-body text-sm sm:text-base text-ink-secondary leading-relaxed">{!! $gallery->description !!}</div>
                    @endif
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-ink-secondary pt-1">
                        @if ($gallery->photographer_name)
                            <span>আলোকচিত্রী: <strong class="text-ink">{{ $gallery->photographer_name }}</strong></span>
                        @endif
                        @if ($gallery->published_at)
                            <span>প্রকাশ: {{ \App\Support\BanglaHelper::formatDateTimeBn($gallery->published_at) }}</span>
                        @endif
                        <span>মোট ছবি: {{ \App\Support\BanglaHelper::toBnDigits(count($lightboxItems)) }}টি</span>
                        <span>পাঠক: {{ \App\Support\BanglaHelper::toBnDigits($gallery->view_count) }}</span>
                    </div>
                </header>

                <div
                    data-island="PhotoLightbox"
                    data-props='@json($lightboxProps, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS)'
                >
                    {{-- SSR Fallback --}}
                    <div class="space-y-5">
                        @foreach ($lightboxItems as $idx => $item)
                            <figure class="rounded-lg border border-line bg-card overflow-hidden">
                                <img src="{{ $item['full_url'] }}" alt="{{ $item['caption'] }}" class="w-full object-cover" loading="lazy">
                                <figcaption class="p-3 text-sm text-ink border-t border-line">{{ $item['caption'] }}</figcaption>
                            </figure>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Related Sidebar --}}
            <aside class="lg:col-span-4 space-y-4">
                <div class="rounded-lg border border-line bg-card p-4">
                    <h2 class="text-base font-bold text-ink mb-3 pb-2 border-b-2 border-crimson">আরও অ্যালবাম</h2>
                    <div class="space-y-3">
                        @forelse ($related as $rel)
                            <a href="{{ $rel->url }}" class="group flex gap-3 items-start">
                                <div class="w-24 aspect-video rounded overflow-hidden bg-muted shrink-0">
                                    @if ($rel->cover_path)
                                        <img src="{{ url('/img/resize/thumb_sm/'.ltrim($rel->cover_path, '/')) }}" alt="{{ $rel->title }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform" loading="lazy">
                                    @else
                                        <img src="/images/placeholder-16x9.jpg" alt="{{ $rel->title }}" class="w-full h-full object-cover" loading="lazy">
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <h3 class="text-sm font-semibold text-ink leading-[1.35] group-hover:text-crimson line-clamp-2">{{ $rel->title }}</h3>
                                    <p class="text-[11px] text-ink-secondary mt-1">{{ \App\Support\BanglaHelper::toBnDigits($rel->items_count) }}টি ছবি</p>
                                </div>
                            </a>
                        @empty
                            <p class="text-xs text-ink-secondary">অন্য কোনো অ্যালবাম পাওয়া যায়নি।</p>
                        @endforelse
                    </div>
                </div>
            </aside>
        </div>
    </article>
@endsection
