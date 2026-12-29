@extends('layouts.admin')
@section('title', $video->exists ? 'ভিডিও সম্পাদনা' : 'নতুন ভিডিও')
@section('header', $video->exists ? 'ভিডিও সম্পাদনা' : 'নতুন ভিডিও')
@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 max-w-4xl">
        <form action="{{ $video->exists ? route('admin.videos.update', $video) : route('admin.videos.store') }}" method="POST" class="lg:col-span-7 rounded-lg border border-line bg-card p-6 space-y-4">
            @csrf
            @if ($video->exists) @method('PUT') @endif
            <div>
                <label class="block text-xs font-bold mb-1">শিরোনাম *</label>
                <input type="text" name="title" value="{{ old('title', $video->title) }}" required class="w-full h-9 rounded border border-line bg-surface px-3 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">YouTube ID অথবা সম্পূর্ণ লিংক *</label>
                <input id="yt-input" type="text" name="youtube_id" value="{{ old('youtube_id', $video->youtube_id) }}" required class="w-full h-9 rounded border border-line bg-surface px-3 text-sm" placeholder="https://www.youtube.com/watch?v=...">
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">কাস্টম থাম্বনেইল URL (ঐচ্ছিক)</label>
                <input type="url" name="thumbnail_url" value="{{ old('thumbnail_url', $video->thumbnail_url) }}" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm" placeholder="https://...">
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">বিভাগ</label>
                <select name="category_id" class="w-full h-9 rounded border border-line bg-surface px-2.5 text-sm">
                    <option value="">— নির্বাচন করুন —</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" @selected(old('category_id', $video->category_id) == $cat->id)>{{ $cat->name_bn }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">স্ট্যাটাস</label>
                <select name="status" class="w-full h-9 rounded border border-line bg-surface px-2.5 text-sm">
                    <option value="published" @selected(old('status', $video->status) === 'published')>প্রকাশিত</option>
                    <option value="draft" @selected(old('status', $video->status) === 'draft')>খসড়া</option>
                </select>
            </div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $video->is_featured)) class="accent-crimson"> ফিচার্ড ভিডিও</label>
            <button type="submit" class="px-5 py-2 rounded bg-crimson text-white text-sm font-bold cursor-pointer">সংরক্ষণ করুন</button>
        </form>

        <div class="lg:col-span-5 rounded-lg border border-line bg-card p-5 space-y-2 h-fit">
            <h2 class="text-sm font-bold">থাম্বনেইল প্রিভিউ</h2>
            <div class="aspect-video rounded overflow-hidden bg-muted border border-line">
                <img id="yt-preview" src="{{ $video->youtube_id ? $video->youtube_thumbnail : '/images/placeholder-16x9.jpg' }}" alt="Preview" class="w-full h-full object-cover">
            </div>
        </div>
    </div>
    <script>
        document.getElementById('yt-input')?.addEventListener('input', function () {
            const val = this.value.trim();
            const m = val.match(/(?:v=|youtu\.be\/|embed\/)([A-Za-z0-9_-]{11})/);
            const id = m ? m[1] : (val.length === 11 ? val : '');
            if (id) document.getElementById('yt-preview').src = 'https://i.ytimg.com/vi/' + id + '/hqdefault.jpg';
        });
    </script>
@endsection
