@extends('layouts.app')

@section('content')
    <div class="py-6">
        <div class="section-heading mb-4">
            <h1 class="text-2xl sm:text-3xl font-bold text-ink">বাংলা কনভার্টার (ইউনিকোড ↔ বিজয়)</h1>
        </div>

        <p class="text-sm text-ink-secondary mb-6 max-w-3xl">
            ইউনিকোড (Avro / অভ্র) থেকে বিজয় (SutonnyMJ / ANSI) অথবা বিজয় থেকে ইউনিকোড বাংলা লেখা সহজেই রূপান্তর করুন।
            সম্পূর্ণ প্রক্রিয়া আপনার ব্রাউজারেই সম্পন্ন হয়।
        </p>

        <div data-island="BanglaConverter" data-props="{}">
            <div class="p-8 text-center text-sm text-ink-secondary border border-line rounded-lg bg-card">
                কনভার্টার লোড হচ্ছে...
            </div>
        </div>
    </div>
@endsection
