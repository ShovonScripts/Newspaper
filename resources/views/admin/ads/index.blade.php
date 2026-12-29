@extends('layouts.admin')
@section('title', 'বিজ্ঞাপন ব্যবস্থাপনা')
@section('header', 'বিজ্ঞাপন স্লট ও ক্যাম্পেইন ব্যবস্থাপনা')
@section('content')
    {{-- KPI Cards --}}
    <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
        <div class="rounded-lg border border-line bg-card p-4 border-l-4 border-l-nav-charcoal">
            <p class="text-[11px] text-ink-secondary">মোট স্লট</p>
            <p class="text-2xl font-bold mt-1">{{ \App\Support\BanglaHelper::toBnDigits($stats['total']) }}</p>
        </div>
        <div class="rounded-lg border border-line bg-card p-4 border-l-4 border-l-emerald-600">
            <p class="text-[11px] text-ink-secondary">সক্রিয় বিজ্ঞাপন</p>
            <p class="text-2xl font-bold mt-1">{{ \App\Support\BanglaHelper::toBnDigits($stats['active']) }}</p>
        </div>
        <div class="rounded-lg border border-line bg-card p-4 border-l-4 border-l-blue-600">
            <p class="text-[11px] text-ink-secondary">মোট ইমপ্রেশন</p>
            <p class="text-2xl font-bold mt-1">{{ \App\Support\BanglaHelper::toBnDigits($stats['impressions']) }}</p>
        </div>
        <div class="rounded-lg border border-line bg-card p-4 border-l-4 border-l-crimson">
            <p class="text-[11px] text-ink-secondary">মোট ক্লিক</p>
            <p class="text-2xl font-bold mt-1">{{ \App\Support\BanglaHelper::toBnDigits($stats['clicks']) }}</p>
        </div>
        <div class="rounded-lg border border-line bg-card p-4 border-l-4 border-l-amber-500 col-span-2 md:col-span-1">
            <p class="text-[11px] text-ink-secondary">গড় CTR</p>
            <p class="text-2xl font-bold mt-1">{{ \App\Support\BanglaHelper::toBnDigits($stats['avg_ctr']) }}%</p>
        </div>
    </div>

    {{-- Format Filter Pills & Actions --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap gap-1.5 text-xs font-semibold">
            <a href="{{ route('admin.ads.index') }}" class="px-3 py-1.5 rounded-full border {{ $format === '' ? 'bg-crimson text-white border-crimson' : 'bg-card border-line text-ink hover:border-crimson' }}">
                সব ধরন
            </a>
            @foreach ($formats as $fmt)
                <a href="{{ route('admin.ads.index', ['format' => $fmt]) }}" class="px-3 py-1.5 rounded-full border {{ $format === $fmt ? 'bg-crimson text-white border-crimson' : 'bg-card border-line text-ink hover:border-crimson' }}">
                    {{ \App\Support\BanglaHelper::adFormatLabelBn($fmt) }}
                </a>
            @endforeach
        </div>

        <a href="{{ route('admin.ads.create') }}" class="px-4 py-2 rounded-md bg-crimson text-white text-sm font-bold hover:bg-crimson-hover">
            + নতুন বিজ্ঞাপন স্লট
        </a>
    </div>

    {{-- Search --}}
    <form action="{{ route('admin.ads.index') }}" method="GET" class="flex flex-wrap gap-2 items-center text-xs">
        @if ($format !== '') <input type="hidden" name="format" value="{{ $format }}"> @endif
        <input type="search" name="q" value="{{ $q }}" placeholder="স্লট কি, লেবেল বা স্পন্সরের নাম..." class="h-9 flex-1 max-w-sm rounded border border-line bg-card px-3 text-sm">
        <button type="submit" class="h-9 px-4 rounded bg-nav-charcoal text-white font-semibold cursor-pointer">খুঁজুন</button>
    </form>

    <div class="rounded-lg border border-line bg-card overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-muted text-xs text-ink-secondary border-b border-line">
                <tr>
                    <th class="px-4 py-3">প্রিভিউ ও স্লট</th>
                    <th class="px-3 py-3">ফরম্যাট</th>
                    <th class="px-3 py-3">ডিভাইস / বিভাগ</th>
                    <th class="px-3 py-3">ইমপ্রেশন / ক্লিক</th>
                    <th class="px-3 py-3">সময়সূচি</th>
                    <th class="px-3 py-3">অবস্থা</th>
                    <th class="px-3 py-3 text-right">অ্যাকশন</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($ads as $ad)
                    @php
                        $canManage = $ad->type !== 'script' || auth()->user()->hasRole('super_admin');
                        $sched = $ad->schedule_status;
                    @endphp
                    <tr class="hover:bg-muted/40">
                        <td class="px-4 py-2.5">
                            <div class="flex items-center gap-3">
                                <div class="w-16 h-10 rounded overflow-hidden bg-muted border border-line shrink-0 flex items-center justify-center text-[10px] text-ink-secondary">
                                    @if ($ad->image_path)
                                        <img src="{{ Storage::disk('public')->url($ad->image_path) }}" alt="" class="w-full h-full object-cover">
                                    @elseif ($ad->type === 'script')
                                        JS/HTML
                                    @else
                                        খালি
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <p class="font-semibold text-ink line-clamp-1">{{ $ad->label }}</p>
                                    <p class="text-[11px] font-mono text-ink-secondary">
                                        {{ $ad->slot_key }}
                                        @if ($ad->sponsor_name) · <span class="font-sans text-crimson">{{ $ad->sponsor_name }}</span> @endif
                                    </p>
                                </div>
                            </div>
                        </td>
                        <td class="px-3 py-2.5 text-xs whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded bg-muted border border-line font-semibold">
                                {{ \App\Support\BanglaHelper::adFormatLabelBn($ad->format) }}
                            </span>
                            <div class="text-[10px] text-ink-secondary mt-0.5">{{ \App\Support\BanglaHelper::adTypeLabelBn($ad->type) }}</div>
                        </td>
                        <td class="px-3 py-2.5 text-xs whitespace-nowrap">
                            <div>{{ \App\Support\BanglaHelper::deviceLabelBn($ad->device) }}</div>
                            <div class="text-[10px] text-ink-secondary">{{ $ad->category?->name_bn ?? 'সকল বিভাগ' }}</div>
                        </td>
                        <td class="px-3 py-2.5 text-xs whitespace-nowrap">
                            <div>{{ \App\Support\BanglaHelper::toBnDigits($ad->impressions_count) }} / <strong>{{ \App\Support\BanglaHelper::toBnDigits($ad->clicks_count) }}</strong></div>
                            <div class="text-[10px] text-ink-secondary">CTR: {{ \App\Support\BanglaHelper::toBnDigits($ad->ctr) }}%</div>
                        </td>
                        <td class="px-3 py-2.5 text-xs whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded-full {{ $sched === 'running' ? 'bg-emerald-100 text-emerald-800' : ($sched === 'upcoming' ? 'bg-blue-100 text-blue-800' : ($sched === 'expired' ? 'bg-red-100 text-red-800' : 'bg-muted text-ink-secondary')) }}">
                                {{ \App\Support\BanglaHelper::adScheduleLabelBn($sched) }}
                            </span>
                        </td>
                        <td class="px-3 py-2.5 text-xs whitespace-nowrap">
                            @if ($canManage)
                                <form action="{{ route('admin.ads.toggle', $ad) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-0.5 rounded-full cursor-pointer {{ $ad->is_active ? 'bg-emerald-600 text-white font-semibold' : 'bg-muted border border-line text-ink-secondary' }}">
                                        {{ $ad->is_active ? 'সক্রিয়' : 'নিষ্ক্রিয়' }}
                                    </button>
                                </form>
                            @else
                                {{ $ad->is_active ? 'সক্রিয়' : 'নিষ্ক্রিয়' }}
                            @endif
                        </td>
                        <td class="px-3 py-2.5 text-right text-xs space-x-2 whitespace-nowrap">
                            @if ($canManage)
                                <a href="{{ route('admin.ads.edit', $ad) }}" class="text-crimson font-semibold hover:underline">সম্পাদনা</a>
                                @if ($ad->impressions_count > 0 || $ad->clicks_count > 0)
                                    <form action="{{ route('admin.ads.reset-stats', $ad) }}" method="POST" class="inline" onsubmit="return confirm('ইমপ্রেশন ও ক্লিক পরিসংখ্যান রিসেট করবেন?')">
                                        @csrf
                                        <button type="submit" class="text-blue-600 hover:underline cursor-pointer">রিসেট</button>
                                    </form>
                                @endif
                                <form action="{{ route('admin.ads.destroy', $ad) }}" method="POST" class="inline" onsubmit="return confirm('মুছে ফেলবেন?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:underline cursor-pointer">মুছুন</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-10 text-center text-ink-secondary">কোনো বিজ্ঞাপন স্লট পাওয়া যায়নি।</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
