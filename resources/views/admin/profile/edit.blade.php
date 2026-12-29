@extends('layouts.admin')
@section('title', 'আমার প্রোফাইল')
@section('header', 'আমার প্রোফাইল ও পাসওয়ার্ড')
@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 max-w-5xl">
        <form action="{{ route('admin.profile.update') }}" method="POST" enctype="multipart/form-data" class="lg:col-span-7 rounded-lg border border-line bg-card p-6 space-y-4">
            @csrf @method('PUT')
            <h2 class="text-sm font-bold border-b border-line pb-2">ব্যক্তিগত তথ্য</h2>

            <div class="flex items-center gap-4">
                <div class="w-16 h-16 rounded-full bg-crimson text-white text-xl font-bold flex items-center justify-center overflow-hidden shrink-0">
                    @if ($user->avatar_path)
                        <img src="{{ Storage::disk('public')->url($user->avatar_path) }}" alt="" class="w-full h-full object-cover">
                    @else
                        {{ mb_substr($user->name_bn ?: $user->name, 0, 1) }}
                    @endif
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">প্রোফাইল ছবি পরিবর্তন</label>
                    <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="text-xs">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div><label class="block text-xs font-bold mb-1">নাম (ইংরেজি) *</label><input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full h-9 rounded border border-line bg-surface px-3 text-sm"></div>
                <div><label class="block text-xs font-bold mb-1">নাম (বাংলা)</label><input type="text" name="name_bn" value="{{ old('name_bn', $user->name_bn) }}" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm"></div>
                <div class="sm:col-span-2"><label class="block text-xs font-bold mb-1">পদবি (বাংলা)</label><input type="text" name="designation_bn" value="{{ old('designation_bn', $user->designation_bn) }}" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm"></div>
            </div>
            @php
                $bioProps = [
                    'name' => 'bio',
                    'label' => 'জীবনী (Bio)',
                    'initialValue' => (string) old('bio', $user->bio ?? ''),
                    'compact' => true,
                    'minHeight' => 150,
                    'canUseTrustedScripts' => false,
                    'allowRelated' => false,
                    'allowMedia' => false,
                    'placeholder' => 'আপনার সংক্ষিপ্ত পরিচিতি লিখুন...',
                ];
            @endphp
            <div
                data-admin-island="RichTextEditor"
                data-props='@json($bioProps, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS)'
            >
                <textarea name="bio" rows="3" class="w-full rounded border border-line bg-surface p-2.5 text-sm">{{ old('bio', $user->bio) }}</textarea>
            </div>
            <button type="submit" class="px-5 py-2 rounded bg-crimson text-white text-sm font-bold cursor-pointer">প্রোফাইল সংরক্ষণ করুন</button>
        </form>

        <form action="{{ route('admin.profile.password') }}" method="POST" class="lg:col-span-5 rounded-lg border border-line bg-card p-6 space-y-4 h-fit">
            @csrf @method('PUT')
            <h2 class="text-sm font-bold border-b border-line pb-2">পাসওয়ার্ড পরিবর্তন</h2>
            <div><label class="block text-xs font-bold mb-1">বর্তমান পাসওয়ার্ড *</label><input type="password" name="current_password" required class="w-full h-9 rounded border border-line bg-surface px-3 text-sm"></div>
            <div><label class="block text-xs font-bold mb-1">নতুন পাসওয়ার্ড *</label><input type="password" name="password" required minlength="8" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm"></div>
            <div><label class="block text-xs font-bold mb-1">নতুন পাসওয়ার্ড (পুনরায়) *</label><input type="password" name="password_confirmation" required minlength="8" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm"></div>
            <button type="submit" class="px-5 py-2 rounded bg-nav-charcoal text-white text-sm font-bold hover:bg-crimson cursor-pointer">পাসওয়ার্ড আপডেট</button>
        </form>
    </div>
@endsection
