@extends('errors.layout')

@section('code_en', '405')
@section('code_bn', '৪০৫')
@section('title', 'অনুরোধের পদ্ধতি অনুমোদিত নয়')

@section('icon')
    <svg class="w-12 h-12" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
        <circle cx="12" cy="12" r="9"/>
        <path stroke-linecap="round" d="m5.6 5.6 12.8 12.8"/>
    </svg>
@endsection

@section('message')
    আপনি যে পদ্ধতিতে (HTTP Method) এই ঠিকানায় প্রবেশ করার চেষ্টা করেছেন তা অনুমোদিত নয়। অনুগ্রহ করে সঠিক লিংক বা বাটন ব্যবহার করে আবার চেষ্টা করুন।
@endsection

@section('actions')
    <a href="/" class="btn-tactile px-5 py-2.5 rounded-lg bg-crimson text-white text-sm font-bold hover:bg-crimson-hover">
        প্রচ্ছদে ফিরে যান
    </a>
    <button type="button" onclick="history.back()" class="btn-tactile px-5 py-2.5 rounded-lg border border-line bg-muted text-sm font-semibold text-ink hover:border-crimson hover:text-crimson cursor-pointer">
        আগের পেজে ফিরুন
    </button>
@endsection
