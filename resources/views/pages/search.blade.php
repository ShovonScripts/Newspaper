@extends('layouts.app')

@section('content')
    <div class="py-6">
        <div class="section-heading mb-5">
            <h1 class="text-2xl sm:text-3xl font-bold text-ink">অনুসন্ধান</h1>
        </div>

        <form action="/search" method="GET" class="flex flex-col sm:flex-row gap-2.5 mb-6 max-w-2xl">
            <input
                type="search"
                name="q"
                value="{{ $query }}"
                placeholder="যেকোনো বিষয় লিখুন..."
                class="flex-1 h-11 rounded-md border border-line bg-card px-4 text-sm text-ink placeholder:text-ink-secondary"
            >
            <button type="submit" class="h-11 px-6 rounded-md bg-crimson text-white text-sm font-bold hover:bg-crimson-hover transition-colors cursor-pointer">
                খুঁজুন
            </button>
        </form>

        @if (mb_strlen($query) < 2)
            <p class="text-sm text-ink-secondary py-8">অনুসন্ধানের জন্য কমপক্ষে ২টি অক্ষর লিখুন।</p>
        @elseif ($articles && $articles->isNotEmpty())
            <p class="text-sm text-ink-secondary mb-5">
                <strong class="text-ink">"{{ $query }}"</strong> এর জন্য
                {{ \App\Support\BanglaHelper::toBnDigits($articles->total()) }}টি ফলাফল পাওয়া গেছে।
            </p>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($articles as $article)
                    @include('components.article-card-vertical', ['article' => $article, 'showExcerpt' => true])
                @endforeach
            </div>

            @include('components.pagination', ['paginator' => $articles])
        @else
            <div class="py-12 text-center border border-line rounded-md bg-muted/40">
                <p class="text-sm text-ink-secondary">"{{ $query }}" সম্পর্কিত কোনো সংবাদ পাওয়া যায়নি। অন্য শব্দ দিয়ে চেষ্টা করুন।</p>
            </div>
        @endif
    </div>
@endsection
