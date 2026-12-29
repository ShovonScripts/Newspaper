@extends('layouts.admin')
@section('title', 'ছবিঘর (ফটো গ্যালারি)')
@section('header', 'ছবিঘর — ফটো গ্যালারি ব্যবস্থাপনা')
@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <form action="{{ route('admin.galleries.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
            <input type="search" name="q" value="{{ $q }}" placeholder="গ্যালারির শিরোনাম..." class="h-9 w-56 rounded border border-line bg-card px-3 text-sm">
            <select name="status" class="h-9 rounded border border-line bg-card px-2.5 text-sm">
                <option value="">সব অবস্থা</option>
                <option value="published" @selected($status === 'published')>প্রকাশিত</option>
                <option value="draft" @selected($status === 'draft')>খসড়া</option>
            </select>
            <button type="submit" class="h-9 px-4 rounded bg-nav-charcoal text-white text-xs font-semibold cursor-pointer">ফিল্টার</button>
        </form>
        <a href="{{ route('admin.galleries.create') }}" class="h-9 px-4 inline-flex items-center rounded bg-crimson text-white text-sm font-bold hover:bg-crimson-hover">+ নতুন গ্যালারি</a>
    </div>

    <div class="rounded-lg border border-line bg-card overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-muted text-xs text-ink-secondary border-b border-line">
                <tr>
                    <th class="px-4 py-3">অ্যালবাম</th>
                    <th class="px-3 py-3">বিভাগ</th>
                    <th class="px-3 py-3">ছবি</th>
                    <th class="px-3 py-3">পাঠক</th>
                    <th class="px-3 py-3">ফিচার্ড</th>
                    <th class="px-3 py-3">অবস্থা</th>
                    <th class="px-3 py-3 text-right">অ্যাকশন</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($galleries as $gal)
                    <tr>
                        <td class="px-4 py-2.5">
                            <div class="flex items-center gap-3">
                                <div class="w-16 aspect-video rounded overflow-hidden bg-muted shrink-0">
                                    @if ($gal->cover_path)
                                        <img src="{{ url('/img/resize/thumb_sm/'.ltrim($gal->cover_path, '/')) }}" alt="" class="w-full h-full object-cover">
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <a href="{{ route('admin.galleries.edit', $gal) }}" class="font-semibold text-ink hover:text-crimson line-clamp-1">{{ $gal->title }}</a>
                                    @if ($gal->photographer_name)
                                        <p class="text-[11px] text-ink-secondary">{{ $gal->photographer_name }}</p>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="px-3 py-2.5 text-xs text-ink-secondary whitespace-nowrap">{{ $gal->category?->name_bn ?? '—' }}</td>
                        <td class="px-3 py-2.5 text-xs whitespace-nowrap">{{ \App\Support\BanglaHelper::toBnDigits($gal->items_count) }}টি</td>
                        <td class="px-3 py-2.5 text-xs whitespace-nowrap">{{ \App\Support\BanglaHelper::toBnDigits($gal->view_count) }}</td>
                        <td class="px-3 py-2.5 text-xs">
                            <form action="{{ route('admin.galleries.toggle', $gal) }}" method="POST" class="inline">
                                @csrf
                                <input type="hidden" name="field" value="is_featured">
                                <button type="submit" class="px-2 py-0.5 rounded-full cursor-pointer whitespace-nowrap {{ $gal->is_featured ? 'bg-amber-500 text-white font-semibold' : 'bg-muted border border-line text-ink-secondary' }}">
                                    {{ $gal->is_featured ? 'ফিচার্ড' : 'সাধারণ' }}
                                </button>
                            </form>
                        </td>
                        <td class="px-3 py-2.5 text-xs">
                            <form action="{{ route('admin.galleries.toggle', $gal) }}" method="POST" class="inline">
                                @csrf
                                <input type="hidden" name="field" value="status">
                                <button type="submit" class="px-2 py-0.5 rounded-full cursor-pointer whitespace-nowrap {{ $gal->status === 'published' ? 'bg-emerald-600 text-white font-semibold' : 'bg-muted border border-line text-ink-secondary' }}">
                                    {{ $gal->status === 'published' ? 'প্রকাশিত' : 'খসড়া' }}
                                </button>
                            </form>
                        </td>
                        <td class="px-3 py-2.5 text-right text-xs space-x-2 whitespace-nowrap">
                            @if ($gal->status === 'published')
                                <a href="/photo/{{ $gal->id }}" target="_blank" class="text-ink-secondary hover:text-crimson">দেখুন ↗</a>
                            @endif
                            <a href="{{ route('admin.galleries.edit', $gal) }}" class="text-crimson font-semibold hover:underline">সম্পাদনা</a>
                            <form action="{{ route('admin.galleries.destroy', $gal) }}" method="POST" class="inline" onsubmit="return confirm('এই গ্যালারিটি মুছে ফেলবেন?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-red-600 hover:underline cursor-pointer">মুছুন</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-10 text-center text-ink-secondary text-sm">কোনো ফটো গ্যালারি পাওয়া যায়নি।</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $galleries->links() }}
@endsection
