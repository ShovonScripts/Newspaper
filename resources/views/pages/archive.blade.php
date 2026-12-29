@extends('layouts.app')

@section('content')
    <div class="py-6">
        <div class="section-heading mb-5">
            <h1 class="text-2xl sm:text-3xl font-bold text-ink">সংবাদ আর্কাইভ</h1>
        </div>

        <form action="/archive" method="GET" class="p-4 rounded-md bg-muted border border-line mb-6 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-4">
                <label for="archive-date" class="block text-xs font-semibold text-ink mb-1">তারিখ</label>
                <input
                    id="archive-date"
                    type="date"
                    name="date"
                    value="{{ $selectedDate }}"
                    class="w-full h-10 rounded border border-line bg-card px-3 text-sm text-ink"
                >
            </div>
            <div class="sm:col-span-4">
                <label for="archive-category" class="block text-xs font-semibold text-ink mb-1">বিভাগ</label>
                <select
                    id="archive-category"
                    name="category"
                    class="w-full h-10 rounded border border-line bg-card px-3 py-1.5 text-sm leading-normal text-ink"
                >
                    <option value="">সকল বিভাগ</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->slug }}" @selected($selectedCategorySlug === $cat->slug)>
                            {{ $cat->name_bn }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-4 flex items-center gap-2">
                <button type="submit" class="h-10 px-5 rounded bg-crimson text-white text-sm font-bold hover:bg-crimson-hover transition-colors cursor-pointer">
                    খুঁজুন
                </button>
                <a href="/archive" class="h-10 px-4 rounded border border-line bg-card text-sm text-ink inline-flex items-center hover:border-crimson hover:text-crimson transition-colors">
                    রিসেট
                </a>
            </div>
        </form>

        @if ($articles->isNotEmpty())
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($articles as $article)
                    @include('components.article-card-vertical', ['article' => $article, 'showExcerpt' => true])
                @endforeach
            </div>

            @include('components.pagination', ['paginator' => $articles])
        @else
            <div class="py-12 text-center border border-line rounded-md bg-muted/40">
                <p class="text-sm text-ink-secondary">নির্বাচিত তারিখ বা বিভাগে কোনো সংবাদ পাওয়া যায়নি।</p>
            </div>
        @endif
    </div>
@endsection
