@extends('layouts.app')

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 py-6">
        <div class="lg:col-span-8 min-w-0">
            <div class="section-heading mb-6">
                <h1 class="text-2xl sm:text-3xl font-bold text-ink">{{ $page->title_bn }}</h1>
            </div>

            <article class="article-body text-ink">
                {!! $page->body_html !!}
            </article>
        </div>

        <aside class="lg:col-span-4">
            <div class="rounded-lg border border-line bg-card overflow-hidden">
                <div class="px-4 py-3 bg-muted border-b border-line">
                    <h2 class="text-sm font-bold text-ink">দরকারি লিংক</h2>
                </div>
                <ul class="divide-y divide-line text-sm">
                    @foreach ($allPages as $item)
                        <li>
                            <a
                                href="/page/{{ $item->slug }}"
                                class="block px-4 py-3 transition-colors {{ $item->slug === $page->slug ? 'bg-special-cream text-crimson font-bold border-l-4 border-crimson' : 'text-ink hover:bg-muted/50 hover:text-crimson' }}"
                            >
                                {{ $item->title_bn }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </aside>
    </div>
@endsection
