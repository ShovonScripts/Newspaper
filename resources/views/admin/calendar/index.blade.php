@extends('layouts.admin')

@section('title', 'প্রকাশনা ক্যালেন্ডার')
@section('header', 'নিউজরুম প্রকাশনা ক্যালেন্ডার')

@section('content')
    <div data-admin-island="AdminEditorialCalendar" data-props='@json($calendarProps, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS)'>
        <div class="p-8 text-center text-sm text-ink-secondary bg-card rounded-lg border border-line">
            প্রকাশনা ক্যালেন্ডার লোড হচ্ছে...
        </div>
    </div>
@endsection
