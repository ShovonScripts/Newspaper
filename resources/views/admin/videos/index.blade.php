@extends('layouts.admin')
@section('title', 'মাল্টিমিডিয়া ভিডিও')
@section('header', 'মাল্টিমিডিয়া ভিডিও')
@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <form action="{{ route('admin.videos.index') }}" method="GET" class="flex gap-2">
            <input type="search" name="q" value="{{ $q }}" placeholder="ভিডিও শিরোনাম খুঁজুন..." class="h-9 rounded border border-line bg-card px-3 text-sm">
            <button type="submit" class="h-9 px-4 rounded bg-nav-charcoal text-white text-xs font-semibold cursor-pointer">খুঁজুন</button>
        </form>
        <a href="{{ route('admin.videos.create') }}" class="px-4 py-2 rounded-md bg-crimson text-white text-sm font-bold">+ নতুন ভিডিও</a>
    </div>
    <div class="rounded-lg border border-line bg-card overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-muted text-xs text-ink-secondary border-b border-line">
                <tr>
                    <th class="px-4 py-3">থাম্বনেইল</th>
                    <th class="px-3 py-3">শিরোনাম</th>
                    <th class="px-3 py-3">YouTube ID</th>
                    <th class="px-3 py-3">ফিচার্ড</th>
                    <th class="px-3 py-3">স্ট্যাটাস</th>
                    <th class="px-3 py-3 text-right">অ্যাকশন</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($videos as $video)
                    <tr>
                        <td class="px-4 py-2"><img src="{{ $video->youtube_thumbnail }}" alt="" class="w-20 aspect-video object-cover rounded"></td>
                        <td class="px-3 py-2 font-medium">{{ $video->title }}</td>
                        <td class="px-3 py-2 text-xs text-ink-secondary">{{ $video->youtube_id }}</td>
                        <td class="px-3 py-2 text-xs">
                            <form action="{{ route('admin.videos.toggle', $video) }}" method="POST" class="inline">
                                @csrf <input type="hidden" name="field" value="is_featured">
                                <button type="submit" class="px-2 py-0.5 rounded-full cursor-pointer {{ $video->is_featured ? 'bg-amber-500 text-white' : 'bg-muted text-ink-secondary' }}">
                                    {{ $video->is_featured ? 'ফিচার্ড' : 'সাধারণ' }}
                                </button>
                            </form>
                        </td>
                        <td class="px-3 py-2 text-xs">
                            <form action="{{ route('admin.videos.toggle', $video) }}" method="POST" class="inline">
                                @csrf <input type="hidden" name="field" value="status">
                                <button type="submit" class="px-2 py-0.5 rounded-full cursor-pointer {{ $video->status === 'published' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                    {{ \App\Support\BanglaHelper::statusLabelBn($video->status) }}
                                </button>
                            </form>
                        </td>
                        <td class="px-3 py-2 text-right text-xs space-x-2 whitespace-nowrap">
                            <a href="{{ route('admin.videos.edit', $video) }}" class="text-crimson font-semibold hover:underline">সম্পাদনা</a>
                            <form action="{{ route('admin.videos.destroy', $video) }}" method="POST" class="inline" onsubmit="return confirm('মুছে ফেলবেন?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-red-600 hover:underline cursor-pointer">মুছুন</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $videos->links() }}
@endsection
