@extends('layouts.app')

@section('content')
    <div class="py-6">
        <div class="p-6 rounded-lg bg-muted border border-line flex flex-col sm:flex-row items-start sm:items-center gap-4 mb-8">
            <div class="w-16 h-16 rounded-full bg-crimson text-white text-xl font-bold flex items-center justify-center shrink-0 overflow-hidden">
                @if (!empty($author->avatar_path))
                    <img src="{{ Storage::disk('public')->url($author->avatar_path) }}" alt="{{ $author->name_bn ?: $author->name }}" class="w-full h-full object-cover">
                @else
                    {{ mb_substr($author->name_bn ?: $author->name, 0, 1) }}
                @endif
            </div>
            <div>
                <h1 class="text-2xl font-bold text-ink">{{ $author->name_bn ?: $author->name }}</h1>
                @if (!empty($author->designation_bn))
                    <p class="text-sm font-semibold text-crimson">{{ $author->designation_bn }}</p>
                @endif
                @if (!empty($author->bio))
                    <div class="mt-1 text-sm text-ink-secondary article-body">{!! $author->bio !!}</div>
                @endif
                <p class="mt-1.5 text-xs text-ink-secondary">
                    মোট প্রকাশিত প্রতিবেদন: {{ \App\Support\BanglaHelper::toBnDigits($articles->total()) }}টি
                </p>
            </div>
        </div>

        @if ($articles->isNotEmpty())
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($articles as $article)
                    @include('components.article-card-vertical', ['article' => $article, 'showExcerpt' => true])
                @endforeach
            </div>

            @include('components.pagination', ['paginator' => $articles])
        @else
            <div class="py-12 text-center border border-line rounded-md bg-muted/40">
                <p class="text-sm text-ink-secondary">এই লেখকের কোনো প্রতিবেদন এখনো প্রকাশিত হয়নি।</p>
            </div>
        @endif
    </div>
@endsection
