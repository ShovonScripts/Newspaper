@extends('layouts.admin')

@section('title', 'মিডিয়া স্টুডিও ও লাইব্রেরি')
@section('header', 'মিডিয়া স্টুডিও ও লাইব্রেরি')

@section('content')
    <div data-admin-island="AdminMediaManager" data-props='@json($mediaProps, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS)'>
        <div class="p-8 text-center text-sm text-ink-secondary bg-card rounded-lg border border-line">
            মিডিয়া স্টুডিও লোড হচ্ছে...
        </div>
    </div>
@endsection
