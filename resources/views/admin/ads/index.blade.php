@extends('layouts.admin')
@section('title', 'বিজ্ঞাপন স্লট')
@section('header', 'বিজ্ঞাপন স্লট ব্যবস্থাপনা')
@section('content')
    <div class="flex justify-end">
        <a href="{{ route('admin.ads.create') }}" class="px-4 py-2 rounded-md bg-crimson text-white text-sm font-bold">+ নতুন স্লট</a>
    </div>
    <div class="rounded-lg border border-line bg-card overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-muted text-xs text-ink-secondary border-b border-line">
                <tr>
                    <th class="px-4 py-3">Key</th>
                    <th class="px-3 py-3">লেবেল</th>
                    <th class="px-3 py-3">ধরন</th>
                    <th class="px-3 py-3">ডিভাইস</th>
                    <th class="px-3 py-3">অবস্থা</th>
                    <th class="px-3 py-3 text-right">অ্যাকশন</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($ads as $ad)
                    @php $canManage = $ad->type !== 'script' || auth()->user()->hasRole('super_admin'); @endphp
                    <tr>
                        <td class="px-4 py-2.5 text-xs font-mono">{{ $ad->slot_key }}</td>
                        <td class="px-3 py-2.5 font-medium">{{ $ad->label }}</td>
                        <td class="px-3 py-2.5 text-xs">{{ $ad->type }}</td>
                        <td class="px-3 py-2.5 text-xs">{{ $ad->device }}</td>
                        <td class="px-3 py-2.5 text-xs">
                            @if ($canManage)
                                <form action="{{ route('admin.ads.toggle', $ad) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="px-2 py-0.5 rounded-full cursor-pointer {{ $ad->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-muted text-ink-secondary' }}">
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
                                <form action="{{ route('admin.ads.destroy', $ad) }}" method="POST" class="inline" onsubmit="return confirm('মুছে ফেলবেন?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:underline cursor-pointer">মুছুন</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
