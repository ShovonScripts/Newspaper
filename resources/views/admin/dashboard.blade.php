@extends('layouts.admin')

@section('title', 'ড্যাশবোর্ড')
@section('header', 'সম্পাদকীয় ড্যাশবোর্ড')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-ink-secondary">স্বাগতম, {{ auth()->user()->name_bn ?: auth()->user()->name }}। আজকের সংবাদের সারসংক্ষেপ ও ট্রাফিক বিশ্লেষণ নিচে দেখুন।</p>
        <div class="flex flex-wrap gap-2">
            @if (auth()->user()->isEditorialManager())
                <a href="{{ route('admin.articles.breaking') }}" class="px-3.5 py-2 rounded-md border border-line bg-card text-sm font-semibold hover:border-crimson hover:text-crimson">
                    ব্রেকিং ও বিশেষ
                </a>
                <a href="{{ route('admin.articles.leads') }}" class="px-3.5 py-2 rounded-md border border-line bg-card text-sm font-semibold hover:border-crimson hover:text-crimson">
                    লিড অর্ডার
                </a>
            @endif
            <a href="{{ route('admin.articles.create') }}" class="px-4 py-2 rounded-md bg-crimson text-white text-sm font-bold hover:bg-crimson-hover transition-colors">
                + নতুন সংবাদ লিখুন
            </a>
        </div>
    </div>

    {{-- KPI Cards --}}
    <div class="grid grid-cols-2 md:grid-cols-4 xl:grid-cols-7 gap-3">
        <div class="rounded-lg border border-line bg-card p-4 border-l-4 border-l-crimson">
            <p class="text-[11px] text-ink-secondary">আজ প্রকাশিত</p>
            <p class="text-2xl font-bold mt-1">{{ \App\Support\BanglaHelper::toBnDigits($stats['today_published']) }}</p>
        </div>
        <div class="rounded-lg border border-line bg-card p-4 border-l-4 border-l-emerald-600">
            <p class="text-[11px] text-ink-secondary">মোট প্রকাশিত</p>
            <p class="text-2xl font-bold mt-1">{{ \App\Support\BanglaHelper::toBnDigits($stats['total_published']) }}</p>
        </div>
        <div class="rounded-lg border border-line bg-card p-4 border-l-4 border-l-amber-500">
            <p class="text-[11px] text-ink-secondary">খসড়া</p>
            <p class="text-2xl font-bold mt-1">{{ \App\Support\BanglaHelper::toBnDigits($stats['drafts']) }}</p>
        </div>
        <div class="rounded-lg border border-line bg-card p-4 border-l-4 border-l-blue-600">
            <p class="text-[11px] text-ink-secondary">শিডিউলড</p>
            <p class="text-2xl font-bold mt-1">{{ \App\Support\BanglaHelper::toBnDigits($stats['scheduled']) }}</p>
        </div>
        <div class="rounded-lg border border-line bg-card p-4 border-l-4 border-l-purple-600">
            <p class="text-[11px] text-ink-secondary">২৪ ঘণ্টায় পাঠক</p>
            <p class="text-2xl font-bold mt-1">{{ \App\Support\BanglaHelper::toBnDigits($stats['views_24h']) }}</p>
        </div>
        <div class="rounded-lg border border-line bg-card p-4 border-l-4 border-l-orange-500">
            <p class="text-[11px] text-ink-secondary">সক্রিয় ব্রেকিং</p>
            <p class="text-2xl font-bold mt-1">{{ \App\Support\BanglaHelper::toBnDigits($stats['breaking_active']) }}</p>
        </div>
        <div class="rounded-lg border border-line bg-card p-4 border-l-4 border-l-cyan-600 col-span-2 md:col-span-1">
            <p class="text-[11px] text-ink-secondary">মিডিয়া ফাইল</p>
            <p class="text-2xl font-bold mt-1">{{ \App\Support\BanglaHelper::toBnDigits($stats['media_count']) }}</p>
        </div>
    </div>

    {{-- Traffic Chart + Category Breakdown --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 rounded-lg border border-line bg-card p-5">
            <h2 class="text-sm font-bold text-ink mb-4">গত ৭ দিনের পাঠক ট্রাফিক</h2>
            <div class="h-48 flex items-end justify-between gap-2 sm:gap-4 pt-4 border-b border-line">
                @foreach ($trafficSeries as $pt)
                    <div class="flex-1 flex flex-col items-center gap-1.5 h-full justify-end">
                        <span class="text-[10px] font-semibold text-ink-secondary">{{ \App\Support\BanglaHelper::toBnDigits($pt['views']) }}</span>
                        <div class="w-full max-w-[44px] bg-crimson/90 hover:bg-crimson rounded-t transition-all" style="height: {{ $pt['pct'] }}%"></div>
                    </div>
                @endforeach
            </div>
            <div class="flex justify-between gap-2 sm:gap-4 pt-2 text-[11px] text-ink-secondary">
                @foreach ($trafficSeries as $pt)
                    <span class="flex-1 text-center">{{ $pt['label'] }}</span>
                @endforeach
            </div>
        </div>

        <div class="lg:col-span-5 rounded-lg border border-line bg-card p-5">
            <h2 class="text-sm font-bold text-ink mb-3">বিভাগভিত্তিক প্রকাশিত সংবাদ</h2>
            @php $maxCat = max(1, (int) ($categoryBreakdown->max('articles_count') ?? 1)); @endphp
            <ul class="space-y-2.5 text-xs">
                @foreach ($categoryBreakdown as $cat)
                    <li>
                        <div class="flex justify-between mb-1">
                            <span class="font-medium text-ink">{{ $cat->name_bn }}</span>
                            <span class="text-ink-secondary">{{ \App\Support\BanglaHelper::toBnDigits($cat->articles_count) }}টি</span>
                        </div>
                        <div class="h-2 rounded-full bg-muted overflow-hidden">
                            <div class="h-full bg-nav-charcoal dark:bg-crimson rounded-full" style="width: {{ max(4, round(($cat->articles_count / $maxCat) * 100)) }}%"></div>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    {{-- Draft Approval Queue & Scheduled Queue --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 rounded-lg border border-line bg-card overflow-hidden">
            <div class="px-4 py-3 bg-muted border-b border-line flex items-center justify-between">
                <h2 class="text-sm font-bold">খসড়া অনুমোদন কিউ</h2>
                <a href="{{ route('admin.articles.index', ['status' => 'draft']) }}" class="text-xs text-crimson hover:underline">সব দেখুন</a>
            </div>
            <ul class="divide-y divide-line text-sm">
                @forelse ($draftQueue as $draft)
                    <li class="px-4 py-2.5 flex items-center justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <p class="font-medium truncate">{{ $draft->title }}</p>
                            <span class="text-[11px] text-ink-secondary">{{ $draft->category?->name_bn }} · {{ $draft->author?->name_bn ?: 'রিপোর্টার' }}</span>
                        </div>
                        <div class="flex items-center gap-2 text-xs shrink-0">
                            <a href="{{ route('admin.articles.preview', $draft) }}" target="_blank" class="text-ink-secondary hover:text-ink">প্রিভিউ</a>
                            @can('update', $draft)
                                <a href="{{ route('admin.articles.edit', $draft) }}" class="text-crimson font-semibold hover:underline">সম্পাদনা</a>
                            @endcan
                        </div>
                    </li>
                @empty
                    <li class="px-4 py-6 text-center text-xs text-ink-secondary">কোনো খসড়া অপেক্ষমাণ নেই।</li>
                @endforelse
            </ul>
        </div>

        <div class="lg:col-span-5 space-y-6">
            <div class="rounded-lg border border-line bg-card overflow-hidden">
                <div class="px-4 py-3 bg-muted border-b border-line">
                    <h2 class="text-sm font-bold">আসন্ন শিডিউলড সংবাদ</h2>
                </div>
                <ul class="divide-y divide-line text-xs">
                    @forelse ($scheduledQueue as $sched)
                        <li class="px-4 py-2.5">
                            <p class="font-semibold text-ink truncate">{{ $sched->title }}</p>
                            <span class="text-ink-secondary">{{ $sched->published_at ? \App\Support\BanglaHelper::formatDateTimeBn($sched->published_at) : '' }}</span>
                        </li>
                    @empty
                        <li class="px-4 py-4 text-center text-ink-secondary">কোনো শিডিউলড সংবাদ নেই।</li>
                    @endforelse
                </ul>
            </div>

            <div class="rounded-lg border border-line bg-card p-4 text-xs space-y-1.5">
                <h2 class="text-sm font-bold text-ink mb-2">সিস্টেম তথ্য</h2>
                <p class="flex justify-between"><span class="text-ink-secondary">পিএইচপি ভার্সন</span><span class="font-mono">{{ $systemInfo['php_version'] }}</span></p>
                <p class="flex justify-between"><span class="text-ink-secondary">লারাভেল</span><span class="font-mono">{{ $systemInfo['laravel_version'] }}</span></p>
                <p class="flex justify-between"><span class="text-ink-secondary">ক্যাশ ড্রাইভার</span><span class="font-mono">{{ $systemInfo['cache_driver'] }}</span></p>
                <p class="flex justify-between"><span class="text-ink-secondary">ডেটাবেস</span><span class="font-mono">{{ $systemInfo['db_driver'] }}</span></p>
            </div>
        </div>
    </div>

    {{-- Recent Articles & Top 5 Popular --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-8 rounded-lg border border-line bg-card overflow-hidden">
            <div class="px-4 py-3 bg-muted border-b border-line flex items-center justify-between">
                <h2 class="text-sm font-bold">সাম্প্রতিক সংবাদ</h2>
                <a href="{{ route('admin.articles.index') }}" class="text-xs text-crimson hover:underline">সব দেখুন</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs text-ink-secondary border-b border-line">
                        <tr>
                            <th class="px-4 py-2.5">শিরোনাম</th>
                            <th class="px-3 py-2.5">বিভাগ</th>
                            <th class="px-3 py-2.5">স্ট্যাটাস</th>
                            <th class="px-3 py-2.5 text-right">অ্যাকশন</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($recentArticles as $article)
                            <tr class="hover:bg-muted/40">
                                <td class="px-4 py-2.5 font-medium max-w-sm truncate">{{ $article->title }}</td>
                                <td class="px-3 py-2.5 text-xs text-ink-secondary">{{ $article->category?->name_bn }}</td>
                                <td class="px-3 py-2.5 text-xs">
                                    <span class="px-2 py-0.5 rounded-full {{ $article->status === 'published' ? 'bg-emerald-100 text-emerald-800' : ($article->status === 'scheduled' ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800') }}">
                                        {{ \App\Support\BanglaHelper::statusLabelBn($article->status) }}
                                    </span>
                                </td>
                                <td class="px-3 py-2.5 text-right text-xs">
                                    @can('update', $article)
                                        <a href="{{ route('admin.articles.edit', $article) }}" class="text-crimson font-semibold hover:underline">সম্পাদনা</a>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="lg:col-span-4 rounded-lg border border-line bg-card overflow-hidden">
            <div class="px-4 py-3 bg-muted border-b border-line">
                <h2 class="text-sm font-bold">শীর্ষ পঠিত (২৪ ঘণ্টা)</h2>
            </div>
            <ul class="divide-y divide-line text-sm">
                @foreach ($popularArticles as $idx => $art)
                    <li class="px-4 py-3 flex items-start gap-2.5">
                        <span class="w-6 h-6 rounded-full shrink-0 flex items-center justify-center text-xs font-bold {{ $idx === 0 ? 'bg-crimson text-white' : 'bg-muted border border-line' }}">
                            {{ \App\Support\BanglaHelper::toBnDigits($idx + 1) }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="font-medium line-clamp-2 leading-snug">{{ $art->title }}</p>
                            <span class="text-[11px] text-ink-secondary">পাঠক: {{ \App\Support\BanglaHelper::toBnDigits($art->getAttribute('period_views') ?? $art->view_count) }}</span>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
@endsection
