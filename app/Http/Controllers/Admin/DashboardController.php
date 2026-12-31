<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AdSlot;
use App\Models\Article;
use App\Models\Category;
use App\Models\Media;
use App\Models\PhotoGallery;
use App\Models\Poll;
use App\Services\ArticleService;
use App\Support\ActivityLogger;
use App\Support\BanglaHelper;
use App\Support\CacheKeys;
use App\Support\HtmlSanitizer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
    public function __construct(
        private readonly ArticleService $articleService,
        private readonly HtmlSanitizer $sanitizer
    ) {}

    public function index(Request $request): View
    {
        $payload = $this->buildPayload($request);

        return view('admin.dashboard', [
            'stats' => $payload['stats'],
            'systemInfo' => $payload['system_info'],
            'dashboardProps' => [
                'initial' => $payload,
                'user' => [
                    'name' => $request->user()?->name_bn ?: $request->user()?->name,
                    'role' => $request->user()?->role,
                    'role_bn' => BanglaHelper::roleLabelBn($request->user()?->role),
                    'can_manage' => $request->user()?->isEditorialManager() ?? false,
                    'is_super' => $request->user()?->hasRole('super_admin') ?? false,
                ],
                'urls' => [
                    'data' => route('admin.dashboard.data'),
                    'quick_draft' => route('admin.dashboard.quick-draft'),
                    'quick_action' => route('admin.dashboard.quick-action'),
                    'create_article' => route('admin.articles.create'),
                    'articles_index' => route('admin.articles.index'),
                    'leads' => route('admin.articles.leads'),
                    'breaking' => route('admin.articles.breaking'),
                    'galleries' => route('admin.galleries.index'),
                    'polls' => route('admin.polls.index'),
                    'ads' => route('admin.ads.index'),
                    'media' => route('admin.media.index'),
                ],
            ],
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        return response()->json($this->buildPayload($request));
    }

    public function quickDraft(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:300'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'body_html' => ['required', 'string'],
        ]);

        $user = $request->user();
        $cleanBody = $this->sanitizer->clean($data['body_html']);

        $article = Article::create([
            'category_id' => (int) $data['category_id'],
            'author_id' => $user->id,
            'title' => $data['title'],
            'slug' => Str::limit(Str::slug($data['title']), 280, '') ?: 'news-'.time(),
            'body_html' => $cleanBody ?: '<p>'.e($data['title']).'</p>',
            'reporter_name' => $user->designation_bn ?: $user->name_bn ?: $user->name,
            'status' => 'draft',
        ]);

        ActivityLogger::log('article.quick_draft', "ড্যাশবোর্ড থেকে দ্রুত খসড়া তৈরি: {$article->title}", $article);

        return response()->json([
            'message' => 'দ্রুত খসড়া সফলভাবে সংরক্ষণ হয়েছে।',
            'article' => [
                'id' => $article->id,
                'title' => $article->title,
                'edit_url' => route('admin.articles.edit', $article),
            ],
            'dashboard' => $this->buildPayload($request),
        ], 201);
    }

    public function quickAction(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in([
                'publish_article',
                'toggle_status',
                'toggle_breaking',
                'clear_cache',
                'run_scheduler',
            ])],
            'article_id' => ['nullable', 'integer', 'exists:articles,id'],
        ]);

        $action = $validated['action'];
        $message = 'সম্পন্ন হয়েছে।';

        if (in_array($action, ['publish_article', 'toggle_status', 'toggle_breaking'], true)) {
            $article = Article::query()->findOrFail((int) $validated['article_id']);

            if ($action === 'publish_article') {
                $article->update([
                    'status' => 'published',
                    'published_at' => now('UTC'),
                ]);
                ActivityLogger::log('article.quick_published', "ড্যাশবোর্ড থেকে প্রকাশ: {$article->title}", $article);
                $message = 'সংবাদটি সফলভাবে প্রকাশিত হয়েছে।';
            } elseif ($action === 'toggle_status') {
                $next = $article->status === 'published' ? 'draft' : 'published';
                $article->update([
                    'status' => $next,
                    'published_at' => $next === 'published' ? ($article->published_at ?? now('UTC')) : $article->published_at,
                ]);
                ActivityLogger::log('article.toggled', "স্ট্যাটাস পরিবর্তন ({$next}): {$article->title}", $article);
                $message = $next === 'published' ? 'সংবাদটি প্রকাশিত করা হয়েছে।' : 'সংবাদটি খসড়ায় নেওয়া হয়েছে।';
            } else {
                $article->update(['is_breaking' => ! $article->is_breaking]);
                ActivityLogger::log('article.toggled', "ব্রেকিং টগল: {$article->title}", $article);
                $message = $article->is_breaking ? 'ব্রেকিং টিকারে যুক্ত হয়েছে।' : 'ব্রেকিং টিকার থেকে সরানো হয়েছে।';
            }
        } elseif ($action === 'clear_cache') {
            foreach ([
                CacheKeys::SITE_SETTINGS,
                CacheKeys::NAV_CATEGORIES,
                CacheKeys::HOME_PAYLOAD,
                CacheKeys::HOME_TRENDING_TAGS,
                CacheKeys::BREAKING_LATEST,
                CacheKeys::WIDGET_LATEST,
                CacheKeys::widgetPopular('24h'),
                CacheKeys::widgetPopular('7d'),
                CacheKeys::ADS_ACTIVE,
                CacheKeys::POLL_ACTIVE,
                CacheKeys::FOOTER_PAGES,
                CacheKeys::DEFAULT_DISTRICT,
                CacheKeys::FEED_RSS,
                CacheKeys::FEED_SITEMAP,
                CacheKeys::FEED_SITEMAP_NEWS,
            ] as $key) {
                Cache::forget($key);
            }
            ActivityLogger::log('system.cache_cleared', 'ড্যাশবোর্ড থেকে ক্যাশ পরিষ্কার করা হয়েছে।');
            $message = 'সিস্টেম ক্যাশ পরিষ্কার করা হয়েছে।';
        } elseif ($action === 'run_scheduler') {
            Artisan::call('news:publish-scheduled');
            $output = trim(Artisan::output());
            ActivityLogger::log('system.scheduler_run', 'ড্যাশবোর্ড থেকে শিডিউলড পাবলিশার চালানো হয়েছে।', null, ['output' => $output]);
            $message = 'শিডিউলড পাবলিশার সম্পন্ন: '.($output !== '' ? $output : 'কোনো বকেয়া সংবাদ নেই।');
        }

        return response()->json([
            'message' => $message,
            'dashboard' => $this->buildPayload($request),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildPayload(Request $request): array
    {
        $tz = (string) config('news.brand.display_timezone', 'Asia/Dhaka');
        $nowUtc = now('UTC');
        $todayStartUtc = now($tz)->startOfDay()->utc();

        $rangeParam = (string) $request->query('range', '7d');
        $rangeDays = match ($rangeParam) {
            '14d' => 14,
            '30d' => 30,
            default => 7,
        };
        $rangeKey = "{$rangeDays}d";

        $popularWindow = $request->query('popular') === '7d' ? '7d' : '24h';
        $statusFilter = (string) $request->query('status', '');
        $searchQuery = trim((string) $request->query('q', ''));

        $viewsRaw = DB::table('article_views_daily')
            ->select('view_date', DB::raw('SUM(views) as total_views'))
            ->where('view_date', '>=', $nowUtc->copy()->subDays($rangeDays - 1)->toDateString())
            ->groupBy('view_date')
            ->pluck('total_views', 'view_date');

        $trafficSeries = [];
        $maxViews = 1;
        $periodViewsTotal = 0;
        for ($i = $rangeDays - 1; $i >= 0; $i--) {
            $day = $nowUtc->copy()->subDays($i);
            $key = $day->toDateString();
            $views = (int) ($viewsRaw[$key] ?? 0);
            $periodViewsTotal += $views;
            if ($views > $maxViews) {
                $maxViews = $views;
            }
            $trafficSeries[] = [
                'date' => $key,
                'label' => BanglaHelper::toBnDigits($day->format('d/m')),
                'views' => $views,
                'views_bn' => BanglaHelper::toBnDigits($views),
            ];
        }
        foreach ($trafficSeries as &$pt) {
            $pt['pct'] = $maxViews > 0 ? max(4, (int) round(($pt['views'] / $maxViews) * 100)) : 4;
        }
        unset($pt);

        $galleriesCount = PhotoGallery::query()->where('status', 'published')->count();
        $activePollsCount = Poll::query()->where('is_active', true)->count();
        $adSummary = AdSlot::query()
            ->selectRaw('SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_ads, COALESCE(SUM(clicks_count), 0) as ad_clicks')
            ->first();
        $activeAdsCount = (int) ($adSummary?->active_ads ?? 0);
        $adClicksTotal = (int) ($adSummary?->ad_clicks ?? 0);

        $articleCounts = Article::query()
            ->selectRaw(
                "SUM(CASE WHEN status = 'published' AND published_at >= ? THEN 1 ELSE 0 END) as today_published, ".
                "SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END) as total_published, ".
                "SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as drafts, ".
                "SUM(CASE WHEN status = 'scheduled' THEN 1 ELSE 0 END) as scheduled, ".
                "SUM(CASE WHEN status = 'published' AND published_at IS NOT NULL AND published_at <= ? AND is_breaking = 1 THEN 1 ELSE 0 END) as breaking_active",
                [$todayStartUtc->toDateTimeString(), $nowUtc->toDateTimeString()]
            )
            ->first();

        $stats = [
            'today_published' => (int) ($articleCounts?->today_published ?? 0),
            'total_published' => (int) ($articleCounts?->total_published ?? 0),
            'drafts' => (int) ($articleCounts?->drafts ?? 0),
            'scheduled' => (int) ($articleCounts?->scheduled ?? 0),
            'views_24h' => (int) DB::table('article_views_daily')
                ->where('view_date', '>=', $nowUtc->copy()->subDay()->toDateString())
                ->sum('views'),
            'views_period' => $periodViewsTotal,
            'breaking_active' => (int) ($articleCounts?->breaking_active ?? 0),
            'media_count' => Media::query()->count(),
            'galleries_count' => $galleriesCount,
            'active_polls' => $activePollsCount,
            'active_ads' => $activeAdsCount,
            'ad_clicks' => $adClicksTotal,
        ];

        $categories = Category::query()
            ->whereNull('parent_id')
            ->withCount(['articles' => fn ($q) => $q->where('status', 'published')])
            ->orderByDesc('articles_count')
            ->get(['id', 'name_bn', 'slug']);

        $maxCat = max(1, (int) ($categories->max('articles_count') ?? 1));
        $categoryBreakdown = $categories->take(8)->map(fn (Category $cat): array => [
            'id' => $cat->id,
            'name_bn' => $cat->name_bn,
            'count' => (int) $cat->articles_count,
            'count_bn' => BanglaHelper::toBnDigits((int) $cat->articles_count),
            'pct' => max(4, (int) round(($cat->articles_count / $maxCat) * 100)),
            'url' => route('admin.articles.index', ['category_id' => $cat->id]),
        ])->values()->all();

        $draftQueue = Article::query()
            ->select(['id', 'category_id', 'author_id', 'title', 'updated_at'])
            ->with(['category:id,name_bn', 'author:id,name,name_bn'])
            ->where('status', 'draft')
            ->orderByDesc('updated_at')
            ->limit(8)
            ->get()
            ->map(fn (Article $a): array => [
                'id' => $a->id,
                'title' => $a->title,
                'category_bn' => $a->category?->name_bn ?? '—',
                'author_bn' => $a->author?->name_bn ?: ($a->author?->name ?? 'রিপোর্টার'),
                'updated_bn' => $a->updated_at ? BanglaHelper::relativeTimeBn($a->updated_at) : '',
                'edit_url' => route('admin.articles.edit', $a),
                'preview_url' => route('admin.articles.preview', $a),
            ])
            ->values()
            ->all();

        $scheduledQueue = Article::query()
            ->select(['id', 'category_id', 'title', 'published_at'])
            ->with(['category:id,name_bn'])
            ->where('status', 'scheduled')
            ->orderBy('published_at')
            ->limit(8)
            ->get()
            ->map(fn (Article $a): array => [
                'id' => $a->id,
                'title' => $a->title,
                'category_bn' => $a->category?->name_bn ?? '—',
                'published_at_bn' => $a->published_at ? BanglaHelper::formatDateTimeBn($a->published_at) : '',
                'edit_url' => route('admin.articles.edit', $a),
                'preview_url' => route('admin.articles.preview', $a),
            ])
            ->values()
            ->all();

        $breakingArticles = Article::query()
            ->select(['id', 'category_id', 'subcategory_id', 'title', 'published_at'])
            ->published()
            ->where('is_breaking', true)
            ->with(['category:id,name_bn,slug', 'subcategory:id,slug'])
            ->orderByDesc('published_at')
            ->limit(10)
            ->get()
            ->map(fn (Article $a): array => [
                'id' => $a->id,
                'title' => $a->title,
                'category_bn' => $a->category?->name_bn ?? '—',
                'relative_bn' => $a->published_at ? BanglaHelper::relativeTimeBn($a->published_at) : '',
                'edit_url' => route('admin.articles.edit', $a),
                'public_url' => $a->url,
            ])
            ->values()
            ->all();

        $recentArticles = Article::query()
            ->select(['id', 'category_id', 'subcategory_id', 'author_id', 'title', 'status', 'is_breaking', 'is_lead', 'view_count', 'updated_at'])
            ->with(['category:id,name_bn,slug', 'subcategory:id,slug', 'author:id,name,name_bn'])
            ->when(in_array($statusFilter, ['published', 'draft', 'scheduled', 'archived'], true), fn ($q) => $q->where('status', $statusFilter))
            ->when($searchQuery !== '', fn ($q) => $q->where('title', 'like', "%{$searchQuery}%"))
            ->orderByDesc('updated_at')
            ->limit(10)
            ->get()
            ->map(fn (Article $a): array => [
                'id' => $a->id,
                'title' => $a->title,
                'category_bn' => $a->category?->name_bn ?? '—',
                'author_bn' => $a->author?->name_bn ?: ($a->author?->name ?? '—'),
                'status' => $a->status,
                'status_bn' => BanglaHelper::statusLabelBn($a->status),
                'is_breaking' => (bool) $a->is_breaking,
                'is_lead' => (bool) $a->is_lead,
                'views' => (int) $a->view_count,
                'views_bn' => BanglaHelper::toBnDigits((int) $a->view_count),
                'updated_bn' => $a->updated_at ? BanglaHelper::relativeTimeBn($a->updated_at) : '',
                'edit_url' => route('admin.articles.edit', $a),
                'public_url' => $a->status === 'published' ? $a->url : route('admin.articles.preview', $a),
            ])
            ->values()
            ->all();

        $popularArticles = $this->articleService->getPopular($popularWindow, 5)
            ->map(fn (Article $art, int $idx): array => [
                'id' => $art->id,
                'rank_bn' => BanglaHelper::toBnDigits($idx + 1),
                'title' => $art->title,
                'views' => (int) ($art->getAttribute('period_views') ?? $art->view_count),
                'views_bn' => BanglaHelper::toBnDigits((int) ($art->getAttribute('period_views') ?? $art->view_count)),
                'edit_url' => route('admin.articles.edit', $art),
                'public_url' => $art->url,
            ])
            ->values()
            ->all();

        $recentActivity = Schema::hasTable('activity_logs')
            ? ActivityLog::query()
                ->with('user:id,name,name_bn')
                ->orderByDesc('id')
                ->limit(8)
                ->get()
                ->map(fn (ActivityLog $log): array => [
                    'id' => $log->id,
                    'action' => $log->action,
                    'description' => $log->description,
                    'actor' => $log->user?->name_bn ?: ($log->user?->name ?? 'সিস্টেম'),
                    'time_bn' => $log->created_at ? BanglaHelper::relativeTimeBn($log->created_at) : '',
                ])
                ->values()
                ->all()
            : [];

        return [
            'range' => $rangeKey,
            'popular_window' => $popularWindow,
            'stats' => $stats,
            'traffic_series' => $trafficSeries,
            'traffic_peak_bn' => BanglaHelper::toBnDigits($maxViews),
            'traffic_total_bn' => BanglaHelper::toBnDigits($periodViewsTotal),
            'category_breakdown' => $categoryBreakdown,
            'categories' => $categories->map(fn (Category $c): array => ['id' => $c->id, 'name_bn' => $c->name_bn])->values()->all(),
            'draft_queue' => $draftQueue,
            'scheduled_queue' => $scheduledQueue,
            'breaking_articles' => $breakingArticles,
            'recent_articles' => $recentArticles,
            'popular_articles' => $popularArticles,
            'recent_activity' => $recentActivity,
            'today_bn' => BanglaHelper::formatDateBn($nowUtc),
            'bongabdo_bn' => BanglaHelper::formatBongabdo($nowUtc),
            'updated_at_bn' => BanglaHelper::formatDateTimeBn($nowUtc),
            'system_info' => [
                'php_version' => PHP_VERSION,
                'laravel_version' => app()->version(),
                'cache_driver' => (string) config('cache.default'),
                'db_driver' => (string) config('database.default'),
            ],
        ];
    }
}
