@extends('layouts.admin')

@section('title', 'SEO কমান্ড সেন্টার')
@section('header', 'SEO কমান্ড সেন্টার (Google News & Discover)')

@section('content')
    <div
        data-admin-island="AdminSeoCenter"
        data-props='@json($seoProps, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS)'
    >
        <div class="rounded-lg border border-line bg-card p-6 text-sm text-ink-secondary">
            SEO কমান্ড সেন্টার লোড হচ্ছে... (গড় SEO স্কোর: {{ $summary['avg_score_bn'] }}/১০০)
        </div>
    </div>
@endsection
