@extends('layouts.admin')
@section('title', $ad->exists ? 'বিজ্ঞাপন সম্পাদনা' : 'নতুন বিজ্ঞাপন')
@section('header', $ad->exists ? 'বিজ্ঞাপন স্লট সম্পাদনা' : 'নতুন বিজ্ঞাপন স্লট তৈরি')
@section('content')
    @php
        $startsLocal = old('starts_at', $ad->starts_at ? $ad->starts_at->timezone('Asia/Dhaka')->format('Y-m-d\TH:i') : '');
        $endsLocal = old('ends_at', $ad->ends_at ? $ad->ends_at->timezone('Asia/Dhaka')->format('Y-m-d\TH:i') : '');
        $currentFormat = old('format', $ad->format ?: 'leaderboard');
        $currentType = old('type', $ad->type ?: 'image_banner');
    @endphp

    <form action="{{ $ad->exists ? route('admin.ads.update', $ad) : route('admin.ads.store') }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        @csrf
        @if ($ad->exists) @method('PUT') @endif

        <div class="lg:col-span-8 space-y-5">
            {{-- Quick Placement Preset (Create mode) --}}
            @if (! $ad->exists)
                <div class="rounded-lg border border-line bg-card p-5 space-y-2">
                    <label class="block text-xs font-bold text-ink">দ্রুত প্লেসমেন্ট প্রিসেট নির্বাচন (ঐচ্ছিক)</label>
                    <select id="ad-preset-select" onchange="applyAdPreset(this)" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm">
                        <option value="">— কাস্টম স্লট তৈরি করুন —</option>
                        @foreach ($positions as $key => $meta)
                            <option
                                value="{{ $key }}"
                                data-label="{{ $meta['label'] }}"
                                data-format="{{ $meta['format'] }}"
                                data-priority="{{ $meta['priority'] ?? 10 }}"
                                data-hint="{{ $meta['size_hint'] ?? '' }}"
                            >
                                {{ $meta['label'] }} ({{ $key }})
                            </option>
                        @endforeach
                    </select>
                    <p id="ad-preset-hint" class="text-[11px] text-ink-secondary">একটি স্ট্যান্ডার্ড পত্রিকার প্লেসমেন্ট বেছে নিলে কি, লেবেল ও ফরম্যাট অটো-ফিল হবে।</p>
                </div>
            @endif

            {{-- Core Details --}}
            <div class="rounded-lg border border-line bg-card p-5 space-y-4">
                <h2 class="text-sm font-bold border-b border-line pb-2">মূল তথ্য ও ফরম্যাট</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold mb-1">Slot Key *</label>
                        <input id="ad-slot-key" type="text" name="slot_key" value="{{ old('slot_key', $ad->slot_key) }}" required placeholder="home_billboard" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">লেবেল *</label>
                        <input id="ad-label" type="text" name="label" value="{{ old('label', $ad->label) }}" required placeholder="হোমপেজ বিলবোর্ড" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">বিজ্ঞাপনের ধরন *</label>
                        <select id="ad-type" name="type" onchange="syncAdFields()" class="w-full h-9 rounded border border-line bg-surface px-2.5 text-sm">
                            <option value="image_banner" @selected($currentType === 'image_banner')>ইমেজ ব্যানার / নেটিভ কার্ড</option>
                            @if (auth()->user()->hasRole('super_admin'))
                                <option value="script" @selected($currentType === 'script')>স্ক্রিপ্ট / AdSense / HTML (সুপার অ্যাডমিন)</option>
                            @endif
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">বিজ্ঞাপনের ফরম্যাট *</label>
                        <select id="ad-format" name="format" onchange="syncAdFields()" class="w-full h-9 rounded border border-line bg-surface px-2.5 text-sm">
                            @foreach ($formats as $fmt)
                                <option value="{{ $fmt }}" @selected($currentFormat === $fmt)>{{ \App\Support\BanglaHelper::adFormatLabelBn($fmt) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold mb-1">স্পন্সর / ব্র্যান্ডের নাম</label>
                        <input type="text" name="sponsor_name" value="{{ old('sponsor_name', $ad->sponsor_name) }}" placeholder="যেমন: ওয়ালটন / গ্রামীণফোন" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">টার্গেট URL</label>
                        <input type="url" name="target_url" value="{{ old('target_url', $ad->target_url) }}" placeholder="https://example.com" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm">
                    </div>
                </div>
            </div>

            {{-- Creative Uploaders --}}
            <div id="ad-banner-section" class="rounded-lg border border-line bg-card p-5 space-y-4">
                <h2 class="text-sm font-bold border-b border-line pb-2">ব্যানার ছবি (ডেস্কটপ ও মোবাইল)</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold mb-1">ডেস্কটপ ব্যানার (JPG/PNG/WebP/GIF, সর্বোচ্চ ২MB)</label>
                        <input type="file" name="banner_image" accept="image/*" class="text-xs w-full">
                        @if ($ad->image_path)
                            <img src="{{ Storage::disk('public')->url($ad->image_path) }}" alt="{{ $ad->label }}" class="mt-2 max-h-24 rounded border border-line">
                        @endif
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">মোবাইল ব্যানার (ঐচ্ছিক, রেসপন্সিভ)</label>
                        <input type="file" name="mobile_image" accept="image/*" class="text-xs w-full">
                        @if ($ad->mobile_image_path)
                            <img src="{{ Storage::disk('public')->url($ad->mobile_image_path) }}" alt="{{ $ad->label }}" class="mt-2 max-h-24 rounded border border-line">
                        @endif
                    </div>
                </div>
            </div>

            {{-- Native / Overlay Copy Fields --}}
            <div id="ad-native-section" class="rounded-lg border border-line bg-card p-5 space-y-4">
                <h2 class="text-sm font-bold border-b border-line pb-2">স্পন্সরড কার্ড / পপআপ কনটেন্ট</h2>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold mb-1">শিরোনাম (Headline)</label>
                        <input type="text" name="headline" value="{{ old('headline', $ad->headline) }}" placeholder="স্পন্সরড বিজ্ঞাপনের শিরোনাম..." class="w-full h-9 rounded border border-line bg-surface px-3 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">বাটন টেক্সট (CTA)</label>
                        <input type="text" name="cta_text" value="{{ old('cta_text', $ad->cta_text) }}" placeholder="বিস্তারিত দেখুন" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm">
                    </div>
                </div>
            </div>

            {{-- Script / AdSense Box (Super Admin Only) --}}
            @if (auth()->user()->hasRole('super_admin'))
                @php
                    $adCodeProps = [
                        'name' => 'code_html',
                        'label' => 'HTML / CSS / JavaScript বিজ্ঞাপন কোড (সুপার অ্যাডমিন)',
                        'initialValue' => (string) old('code_html', $ad->code_html ?? ''),
                        'initialMode' => 'code',
                        'compact' => true,
                        'minHeight' => 240,
                        'canUseTrustedScripts' => true,
                        'allowRelated' => false,
                        'allowMedia' => false,
                        'placeholder' => '<ins class="adsbygoogle" ...></ins>',
                    ];
                @endphp
                <div id="ad-script-section" class="rounded-lg border border-line bg-card p-5 space-y-2">
                    <div
                        data-admin-island="RichTextEditor"
                        data-props='@json($adCodeProps, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS)'
                    >
                        <textarea name="code_html" rows="6" class="w-full rounded border border-line bg-surface p-2.5 text-xs font-mono">{{ old('code_html', $ad->code_html) }}</textarea>
                    </div>
                </div>
            @endif
        </div>

        {{-- Sidebar Targeting & Publishing --}}
        <div class="lg:col-span-4 space-y-5">
            <div class="rounded-lg border border-line bg-card p-5 space-y-4">
                <h2 class="text-sm font-bold border-b border-line pb-2">টার্গেটিং ও সময়সূচি</h2>
                <div>
                    <label class="block text-xs font-bold mb-1">ডিভাইস</label>
                    <select name="device" class="w-full h-9 rounded border border-line bg-surface px-2.5 text-sm">
                        <option value="all" @selected(old('device', $ad->device) === 'all')>সব ডিভাইস</option>
                        <option value="desktop" @selected(old('device', $ad->device) === 'desktop')>ডেস্কটপ</option>
                        <option value="mobile" @selected(old('device', $ad->device) === 'mobile')>মোবাইল</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">বিভাগ টার্গেটিং (ঐচ্ছিক)</label>
                    <select name="category_id" class="w-full h-9 rounded border border-line bg-surface px-2.5 text-sm">
                        <option value="">সকল বিভাগে দেখাবে</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" @selected(old('category_id', $ad->category_id) == $cat->id)>{{ $cat->name_bn }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">প্রায়োরিটি (ক্রম)</label>
                    <input id="ad-priority" type="number" name="priority" min="0" max="999" value="{{ old('priority', $ad->priority ?? 10) }}" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">শুরু (ঢাকা সময়)</label>
                    <input type="datetime-local" name="starts_at" value="{{ $startsLocal }}" class="w-full h-9 rounded border border-line bg-surface px-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">শেষ (ঢাকা সময়)</label>
                    <input type="datetime-local" name="ends_at" value="{{ $endsLocal }}" class="w-full h-9 rounded border border-line bg-surface px-2.5 text-sm">
                </div>
                <label id="ad-dismissible-wrap" class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="is_dismissible" value="1" @checked(old('is_dismissible', $ad->is_dismissible ?? true)) class="accent-crimson">
                    <span>পাঠক বন্ধ (✕) করতে পারবেন</span>
                </label>
                <label class="flex items-center gap-2 text-sm font-semibold">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $ad->is_active ?? true)) class="accent-crimson">
                    <span>বিজ্ঞাপন সক্রিয় রাখুন</span>
                </label>

                @if ($ad->exists)
                    <div class="p-3 rounded bg-muted border border-line text-xs text-ink-secondary space-y-1">
                        <p class="flex justify-between"><span>ইমপ্রেশন:</span><strong class="text-ink">{{ \App\Support\BanglaHelper::toBnDigits($ad->impressions_count) }}</strong></p>
                        <p class="flex justify-between"><span>ক্লিক:</span><strong class="text-ink">{{ \App\Support\BanglaHelper::toBnDigits($ad->clicks_count) }}</strong></p>
                        <p class="flex justify-between"><span>CTR:</span><strong class="text-ink">{{ \App\Support\BanglaHelper::toBnDigits($ad->ctr) }}%</strong></p>
                    </div>
                @endif

                <div class="pt-2 flex gap-2">
                    <button type="submit" class="flex-1 h-10 rounded bg-crimson text-white text-sm font-bold hover:bg-crimson-hover cursor-pointer">সংরক্ষণ করুন</button>
                    <a href="{{ route('admin.ads.index') }}" class="h-10 px-4 inline-flex items-center rounded border border-line bg-muted text-sm hover:border-crimson">বাতিল</a>
                </div>
            </div>
        </div>
    </form>

    <script>
        function applyAdPreset(sel) {
            const opt = sel.options[sel.selectedIndex];
            if (!opt || !opt.value) return;
            document.getElementById('ad-slot-key').value = opt.value;
            document.getElementById('ad-label').value = opt.dataset.label || '';
            document.getElementById('ad-format').value = opt.dataset.format || 'leaderboard';
            document.getElementById('ad-priority').value = opt.dataset.priority || 10;
            const hint = document.getElementById('ad-preset-hint');
            if (hint && opt.dataset.hint) {
                hint.textContent = 'প্রস্তাবিত মাপ: ' + opt.dataset.hint;
            }
            syncAdFields();
        }

        function syncAdFields() {
            const type = document.getElementById('ad-type')?.value || 'image_banner';
            const fmt = document.getElementById('ad-format')?.value || 'leaderboard';
            const bannerSec = document.getElementById('ad-banner-section');
            const scriptSec = document.getElementById('ad-script-section');
            const nativeSec = document.getElementById('ad-native-section');
            const dismissWrap = document.getElementById('ad-dismissible-wrap');

            if (bannerSec) bannerSec.classList.toggle('hidden', type === 'script');
            if (scriptSec) scriptSec.classList.toggle('hidden', type !== 'script');
            if (nativeSec) nativeSec.classList.toggle('hidden', !['native_card', 'popup_modal', 'sticky_bottom'].includes(fmt));
            if (dismissWrap) dismissWrap.classList.toggle('hidden', !['sticky_bottom', 'popup_modal'].includes(fmt));
        }

        document.addEventListener('DOMContentLoaded', syncAdFields);
    </script>
@endsection
