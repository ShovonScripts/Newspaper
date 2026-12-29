@extends('layouts.admin')
@section('title', $category->exists ? 'বিভাগ সম্পাদনা' : 'নতুন বিভাগ')
@section('header', $category->exists ? 'বিভাগ সম্পাদনা' : 'নতুন বিভাগ')
@section('content')
    <form action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}" method="POST" class="max-w-2xl rounded-lg border border-line bg-card p-6 space-y-4">
        @csrf
        @if ($category->exists) @method('PUT') @endif
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold mb-1">বাংলা নাম *</label>
                <input type="text" name="name_bn" value="{{ old('name_bn', $category->name_bn) }}" required class="w-full h-9 rounded border border-line bg-surface px-3 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">Slug (ইংরেজি) *</label>
                <input type="text" name="slug" value="{{ old('slug', $category->slug) }}" required class="w-full h-9 rounded border border-line bg-surface px-3 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">প্যারেন্ট বিভাগ</label>
                <select name="parent_id" class="w-full h-9 rounded border border-line bg-surface px-2.5 text-sm">
                    <option value="">মূল বিভাগ</option>
                    @foreach ($parents as $p)
                        <option value="{{ $p->id }}" @selected(old('parent_id', $category->parent_id) == $p->id)>{{ $p->name_bn }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">হোমপেজ লেআউট</label>
                <select name="home_layout" class="w-full h-9 rounded border border-line bg-surface px-2.5 text-sm">
                    @foreach (['none', 'asymmetric_grid', 'four_col_row', 'two_col_sidebar', 'list_compact'] as $layout)
                        <option value="{{ $layout }}" @selected(old('home_layout', $category->home_layout) === $layout)>{{ $layout }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">ন্যাভ অর্ডার</label>
                <input type="number" name="nav_order" value="{{ old('nav_order', $category->nav_order ?? 0) }}" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">হোম অর্ডার</label>
                <input type="number" name="home_order" value="{{ old('home_order', $category->home_order ?? 0) }}" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">হোম লিমিট (১–১৬)</label>
                <input type="number" name="home_limit" min="1" max="16" value="{{ old('home_limit', $category->home_limit ?? 4) }}" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">SEO Meta Title</label>
                <input type="text" name="meta_title" value="{{ old('meta_title', $category->meta_title) }}" maxlength="180" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold mb-1">SEO Meta Description</label>
                <textarea name="meta_description" rows="2" maxlength="300" class="w-full rounded border border-line bg-surface p-2.5 text-sm">{{ old('meta_description', $category->meta_description) }}</textarea>
            </div>
        </div>
        <div class="flex gap-6 text-sm">
            <label class="flex items-center gap-2"><input type="checkbox" name="show_in_nav" value="1" @checked(old('show_in_nav', $category->show_in_nav)) class="accent-crimson"> প্রধান ন্যাভে দেখান</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active ?? true)) class="accent-crimson"> সক্রিয়</label>
        </div>
        <button type="submit" class="px-5 py-2 rounded bg-crimson text-white text-sm font-bold hover:bg-crimson-hover cursor-pointer">সংরক্ষণ করুন</button>
    </form>
@endsection
