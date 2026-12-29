@php
    $ad = ($activeAds ?? [])[$slotKey] ?? null;
    $targetCatId = isset($categoryId) ? (int) $categoryId : null;
    $shouldShow = $ad && (! method_exists($ad, 'matchesCategory') || $ad->matchesCategory($targetCatId));
    $clickHref = $ad && ! empty($ad->target_url) ? route('ad.click', $ad->id) : '#';
@endphp

@if ($shouldShow)
    <div
        data-ad-track-id="{{ $ad->id }}"
        class="my-4 {{ $ad->device === 'desktop' ? 'hidden md:block' : ($ad->device === 'mobile' ? 'md:hidden' : '') }} {{ $ad->format === 'native_card' ? '' : 'text-center' }}"
    >
        @if ($ad->format === 'native_card')
            <div class="rounded-lg border border-amber-300/70 dark:border-amber-800/60 bg-special-cream p-4 sm:p-5 flex flex-col sm:flex-row items-center gap-4">
                @if (! empty($ad->image_path))
                    <a href="{{ $clickHref }}" target="_blank" rel="noopener sponsored" class="w-full sm:w-52 aspect-video rounded-md overflow-hidden bg-muted shrink-0 block">
                        <img src="{{ Storage::disk('public')->url($ad->image_path) }}" alt="{{ $ad->headline ?: $ad->label }}" loading="lazy" class="w-full h-full object-cover">
                    </a>
                @endif
                <div class="flex-1 min-w-0 space-y-1.5 text-center sm:text-left">
                    <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2 text-[11px]">
                        <span class="px-2 py-0.5 rounded bg-amber-500/20 text-amber-800 dark:text-amber-200 font-bold">বিজ্ঞাপন</span>
                        @if (! empty($ad->sponsor_name))
                            <span class="text-ink-secondary font-medium">সৌজন্যে: {{ $ad->sponsor_name }}</span>
                        @endif
                    </div>
                    <h3 class="text-base sm:text-lg font-bold text-ink leading-snug">
                        <a href="{{ $clickHref }}" target="_blank" rel="noopener sponsored" class="hover:text-crimson transition-colors">
                            {{ $ad->headline ?: $ad->label }}
                        </a>
                    </h3>
                </div>
                @if (! empty($ad->target_url))
                    <a href="{{ $clickHref }}" target="_blank" rel="noopener sponsored" class="btn-tactile shrink-0 px-4 py-2 rounded-md bg-crimson text-white text-sm font-bold hover:bg-crimson-hover">
                        {{ $ad->cta_text ?: 'বিস্তারিত দেখুন' }} →
                    </a>
                @endif
            </div>
        @else
            <span class="block text-[10px] text-ink-secondary mb-1">
                বিজ্ঞাপন{{ ! empty($ad->sponsor_name) ? ' · '.$ad->sponsor_name : '' }}
            </span>
            @if ($ad->type === 'script' && ! empty($ad->code_html))
                <div class="inline-block max-w-full overflow-hidden">{!! $ad->code_html !!}</div>
            @elseif ($ad->type === 'image_banner' && (! empty($ad->image_path) || ! empty($ad->mobile_image_path)))
                <a href="{{ $clickHref }}" target="_blank" rel="noopener sponsored" class="inline-block max-w-full ad-banner-link">
                    @if (! empty($ad->image_path) && ! empty($ad->mobile_image_path))
                        <img src="{{ Storage::disk('public')->url($ad->image_path) }}" alt="{{ $ad->label }}" loading="lazy" class="hidden md:block max-w-full h-auto mx-auto rounded">
                        <img src="{{ Storage::disk('public')->url($ad->mobile_image_path) }}" alt="{{ $ad->label }}" loading="lazy" class="md:hidden max-w-full h-auto mx-auto rounded">
                    @elseif (! empty($ad->image_path))
                        <img src="{{ Storage::disk('public')->url($ad->image_path) }}" alt="{{ $ad->label }}" loading="lazy" class="max-w-full h-auto mx-auto rounded">
                    @else
                        <img src="{{ Storage::disk('public')->url($ad->mobile_image_path) }}" alt="{{ $ad->label }}" loading="lazy" class="max-w-full h-auto mx-auto rounded">
                    @endif
                </a>
            @endif
        @endif
    </div>
@endif
