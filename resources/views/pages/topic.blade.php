@extends('layouts.app')

@section('content')
    <div class="py-6">
        <div class="section-heading flex items-end justify-between mb-6">
            <h1 class="text-2xl sm:text-3xl font-bold text-ink">টপিক: {{ $tag->name_bn }}</h1>
            <span class="text-xs text-ink-secondary">
                মোট {{ \App\Support\BanglaHelper::toBnDigits($articles->total()) }}টি সংবাদ
            </span>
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
                <p class="text-sm text-ink-secondary">এই টপিকে এখনো কোনো সংবাদ নেই।</p>
            </div>
        @endif
    </div>
@endsection
