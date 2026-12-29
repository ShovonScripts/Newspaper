@php
    $ad = ($activeAds ?? [])[$slotKey] ?? null;
@endphp

@if ($ad)
    <div class="my-4 text-center {{ $ad->device === 'desktop' ? 'hidden md:block' : ($ad->device === 'mobile' ? 'md:hidden' : '') }}">
        <span class="block text-[10px] text-ink-secondary mb-1">বিজ্ঞাপন</span>
        @if ($ad->type === 'script' && !empty($ad->code_html))
            <div class="inline-block max-w-full overflow-hidden">{!! $ad->code_html !!}</div>
        @elseif ($ad->type === 'image_banner' && !empty($ad->image_path))
            <a href="{{ $ad->target_url ?: '#' }}" target="_blank" rel="noopener sponsored" class="inline-block max-w-full">
                <img src="{{ Storage::disk('public')->url($ad->image_path) }}" alt="{{ $ad->label }}" loading="lazy" class="max-w-full h-auto mx-auto rounded">
            </a>
        @endif
    </div>
@endif
