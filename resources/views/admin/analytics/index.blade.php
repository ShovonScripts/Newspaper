@extends('layouts.admin')

@section('title', 'নিউজরুম অ্যানালিটিক্স')
@section('header', 'নিউজরুম অ্যানালিটিক্স ও পারফরম্যান্স')

@section('content')
    <div data-admin-island="AdminAnalyticsCenter" data-props='@json($analyticsProps, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS)'>
        <div class="p-8 text-center text-sm text-ink-secondary bg-card rounded-lg border border-line">
            অ্যানালিটিক্স ডেটা লোড হচ্ছে...
        </div>
    </div>
@endsection
