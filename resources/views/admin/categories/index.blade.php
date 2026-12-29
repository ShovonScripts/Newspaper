@extends('layouts.admin')
@section('title', 'বিভাগসমূহ')
@section('header', 'বিভাগ ব্যবস্থাপনা')
@section('content')
    <div class="flex justify-end">
        <a href="{{ route('admin.categories.create') }}" class="px-4 py-2 rounded-md bg-crimson text-white text-sm font-bold hover:bg-crimson-hover">+ নতুন বিভাগ</a>
    </div>
    <div class="rounded-lg border border-line bg-card overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-muted text-xs text-ink-secondary border-b border-line">
                <tr>
                    <th class="px-4 py-3">নাম</th>
                    <th class="px-3 py-3">Slug</th>
                    <th class="px-3 py-3">সংবাদ</th>
                    <th class="px-3 py-3">হোম লেআউট</th>
                    <th class="px-3 py-3">ন্যাভ</th>
                    <th class="px-3 py-3">অবস্থা</th>
                    <th class="px-3 py-3 text-right">অ্যাকশন</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($categories as $cat)
                    <tr class="hover:bg-muted/40">
                        <td class="px-4 py-2.5 font-semibold">{{ $cat->parent_id ? '↳ ' : '' }}{{ $cat->name_bn }}</td>
                        <td class="px-3 py-2.5 text-xs text-ink-secondary">{{ $cat->slug }}</td>
                        <td class="px-3 py-2.5 text-xs">{{ \App\Support\BanglaHelper::toBnDigits($cat->articles_count) }}</td>
                        <td class="px-3 py-2.5 text-xs">{{ $cat->home_layout }} ({{ $cat->home_order }})</td>
                        <td class="px-3 py-2.5 text-xs">
                            <form action="{{ route('admin.categories.toggle', $cat) }}" method="POST" class="inline">
                                @csrf <input type="hidden" name="field" value="show_in_nav">
                                <button type="submit" class="px-2 py-0.5 rounded-full cursor-pointer {{ $cat->show_in_nav ? 'bg-blue-100 text-blue-800' : 'bg-muted text-ink-secondary' }}">
                                    {{ $cat->show_in_nav ? 'হ্যাঁ' : 'না' }}
                                </button>
                            </form>
                        </td>
                        <td class="px-3 py-2.5 text-xs">
                            <form action="{{ route('admin.categories.toggle', $cat) }}" method="POST" class="inline">
                                @csrf <input type="hidden" name="field" value="is_active">
                                <button type="submit" class="px-2 py-0.5 rounded-full cursor-pointer {{ $cat->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
                                    {{ $cat->is_active ? 'সক্রিয়' : 'নিষ্ক্রিয়' }}
                                </button>
                            </form>
                        </td>
                        <td class="px-3 py-2.5 text-right text-xs space-x-2 whitespace-nowrap">
                            <a href="{{ route('admin.categories.edit', $cat) }}" class="text-crimson font-semibold hover:underline">সম্পাদনা</a>
                            <form action="{{ route('admin.categories.destroy', $cat) }}" method="POST" class="inline" onsubmit="return confirm('মুছে ফেলবেন?')">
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
