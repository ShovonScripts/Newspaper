@extends('errors.layout')

@section('code_en', '429')
@section('code_bn', '৪২৯')
@section('title', 'অতিরিক্ত অনুরোধ পাঠানো হয়েছে')

@section('icon')
    <svg class="w-12 h-12" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M13 2 3 14h7l-1 8 10-12h-7l1-8z"/>
    </svg>
@endsection

@section('message')
    স্বল্প সময়ের মধ্যে অনেক বেশি অনুরোধ পাঠানো হয়েছে। অনুগ্রহ করে কয়েক সেকেন্ড অপেক্ষা করে আবার চেষ্টা করুন।
@endsection

@section('extra')
    <p class="text-xs font-semibold text-ink-secondary">
        পুনরায় চেষ্টা করতে পারবেন: <span id="retry-countdown" class="text-crimson font-bold">৩০ সেকেন্ড</span> পর
    </p>
    <script>
        (function () {
            const digits = ['০','১','২','৩','৪','৫','৬','৭','৮','৯'];
            const toBn = (n) => String(n).replace(/\d/g, (d) => digits[Number(d)]);
            let sec = 30;
            const el = document.getElementById('retry-countdown');
            const btn = document.getElementById('retry-btn');
            const timer = setInterval(function () {
                sec -= 1;
                if (sec <= 0) {
                    clearInterval(timer);
                    if (el) el.textContent = 'এখনই';
                    if (btn) btn.removeAttribute('disabled');
                    return;
                }
                if (el) el.textContent = toBn(sec) + ' সেকেন্ড';
            }, 1000);
        })();
    </script>
@endsection

@section('actions')
    <button id="retry-btn" type="button" onclick="window.location.reload()" class="btn-tactile px-5 py-2.5 rounded-lg bg-crimson text-white text-sm font-bold hover:bg-crimson-hover cursor-pointer">
        আবার চেষ্টা করুন
    </button>
    <a href="/" class="btn-tactile px-5 py-2.5 rounded-lg border border-line bg-muted text-sm font-semibold text-ink hover:border-crimson hover:text-crimson">
        প্রচ্ছদে ফিরে যান
    </a>
@endsection
