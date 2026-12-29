@extends('layouts.admin')
@section('title', 'ব্যবহারকারী ও রোল')
@section('header', 'ব্যবহারকারী ও রোল ব্যবস্থাপনা')
@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <form action="{{ route('admin.users.index') }}" method="GET" class="flex flex-wrap gap-2 text-xs">
            <input type="search" name="q" value="{{ $q }}" placeholder="নাম বা ই-মেইল..." class="h-9 rounded border border-line bg-card px-3 text-sm">
            <select name="role" class="h-9 rounded border border-line bg-card px-2.5">
                <option value="">সব রোল</option>
                @foreach (['super_admin', 'editor', 'sub_editor', 'reporter'] as $r)
                    <option value="{{ $r }}" @selected($role === $r)>{{ \App\Support\BanglaHelper::roleLabelBn($r) }}</option>
                @endforeach
            </select>
            <button type="submit" class="h-9 px-4 rounded bg-nav-charcoal text-white font-semibold cursor-pointer">ফিল্টার</button>
        </form>
        <a href="{{ route('admin.users.create') }}" class="px-4 py-2 rounded-md bg-crimson text-white text-sm font-bold">+ নতুন ব্যবহারকারী</a>
    </div>
    <div class="rounded-lg border border-line bg-card overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-muted text-xs text-ink-secondary border-b border-line">
                <tr><th class="px-4 py-3">নাম</th><th class="px-3 py-3">ই-মেইল</th><th class="px-3 py-3">রোল</th><th class="px-3 py-3">সংবাদ</th><th class="px-3 py-3">অবস্থা</th><th class="px-3 py-3 text-right">অ্যাকশন</th></tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($users as $u)
                    <tr>
                        <td class="px-4 py-2.5 font-semibold flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-full bg-crimson text-white text-xs font-bold flex items-center justify-center overflow-hidden shrink-0">
                                @if ($u->avatar_path)
                                    <img src="{{ Storage::disk('public')->url($u->avatar_path) }}" alt="" class="w-full h-full object-cover">
                                @else
                                    {{ mb_substr($u->name_bn ?: $u->name, 0, 1) }}
                                @endif
                            </div>
                            <div>{{ $u->name_bn ?: $u->name }}<div class="text-[11px] font-normal text-ink-secondary">{{ $u->designation_bn }}</div></div>
                        </td>
                        <td class="px-3 py-2.5 text-xs">{{ $u->email }}</td>
                        <td class="px-3 py-2.5 text-xs"><span class="px-2 py-0.5 rounded bg-muted border border-line font-semibold">{{ \App\Support\BanglaHelper::roleLabelBn($u->role) }}</span></td>
                        <td class="px-3 py-2.5 text-xs">{{ \App\Support\BanglaHelper::toBnDigits($u->articles_count) }}</td>
                        <td class="px-3 py-2.5 text-xs">
                            @if ($u->id !== auth()->id())
                                <form action="{{ route('admin.users.toggle', $u) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="px-2 py-0.5 rounded-full cursor-pointer {{ $u->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
                                        {{ $u->is_active ? 'সক্রিয়' : 'নিষ্ক্রিয়' }}
                                    </button>
                                </form>
                            @else
                                <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800">সক্রিয়</span>
                            @endif
                        </td>
                        <td class="px-3 py-2.5 text-right text-xs space-x-2 whitespace-nowrap">
                            <a href="{{ route('admin.users.edit', $u) }}" class="text-crimson font-semibold hover:underline">সম্পাদনা</a>
                            @if ($u->id !== auth()->id())
                                <form action="{{ route('admin.users.destroy', $u) }}" method="POST" class="inline" onsubmit="return confirm('মুছে ফেলবেন?')">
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
    {{ $users->links() }}
@endsection
