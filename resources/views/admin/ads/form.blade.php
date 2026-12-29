@extends('layouts.admin')
@section('title', $ad->exists ? 'বিজ্ঞাপন সম্পাদনা' : 'নতুন বিজ্ঞাপন')
@section('header', $ad->exists ? 'বিজ্ঞাপন স্লট সম্পাদনা' : 'নতুন বিজ্ঞাপন স্লট')
@section('content')
    <form action="{{ $ad->exists ? route('admin.ads.update', $ad) : route('admin.ads.store') }}" method="POST" enctype="multipart/form-data" class="max-w-2xl rounded-lg border border-line bg-card p-6 space-y-4">
        @csrf
        @if ($ad->exists) @method('PUT') @endif
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold mb-1">Slot Key *</label>
                <input type="text" name="slot_key" value="{{ old('slot_key', $ad->slot_key) }}" required class="w-full h-9 rounded border border-line bg-surface px-3 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">লেবেল *</label>
                <input type="text" name="label" value="{{ old('label', $ad->label) }}" required class="w-full h-9 rounded border border-line bg-surface px-3 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">ধরন</label>
                <select name="type" class="w-full h-9 rounded border border-line bg-surface px-2.5 text-sm">
                    <option value="image_banner" @selected(old('type', $ad->type) === 'image_banner')>Image Banner</option>
                    @if (auth()->user()->hasRole('super_admin'))
                        <option value="script" @selected(old('type', $ad->type) === 'script')>Script / AdSense (Super Admin)</option>
                    @endif
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">ডিভাইস</label>
                <select name="device" class="w-full h-9 rounded border border-line bg-surface px-2.5 text-sm">
                    <option value="all" @selected(old('device', $ad->device) === 'all')>সব ডিভাইস</option>
                    <option value="desktop" @selected(old('device', $ad->device) === 'desktop')>ডেস্কটপ</option>
                    <option value="mobile" @selected(old('device', $ad->device) === 'mobile')>মোবাইল</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">শুরু (Starts At)</label>
                <input type="datetime-local" name="starts_at" value="{{ old('starts_at', $ad->starts_at?->format('Y-m-d\TH:i')) }}" class="w-full h-9 rounded border border-line bg-surface px-2.5 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">শেষ (Ends At)</label>
                <input type="datetime-local" name="ends_at" value="{{ old('ends_at', $ad->ends_at?->format('Y-m-d\TH:i')) }}" class="w-full h-9 rounded border border-line bg-surface px-2.5 text-sm">
            </div>
        </div>
        <div>
            <label class="block text-xs font-bold mb-1">ব্যানার ছবি আপলোড</label>
            <input type="file" name="banner_image" accept="image/*" class="text-sm">
            @if ($ad->image_path)
                <img src="{{ Storage::disk('public')->url($ad->image_path) }}" alt="{{ $ad->label }}" class="mt-2 max-h-24 rounded border border-line">
            @endif
        </div>
        <div>
            <label class="block text-xs font-bold mb-1">টার্গেট URL</label>
            <input type="url" name="target_url" value="{{ old('target_url', $ad->target_url) }}" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm">
        </div>
        @if (auth()->user()->hasRole('super_admin'))
            <div>
                <label class="block text-xs font-bold mb-1">HTML / Script Code (শুধুমাত্র Super Admin)</label>
                <textarea name="code_html" rows="4" class="w-full rounded border border-line bg-surface p-2.5 text-xs font-mono">{{ old('code_html', $ad->code_html) }}</textarea>
            </div>
        @endif
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $ad->is_active)) class="accent-crimson"> সক্রিয়</label>
        <button type="submit" class="px-5 py-2 rounded bg-crimson text-white text-sm font-bold cursor-pointer">সংরক্ষণ করুন</button>
    </form>
@endsection
