@extends('errors.layout')

@section('code_en', '401')
@section('code_bn', '৪০১')
@section('title', 'লগইন প্রয়োজন')

@section('icon')
    <svg class="w-12 h-12" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
        <rect x="3" y="11" width="18" height="11" rx="2"/>
        <path stroke-linecap="round" d="M7 11V7a5 5 0 0 1 10 0v4"/>
    </svg>
@endsection

@section('message')
    এই অংশটি দেখতে হলে আপনাকে আগে আপনার অনুমোদিত অ্যাকাউন্ট দিয়ে লগইন করতে হবে।
@endsection

@section('actions')
    <a href="/admin/login" class="btn-tactile px-5 py-2.5 rounded-lg bg-crimson text-white text-sm font-bold hover:bg-crimson-hover">
        লগইন করুন
    </a>
    <a href="/" class="btn-tactile px-5 py-2.5 rounded-lg border border-line bg-muted text-sm font-semibold text-ink hover:border-crimson hover:text-crimson">
        প্রচ্ছদে ফিরে যান
    </a>
@endsection
