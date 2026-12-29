@extends('layouts.app')

@section('content')
    <div class="py-5 space-y-6">
        <div class="pb-3 border-b-2 border-crimson">
            <h1 class="text-2xl font-bold text-ink inline-flex items-center gap-2">
                <span class="w-3 h-3 rounded-full bg-crimson"></span>
                অনলাইন জরিপ
            </h1>
            <p class="text-sm text-ink-secondary mt-1">সাম্প্রতিক বিষয়ে আপনার মতামত দিন ও পাঠকদের ফলাফল দেখুন</p>
        </div>

        @if ($pollPayloads->isNotEmpty())
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                @foreach ($pollPayloads as $pollData)
                    @php
                        $pollProps = [
                            'poll' => $pollData,
                            'compact' => false,
                            'showArchiveLink' => false,
                        ];
                    @endphp
                    <div
                        data-island="PollWidget"
                        data-props='@json($pollProps, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS)'
                    >
                        <div class="rounded-lg border border-line bg-card p-4">
                            <h2 class="text-base font-bold text-ink">{{ $pollData['question'] }}</h2>
                            <p class="text-xs text-ink-secondary mt-1">মোট ভোট: {{ $pollData['total_votes_bn'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>

            @include('components.pagination', ['paginator' => $polls])
        @else
            <div class="py-14 text-center rounded-lg border border-line bg-card text-ink-secondary text-sm">
                এখনো কোনো অনলাইন জরিপ চালু নেই।
            </div>
        @endif
    </div>
@endsection
