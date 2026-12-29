@extends('layouts.admin')
@section('title', $page->exists ? 'পেজ সম্পাদনা' : 'নতুন পেজ')
@section('header', $page->exists ? 'পেজ সম্পাদনা' : 'নতুন পেজ')
@section('content')
    <form action="{{ $page->exists ? route('admin.pages.update', $page) : route('admin.pages.store') }}" method="POST" class="max-w-3xl rounded-lg border border-line bg-card p-6 space-y-4">
        @csrf
        @if ($page->exists) @method('PUT') @endif
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold mb-1">শিরোনাম *</label>
                <input type="text" name="title_bn" value="{{ old('title_bn', $page->title_bn) }}" required class="w-full h-9 rounded border border-line bg-surface px-3 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">Slug *</label>
                <input type="text" name="slug" value="{{ old('slug', $page->slug) }}" required class="w-full h-9 rounded border border-line bg-surface px-3 text-sm">
            </div>
        </div>
        <div>
            <label class="block text-xs font-bold mb-1">কনটেন্ট (HTML) *</label>
            <div class="border border-line rounded-md overflow-hidden">
                <div class="flex flex-wrap gap-1 p-2 bg-muted border-b border-line text-xs">
                    <button type="button" onclick="wrapPageTag('<p>','</p>')" class="px-2 py-1 rounded bg-card border border-line cursor-pointer">P</button>
                    <button type="button" onclick="wrapPageTag('<strong>','</strong>')" class="px-2 py-1 rounded bg-card border border-line font-bold cursor-pointer">B</button>
                    <button type="button" onclick="wrapPageTag('<em>','</em>')" class="px-2 py-1 rounded bg-card border border-line italic cursor-pointer">I</button>
                    <button type="button" onclick="wrapPageTag('<h2>','</h2>')" class="px-2 py-1 rounded bg-card border border-line font-bold cursor-pointer">H2</button>
                    <button type="button" onclick="wrapPageTag('<h3>','</h3>')" class="px-2 py-1 rounded bg-card border border-line font-bold cursor-pointer">H3</button>
                    <button type="button" onclick="wrapPageTag('<ul>\n  <li>','</li>\n</ul>')" class="px-2 py-1 rounded bg-card border border-line cursor-pointer">তালিকা</button>
                </div>
                <textarea id="page-body" name="body_html" rows="10" required class="w-full bg-surface p-3 text-sm focus:outline-none">{{ old('body_html', $page->body_html) }}</textarea>
            </div>
        </div>
        <div>
            <label class="block text-xs font-bold mb-1">Meta Description</label>
            <input type="text" name="meta_description" value="{{ old('meta_description', $page->meta_description) }}" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm">
        </div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $page->is_active ?? true)) class="accent-crimson"> সক্রিয়</label>
        <button type="submit" class="px-5 py-2 rounded bg-crimson text-white text-sm font-bold cursor-pointer">সংরক্ষণ করুন</button>
    </form>
    <script>
        function wrapPageTag(open, close) {
            const el = document.getElementById('page-body');
            if (!el) return;
            const s = el.selectionStart, e = el.selectionEnd;
            const sel = el.value.slice(s, e);
            el.value = el.value.slice(0, s) + open + sel + close + el.value.slice(e);
            el.focus();
        }
    </script>
@endsection
