@extends('layouts.admin')

@section('title', 'ড্যাশবোর্ড')
@section('header', 'সম্পাদকীয় ড্যাশবোর্ড')

@section('content')
    <div
        data-admin-island="AdminDashboard"
        data-props='@json($dashboardProps, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS)'
    >
        {{-- Lightweight SSR Fallback --}}
        <div class="space-y-4">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                <div class="rounded-lg border border-line bg-card p-4 border-l-4 border-l-crimson">
                    <p class="text-xs text-ink-secondary">আজ প্রকাশিত</p>
                    <p class="text-2xl font-bold mt-1">{{ \App\Support\BanglaHelper::toBnDigits($stats['today_published']) }}</p>
                </div>
                <div class="rounded-lg border border-line bg-card p-4 border-l-4 border-l-emerald-600">
                    <p class="text-xs text-ink-secondary">মোট প্রকাশিত</p>
                    <p class="text-2xl font-bold mt-1">{{ \App\Support\BanglaHelper::toBnDigits($stats['total_published']) }}</p>
                </div>
                <div class="rounded-lg border border-line bg-card p-4 border-l-4 border-l-amber-500">
                    <p class="text-xs text-ink-secondary">খসড়া</p>
                    <p class="text-2xl font-bold mt-1">{{ \App\Support\BanglaHelper::toBnDigits($stats['drafts']) }}</p>
                </div>
                <div class="rounded-lg border border-line bg-card p-4 border-l-4 border-l-purple-600">
                    <p class="text-xs text-ink-secondary">২৪ ঘণ্টায় পাঠক</p>
                    <p class="text-2xl font-bold mt-1">{{ \App\Support\BanglaHelper::toBnDigits($stats['views_24h']) }}</p>
                </div>
            </div>
            <div class="rounded-lg border border-line bg-card p-4 text-xs">
                <p>পিএইচপি ভার্সন: {{ $systemInfo['php_version'] }} · লারাভেল: {{ $systemInfo['laravel_version'] }}</p>
            </div>
        </div>
    </div>
@endsection
