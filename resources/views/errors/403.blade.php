@extends('errors.layout')

@section('code_en', '403')
@section('code_bn', '৪০৩')
@section('title', 'এই পৃষ্ঠা দেখার অনুমতি নেই')

@section('icon')
    <svg class="w-12 h-12" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
        <path stroke-linecap="round" d="m9.5 9.5 5 5m0-5-5 5"/>
    </svg>
@endsection

@section('message')
    দুঃখিত, আপনার অ্যাকাউন্টে এই পৃষ্ঠা বা কাজটি করার প্রয়োজনীয় অনুমোদন (Permission) নেই।
@endsection

@section('actions')
    <a href="/" class="btn-tactile px-5 py-2.5 rounded-lg bg-crimson text-white text-sm font-bold hover:bg-crimson-hover">
        প্রচ্ছদে ফিরে যান
    </a>
    <button type="button" onclick="history.back()" class="btn-tactile px-5 py-2.5 rounded-lg border border-line bg-muted text-sm font-semibold text-ink hover:border-crimson hover:text-crimson cursor-pointer">
        আগের পেজে ফিরুন
    </button>
    <a href="/admin" class="btn-tactile px-4 py-2.5 rounded-lg border border-line bg-card text-sm font-semibold text-ink hover:border-crimson hover:text-crimson">
        ড্যাশবোর্ড
    </a>
@endsection
