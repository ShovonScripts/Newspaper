@if ($paginator->hasPages())
    <nav class="mt-8 flex items-center justify-center gap-1.5 flex-wrap" aria-label="পৃষ্ঠা নেভিগেশন">
        @if ($paginator->onFirstPage())
            <span class="px-3.5 py-2 rounded border border-line text-xs text-ink-secondary/50 bg-muted cursor-not-allowed">পূর্ববর্তী</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="px-3.5 py-2 rounded border border-line text-xs font-medium text-ink bg-card hover:bg-crimson hover:text-white hover:border-crimson transition-colors">
                পূর্ববর্তী
            </a>
        @endif

        @php
            $start = max(1, $paginator->currentPage() - 2);
            $end = min($paginator->lastPage(), $paginator->currentPage() + 2);
        @endphp

        @for ($page = $start; $page <= $end; $page++)
            @if ($page === $paginator->currentPage())
                <span aria-current="page" class="w-9 h-9 rounded bg-crimson text-white text-xs font-bold flex items-center justify-center">
                    {{ \App\Support\BanglaHelper::toBnDigits($page) }}
                </span>
            @else
                <a href="{{ $paginator->url($page) }}" class="w-9 h-9 rounded border border-line bg-card text-ink text-xs font-medium flex items-center justify-center hover:border-crimson hover:text-crimson transition-colors">
                    {{ \App\Support\BanglaHelper::toBnDigits($page) }}
                </a>
            @endif
        @endfor

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="px-3.5 py-2 rounded border border-line text-xs font-medium text-ink bg-card hover:bg-crimson hover:text-white hover:border-crimson transition-colors">
                পরবর্তী
            </a>
        @else
            <span class="px-3.5 py-2 rounded border border-line text-xs text-ink-secondary/50 bg-muted cursor-not-allowed">পরবর্তী</span>
        @endif
    </nav>
@endif
