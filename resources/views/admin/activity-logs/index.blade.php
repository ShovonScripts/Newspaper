@extends('layouts.admin')
@section('title', 'অ্যাক্টিভিটি লগ')
@section('header', 'অ্যাডমিন অ্যাক্টিভিটি ও অডিট লগ')
@section('content')
    <form action="{{ route('admin.activity-logs.index') }}" method="GET" class="p-3 rounded-lg border border-line bg-card flex flex-wrap gap-2 items-center text-xs">
        <input type="search" name="q" value="{{ $q }}" placeholder="বিবরণ খুঁজুন..." class="h-9 flex-1 min-w-[180px] rounded border border-line bg-surface px-3 text-sm">
        <select name="user_id" class="h-9 rounded border border-line bg-surface px-2.5">
            <option value="">সব ব্যবহারকারী</option>
            @foreach ($users as $u)
                <option value="{{ $u->id }}" @selected($userId === $u->id)>{{ $u->name_bn ?: $u->name }}</option>
            @endforeach
        </select>
        <select name="action" class="h-9 rounded border border-line bg-surface px-2.5">
            <option value="">সব অ্যাকশন</option>
            @foreach ($actions as $act)
                <option value="{{ $act }}" @selected($action === $act)>{{ $act }}</option>
            @endforeach
        </select>
        <button type="submit" class="h-9 px-4 rounded bg-nav-charcoal text-white font-semibold cursor-pointer">ফিল্টার</button>
    </form>

    <div class="rounded-lg border border-line bg-card overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-muted text-xs text-ink-secondary border-b border-line">
                <tr>
                    <th class="px-4 py-3">সময়</th>
                    <th class="px-3 py-3">ব্যবহারকারী</th>
                    <th class="px-3 py-3">অ্যাকশন</th>
                    <th class="px-3 py-3">বিবরণ</th>
                    <th class="px-3 py-3">IP</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($logs as $log)
                    <tr class="hover:bg-muted/40">
                        <td class="px-4 py-2.5 text-xs whitespace-nowrap text-ink-secondary">
                            {{ $log->created_at ? \App\Support\BanglaHelper::formatDateTimeBn($log->created_at) : '' }}
                        </td>
                        <td class="px-3 py-2.5 text-xs font-semibold whitespace-nowrap">
                            {{ $log->user ? ($log->user->name_bn ?: $log->user->name) : 'সিস্টেম' }}
                        </td>
                        <td class="px-3 py-2.5 text-xs font-mono">{{ $log->action }}</td>
                        <td class="px-3 py-2.5 text-xs">{{ $log->description }}</td>
                        <td class="px-3 py-2.5 text-xs font-mono text-ink-secondary">{{ $log->ip_address }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-ink-secondary">কোনো অ্যাক্টিভিটি লগ পাওয়া যায়নি।</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $logs->links() }}
@endsection
