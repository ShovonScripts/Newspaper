<div class="section-heading flex items-center justify-between mb-4">
    <h2 class="text-xl font-bold text-ink">
        @if (!empty($url))
            <a href="{{ $url }}" class="hover:text-crimson transition-colors">{{ $title }}</a>
        @else
            {{ $title }}
        @endif
    </h2>

    @if (!empty($url))
        <a href="{{ $url }}" class="text-xs font-semibold text-crimson hover:underline shrink-0">
            আরও দেখুন
        </a>
    @endif
</div>
