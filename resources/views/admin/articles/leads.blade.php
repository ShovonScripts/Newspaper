@extends('layouts.admin')

@section('title', 'লিড অর্ডার')
@section('header', 'হোমপেজ লিড অর্ডার (স্লট ১–৮)')

@section('content')
    <p class="text-sm text-ink-secondary">ড্র্যাগ-অ্যান্ড-ড্রপ অথবা ↑ / ↓ বাটন ব্যবহার করে হোমপেজের প্রথম ৮টি লিড সংবাদের ক্রম নির্ধারণ করুন।</p>

    @php
        $leadProps = [
            'initialLeads' => $leads,
            'action' => route('admin.articles.leads.update'),
        ];
    @endphp
    <div data-admin-island="LeadOrderManager" data-props='@json($leadProps, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS)'></div>
@endsection
