@extends('layouts.admin')
@section('title', $poll->exists ? 'জরিপ সম্পাদনা' : 'নতুন জরিপ')
@section('header', $poll->exists ? 'অনলাইন জরিপ সম্পাদনা' : 'নতুন অনলাইন জরিপ তৈরি')
@section('content')
    @php
        $endsAtLocal = old(
            'ends_at',
            $poll->ends_at ? $poll->ends_at->timezone('Asia/Dhaka')->format('Y-m-d\TH:i') : ''
        );
        $formOptions = old('options', $options);
    @endphp

    <form action="{{ $poll->exists ? route('admin.polls.update', $poll) : route('admin.polls.store') }}" method="POST" class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        @csrf
        @if ($poll->exists) @method('PUT') @endif

        <div class="lg:col-span-8 space-y-5">
            <div class="rounded-lg border border-line bg-card p-5 space-y-4">
                <div>
                    <label class="block text-xs font-bold mb-1">জরিপের প্রশ্ন *</label>
                    <textarea name="question" rows="2" required class="w-full rounded border border-line bg-surface px-3 py-2 text-sm" placeholder="যেমন: আপনি কি মনে করেন নতুন শিক্ষাক্রম শিক্ষার্থীদের জন্য উপকারী?">{{ old('question', $poll->question) }}</textarea>
                </div>
                @php
                    $pollDescProps = [
                        'name' => 'description',
                        'label' => 'সংক্ষিপ্ত বর্ণনা (ঐচ্ছিক)',
                        'initialValue' => (string) old('description', $poll->description ?? ''),
                        'compact' => true,
                        'minHeight' => 130,
                        'canUseTrustedScripts' => false,
                        'allowRelated' => false,
                        'allowMedia' => false,
                        'placeholder' => 'জরিপ সম্পর্কে অতিরিক্ত তথ্য বা প্রেক্ষাপট লিখুন...',
                    ];
                @endphp
                <div
                    data-admin-island="RichTextEditor"
                    data-props='@json($pollDescProps, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS)'
                >
                    <input type="text" name="description" value="{{ old('description', $poll->description) }}" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm">
                </div>
            </div>

            <div class="rounded-lg border border-line bg-card p-5 space-y-3">
                <div class="flex items-center justify-between border-b border-line pb-2">
                    <div>
                        <h3 class="text-sm font-bold text-ink">উত্তরের অপশনসমূহ (২–৬টি)</h3>
                        <p class="text-[11px] text-ink-secondary">সম্পাদনার সময় বিদ্যমান অপশনের ভোট সংখ্যা সংরক্ষিত থাকবে।</p>
                    </div>
                    <button type="button" onclick="addPollOption()" class="h-8 px-3 rounded bg-nav-charcoal text-white text-xs font-semibold hover:bg-crimson cursor-pointer">
                        + অপশন যোগ
                    </button>
                </div>

                <div id="poll-options-list" class="space-y-2.5">
                    @foreach ($formOptions as $idx => $opt)
                        <div class="poll-option-row flex items-center gap-2">
                            <input type="hidden" name="options[{{ $idx }}][id]" value="{{ $opt['id'] ?? '' }}">
                            <input
                                type="text"
                                name="options[{{ $idx }}][label_bn]"
                                value="{{ $opt['label_bn'] ?? '' }}"
                                required
                                placeholder="অপশন লিখুন..."
                                class="flex-1 h-9 rounded border border-line bg-surface px-3 text-sm"
                            >
                            @if ($poll->exists && isset($opt['votes_count']))
                                <span class="text-xs px-2 py-1 rounded bg-muted border border-line text-ink-secondary whitespace-nowrap">
                                    {{ \App\Support\BanglaHelper::toBnDigits($opt['votes_count']) }} ভোট
                                </span>
                            @endif
                            <button type="button" onclick="removePollOption(this)" class="h-9 px-2.5 rounded border border-red-300 bg-red-50 text-red-600 text-xs hover:bg-red-600 hover:text-white cursor-pointer">✕</button>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="lg:col-span-4 space-y-5">
            <div class="rounded-lg border border-line bg-card p-5 space-y-4">
                <div>
                    <label class="block text-xs font-bold mb-1">শেষ সময় (ঢাকা সময়, ঐচ্ছিক)</label>
                    <input type="datetime-local" name="ends_at" value="{{ $endsAtLocal }}" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm">
                    <p class="text-[11px] text-ink-secondary mt-1">ফাঁকা রাখলে জরিপটি বন্ধ না করা পর্যন্ত চলবে।</p>
                </div>

                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $poll->is_active ?? true)) class="accent-crimson">
                    <span>জরিপ চালু রাখুন</span>
                </label>

                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $poll->is_featured)) class="accent-crimson">
                    <span>হোমপেজে ফিচার্ড হিসেবে দেখান</span>
                </label>

                @if ($poll->exists)
                    <div class="p-3 rounded bg-muted border border-line text-xs text-ink-secondary">
                        মোট গৃহীত ভোট: <strong class="text-ink">{{ \App\Support\BanglaHelper::toBnDigits($poll->total_votes) }}</strong>
                    </div>
                @endif

                <div class="pt-2 flex gap-2">
                    <button type="submit" class="flex-1 h-10 rounded bg-crimson text-white text-sm font-bold hover:bg-crimson-hover cursor-pointer">
                        {{ $poll->exists ? 'আপডেট করুন' : 'সংরক্ষণ করুন' }}
                    </button>
                    <a href="{{ route('admin.polls.index') }}" class="h-10 px-4 inline-flex items-center rounded border border-line bg-muted text-sm hover:border-crimson">
                        বাতিল
                    </a>
                </div>
            </div>
        </div>
    </form>

    <script>
        function reindexPollOptions() {
            const rows = document.querySelectorAll('#poll-options-list .poll-option-row');
            rows.forEach((row, idx) => {
                const idInput = row.querySelector('input[type="hidden"]');
                const labelInput = row.querySelector('input[type="text"]');
                if (idInput) idInput.name = `options[${idx}][id]`;
                if (labelInput) labelInput.name = `options[${idx}][label_bn]`;
            });
        }

        function addPollOption() {
            const list = document.getElementById('poll-options-list');
            const rows = list.querySelectorAll('.poll-option-row');
            if (rows.length >= 6) {
                alert('সর্বোচ্চ ৬টি অপশন দেওয়া যাবে।');
                return;
            }
            const idx = rows.length;
            const div = document.createElement('div');
            div.className = 'poll-option-row flex items-center gap-2';
            div.innerHTML = `
                <input type="hidden" name="options[${idx}][id]" value="">
                <input type="text" name="options[${idx}][label_bn]" required placeholder="অপশন লিখুন..." class="flex-1 h-9 rounded border border-line bg-surface px-3 text-sm">
                <button type="button" onclick="removePollOption(this)" class="h-9 px-2.5 rounded border border-red-300 bg-red-50 text-red-600 text-xs hover:bg-red-600 hover:text-white cursor-pointer">✕</button>
            `;
            list.appendChild(div);
        }

        function removePollOption(btn) {
            const list = document.getElementById('poll-options-list');
            if (list.querySelectorAll('.poll-option-row').length <= 2) {
                alert('কমপক্ষে ২টি অপশন থাকতে হবে।');
                return;
            }
            btn.closest('.poll-option-row')?.remove();
            reindexPollOptions();
        }
    </script>
@endsection
