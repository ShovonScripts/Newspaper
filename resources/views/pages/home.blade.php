@extends('layouts.app')

@section('content')
    @include('components.ad-slot', ['slotKey' => 'header_leaderboard'])
    @include('components.trending-bar')
    @include('components.ad-slot', ['slotKey' => 'home_billboard'])

    @if ($leads->isNotEmpty())
        @include('components.home.lead-section')
    @else
        <section class="py-12 text-center border-b border-line">
            <h1 class="text-2xl font-bold text-ink">{{ $siteSettings['site_name_bn'] ?? config('news.brand.name_bn', 'বাংলা মেইল') }}</h1>
            <p class="mt-2 text-sm text-ink-secondary">এখনো কোনো সংবাদ প্রকাশিত হয়নি।</p>
        </section>
    @endif

    @foreach ($categoryBlocks as $idx => $block)
        @include('components.home.category-block', ['block' => $block])

        @if ($idx === 1)
            @include('components.ad-slot', ['slotKey' => 'home_mid_1'])
        @endif

        @if ($idx === 2)
            @include('components.home.multimedia-prayer-band')
            @include('components.ad-slot', ['slotKey' => 'home_native_1'])
        @endif

        @if ($idx === 4)
            @include('components.home.gallery-poll-band')
        @endif

        @if ($idx === 5)
            @include('components.ad-slot', ['slotKey' => 'home_mid_2'])
        @endif
    @endforeach

    @if (count($categoryBlocks) <= 2 && ($videos->isNotEmpty() || $prayerTimes))
        @include('components.home.multimedia-prayer-band')
    @endif

    @if (count($categoryBlocks) <= 4 && (($galleries ?? collect())->isNotEmpty() || ! empty($activePoll)))
        @include('components.home.gallery-poll-band')
    @endif
@endsection
