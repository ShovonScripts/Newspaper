<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use App\Models\Media;
use App\Services\ArticleService;
use App\Support\BanglaHelper;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __construct(
        private readonly ArticleService $articleService
    ) {}

    public function index(): View
    {
        $tz = (string) config('news.brand.display_timezone', 'Asia/Dhaka');
        $todayStartUtc = now($tz)->startOfDay()->utc();

        $stats = [
            'today_published' => Article::query()
                ->where('status', 'published')
                ->where('published_at', '>=', $todayStartUtc)
                ->count(),
            'total_published' => Article::query()->where('status', 'published')->count(),
            'drafts' => Article::query()->where('status', 'draft')->count(),
            'scheduled' => Article::query()->where('status', 'scheduled')->count(),
            'views_24h' => (int) DB::table('article_views_daily')
                ->where('view_date', '>=', now('UTC')->subDay()->toDateString())
                ->sum('views'),
            'breaking_active' => Article::query()->published()->where('is_breaking', true)->count(),
            'media_count' => Media::query()->count(),
        ];

        // 7-day views traffic chart series (oldest -> today)
        $viewsRaw = DB::table('article_views_daily')
            ->select('view_date', DB::raw('SUM(views) as total_views'))
            ->where('view_date', '>=', now('UTC')->subDays(6)->toDateString())
            ->groupBy('view_date')
            ->pluck('total_views', 'view_date');

        $trafficSeries = [];
        $maxViews = 1;
        for ($i = 6; $i >= 0; $i--) {
            $day = now('UTC')->subDays($i);
            $key = $day->toDateString();
            $views = (int) ($viewsRaw[$key] ?? 0);
            if ($views > $maxViews) {
                $maxViews = $views;
            }
            $trafficSeries[] = [
                'date' => $key,
                'label' => BanglaHelper::toBnDigits($day->format('d/m')),
                'views' => $views,
            ];
        }
        foreach ($trafficSeries as &$pt) {
            $pt['pct'] = $maxViews > 0 ? max(4, (int) round(($pt['views'] / $maxViews) * 100)) : 4;
        }
        unset($pt);

        $categoryBreakdown = Category::query()
            ->whereNull('parent_id')
            ->withCount(['articles' => fn ($q) => $q->where('status', 'published')])
            ->orderByDesc('articles_count')
            ->limit(8)
            ->get();

        $draftQueue = Article::query()
            ->with(['category', 'author'])
            ->where('status', 'draft')
            ->orderByDesc('updated_at')
            ->limit(6)
            ->get();

        $scheduledQueue = Article::query()
            ->with(['category'])
            ->where('status', 'scheduled')
            ->orderBy('published_at')
            ->limit(5)
            ->get();

        $recentArticles = Article::query()
            ->with(['category', 'author'])
            ->orderByDesc('updated_at')
            ->limit(8)
            ->get();

        $popularArticles = $this->articleService->getPopular('24h', 5);

        $systemInfo = [
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'cache_driver' => (string) config('cache.default'),
            'db_driver' => (string) config('database.default'),
        ];

        return view('admin.dashboard', [
            'stats' => $stats,
            'trafficSeries' => $trafficSeries,
            'categoryBreakdown' => $categoryBreakdown,
            'draftQueue' => $draftQueue,
            'scheduledQueue' => $scheduledQueue,
            'recentArticles' => $recentArticles,
            'popularArticles' => $popularArticles,
            'systemInfo' => $systemInfo,
        ]);
    }
}
