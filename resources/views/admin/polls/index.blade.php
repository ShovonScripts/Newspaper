@extends('layouts.admin')
@section('title', 'অনলাইন জরিপ')
@section('header', 'অনলাইন জরিপ / পোল ব্যবস্থাপনা')
@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <form action="{{ route('admin.polls.index') }}" method="GET" class="flex items-center gap-2">
            <input type="search" name="q" value="{{ $q }}" placeholder="জরিপের প্রশ্ন খুঁজুন..." class="h-9 w-64 rounded border border-line bg-card px-3 text-sm">
            <button type="submit" class="h-9 px-4 rounded bg-nav-charcoal text-white text-xs font-semibold cursor-pointer">খুঁজুন</button>
        </form>
        <a href="{{ route('admin.polls.create') }}" class="h-9 px-4 inline-flex items-center rounded bg-crimson text-white text-sm font-bold hover:bg-crimson-hover">+ নতুন জরিপ</a>
    </div>

    <div class="rounded-lg border border-line bg-card overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-muted text-xs text-ink-secondary border-b border-line">
                <tr>
                    <th class="px-4 py-3">প্রশ্ন</th>
                    <th class="px-3 py-3">অপশন</th>
                    <th class="px-3 py-3">মোট ভোট</th>
                    <th class="px-3 py-3">শেষ সময়</th>
                    <th class="px-3 py-3">হোমপেজ</th>
                    <th class="px-3 py-3">অবস্থা</th>
                    <th class="px-3 py-3 text-right">অ্যাকশন</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($polls as $poll)
                    <tr>
                        <td class="px-4 py-2.5 max-w-md">
                            <a href="{{ route('admin.polls.edit', $poll) }}" class="font-semibold text-ink hover:text-crimson line-clamp-2">{{ $poll->question }}</a>
                            @if (! $poll->isOpen() && $poll->is_active)
                                <span class="inline-block mt-0.5 text-[10px] px-1.5 py-0.5 rounded bg-amber-500/15 text-amber-700 dark:text-amber-300 font-semibold">সময় সমাপ্ত</span>
                            @endif
                        </td>
                        <td class="px-3 py-2.5 text-xs whitespace-nowrap">{{ \App\Support\BanglaHelper::toBnDigits($poll->options->count()) }}টি</td>
                        <td class="px-3 py-2.5 text-xs font-bold whitespace-nowrap">{{ \App\Support\BanglaHelper::toBnDigits($poll->total_votes) }}</td>
                        <td class="px-3 py-2.5 text-xs text-ink-secondary whitespace-nowrap">
                            {{ $poll->ends_at ? \App\Support\BanglaHelper::formatDateTimeBn($poll->ends_at) : 'সীমাহীন' }}
                        </td>
                        <td class="px-3 py-2.5 text-xs">
                            <form action="{{ route('admin.polls.toggle', $poll) }}" method="POST" class="inline">
                                @csrf
                                <input type="hidden" name="field" value="is_featured">
                                <button type="submit" class="px-2 py-0.5 rounded-full cursor-pointer whitespace-nowrap {{ $poll->is_featured ? 'bg-amber-500 text-white font-semibold' : 'bg-muted border border-line text-ink-secondary' }}">
                                    {{ $poll->is_featured ? 'ফিচার্ড' : 'সাধারণ' }}
                                </button>
                            </form>
                        </td>
                        <td class="px-3 py-2.5 text-xs">
                            <form action="{{ route('admin.polls.toggle', $poll) }}" method="POST" class="inline">
                                @csrf
                                <input type="hidden" name="field" value="is_active">
                                <button type="submit" class="px-2 py-0.5 rounded-full cursor-pointer whitespace-nowrap {{ $poll->is_active ? 'bg-emerald-600 text-white font-semibold' : 'bg-muted border border-line text-ink-secondary' }}">
                                    {{ $poll->is_active ? 'চালু' : 'বন্ধ' }}
                                </button>
                            </form>
                        </td>
                        <td class="px-3 py-2.5 text-right text-xs space-x-2 whitespace-nowrap">
                            <a href="{{ route('admin.polls.edit', $poll) }}" class="text-crimson font-semibold hover:underline">সম্পাদনা</a>
                            <form action="{{ route('admin.polls.destroy', $poll) }}" method="POST" class="inline" onsubmit="return confirm('এই জরিপটি মুছে ফেলবেন?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-red-600 hover:underline cursor-pointer">মুছুন</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-10 text-center text-ink-secondary text-sm">কোনো অনলাইন জরিপ পাওয়া যায়নি।</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $polls->links() }}
@endsection
