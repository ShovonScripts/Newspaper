@extends('layouts.admin')
@section('title', $user->exists ? 'ব্যবহারকারী সম্পাদনা' : 'নতুন ব্যবহারকারী')
@section('header', $user->exists ? 'ব্যবহারকারী সম্পাদনা' : 'নতুন ব্যবহারকারী')
@section('content')
    <form action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" method="POST" enctype="multipart/form-data" class="max-w-2xl rounded-lg border border-line bg-card p-6 space-y-4">
        @csrf
        @if ($user->exists) @method('PUT') @endif
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div><label class="block text-xs font-bold mb-1">নাম (ইংরেজি) *</label><input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full h-9 rounded border border-line bg-surface px-3 text-sm"></div>
            <div><label class="block text-xs font-bold mb-1">নাম (বাংলা)</label><input type="text" name="name_bn" value="{{ old('name_bn', $user->name_bn) }}" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm"></div>
            <div><label class="block text-xs font-bold mb-1">ই-মেইল *</label><input type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full h-9 rounded border border-line bg-surface px-3 text-sm"></div>
            <div><label class="block text-xs font-bold mb-1">Slug</label><input type="text" name="slug" value="{{ old('slug', $user->slug) }}" @required($user->exists) class="w-full h-9 rounded border border-line bg-surface px-3 text-sm"></div>
            <div>
                <label class="block text-xs font-bold mb-1">রোল *</label>
                <select name="role" class="w-full h-9 rounded border border-line bg-surface px-2.5 text-sm">
                    @foreach (['super_admin', 'editor', 'sub_editor', 'reporter'] as $r)
                        <option value="{{ $r }}" @selected(old('role', $user->role) === $r)>{{ \App\Support\BanglaHelper::roleLabelBn($r) }}</option>
                    @endforeach
                </select>
            </div>
            <div><label class="block text-xs font-bold mb-1">পদবি (বাংলা)</label><input type="text" name="designation_bn" value="{{ old('designation_bn', $user->designation_bn) }}" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm"></div>
            <div class="sm:col-span-2"><label class="block text-xs font-bold mb-1">পাসওয়ার্ড {{ $user->exists ? '(পরিবর্তন করতে চাইলে লিখুন)' : '*' }}</label><input type="password" name="password" @required(!$user->exists) class="w-full h-9 rounded border border-line bg-surface px-3 text-sm"></div>
            <div class="sm:col-span-2"><label class="block text-xs font-bold mb-1">প্রোফাইল ছবি (Avatar)</label><input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="text-sm"></div>
        </div>
        @php
            $userBioProps = [
                'name' => 'bio',
                'label' => 'জীবনী (Bio)',
                'initialValue' => (string) old('bio', $user->bio ?? ''),
                'compact' => true,
                'minHeight' => 150,
                'canUseTrustedScripts' => false,
                'allowRelated' => false,
                'allowMedia' => false,
                'placeholder' => 'লেখকের সংক্ষিপ্ত পরিচিতি লিখুন...',
            ];
        @endphp
        <div
            data-admin-island="RichTextEditor"
            data-props='@json($userBioProps, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS)'
        >
            <textarea name="bio" rows="2" class="w-full rounded border border-line bg-surface p-2.5 text-sm">{{ old('bio', $user->bio) }}</textarea>
        </div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active ?? true)) class="accent-crimson"> সক্রিয় অ্যাকাউন্ট</label>
        <button type="submit" class="px-5 py-2 rounded bg-crimson text-white text-sm font-bold cursor-pointer">সংরক্ষণ করুন</button>
    </form>
@endsection
