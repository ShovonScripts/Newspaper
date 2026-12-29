@extends('layouts.app')

@section('content')
    <div class="py-5 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b-2 border-crimson">
            <div>
                <h1 class="text-2xl font-bold text-ink inline-flex items-center gap-2">
                    <svg class="w-6 h-6 text-crimson" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 8a2 2 0 0 1 2-2h2l1.5-2h7L17 6h2a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8z" />
                        <circle cx="12" cy="13" r="3.5" />
                    </svg>
                    ছবিঘর
                </h1>
                <p class="text-sm text-ink-secondary mt-1">দেশ ও বিদেশের বাছাইকৃত ছবির অ্যালবাম</p>
            </div>

            @if ($categories->isNotEmpty())
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <a
                        href="/photo"
                        class="px-3 py-1.5 rounded-full border transition-colors {{ ! $activeCategory ? 'bg-crimson border-crimson text-white font-bold' : 'bg-card border-line text-ink hover:border-crimson' }}"
                    >
                        সব
                    </a>
                    @foreach ($categories as $cat)
                        <a
                            href="/photo?category={{ $cat->slug }}"
                            class="px-3 py-1.5 rounded-full border transition-colors {{ $activeCategory?->id === $cat->id ? 'bg-crimson border-crimson text-white font-bold' : 'bg-card border-line text-ink hover:border-crimson' }}"
                        >
                            {{ $cat->name_bn }}
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        @if ($galleries->isNotEmpty())
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach ($galleries as $gal)
                    <a href="{{ $gal->url }}" class="group block rounded-lg overflow-hidden border border-line bg-card hover:border-crimson transition-colors">
                        <div class="relative aspect-video bg-muted overflow-hidden">
                            @if ($gal->cover_path)
                                <img
                                    src="{{ url('/img/resize/card_md/'.ltrim($gal->cover_path, '/')) }}"
                                    alt="{{ $gal->title }}"
                                    width="480"
                                    height="270"
                                    loading="lazy"
                                    decoding="async"
                                    class="w-full h-full object-cover group-hover:scale-[1.03] transition-transform duration-300"
                                >
                            @else
                                <img src="/images/placeholder-16x9.jpg" alt="{{ $gal->title }}" class="w-full h-full object-cover" loading="lazy">
                            @endif
                            <span class="absolute bottom-2.5 left-2.5 inline-flex items-center gap-1 px-2 py-0.5 rounded bg-black/75 text-white text-xs font-semibold">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8a2 2 0 0 1 2-2h2l1.5-2h7L17 6h2a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8z"/><circle cx="12" cy="13" r="3"/></svg>
                                {{ \App\Support\BanglaHelper::toBnDigits($gal->items_count) }}টি ছবি
                            </span>
                        </div>
                        <div class="p-4">
                            <div class="flex items-center justify-between gap-2 text-[11px] text-ink-secondary mb-1">
                                <span class="font-bold text-crimson">{{ $gal->category?->name_bn ?? 'ছবিঘর' }}</span>
                                @if ($gal->published_at)
                                    <span>{{ \App\Support\BanglaHelper::formatDateBn($gal->published_at) }}</span>
                                @endif
                            </div>
                            <h2 class="text-base font-bold text-ink leading-[1.4] group-hover:text-crimson transition-colors line-clamp-2">
                                {{ $gal->title }}
                            </h2>
                        </div>
                    </a>
                @endforeach
            </div>

            @include('components.pagination', ['paginator' => $galleries])
        @else
            <div class="py-14 text-center rounded-lg border border-line bg-card text-ink-secondary text-sm">
                এই বিভাগে এখনো কোনো ফটো গ্যালারি প্রকাশিত হয়নি।
            </div>
        @endif
    </div>
@endsection
