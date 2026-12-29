@extends('layouts.admin')

@section('title', 'ব্রেকিং ও বিশেষ আয়োজন')
@section('header', 'ব্রেকিং টিকার ও বিশেষ আয়োজন ম্যানেজার')

@section('content')
    <p class="text-sm text-ink-secondary">নিচের ব্রেকিং নিউজ টিকার (শিরোনাম) এবং হোমপেজের ডান কলামের বিশেষ আয়োজন বক্স এখান থেকে সরাসরি পরিচালনা করুন।</p>

    <div data-admin-island="BreakingSpecialManager" data-props='@json($managerProps, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS)'>
        <div class="p-8 text-center text-sm text-ink-secondary bg-card rounded-lg border border-line">লোড হচ্ছে...</div>
    </div>
@endsection
