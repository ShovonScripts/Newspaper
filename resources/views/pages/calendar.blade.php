@extends('layouts.app')

@section('content')
    <div class="py-6">
        <div class="section-heading mb-6">
            <h1 class="text-2xl sm:text-3xl font-bold text-ink">বাংলা, ইংরেজি ও হিজরি ক্যালেন্ডার</h1>
        </div>

        {{-- Today's 3-Calendar Summary --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
            <div class="rounded-lg border border-line bg-card p-4 border-l-4 border-l-crimson">
                <p class="text-xs text-ink-secondary">আজকের ইংরেজি তারিখ</p>
                <p class="mt-1 text-lg font-bold text-ink">{{ $todayGregorianBn }}</p>
            </div>
            <div class="rounded-lg border border-line bg-card p-4 border-l-4 border-l-emerald-600">
                <p class="text-xs text-ink-secondary">আজকের বাংলা তারিখ (বঙ্গাব্দ)</p>
                <p class="mt-1 text-lg font-bold text-ink">{{ $todayBongabdoBn }}</p>
            </div>
            <div class="rounded-lg border border-line bg-card p-4 border-l-4 border-l-amber-500">
                <p class="text-xs text-ink-secondary">আজকের হিজরি তারিখ</p>
                <p class="mt-1 text-lg font-bold text-ink">{{ $todayHijriBn }}</p>
            </div>
        </div>

        {{-- Month Controls --}}
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4 p-3 rounded-lg bg-muted border border-line">
            <a href="{{ $prevUrl }}" class="px-3.5 py-2 rounded bg-card border border-line text-xs font-semibold text-ink hover:border-crimson hover:text-crimson transition-colors">
                পূর্ববর্তী মাস
            </a>
            <div class="text-center">
                <h2 class="text-xl font-bold text-ink">{{ $monthTitleBn }}</h2>
                <a href="/calendar" class="text-[11px] text-crimson hover:underline">আজকে ফিরুন</a>
            </div>
            <a href="{{ $nextUrl }}" class="px-3.5 py-2 rounded bg-card border border-line text-xs font-semibold text-ink hover:border-crimson hover:text-crimson transition-colors">
                পরবর্তী মাস
            </a>
        </div>

        {{-- Responsive 7-Column Calendar Grid --}}
        <div class="rounded-lg border border-line bg-card overflow-x-auto">
            <table class="w-full min-w-[680px] border-collapse">
                <thead>
                    <tr class="bg-nav-charcoal text-white text-xs sm:text-sm">
                        @foreach (['রবি', 'সোম', 'মঙ্গল', 'বুধ', 'বৃহস্পতি', 'শুক্র', 'শনি'] as $idx => $dayName)
                            <th class="py-2.5 px-2 border border-white/10 font-bold {{ $idx >= 5 ? 'text-amber-300' : '' }}">{{ $dayName }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @php
                        $cells = array_merge(array_fill(0, $leadingBlanks, null), $days);
                        while (count($cells) % 7 !== 0) {
                            $cells[] = null;
                        }
                        $weeks = array_chunk($cells, 7);
                    @endphp
                    @foreach ($weeks as $week)
                        <tr>
                            @foreach ($week as $cell)
                                @if ($cell === null)
                                    <td class="border border-line bg-muted/30 p-2 h-24"></td>
                                @else
                                    <td class="border border-line p-2.5 h-24 align-top {{ $cell['is_today'] ? 'bg-special-cream ring-2 ring-inset ring-crimson' : ($cell['is_weekend'] ? 'bg-muted/40' : '') }}">
                                        <div class="flex items-start justify-between">
                                            <span class="text-xl font-bold {{ $cell['is_today'] ? 'text-crimson' : ($cell['is_weekend'] ? 'text-crimson/80' : 'text-ink') }}">
                                                {{ $cell['day_bn'] }}
                                            </span>
                                            @if ($cell['is_today'])
                                                <span class="text-[10px] px-1.5 py-0.5 rounded bg-crimson text-white font-semibold">আজ</span>
                                            @endif
                                        </div>
                                        <p class="mt-1 text-[11px] text-emerald-700 dark:text-emerald-400 leading-tight">{{ $cell['bongabdo'] }}</p>
                                        <p class="mt-0.5 text-[10.5px] text-ink-secondary leading-tight">{{ $cell['hijri'] }}</p>
                                    </td>
                                @endif
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
