<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\ArticleRevision;
use App\Models\Category;
use App\Models\District;
use App\Models\Media;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\ArticleService;
use App\Services\IndexNowService;
use App\Services\SeoAnalyzerService;
use App\Services\SeoSchemaService;
use App\Support\ActivityLogger;
use App\Support\BanglaHelper;
use App\Support\CacheKeys;
use App\Support\HtmlSanitizer;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ArticleController extends Controller
{
    public function __construct(
        private readonly HtmlSanitizer $sanitizer,
        private readonly ArticleService $articleService,
        private readonly SeoSchemaService $seoSchemaService,
        private readonly SeoAnalyzerService $seoAnalyzer,
        private readonly IndexNowService $indexNow
    ) {}

    public function index(Request $request): View
    {
        $status = trim((string) $request->query('status', ''));
        $categoryId = (int) $request->query('category_id', 0);
        $authorId = (int) $request->query('author_id', 0);
        $flag = trim((string) $request->query('flag', ''));
        $sort = trim((string) $request->query('sort', 'latest'));
        $trashed = $request->boolean('trashed');
        $q = trim((string) $request->query('q', ''));

        $query = $trashed ? Article::onlyTrashed() : Article::query();

        $articles = $query
            ->cardColumns()
            ->with(['category:id,name_bn,slug', 'subcategory:id,name_bn,slug', 'author:id,name,name_bn', 'featuredImage:id,path,alt_text'])
            ->when(! $trashed && $status !== '', fn ($qb) => $qb->where('status', $status))
            ->when($categoryId > 0, fn ($qb) => $qb->where('category_id', $categoryId))
            ->when($authorId > 0, fn ($qb) => $qb->where('author_id', $authorId))
            ->when($flag === 'lead', fn ($qb) => $qb->where('is_lead', true))
            ->when($flag === 'breaking', fn ($qb) => $qb->where('is_breaking', true))
            ->when($flag === 'special', fn ($qb) => $qb->where('is_special', true))
            ->when($q !== '', fn ($qb) => $qb->where('title', 'like', "%{$q}%"))
            ->when($sort === 'views', fn ($qb) => $qb->orderByDesc('view_count'))
            ->when($sort === 'seo_low', fn ($qb) => $qb->orderBy('seo_score')->orderByDesc('id'))
            ->when($sort === 'seo_high', fn ($qb) => $qb->orderByDesc('seo_score')->orderByDesc('id'))
            ->when(! in_array($sort, ['views', 'seo_low', 'seo_high'], true), fn ($qb) => $qb->orderByDesc('id'))
            ->paginate(20)
            ->withQueryString();

        $statusAgg = Article::query()
            ->selectRaw(
                'COUNT(*) as total_all, '.
                "SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END) as published_cnt, ".
                "SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft_cnt, ".
                "SUM(CASE WHEN status = 'scheduled' THEN 1 ELSE 0 END) as scheduled_cnt"
            )
            ->first();

        $counts = [
            'all' => (int) ($statusAgg?->total_all ?? 0),
            'published' => (int) ($statusAgg?->published_cnt ?? 0),
            'draft' => (int) ($statusAgg?->draft_cnt ?? 0),
            'scheduled' => (int) ($statusAgg?->scheduled_cnt ?? 0),
            'trashed' => Article::onlyTrashed()->count(),
        ];

        $categories = Category::query()->whereNull('parent_id')->orderBy('nav_order')->get(['id', 'name_bn']);
        $authors = User::query()->orderBy('name')->get(['id', 'name', 'name_bn']);

        return view('admin.articles.index', [
            'articles' => $articles,
            'categories' => $categories,
            'authors' => $authors,
            'counts' => $counts,
            'filters' => compact('status', 'categoryId', 'authorId', 'flag', 'sort', 'trashed', 'q'),
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.articles.form', $this->formData(new Article([
            'status' => 'draft',
            'author_id' => $request->user()->id,
            'reporter_name' => $request->user()->designation_bn ?: $request->user()->name_bn,
        ]), $request->user()));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $canPublish = $user->can('publish', Article::class);

        $data = $this->validateArticle($request);
        $this->enforcePublishPermissions($request, $canPublish, $data);

        $allowTrusted = $user->hasRole('super_admin') && $request->boolean('allow_trusted_code');
        $data['body_html'] = $this->sanitizer->clean($data['body_html'], $allowTrusted);
        $data['slug'] = Str::limit(Str::slug($data['title']), 280, '') ?: 'news-'.time();
        $data['author_id'] = $canPublish && ! empty($data['author_id'])
            ? (int) $data['author_id']
            : $user->id;
        $data['published_at'] = $this->resolvePublishedAt($data['status'], $data['published_at'] ?? null);

        $tagIds = $data['tag_ids'] ?? [];
        unset($data['tag_ids']);

        $data['seo_score'] = $this->seoAnalyzer->analyze([
            'title' => $data['title'] ?? '',
            'meta_title' => $data['meta_title'] ?? '',
            'excerpt' => $data['excerpt'] ?? '',
            'meta_description' => $data['meta_description'] ?? '',
            'body_html' => $data['body_html'] ?? '',
            'focus_keyword' => $data['focus_keyword'] ?? '',
            'featured_image_id' => $data['featured_image_id'] ?? null,
            'image_caption' => $data['image_caption'] ?? '',
            'tag_count' => count($tagIds),
        ])['score'];

        $article = Article::create($data);
        $article->tags()->sync($tagIds);

        if (Schema::hasTable('article_revisions')) {
            ArticleRevision::captureFor($article, $user->id, 'প্রাথমিক সংরক্ষণ');
        }

        if ($article->status === 'published' && $this->indexNow->isAutoPingEnabled()) {
            $article->loadMissing(['category', 'subcategory']);
            $this->indexNow->submitUrls([url($article->url)]);
        }

        ActivityLogger::log('article.created', "নতুন সংবাদ তৈরি ({$article->status}): {$article->title}", $article);

        return redirect()
            ->route('admin.articles.edit', $article)
            ->with('success', 'সংবাদ সফলভাবে সংরক্ষণ করা হয়েছে।');
    }

    public function edit(Request $request, Article $article): View
    {
        $this->authorize('update', $article);
        $article->load(['tags', 'featuredImage', 'category', 'subcategory']);

        return view('admin.articles.form', $this->formData($article, $request->user()));
    }

    public function update(Request $request, Article $article): RedirectResponse
    {
        $this->authorize('update', $article);

        $user = $request->user();
        $canPublish = $user->can('publish', Article::class);

        $data = $this->validateArticle($request);
        $this->enforcePublishPermissions($request, $canPublish, $data, $article);

        $allowTrusted = $user->hasRole('super_admin') && $request->boolean('allow_trusted_code');
        $data['body_html'] = $this->sanitizer->clean($data['body_html'], $allowTrusted);
        $data['slug'] = Str::limit(Str::slug($data['title']), 280, '') ?: $article->slug;
        if (! $canPublish) {
            unset($data['author_id']);
        }
        $data['published_at'] = $this->resolvePublishedAt(
            $data['status'],
            $data['published_at'] ?? null,
            $article->published_at
        );

        $tagIds = $data['tag_ids'] ?? [];
        unset($data['tag_ids']);

        $data['seo_score'] = $this->seoAnalyzer->analyze([
            'title' => $data['title'] ?? '',
            'meta_title' => $data['meta_title'] ?? '',
            'excerpt' => $data['excerpt'] ?? '',
            'meta_description' => $data['meta_description'] ?? '',
            'body_html' => $data['body_html'] ?? '',
            'focus_keyword' => $data['focus_keyword'] ?? '',
            'featured_image_id' => $data['featured_image_id'] ?? null,
            'image_caption' => $data['image_caption'] ?? '',
            'tag_count' => count($tagIds),
        ])['score'];

        $contentChanged = $article->title !== ($data['title'] ?? '')
            || (string) $article->excerpt !== (string) ($data['excerpt'] ?? '')
            || (string) $article->body_html !== (string) ($data['body_html'] ?? '');

        if ($contentChanged && Schema::hasTable('article_revisions') && $article->revisions()->count() === 0) {
            ArticleRevision::captureFor($article, $article->author_id, 'পূর্ববর্তী সংস্করণ');
        }

        $article->update($data);
        $article->tags()->sync($tagIds);

        if ($contentChanged && Schema::hasTable('article_revisions')) {
            ArticleRevision::captureFor($article, $user->id, 'আপডেট সংরক্ষণ');
        }

        if ($article->status === 'published' && $this->indexNow->isAutoPingEnabled()) {
            $article->loadMissing(['category', 'subcategory']);
            $this->indexNow->submitUrls([url($article->url)]);
        }

        ActivityLogger::log('article.updated', "সংবাদ আপডেট ({$article->status}): {$article->title}", $article);

        return redirect()
            ->route('admin.articles.edit', $article)
            ->with('success', 'সংবাদ সফলভাবে আপডেট করা হয়েছে।');
    }

    public function destroy(Article $article): RedirectResponse
    {
        $this->authorize('delete', $article);
        $title = $article->title;
        $article->delete();

        ActivityLogger::log('article.trashed', "সংবাদ ট্র্যাশে পাঠানো হয়েছে: {$title}", $article);

        return redirect()
            ->route('admin.articles.index')
            ->with('success', 'সংবাদটি ট্র্যাশে পাঠানো হয়েছে।');
    }

    public function restore(int $id): RedirectResponse
    {
        $article = Article::onlyTrashed()->findOrFail($id);
        $article->restore();

        ActivityLogger::log('article.restored', "সংবাদ পুনরুদ্ধার করা হয়েছে: {$article->title}", $article);

        return back()->with('success', 'সংবাদটি সফলভাবে পুনরুদ্ধার করা হয়েছে।');
    }

    public function forceDelete(int $id): RedirectResponse
    {
        $article = Article::onlyTrashed()->findOrFail($id);
        $title = $article->title;
        $article->tags()->detach();
        $article->forceDelete();

        ActivityLogger::log('article.force_deleted', "সংবাদ স্থায়ীভাবে মুছে ফেলা হয়েছে: {$title}");

        return back()->with('success', 'সংবাদটি স্থায়ীভাবে মুছে ফেলা হয়েছে।');
    }

    public function bulk(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['publish', 'draft', 'archive', 'trash'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:articles,id'],
        ]);

        $ids = array_unique($validated['ids']);
        $action = $validated['action'];

        $articles = Article::query()->whereIn('id', $ids)->get();
        foreach ($articles as $article) {
            match ($action) {
                'publish' => $article->update([
                    'status' => 'published',
                    'published_at' => $article->published_at ?? now('UTC'),
                ]),
                'draft' => $article->update(['status' => 'draft']),
                'archive' => $article->update(['status' => 'archived']),
                'trash' => $article->delete(),
            };
        }

        ActivityLogger::log('article.bulk', "বাল্ক অ্যাকশন ({$action}) সম্পন্ন হয়েছে: ".count($articles).'টি সংবাদ।', null, ['ids' => $ids]);

        return back()->with('success', count($articles).'টি সংবাদে অ্যাকশন সম্পন্ন হয়েছে।');
    }

    public function toggleFlag(Request $request, Article $article): RedirectResponse
    {
        $field = $request->validate([
            'field' => ['required', Rule::in(['is_breaking', 'is_special', 'status'])],
        ])['field'];

        if ($field === 'status') {
            $nextStatus = $article->status === 'published' ? 'draft' : 'published';
            $article->update([
                'status' => $nextStatus,
                'published_at' => $nextStatus === 'published' ? ($article->published_at ?? now('UTC')) : $article->published_at,
            ]);
            ActivityLogger::log('article.toggled', "স্ট্যাটাস পরিবর্তন ({$nextStatus}): {$article->title}", $article);
        } else {
            $article->update([$field => ! $article->{$field}]);
            ActivityLogger::log('article.toggled', "{$field} টগল করা হয়েছে: {$article->title}", $article);
        }

        return back()->with('success', 'সংবাদের অবস্থা আপডেট হয়েছে।');
    }

    public function duplicate(Request $request, Article $article): RedirectResponse
    {
        $article->load('tags');
        $copy = $article->replicate(['view_count', 'is_lead', 'lead_position', 'is_breaking', 'is_special', 'published_at']);
        $copy->title = $article->title.' (কপি)';
        $copy->slug = $article->slug.'-copy-'.time();
        $copy->status = 'draft';
        $copy->is_lead = false;
        $copy->lead_position = null;
        $copy->is_breaking = false;
        $copy->is_special = false;
        $copy->view_count = 0;
        $copy->published_at = null;
        $copy->author_id = $request->user()->id;
        $copy->save();
        $copy->tags()->sync($article->tags->pluck('id')->all());

        ActivityLogger::log('article.duplicated', "সংবাদ ডুপ্লিকেট করা হয়েছে: {$copy->title}", $copy);

        return redirect()
            ->route('admin.articles.edit', $copy)
            ->with('success', 'খসড়া কপি তৈরি হয়েছে। এখন সম্পাদনা করুন।');
    }

    public function preview(Request $request, Article $article): View
    {
        if (! $request->user()->can('update', $article) && ! $request->user()->can('publish', Article::class)) {
            abort(403);
        }

        $article->load(['category', 'subcategory', 'author', 'district.division', 'featuredImage', 'tags']);

        $related = $this->articleService->getRelated($article, 10);
        $latestSummaries = $this->articleService->getLatest(5)
            ->map(fn ($item) => $this->articleService->formatSummary($item))
            ->values()
            ->all();
        $popularSummaries = $this->articleService->getPopular('24h', 5)
            ->map(fn ($item) => $this->articleService->formatSummary($item))
            ->values()
            ->all();

        $seo = $this->seoSchemaService->forArticle($article);
        $seo['title'] = '[প্রিভিউ] '.$seo['title'];

        return view('pages.article', [
            'seo' => $seo,
            'article' => $article,
            'related' => $related,
            'latestSummaries' => $latestSummaries,
            'popularSummaries' => $popularSummaries,
            'isPreview' => true,
        ]);
    }

    public function leads(): View
    {
        $leads = Article::query()
            ->published()
            ->leads()
            ->with(['category', 'featuredImage'])
            ->whereNotNull('lead_position')
            ->whereBetween('lead_position', [1, 8])
            ->orderBy('lead_position')
            ->get()
            ->map(fn (Article $a) => [
                'id' => $a->id,
                'title' => $a->title,
                'lead_position' => $a->lead_position,
                'category_bn' => $a->category?->name_bn,
                'image_thumb' => $a->featuredImage?->path ? "/img/resize/thumb_sm/{$a->featuredImage->path}" : '/images/placeholder-16x9.jpg',
            ])
            ->values();

        return view('admin.articles.leads', ['leads' => $leads]);
    }

    public function updateLeads(Request $request): RedirectResponse
    {
        $this->authorize('manageLeads', Article::class);

        $validated = $request->validate([
            'lead_ids' => ['nullable', 'array', 'max:8'],
            'lead_ids.*' => ['nullable', 'integer', 'exists:articles,id'],
        ]);

        $orderedIds = collect($validated['lead_ids'] ?? [])
            ->filter(fn ($id) => ! empty($id))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        DB::transaction(function () use ($orderedIds): void {
            DB::table('articles')
                ->where('is_lead', true)
                ->update(['is_lead' => false, 'lead_position' => null]);

            foreach ($orderedIds as $idx => $articleId) {
                DB::table('articles')
                    ->where('id', $articleId)
                    ->update(['is_lead' => true, 'lead_position' => $idx + 1]);
            }
        });

        Cache::forget(CacheKeys::HOME_PAYLOAD);
        ActivityLogger::log('leads.updated', 'হোমপেজের লিড ক্রম আপডেট করা হয়েছে।', null, ['lead_ids' => $orderedIds]);

        return redirect()
            ->route('admin.articles.leads')
            ->with('success', 'হোমপেজের লিড ক্রম সফলভাবে আপডেট হয়েছে।');
    }

    public function breakingManager(): View
    {
        $mapItem = fn (Article $a) => [
            'id' => $a->id,
            'title' => $a->title,
            'category_bn' => $a->category?->name_bn,
            'image_thumb' => $a->featuredImage?->path ? "/img/resize/thumb_sm/{$a->featuredImage->path}" : '/images/placeholder-16x9.jpg',
        ];

        $breaking = Article::query()
            ->published()
            ->where('is_breaking', true)
            ->with(['category', 'featuredImage'])
            ->orderByDesc('published_at')
            ->limit(15)
            ->get()
            ->map($mapItem)
            ->values();

        $special = Article::query()
            ->published()
            ->where('is_special', true)
            ->with(['category', 'featuredImage'])
            ->orderByDesc('published_at')
            ->limit(15)
            ->get()
            ->map($mapItem)
            ->values();

        $specialTitle = (string) SiteSetting::getValue('special_box_title', 'সালতামামি ২০২৬');

        return view('admin.articles.breaking', [
            'managerProps' => [
                'initialBreaking' => $breaking,
                'initialSpecial' => $special,
                'initialSpecialTitle' => $specialTitle,
                'breakingAction' => route('admin.articles.breaking.update'),
                'specialAction' => route('admin.articles.special.update'),
            ],
        ]);
    }

    public function updateBreaking(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'article_ids' => ['nullable', 'array', 'max:20'],
            'article_ids.*' => ['integer', 'exists:articles,id'],
        ]);

        $ids = array_values(array_unique(array_map('intval', $validated['article_ids'] ?? [])));

        DB::transaction(function () use ($ids): void {
            DB::table('articles')->where('is_breaking', true)->update(['is_breaking' => false]);
            if ($ids !== []) {
                DB::table('articles')->whereIn('id', $ids)->update(['is_breaking' => true]);
            }
        });

        Cache::forget(CacheKeys::BREAKING_LATEST);
        Cache::forget(CacheKeys::HOME_PAYLOAD);
        ActivityLogger::log('breaking.updated', 'ব্রেকিং নিউজ টিকার তালিকা আপডেট করা হয়েছে।', null, ['count' => count($ids)]);

        return back()->with('success', 'ব্রেকিং নিউজ টিকার সফলভাবে আপডেট হয়েছে।');
    }

    public function updateSpecial(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'special_box_title' => ['required', 'string', 'max:100'],
            'article_ids' => ['nullable', 'array', 'max:20'],
            'article_ids.*' => ['integer', 'exists:articles,id'],
        ]);

        $ids = array_values(array_unique(array_map('intval', $validated['article_ids'] ?? [])));

        SiteSetting::updateOrCreate(
            ['key' => 'special_box_title'],
            ['group' => 'general', 'value' => $validated['special_box_title']]
        );

        DB::transaction(function () use ($ids): void {
            DB::table('articles')->where('is_special', true)->update(['is_special' => false]);
            if ($ids !== []) {
                DB::table('articles')->whereIn('id', $ids)->update(['is_special' => true]);
            }
        });

        Cache::forget(CacheKeys::SITE_SETTINGS);
        Cache::forget(CacheKeys::HOME_PAYLOAD);
        ActivityLogger::log('special.updated', 'বিশেষ আয়োজন বক্স আপডেট করা হয়েছে।', null, ['title' => $validated['special_box_title'], 'count' => count($ids)]);

        return back()->with('success', 'বিশেষ আয়োজন বক্স সফলভাবে আপডেট হয়েছে।');
    }

    public function searchInline(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $items = Article::query()
            ->published()
            ->with(['category', 'subcategory', 'featuredImage'])
            ->when($q !== '', fn ($query) => $query->where('title', 'like', "%{$q}%"))
            ->orderByDesc('published_at')
            ->limit(10)
            ->get()
            ->map(fn (Article $a) => [
                'id' => $a->id,
                'title' => $a->title,
                'url' => $a->url,
                'category_bn' => $a->category?->name_bn,
                'image_thumb' => $a->featuredImage?->path ? "/img/resize/thumb_sm/{$a->featuredImage->path}" : '/images/placeholder-16x9.jpg',
            ]);

        return response()->json(['items' => $items]);
    }

    public function revisions(Request $request, Article $article): JsonResponse
    {
        $this->authorize('update', $article);

        $tz = (string) config('news.brand.display_timezone', 'Asia/Dhaka');
        $items = $article->revisions()
            ->with('editor:id,name,name_bn')
            ->limit(25)
            ->get()
            ->map(fn (ArticleRevision $rev): array => [
                'id' => $rev->id,
                'title' => $rev->title,
                'kicker' => $rev->kicker ?? '',
                'excerpt' => $rev->excerpt ?? '',
                'body_html' => $rev->body_html,
                'meta_title' => $rev->meta_title ?? '',
                'meta_description' => $rev->meta_description ?? '',
                'focus_keyword' => $rev->focus_keyword ?? '',
                'word_count' => (int) $rev->word_count,
                'word_count_bn' => BanglaHelper::toBnDigits((int) $rev->word_count),
                'note' => $rev->note ?: 'সংরক্ষণ',
                'editor_name' => $rev->editor ? ($rev->editor->name_bn ?: $rev->editor->name) : 'স্টাফ',
                'created_at_bn' => $rev->created_at ? BanglaHelper::relativeTimeBn($rev->created_at) : '',
                'created_at_exact' => $rev->created_at
                    ? BanglaHelper::toBnDigits($rev->created_at->copy()->setTimezone($tz)->format('d/m/Y H:i'))
                    : '',
            ])
            ->values()
            ->all();

        return response()->json([
            'items' => $items,
            'count' => count($items),
        ]);
    }

    public function restoreRevision(Request $request, Article $article, ArticleRevision $revision): JsonResponse
    {
        $this->authorize('update', $article);
        if ((int) $revision->article_id !== (int) $article->id) {
            abort(404);
        }

        $user = $request->user();
        ArticleRevision::captureFor($article, $user?->id, 'রিস্টোরের পূর্বের ব্যাকআপ');

        $article->fill([
            'kicker' => $revision->kicker,
            'title' => $revision->title,
            'excerpt' => $revision->excerpt,
            'body_html' => $revision->body_html,
            'meta_title' => $revision->meta_title,
            'meta_description' => $revision->meta_description,
            'focus_keyword' => $revision->focus_keyword,
        ]);
        $article->seo_score = $this->seoAnalyzer->scoreArticle($article);
        $article->save();

        ActivityLogger::log('article.revision_restored', "রিভিশন #{$revision->id} পুনরুদ্ধার করা হয়েছে: {$article->title}", $article);

        return response()->json([
            'message' => 'রিভিশন সফলভাবে পুনরুদ্ধার করা হয়েছে।',
            'restored' => [
                'kicker' => $article->kicker ?? '',
                'title' => $article->title ?? '',
                'excerpt' => $article->excerpt ?? '',
                'body_html' => $article->body_html ?? '',
                'meta_title' => $article->meta_title ?? '',
                'meta_description' => $article->meta_description ?? '',
                'focus_keyword' => $article->focus_keyword ?? '',
                'seo_score' => (int) $article->seo_score,
            ],
            'revisions_count' => $article->revisions()->count(),
        ]);
    }

    public function autosave(Request $request, Article $article): JsonResponse
    {
        $this->authorize('update', $article);

        $user = $request->user();
        $validated = $request->validate([
            'kicker' => ['nullable', 'string', 'max:120'],
            'title' => ['required', 'string', 'max:300'],
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'body_html' => ['required', 'string'],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:300'],
            'focus_keyword' => ['nullable', 'string', 'max:120'],
            'manual_snapshot' => ['nullable', 'boolean'],
            'note' => ['nullable', 'string', 'max:160'],
        ]);

        $allowTrusted = $user->hasRole('super_admin') && $request->boolean('allow_trusted_code');
        $cleanBody = $this->sanitizer->clean($validated['body_html'], $allowTrusted);

        // If already published/scheduled, NEVER silently overwrite live public copy — save a safe revision snapshot instead!
        if ($article->status !== 'draft') {
            $snapshot = new Article([
                'kicker' => $validated['kicker'] ?? $article->kicker,
                'title' => $validated['title'],
                'excerpt' => $validated['excerpt'] ?? $article->excerpt,
                'body_html' => $cleanBody,
                'meta_title' => $validated['meta_title'] ?? $article->meta_title,
                'meta_description' => $validated['meta_description'] ?? $article->meta_description,
                'focus_keyword' => $validated['focus_keyword'] ?? $article->focus_keyword,
            ]);
            $snapshot->id = $article->id;

            $note = trim((string) ($validated['note'] ?? ''))
                ?: ($request->boolean('manual_snapshot') ? 'ম্যানুয়াল স্ন্যাপশট' : 'অটো-সেভ খসড়া (লাইভ অপরিবর্তিত)');
            ArticleRevision::captureFor($snapshot, $user->id, $note);

            return response()->json([
                'mode' => 'revision_snapshot',
                'saved_at' => BanglaHelper::toBnDigits(now()->setTimezone((string) config('news.brand.display_timezone', 'Asia/Dhaka'))->format('H:i:s')),
                'message' => 'প্রকাশিত সংবাদ সুরক্ষিত রেখে রিভিশন স্ন্যাপশট সংরক্ষণ করা হয়েছে।',
                'revisions_count' => $article->revisions()->count(),
            ]);
        }

        // Draft articles update directly in DB safely
        $article->fill([
            'kicker' => $validated['kicker'] ?? $article->kicker,
            'title' => $validated['title'],
            'excerpt' => $validated['excerpt'] ?? $article->excerpt,
            'body_html' => $cleanBody,
            'meta_title' => $validated['meta_title'] ?? $article->meta_title,
            'meta_description' => $validated['meta_description'] ?? $article->meta_description,
            'focus_keyword' => $validated['focus_keyword'] ?? $article->focus_keyword,
        ]);
        $article->seo_score = $this->seoAnalyzer->scoreArticle($article);
        $article->save();

        if ($request->boolean('manual_snapshot')) {
            $note = trim((string) ($validated['note'] ?? '')) ?: 'ম্যানুয়াল স্ন্যাপশট';
            ArticleRevision::captureFor($article, $user->id, $note);
        }

        return response()->json([
            'mode' => 'draft_saved',
            'saved_at' => BanglaHelper::toBnDigits(now()->setTimezone((string) config('news.brand.display_timezone', 'Asia/Dhaka'))->format('H:i:s')),
            'seo_score' => (int) $article->seo_score,
            'message' => 'খসড়া স্বয়ংক্রিয়ভাবে সার্ভারে সংরক্ষিত হয়েছে।',
            'revisions_count' => $article->revisions()->count(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateArticle(Request $request): array
    {
        return $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'subcategory_id' => ['nullable', 'integer', 'exists:categories,id'],
            'author_id' => ['nullable', 'integer', 'exists:users,id'],
            'district_id' => ['nullable', 'integer', 'exists:districts,id'],
            'featured_image_id' => ['nullable', 'integer', 'exists:media,id'],
            'kicker' => ['nullable', 'string', 'max:120'],
            'title' => ['required', 'string', 'max:300'],
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'body_html' => ['required', 'string'],
            'image_caption' => ['nullable', 'string', 'max:350'],
            'reporter_name' => ['nullable', 'string', 'max:120'],
            'reporter_initials' => ['nullable', 'string', 'max:30'],
            'status' => ['nullable', Rule::in(['draft', 'scheduled', 'published', 'archived'])],
            'is_lead' => ['nullable', 'boolean'],
            'lead_position' => ['nullable', 'integer', 'between:1,8'],
            'is_breaking' => ['nullable', 'boolean'],
            'is_special' => ['nullable', 'boolean'],
            'special_group' => ['nullable', 'string', 'max:100'],
            'published_at' => ['nullable', 'string'],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:300'],
            'focus_keyword' => ['nullable', 'string', 'max:120'],
            'meta_keywords' => ['nullable', 'string', 'max:300'],
            'canonical_url' => ['nullable', 'url', 'max:500'],
            'meta_robots' => ['nullable', 'string', 'max:80'],
            'og_title' => ['nullable', 'string', 'max:200'],
            'og_description' => ['nullable', 'string', 'max:320'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['integer', 'exists:tags,id'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function enforcePublishPermissions(Request $request, bool $canPublish, array &$data, ?Article $existing = null): void
    {
        $requestedStatus = $data['status'] ?? ($existing?->status ?? 'draft');
        $requestedLead = $request->boolean('is_lead');
        $requestedBreaking = $request->boolean('is_breaking');
        $requestedSpecial = $request->boolean('is_special');

        if (! $canPublish) {
            if (in_array($requestedStatus, ['published', 'scheduled', 'archived'], true) && $requestedStatus !== $existing?->status) {
                abort(403, 'You do not have permission to publish or schedule articles.');
            }
            if (($requestedLead && ! $existing?->is_lead) || ($requestedBreaking && ! $existing?->is_breaking) || ($requestedSpecial && ! $existing?->is_special)) {
                abort(403, 'You do not have permission to set lead, breaking, or special flags.');
            }

            $data['status'] = $existing?->status ?? 'draft';
            $data['is_lead'] = $existing?->is_lead ?? false;
            $data['lead_position'] = $existing?->lead_position;
            $data['is_breaking'] = $existing?->is_breaking ?? false;
            $data['is_special'] = $existing?->is_special ?? false;

            return;
        }

        $data['status'] = $requestedStatus;
        $data['is_lead'] = $requestedLead;
        $data['lead_position'] = $requestedLead ? ($data['lead_position'] ?? null) : null;
        $data['is_breaking'] = $requestedBreaking;
        $data['is_special'] = $requestedSpecial;
    }

    private function resolvePublishedAt(string $status, ?string $input, ?Carbon $existing = null): ?Carbon
    {
        $tz = (string) config('news.brand.display_timezone', 'Asia/Dhaka');

        if (! empty($input)) {
            return Carbon::parse($input, $tz)->utc();
        }

        if ($status === 'published') {
            return $existing ?? now('UTC');
        }

        return $existing;
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Article $article, User $user): array
    {
        $categories = Category::query()
            ->whereNull('parent_id')
            ->with(['children' => fn ($q) => $q->orderBy('nav_order')])
            ->orderBy('nav_order')
            ->get();

        $districts = District::query()->orderBy('name_bn')->get(['id', 'name_bn']);
        $authors = User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'name_bn', 'designation_bn']);
        $tz = (string) config('news.brand.display_timezone', 'Asia/Dhaka');

        $payload = [
            'id' => $article->id,
            'category_id' => $article->category_id,
            'subcategory_id' => $article->subcategory_id,
            'author_id' => $article->author_id,
            'district_id' => $article->district_id,
            'featured_image_id' => $article->featured_image_id,
            'featured_image_url' => $article->featuredImage?->path ? "/img/resize/lead_lg/{$article->featuredImage->path}" : null,
            'featured_image_credit' => $article->featuredImage?->credit ?? '',
            'featured_image_dims' => ($article->featuredImage?->width && $article->featuredImage?->height)
                ? "{$article->featuredImage->width}×{$article->featuredImage->height} px"
                : '',
            'kicker' => $article->kicker ?? '',
            'title' => $article->title ?? '',
            'excerpt' => $article->excerpt ?? '',
            'body_html' => $article->body_html ?? '',
            'image_caption' => $article->image_caption ?? '',
            'reporter_name' => $article->reporter_name ?? '',
            'reporter_initials' => $article->reporter_initials ?? '',
            'status' => $article->status ?? 'draft',
            'is_lead' => (bool) $article->is_lead,
            'lead_position' => $article->lead_position,
            'is_breaking' => (bool) $article->is_breaking,
            'is_special' => (bool) $article->is_special,
            'special_group' => $article->special_group ?? '',
            'published_at' => $article->published_at ? $article->published_at->copy()->setTimezone($tz)->format('Y-m-d\TH:i') : '',
            'meta_title' => $article->meta_title ?? '',
            'meta_description' => $article->meta_description ?? '',
            'focus_keyword' => $article->focus_keyword ?? '',
            'meta_keywords' => $article->meta_keywords ?? '',
            'canonical_url' => $article->canonical_url ?? '',
            'meta_robots' => $article->meta_robots ?? '',
            'og_title' => $article->og_title ?? '',
            'og_description' => $article->og_description ?? '',
            'seo_score' => (int) ($article->seo_score ?? 0),
            'tags' => $article->exists
                ? $article->tags->map(fn ($t) => ['id' => $t->id, 'name_bn' => $t->name_bn, 'slug' => $t->slug])->values()->all()
                : [],
        ];

        return [
            'article' => $article,
            'editorProps' => [
                'article' => $payload,
                'action' => $article->exists ? route('admin.articles.update', $article) : route('admin.articles.store'),
                'method' => $article->exists ? 'PUT' : 'POST',
                'categories' => $categories->map(fn ($c) => [
                    'id' => $c->id,
                    'name_bn' => $c->name_bn,
                    'slug' => $c->slug,
                    'children' => $c->children->map(fn ($sub) => ['id' => $sub->id, 'name_bn' => $sub->name_bn, 'slug' => $sub->slug])->values()->all(),
                ])->values()->all(),
                'districts' => $districts->toArray(),
                'authors' => $authors->map(fn ($u) => ['id' => $u->id, 'label' => ($u->name_bn ?: $u->name).($u->designation_bn ? " ({$u->designation_bn})" : '')])->values()->all(),
                'canPublish' => $user->can('publish', Article::class),
                'canCreateTags' => $user->isEditorialManager(),
                'canUseTrustedScripts' => $user->hasRole('super_admin'),
                'siteName' => $this->seoSchemaService->siteName(),
                'siteHost' => parse_url(url('/'), PHP_URL_HOST) ?: 'banglamail.local',
                'revisionsCount' => ($article->exists && Schema::hasTable('article_revisions'))
                    ? $article->revisions()->count()
                    : 0,
                'previewUrl' => $article->exists
                    ? ($article->status === 'published' ? url($article->url) : route('admin.articles.preview', $article))
                    : null,
                'revisionsUrl' => $article->exists ? route('admin.articles.revisions', $article) : null,
                'autosaveUrl' => $article->exists ? route('admin.articles.autosave', $article) : null,
                'mediaIndexUrl' => route('admin.media.index'),
                'mediaFolders' => Media::FOLDERS,
            ],
        ];
    }
}
