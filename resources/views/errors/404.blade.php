@extends('errors.layout')

@section('code_en', '404')
@section('code_bn', '৪০৪')
@section('title', 'পৃষ্ঠাটি পাওয়া যায়নি')

@section('icon')
    <svg class="w-12 h-12" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
        <circle cx="11" cy="11" r="8"/>
        <path stroke-linecap="round" d="m21 21-4.35-4.35M8.5 8.5l5 5m0-5-5 5"/>
    </svg>
@endsection

@section('message')
    আপনি যে সংবাদ বা পৃষ্ঠাটি খুঁজছেন তা সরিয়ে ফেলা হয়েছে, ঠিকানা পরিবর্তন হয়েছে অথবা লিংকটি সঠিক নয়। নিচে থেকে কাঙ্ক্ষিত খবর খুঁজুন।
@endsection

@section('extra')
    <form action="/search" method="GET" class="flex items-center gap-2 max-w-md mx-auto">
        <input
            type="search"
            name="q"
            required
            minlength="2"
            placeholder="যেকোনো সংবাদ খুঁজুন..."
            aria-label="সংবাদ অনুসন্ধান"
            class="flex-1 h-11 rounded-lg border border-line bg-surface px-4 text-sm text-ink placeholder:text-ink-secondary"
        >
        <button type="submit" class="btn-tactile h-11 px-5 rounded-lg bg-nav-charcoal hover:bg-crimson text-white text-sm font-bold cursor-pointer">
            খুঁজুন
        </button>
    </form>
@endsection

@section('actions')
    <a href="/" class="btn-tactile px-5 py-2.5 rounded-lg bg-crimson text-white text-sm font-bold hover:bg-crimson-hover">
        প্রচ্ছদে ফিরে যান
    </a>
    <a href="/latest-news" class="btn-tactile px-5 py-2.5 rounded-lg border border-line bg-muted text-sm font-semibold text-ink hover:border-crimson hover:text-crimson">
        সর্বশেষ খবর পড়ুন
    </a>
    <button type="button" onclick="history.back()" class="btn-tactile px-4 py-2.5 rounded-lg border border-line bg-card text-sm font-semibold text-ink hover:border-crimson hover:text-crimson cursor-pointer">
        আগের পেজে ফিরুন
    </button>
@endsection
