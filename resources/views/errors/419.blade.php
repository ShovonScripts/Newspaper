@extends('errors.layout')

@section('code_en', '419')
@section('code_bn', '৪১৯')
@section('title', 'সেশনের মেয়াদ শেষ হয়েছে')

@section('icon')
    <svg class="w-12 h-12" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
        <circle cx="12" cy="12" r="9"/>
        <path stroke-linecap="round" d="M12 7v5l3 2"/>
    </svg>
@endsection

@section('message')
    নিরাপত্তার কারণে এই পৃষ্ঠার সেশনের মেয়াদ শেষ হয়ে গেছে। অনুগ্রহ করে পৃষ্ঠাটি রিলোড করে আবার চেষ্টা করুন।
@endsection

@section('actions')
    <button type="button" onclick="window.location.reload()" class="btn-tactile px-5 py-2.5 rounded-lg bg-crimson text-white text-sm font-bold hover:bg-crimson-hover cursor-pointer">
        পৃষ্ঠা রিলোড করুন
    </button>
    <button type="button" onclick="history.back()" class="btn-tactile px-5 py-2.5 rounded-lg border border-line bg-muted text-sm font-semibold text-ink hover:border-crimson hover:text-crimson cursor-pointer">
        আগের পেজে ফিরুন
    </button>
    <a href="/" class="btn-tactile px-4 py-2.5 rounded-lg border border-line bg-card text-sm font-semibold text-ink hover:border-crimson hover:text-crimson">
        প্রচ্ছদ
    </a>
@endsection
