@extends('layouts.admin')

@section('title', 'সংবাদসমূহ')
@section('header', 'সংবাদ ব্যবস্থাপনা')

@section('content')
    @php
        $isManager = auth()->user()->isEditorialManager();
        $isSuper = auth()->user()->hasRole('super_admin');
    @endphp

    {{-- Status Tabs --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap gap-1.5 text-xs font-semibold">
            <a href="{{ route('admin.articles.index') }}" class="px-3 py-1.5 rounded-full border {{ !$filters['trashed'] && $filters['status'] === '' ? 'bg-crimson text-white border-crimson' : 'bg-card border-line text-ink hover:border-crimson' }}">
                সব ({{ \App\Support\BanglaHelper::toBnDigits($counts['all']) }})
            </a>
            <a href="{{ route('admin.articles.index', ['status' => 'published']) }}" class="px-3 py-1.5 rounded-full border {{ !$filters['trashed'] && $filters['status'] === 'published' ? 'bg-crimson text-white border-crimson' : 'bg-card border-line text-ink hover:border-crimson' }}">
                প্রকাশিত ({{ \App\Support\BanglaHelper::toBnDigits($counts['published']) }})
            </a>
            <a href="{{ route('admin.articles.index', ['status' => 'draft']) }}" class="px-3 py-1.5 rounded-full border {{ !$filters['trashed'] && $filters['status'] === 'draft' ? 'bg-crimson text-white border-crimson' : 'bg-card border-line text-ink hover:border-crimson' }}">
                খসড়া ({{ \App\Support\BanglaHelper::toBnDigits($counts['draft']) }})
            </a>
            <a href="{{ route('admin.articles.index', ['status' => 'scheduled']) }}" class="px-3 py-1.5 rounded-full border {{ !$filters['trashed'] && $filters['status'] === 'scheduled' ? 'bg-crimson text-white border-crimson' : 'bg-card border-line text-ink hover:border-crimson' }}">
                শিডিউলড ({{ \App\Support\BanglaHelper::toBnDigits($counts['scheduled']) }})
            </a>
            <a href="{{ route('admin.articles.index', ['trashed' => 1]) }}" class="px-3 py-1.5 rounded-full border {{ $filters['trashed'] ? 'bg-nav-charcoal text-white border-nav-charcoal' : 'bg-card border-line text-ink-secondary hover:border-crimson' }}">
                ট্র্যাশ ({{ \App\Support\BanglaHelper::toBnDigits($counts['trashed']) }})
            </a>
        </div>

        <a href="{{ route('admin.articles.create') }}" class="px-4 py-2 rounded-md bg-crimson text-white text-sm font-bold hover:bg-crimson-hover">
            + নতুন সংবাদ
        </a>
    </div>

    {{-- Filters --}}
    <form action="{{ route('admin.articles.index') }}" method="GET" class="p-3 rounded-lg border border-line bg-card flex flex-wrap items-center gap-2 text-xs">
        @if ($filters['trashed']) <input type="hidden" name="trashed" value="1"> @endif
        <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="শিরোনাম খুঁজুন..." class="h-9 flex-1 min-w-[180px] rounded border border-line bg-surface px-3 text-sm">
        <select name="category_id" class="h-9 rounded border border-line bg-surface px-2.5">
            <option value="">সব বিভাগ</option>
            @foreach ($categories as $cat)
                <option value="{{ $cat->id }}" @selected($filters['categoryId'] === $cat->id)>{{ $cat->name_bn }}</option>
            @endforeach
        </select>
        <select name="author_id" class="h-9 rounded border border-line bg-surface px-2.5">
            <option value="">সব লেখক</option>
            @foreach ($authors as $au)
                <option value="{{ $au->id }}" @selected($filters['authorId'] === $au->id)>{{ $au->name_bn ?: $au->name }}</option>
            @endforeach
        </select>
        <select name="flag" class="h-9 rounded border border-line bg-surface px-2.5">
            <option value="">সব ফ্ল্যাগ</option>
            <option value="lead" @selected($filters['flag'] === 'lead')>লিড সংবাদ</option>
            <option value="breaking" @selected($filters['flag'] === 'breaking')>ব্রেকিং</option>
            <option value="special" @selected($filters['flag'] === 'special')>বিশেষ আয়োজন</option>
        </select>
        <select name="sort" class="h-9 rounded border border-line bg-surface px-2.5">
            <option value="latest" @selected($filters['sort'] === 'latest')>নতুন প্রথমে</option>
            <option value="views" @selected($filters['sort'] === 'views')>বেশি পঠিত</option>
            <option value="seo_low" @selected($filters['sort'] === 'seo_low')>কম SEO স্কোর</option>
            <option value="seo_high" @selected($filters['sort'] === 'seo_high')>সেরা SEO স্কোর</option>
        </select>
        <button type="submit" class="h-9 px-4 rounded bg-nav-charcoal text-white font-semibold cursor-pointer">ফিল্টার</button>
        <a href="{{ route('admin.articles.index') }}" class="h-9 px-3 rounded border border-line inline-flex items-center hover:border-crimson">রিসেট</a>
    </form>

    {{-- Bulk Action Form --}}
    @if ($isManager && !$filters['trashed'])
        <form id="bulk-form" action="{{ route('admin.articles.bulk') }}" method="POST" class="flex flex-wrap items-center gap-2 text-xs">
            @csrf
            <select name="action" required class="h-8 rounded border border-line bg-card px-2.5">
                <option value="">বাল্ক অ্যাকশন নির্বাচন...</option>
                <option value="publish">প্রকাশ করুন</option>
                <option value="draft">খসড়ায় নিন</option>
                <option value="archive">আর্কাইভ করুন</option>
                <option value="trash">ট্র্যাশে পাঠান</option>
            </select>
            <button type="submit" onclick="return confirm('নির্বাচিত সংবাদগুলোতে এই অ্যাকশন প্রয়োগ করবেন?')" class="h-8 px-3 rounded bg-nav-charcoal text-white font-semibold hover:bg-crimson cursor-pointer">
                প্রয়োগ করুন
            </button>
        </form>
    @endif

    <div class="rounded-lg border border-line bg-card overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-muted text-xs text-ink-secondary border-b border-line">
                <tr>
                    @if ($isManager && !$filters['trashed'])
                        <th class="px-3 py-3 w-8"><input type="checkbox" onclick="document.querySelectorAll('.bulk-cb').forEach(c => c.checked = this.checked)" class="accent-crimson"></th>
                    @endif
                    <th class="px-3 py-3">ছবি</th>
                    <th class="px-3 py-3">শিরোনাম</th>
                    <th class="px-3 py-3">বিভাগ</th>
                    <th class="px-3 py-3">SEO</th>
                    <th class="px-3 py-3">পাঠক</th>
                    <th class="px-3 py-3">ফ্ল্যাগ ও টগল</th>
                    <th class="px-3 py-3">স্ট্যাটাস</th>
                    <th class="px-3 py-3 text-right">অ্যাকশন</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($articles as $article)
                    @php
                        $thumb = $article->featuredImage?->path
                            ? "/img/resize/thumb_sm/{$article->featuredImage->path}"
                            : '/images/placeholder-16x9.jpg';
                    @endphp
                    <tr class="hover:bg-muted/40">
                        @if ($isManager && !$filters['trashed'])
                            <td class="px-3 py-2.5"><input form="bulk-form" type="checkbox" name="ids[]" value="{{ $article->id }}" class="bulk-cb accent-crimson"></td>
                        @endif
                        <td class="px-3 py-2">
                            <img src="{{ $thumb }}" alt="" class="w-16 h-9 object-cover rounded bg-muted">
                        </td>
                        <td class="px-3 py-2.5 font-medium max-w-sm">
                            <p class="line-clamp-2 leading-snug">{{ $article->title }}</p>
                            <span class="text-[11px] text-ink-secondary">#{{ $article->id }} · {{ $article->author?->name_bn ?: $article->reporter_name }}</span>
                        </td>
                        <td class="px-3 py-2.5 text-xs whitespace-nowrap">{{ $article->category?->name_bn }}</td>
                        <td class="px-3 py-2.5 text-xs whitespace-nowrap">
                            @php
                                $seoScore = (int) ($article->seo_score ?? 0);
                                $seoBadge = $seoScore >= 80
                                    ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300'
                                    : ($seoScore >= 55
                                        ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300'
                                        : 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300');
                            @endphp
                            <span class="px-2 py-0.5 rounded-full font-bold {{ $seoBadge }}" title="SEO স্কোর {{ $seoScore }}/100">
                                {{ \App\Support\BanglaHelper::toBnDigits($seoScore) }}
                            </span>
                        </td>
                        <td class="px-3 py-2.5 text-xs whitespace-nowrap">{{ \App\Support\BanglaHelper::toBnDigits($article->view_count) }}</td>
                        <td class="px-3 py-2.5 text-[11px] whitespace-nowrap space-x-1">
                            @if ($article->is_lead)
                                <span class="px-1.5 py-0.5 rounded bg-crimson text-white">লিড {{ \App\Support\BanglaHelper::toBnDigits($article->lead_position) }}</span>
                            @endif
                            @if (!$filters['trashed'] && $isManager)
                                <form action="{{ route('admin.articles.toggle', $article) }}" method="POST" class="inline">
                                    @csrf
                                    <input type="hidden" name="field" value="is_breaking">
                                    <button type="submit" class="px-1.5 py-0.5 rounded border cursor-pointer {{ $article->is_breaking ? 'bg-amber-500 text-white border-amber-500' : 'border-line text-ink-secondary hover:border-amber-500' }}">
                                        ব্রেকিং
                                    </button>
                                </form>
                                <form action="{{ route('admin.articles.toggle', $article) }}" method="POST" class="inline">
                                    @csrf
                                    <input type="hidden" name="field" value="is_special">
                                    <button type="submit" class="px-1.5 py-0.5 rounded border cursor-pointer {{ $article->is_special ? 'bg-purple-600 text-white border-purple-600' : 'border-line text-ink-secondary hover:border-purple-600' }}">
                                        বিশেষ
                                    </button>
                                </form>
                            @endif
                        </td>
                        <td class="px-3 py-2.5 text-xs whitespace-nowrap">
                            @if (!$filters['trashed'] && $isManager)
                                <form action="{{ route('admin.articles.toggle', $article) }}" method="POST" class="inline">
                                    @csrf
                                    <input type="hidden" name="field" value="status">
                                    <button type="submit" class="px-2 py-0.5 rounded-full cursor-pointer {{ $article->status === 'published' ? 'bg-emerald-100 text-emerald-800' : ($article->status === 'scheduled' ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800') }}">
                                        {{ \App\Support\BanglaHelper::statusLabelBn($article->status) }}
                                    </button>
                                </form>
                            @else
                                <span class="px-2 py-0.5 rounded-full bg-muted">{{ \App\Support\BanglaHelper::statusLabelBn($filters['trashed'] ? 'trashed' : $article->status) }}</span>
                            @endif
                        </td>
                        <td class="px-3 py-2.5 text-right text-xs whitespace-nowrap space-x-2">
                            @if ($filters['trashed'])
                                @if ($isManager)
                                    <form action="{{ route('admin.articles.restore', $article->id) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="text-emerald-700 font-semibold hover:underline cursor-pointer">পুনরুদ্ধার</button>
                                    </form>
                                @endif
                                @if ($isSuper)
                                    <form action="{{ route('admin.articles.force-delete', $article->id) }}" method="POST" class="inline" onsubmit="return confirm('স্থায়ীভাবে মুছে ফেললে আর ফেরত পাওয়া যাবে না! নিশ্চিত?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-red-600 font-semibold hover:underline cursor-pointer">স্থায়ী মুছুন</button>
                                    </form>
                                @endif
                            @else
                                @if ($article->status === 'published')
                                    <a href="{{ $article->url }}" target="_blank" class="text-ink-secondary hover:text-ink">দেখুন</a>
                                @else
                                    <a href="{{ route('admin.articles.preview', $article) }}" target="_blank" class="text-ink-secondary hover:text-ink">প্রিভিউ</a>
                                @endif
                                @can('update', $article)
                                    <a href="{{ route('admin.articles.edit', $article) }}" class="text-crimson font-semibold hover:underline">সম্পাদনা</a>
                                @endcan
                                @if ($isManager)
                                    <form action="{{ route('admin.articles.duplicate', $article) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="text-blue-600 hover:underline cursor-pointer">কপি</button>
                                    </form>
                                @endif
                                @can('delete', $article)
                                    <form action="{{ route('admin.articles.destroy', $article) }}" method="POST" class="inline" onsubmit="return confirm('সংবাদটি ট্র্যাশে পাঠাবেন?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:underline cursor-pointer">মুছুন</button>
                                    </form>
                                @endcan
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="px-4 py-8 text-center text-ink-secondary">কোনো সংবাদ পাওয়া যায়নি।</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $articles->links() }}
@endsection
