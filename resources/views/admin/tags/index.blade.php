@extends('layouts.admin')
@section('title', 'টপিক / ট্যাগ')
@section('header', 'টপিক ও ট্রেন্ডিং ট্যাগ ব্যবস্থাপনা')
@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
        <form action="{{ route('admin.tags.store') }}" method="POST" class="lg:col-span-8 rounded-lg border border-line bg-card p-4 flex flex-wrap gap-3 items-end">
            @csrf
            <div class="flex-1 min-w-[140px]">
                <label class="block text-xs font-bold mb-1">ট্যাগ নাম *</label>
                <input type="text" name="name_bn" required class="w-full h-9 rounded border border-line bg-surface px-3 text-sm" placeholder="যেমন: নির্বাচন">
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">Slug</label>
                <input type="text" name="slug" class="h-9 rounded border border-line bg-surface px-3 text-sm" placeholder="election">
            </div>
            <div>
                <label class="block text-xs font-bold mb-1">ট্রেন্ডিং ক্রম</label>
                <input type="number" name="trending_order" value="0" class="w-20 h-9 rounded border border-line bg-surface px-2 text-sm">
            </div>
            <label class="flex items-center gap-1.5 text-sm h-9"><input type="checkbox" name="is_trending" value="1" class="accent-crimson"> আলোচিত খবর</label>
            <button type="submit" class="h-9 px-4 rounded bg-crimson text-white text-sm font-bold cursor-pointer">+ যোগ করুন</button>
        </form>

        <form action="{{ route('admin.tags.index') }}" method="GET" class="lg:col-span-4 rounded-lg border border-line bg-card p-4 flex items-end gap-2">
            <div class="flex-1">
                <label class="block text-xs font-bold mb-1">ট্যাগ খুঁজুন</label>
                <input type="search" name="q" value="{{ $q }}" class="w-full h-9 rounded border border-line bg-surface px-3 text-sm" placeholder="নাম বা slug...">
            </div>
            <button type="submit" class="h-9 px-4 rounded bg-nav-charcoal text-white text-xs font-semibold cursor-pointer">খুঁজুন</button>
        </form>
    </div>

    <div class="rounded-lg border border-line bg-card overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-muted text-xs text-ink-secondary border-b border-line">
                <tr>
                    <th class="px-4 py-3">নাম</th>
                    <th class="px-3 py-3">Slug</th>
                    <th class="px-3 py-3">সংবাদ</th>
                    <th class="px-3 py-3">ট্রেন্ডিং</th>
                    <th class="px-3 py-3 text-right">অ্যাকশন</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($tags as $tag)
                    <tr>
                        <td class="px-4 py-2.5 font-semibold">{{ $tag->name_bn }}</td>
                        <td class="px-3 py-2.5 text-xs text-ink-secondary">{{ $tag->slug }}</td>
                        <td class="px-3 py-2.5 text-xs">{{ \App\Support\BanglaHelper::toBnDigits($tag->articles_count) }}</td>
                        <td class="px-3 py-2.5 text-xs">
                            <form action="{{ route('admin.tags.toggle-trending', $tag) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="px-2.5 py-0.5 rounded-full cursor-pointer whitespace-nowrap {{ $tag->is_trending ? 'bg-crimson text-white' : 'bg-muted border border-line text-ink-secondary hover:border-crimson' }}">
                                    {{ $tag->is_trending ? 'চালু ('.\App\Support\BanglaHelper::toBnDigits($tag->trending_order).')' : 'বন্ধ' }}
                                </button>
                            </form>
                        </td>
                        <td class="px-3 py-2.5 text-right text-xs space-x-2 whitespace-nowrap">
                            <button type="button" onclick="document.getElementById('tag-edit-{{ $tag->id }}').classList.toggle('hidden')" class="text-crimson font-semibold hover:underline cursor-pointer">সম্পাদনা</button>
                            <form action="{{ route('admin.tags.destroy', $tag) }}" method="POST" class="inline" onsubmit="return confirm('মুছে ফেলবেন?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-red-600 hover:underline cursor-pointer">মুছুন</button>
                            </form>
                        </td>
                    </tr>
                    <tr id="tag-edit-{{ $tag->id }}" class="hidden bg-muted/60">
                        <td colspan="5" class="px-4 py-3">
                            <form action="{{ route('admin.tags.update', $tag) }}" method="POST" class="flex flex-wrap items-end gap-3">
                                @csrf @method('PUT')
                                <div class="flex-1 min-w-[160px]">
                                    <label class="block text-[11px] font-bold mb-1">ট্যাগ নাম *</label>
                                    <input type="text" name="name_bn" value="{{ $tag->name_bn }}" required class="w-full h-8 rounded border border-line bg-surface px-2.5 text-xs">
                                </div>
                                <div class="flex-1 min-w-[160px]">
                                    <label class="block text-[11px] font-bold mb-1">Slug *</label>
                                    <input type="text" name="slug" value="{{ $tag->slug }}" required class="w-full h-8 rounded border border-line bg-surface px-2.5 text-xs">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold mb-1">ক্রম</label>
                                    <input type="number" name="trending_order" value="{{ $tag->trending_order }}" class="w-20 h-8 rounded border border-line bg-surface px-2 text-xs">
                                </div>
                                <label class="flex items-center gap-1.5 text-xs h-8"><input type="checkbox" name="is_trending" value="1" @checked($tag->is_trending) class="accent-crimson"> ট্রেন্ডিং</label>
                                <div class="flex items-center gap-2">
                                    <button type="submit" class="h-8 px-4 rounded bg-crimson text-white text-xs font-bold cursor-pointer">আপডেট</button>
                                    <button type="button" onclick="document.getElementById('tag-edit-{{ $tag->id }}').classList.add('hidden')" class="h-8 px-3 rounded border border-line bg-surface text-xs cursor-pointer">বাতিল</button>
                                </div>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $tags->links() }}
@endsection
