@extends('layouts.admin')
@section('title', 'স্ট্যাটিক পেজ')
@section('header', 'স্ট্যাটিক পেজ ব্যবস্থাপনা')
@section('content')
    <div class="flex justify-end">
        <a href="{{ route('admin.pages.create') }}" class="px-4 py-2 rounded-md bg-crimson text-white text-sm font-bold">+ নতুন পেজ</a>
    </div>
    <div class="rounded-lg border border-line bg-card overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-muted text-xs text-ink-secondary border-b border-line">
                <tr><th class="px-4 py-3">শিরোনাম</th><th class="px-3 py-3">Slug</th><th class="px-3 py-3">অবস্থা</th><th class="px-3 py-3 text-right">অ্যাকশন</th></tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($pages as $page)
                    <tr>
                        <td class="px-4 py-2.5 font-semibold">{{ $page->title_bn }}</td>
                        <td class="px-3 py-2.5 text-xs text-ink-secondary">/page/{{ $page->slug }}</td>
                        <td class="px-3 py-2.5 text-xs">
                            <form action="{{ route('admin.pages.toggle', $page) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="px-2 py-0.5 rounded-full cursor-pointer {{ $page->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-muted text-ink-secondary' }}">
                                    {{ $page->is_active ? 'সক্রিয়' : 'নিষ্ক্রিয়' }}
                                </button>
                            </form>
                        </td>
                        <td class="px-3 py-2.5 text-right text-xs space-x-2 whitespace-nowrap">
                            <a href="/page/{{ $page->slug }}" target="_blank" class="text-ink-secondary hover:text-ink">দেখুন</a>
                            <a href="{{ route('admin.pages.edit', $page) }}" class="text-crimson font-semibold hover:underline">সম্পাদনা</a>
                            <form action="{{ route('admin.pages.destroy', $page) }}" method="POST" class="inline" onsubmit="return confirm('মুছে ফেলবেন?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-red-600 hover:underline cursor-pointer">মুছুন</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
