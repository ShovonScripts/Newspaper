@extends('layouts.app')

@section('content')
    <div class="py-6">
        <div class="section-heading mb-6">
            <h1 class="text-2xl sm:text-3xl font-bold text-ink">সর্বশেষ খবর</h1>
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
                <p class="text-sm text-ink-secondary">এখনো কোনো সংবাদ প্রকাশিত হয়নি।</p>
            </div>
        @endif
    </div>
@endsection
