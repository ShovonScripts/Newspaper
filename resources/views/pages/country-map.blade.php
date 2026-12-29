@extends('layouts.app')

@section('content')
    <div class="py-6">
        <div class="section-heading mb-6">
            <h1 class="text-2xl sm:text-3xl font-bold text-ink">সারাদেশ — জেলার খবর</h1>
        </div>

        @php
            $mapProps = [
                'divisions' => $divisions,
                'districts' => $districts,
                'initialSlug' => $initialSlug,
                'initialNews' => $initialNews,
            ];
        @endphp

        <div
            data-island="BangladeshMap"
            data-props='@json($mapProps, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS)'
        >
            <div class="p-8 text-center text-sm text-ink-secondary border border-line rounded-lg bg-card">
                ম্যাপ লোড হচ্ছে...
            </div>
        </div>
    </div>
@endsection
