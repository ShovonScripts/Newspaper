@if (($trendingTags ?? collect())->isNotEmpty())
    <div class="flex items-center gap-3 py-2.5 border-b border-line overflow-x-auto editorial-scroll">
        <div class="inline-flex items-center gap-1.5 shrink-0">
            <a href="/rss/rss.xml" class="text-crimson hover:opacity-80" aria-label="RSS Feed">
                <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M6.2 17.8a1.8 1.8 0 1 1-3.6 0 1.8 1.8 0 0 1 3.6 0zM2.6 9.9v2.8c4.8 0 8.7 3.9 8.7 8.7h2.8C14.1 15 9 9.9 2.6 9.9zm0-5.4v2.8c7.8 0 14.1 6.3 14.1 14.1h2.8C19.5 12.1 11.9 4.5 2.6 4.5z"/></svg>
            </a>
            <span class="text-xs font-bold px-2 py-0.5 rounded bg-crimson text-white whitespace-nowrap">আলোচিত খবর</span>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            @foreach ($trendingTags as $tag)
                <a
                    href="/topic/{{ $tag->slug }}"
                    class="px-3 py-1 rounded-full text-xs font-medium bg-muted text-ink hover:bg-crimson hover:text-white border border-line transition-colors whitespace-nowrap"
                >
                    {{ $tag->name_bn }}
                </a>
            @endforeach
        </div>
    </div>
@endif
