@extends('layouts.admin')
@section('title', $page->exists ? 'পেজ সম্পাদনা' : 'নতুন পেজ')
@section('header', $page->exists ? 'পেজ সম্পাদনা' : 'নতুন পেজ')
@section('content')
    @php
        $pageEditorProps = [
            'name' => 'body_html',
            'label' => 'পেজ কনটেন্ট *',
            'initialValue' => (string) old('body_html', $page->body_html ?? ''),
            'required' => true,
            'minHeight' => 380,
            'canUseTrustedScripts' => auth()->user()?->hasRole('super_admin') ?? false,
            'allowRelated' => true,
            'allowMedia' => true,
            'placeholder' => 'পেজের বিস্তারিত লিখুন বা HTML/CSS/JS স্টুডিও ব্যবহার করুন...',
        ];
    @endphp
    <form action="{{ $page->exists ? route('admin.pages.update', $page) : route('admin.pages.store') }}" method="POST" class="max-w-5xl rounded-lg border border-line bg-card p-6 space-y-5">
        @csrf
        @if ($page->exists) @method('PUT') @endif
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold mb-1">শিরোনাম *</label>
                <input type="text" name="title_bn" value="{{ old('title_bn', $page->title_bn) }}" required class="w-full h-10 rounded border border-line bg-surface px-3 text-sm font-semibold">
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">Slug *</label>
                <input type="text" name="slug" value="{{ old('slug', $page->slug) }}" required class="w-full h-10 rounded border border-line bg-surface px-3 text-sm font-mono">
            </div>
        </div>

        <div
            data-admin-island="RichTextEditor"
            data-props='@json($pageEditorProps, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS)'
        >
            <textarea name="body_html" rows="12" required class="w-full rounded border border-line bg-surface p-3 text-sm">{{ old('body_html', $page->body_html) }}</textarea>
        </div>

        <div>
            <label class="block text-xs font-bold mb-1">Meta Description</label>
            <input type="text" name="meta_description" value="{{ old('meta_description', $page->meta_description) }}" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm">
        </div>
        <label class="flex items-center gap-2 text-sm cursor-pointer"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $page->is_active ?? true)) class="accent-crimson"> সক্রিয়</label>
        <div class="flex items-center gap-2">
            <button type="submit" class="btn-tactile px-5 py-2.5 rounded bg-crimson hover:bg-crimson-hover text-white text-sm font-bold cursor-pointer">সংরক্ষণ করুন</button>
            <a href="{{ route('admin.pages.index') }}" class="px-4 py-2.5 rounded border border-line bg-muted text-sm hover:border-crimson">বাতিল</a>
        </div>
    </form>
@endsection
