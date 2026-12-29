@extends('layouts.admin')
@section('title', 'মিডিয়া লাইব্রেরি')
@section('header', 'মিডিয়া লাইব্রেরি')
@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
        <form action="{{ route('admin.media.store') }}" method="POST" enctype="multipart/form-data" class="lg:col-span-8 rounded-lg border border-line bg-card p-4 flex flex-wrap gap-3 items-end">
            @csrf
            <div>
                <label class="block text-xs font-bold mb-1">ছবি নির্বাচন (JPG/PNG/WebP, সর্বোচ্চ ৫MB)</label>
                <input type="file" name="file" required accept="image/jpeg,image/png,image/webp" class="text-xs">
            </div>
            <div class="flex-1 min-w-[140px]">
                <label class="block text-xs font-bold mb-1">ক্যাপশন</label>
                <input type="text" name="caption" class="w-full h-9 rounded border border-line bg-surface px-3 text-xs" placeholder="ক্যাপশন...">
            </div>
            <div class="flex-1 min-w-[120px]">
                <label class="block text-xs font-bold mb-1">Alt Text</label>
                <input type="text" name="alt_text" class="w-full h-9 rounded border border-line bg-surface px-3 text-xs" placeholder="বর্ণনা...">
            </div>
            <button type="submit" class="h-9 px-5 rounded bg-crimson text-white text-xs font-bold cursor-pointer">আপলোড করুন</button>
        </form>

        <form action="{{ route('admin.media.index') }}" method="GET" class="lg:col-span-4 rounded-lg border border-line bg-card p-4 flex items-end gap-2">
            <div class="flex-1">
                <label class="block text-xs font-bold mb-1">ছবি খুঁজুন</label>
                <input type="search" name="q" value="{{ $q }}" class="w-full h-9 rounded border border-line bg-surface px-3 text-xs" placeholder="নাম বা ক্যাপশন...">
            </div>
            <button type="submit" class="h-9 px-4 rounded bg-nav-charcoal text-white text-xs font-semibold cursor-pointer">খুঁজুন</button>
        </form>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
        @foreach ($media as $item)
            <div class="rounded-lg border border-line bg-card overflow-hidden flex flex-col">
                <div class="aspect-video bg-muted overflow-hidden">
                    <img src="/img/resize/card_md/{{ $item->path }}" alt="{{ $item->alt_text ?: $item->original_name }}" loading="lazy" class="w-full h-full object-cover">
                </div>
                <div class="p-3 text-xs flex-1 flex flex-col gap-2">
                    <div>
                        <p class="truncate font-semibold">{{ $item->caption ?: $item->original_name }}</p>
                        <p class="text-[10.5px] text-ink-secondary">
                            {{ $item->width }}×{{ $item->height }} px · {{ number_format($item->size_bytes / 1024, 1) }} KB · ব্যবহৃত: {{ \App\Support\BanglaHelper::toBnDigits($item->articles_count) }}টি
                        </p>
                    </div>

                    <form action="{{ route('admin.media.update', $item) }}" method="POST" class="space-y-1.5 pt-2 border-t border-line">
                        @csrf @method('PUT')
                        <input type="text" name="caption" value="{{ $item->caption }}" placeholder="ক্যাপশন..." class="w-full h-7 rounded border border-line bg-surface px-2 text-[11px]">
                        <input type="text" name="alt_text" value="{{ $item->alt_text }}" placeholder="Alt Text..." class="w-full h-7 rounded border border-line bg-surface px-2 text-[11px]">
                        <div class="flex items-center justify-between gap-2 pt-1">
                            <button type="submit" class="px-2.5 py-1 rounded bg-nav-charcoal text-white text-[11px] font-semibold hover:bg-crimson cursor-pointer">সেভ</button>
                            <button type="button" onclick="navigator.clipboard?.writeText('{{ url('/img/resize/lead_lg/'.$item->path) }}'); this.textContent='কপি হয়েছে!'" class="text-[11px] text-blue-600 hover:underline cursor-pointer">URL কপি</button>
                            @if (auth()->user()->isEditorialManager())
                                <button type="submit" form="del-media-{{ $item->id }}" class="text-[11px] text-red-600 hover:underline cursor-pointer">মুছুন</button>
                            @endif
                        </div>
                    </form>
                    @if (auth()->user()->isEditorialManager())
                        <form id="del-media-{{ $item->id }}" action="{{ route('admin.media.destroy', $item) }}" method="POST" class="hidden" onsubmit="return confirm('ছবিটি স্থায়ীভাবে মুছে ফেলবেন?')">
                            @csrf @method('DELETE')
                        </form>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
    {{ $media->links() }}
@endsection
