@extends('errors.layout')

@section('code_en', '410')
@section('code_bn', '৪১০')
@section('title', 'কনটেন্টটি স্থায়ীভাবে সরানো হয়েছে')

@section('icon')
    <svg class="w-12 h-12" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18M8 6V4h8v2m-9 4v8m4-8v8m4-8v8M5 6l1 14a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2l1-14"/>
    </svg>
@endsection

@section('message')
    এই ঠিকানায় থাকা সংবাদ বা পৃষ্ঠাটি স্থায়ীভাবে সরিয়ে ফেলা হয়েছে। সর্বশেষ সংবাদ পড়তে প্রচ্ছদে ফিরে যান।
@endsection

@section('actions')
    <a href="/" class="btn-tactile px-5 py-2.5 rounded-lg bg-crimson text-white text-sm font-bold hover:bg-crimson-hover">
        প্রচ্ছদে ফিরে যান
    </a>
    <a href="/latest-news" class="btn-tactile px-5 py-2.5 rounded-lg border border-line bg-muted text-sm font-semibold text-ink hover:border-crimson hover:text-crimson">
        সর্বশেষ খবর
    </a>
@endsection
