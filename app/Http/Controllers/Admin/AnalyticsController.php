<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdSlot;
use App\Models\Article;
use App\Models\ArticleViewDaily;
use App\Models\Category;
use App\Models\User;
use App\Support\BanglaHelper;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnalyticsController extends Controller
{
    public function index(Request $request): View
    {
        $days = $this->normalizeDays((int) $request->query('days', 30));

        return view('admin.analytics.index', [
            'analyticsProps' => [
                'initial' => $this->buildPayload($days),
                'urls' => [
                    'data' => route('admin.analytics.data'),
                    'export' => route('admin.analytics.export'),
                ],
            ],
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $days = $this->normalizeDays((int) $request->query('days', 30));

        return response()->json($this->buildPayload($days));
    }

    public function export(Request $request): StreamedResponse
    {
        $days = $this->normalizeDays((int) $request->query('days', 30));
        $payload = $this->buildPayload($days);
        $filename = 'newsroom-analytics-'.$days.'d-'.now()->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($payload): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            // UTF-8 BOM so Bangla characters open cleanly in Microsoft Excel
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['--- শীর্ষ সংবাদসমূহ ---']);
            fputcsv($out, ['আইডি', 'শিরোনাম', 'বিভাগ', 'প্রতিবেদক', 'পাঠক সংখ্যা', 'SEO স্কোর']);
            foreach ($payload['top_articles'] as $row) {
                fputcsv($out, [
                    $row['id'],
                    $this->csvSafe((string) $row['title']),
                    $this->csvSafe((string) $row['category_bn']),
                    $this->csvSafe((string) $row['author_bn']),
                    $row['views'],
                    $row['seo_score'],
                ]);
            }

            fputcsv($out, []);
            fputcsv($out, ['--- প্রতিবেদক পারফরম্যান্স ---']);
            fputcsv($out, ['প্রতিবেদক', 'রোল', 'প্রকাশিত সংবাদ', 'মোট পাঠক', 'গড় পাঠক', 'গড় SEO স্কোর']);
            foreach ($payload['authors'] as $row) {
                fputcsv($out, [
                    $this->csvSafe((string) $row['name_bn']),
                    $this->csvSafe((string) $row['role_bn']),
                    $row['articles_count'],
                    $row['total_views'],
                    $row['avg_views'],
                    $row['avg_seo'],
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function normalizeDays(int $days): int
    {
        return in_array($days, [7, 14, 30, 90], true) ? $days : 30;
    }

    /**
     * Neutralize spreadsheet formula injection (CWE-1236) on exported CSV cells.
     */
    private function csvSafe(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildPayload(int $days): array
    {
        $tz = (string) config('news.brand.display_timezone', 'Asia/Dhaka');
        $sinceDate = now($tz)->subDays($days - 1)->startOfDay();
        $sinceUtc = $sinceDate->copy()->utc();

        // 1. Daily views trend series
        $dailyMap = ArticleViewDaily::query()
            ->where('view_date', '>=', $sinceDate->format('Y-m-d'))
            ->select('view_date', DB::raw('SUM(views) as total_views'))
            ->groupBy('view_date')
            ->pluck('total_views', 'view_date')
            ->map(fn ($v) => (int) $v)
            ->all();

        $series = [];
        $periodViews = 0;
        for ($i = 0; $i < $days; $i++) {
            $d = $sinceDate->copy()->addDays($i);
            $key = $d->format('Y-m-d');
            $v = (int) ($dailyMap[$key] ?? 0);
            $periodViews += $v;
            $series[] = [
                'date' => $key,
                'label' => BanglaHelper::toBnDigits($d->format('d/m')),
                'views' => $v,
                'views_bn' => BanglaHelper::toBnDigits($v),
            ];
        }

        // 2. Overall Newsroom KPIs (single aggregate pass on articles + single pass on ad_slots)
        $articleKpis = Article::query()
            ->published()
            ->selectRaw(
                'COUNT(*) as published_total, '.
                'SUM(CASE WHEN published_at >= ? THEN 1 ELSE 0 END) as published_period, '.
                'COALESCE(SUM(view_count), 0) as lifetime_views, '.
                'COALESCE(AVG(seo_score), 0) as avg_seo',
                [$sinceUtc->toDateTimeString()]
            )
            ->first();

        $publishedTotal = (int) ($articleKpis?->published_total ?? 0);
        $publishedPeriod = (int) ($articleKpis?->published_period ?? 0);
        $lifetimeViews = (int) ($articleKpis?->lifetime_views ?? 0);
        $avgSeo = (int) round((float) ($articleKpis?->avg_seo ?? 0));

        $adTotals = AdSlot::query()
            ->selectRaw('COALESCE(SUM(impressions_count), 0) as impressions, COALESCE(SUM(clicks_count), 0) as clicks')
            ->first();
        $adImpressions = (int) ($adTotals?->impressions ?? 0);
        $adClicks = (int) ($adTotals?->clicks ?? 0);
        $adCtr = $adImpressions > 0 ? round(($adClicks / $adImpressions) * 100, 2) : 0.0;

        // 3. Category Breakdown (single GROUP BY query — zero N+1)
        $catAggregates = Article::query()
            ->published()
            ->selectRaw('category_id, COUNT(*) as articles_count, COALESCE(SUM(view_count), 0) as views')
            ->groupBy('category_id')
            ->get()
            ->keyBy('category_id');

        $categoryStats = Category::query()
            ->whereNull('parent_id')
            ->active()
            ->get(['id', 'name_bn', 'slug'])
            ->map(function (Category $cat) use ($catAggregates): array {
                $agg = $catAggregates->get($cat->id);
                $count = (int) ($agg?->articles_count ?? 0);
                $views = (int) ($agg?->views ?? 0);

                return [
                    'id' => $cat->id,
                    'name_bn' => $cat->name_bn,
                    'articles_count' => $count,
                    'articles_count_bn' => BanglaHelper::toBnDigits($count),
                    'views' => $views,
                    'views_bn' => BanglaHelper::toBnDigits($views),
                ];
            })
            ->sortByDesc('views')
            ->values()
            ->all();

        $maxCatViews = max(1, (int) collect($categoryStats)->max('views'));
        foreach ($categoryStats as &$cs) {
            $cs['pct'] = (int) round(($cs['views'] / $maxCatViews) * 100);
        }
        unset($cs);

        // 4. Author / Reporter Leaderboard (single GROUP BY query — zero N+1)
        $authorAggregates = Article::query()
            ->published()
            ->whereNotNull('author_id')
            ->selectRaw('author_id, COUNT(*) as articles_count, COALESCE(SUM(view_count), 0) as views, COALESCE(AVG(seo_score), 0) as avg_seo')
            ->groupBy('author_id')
            ->get()
            ->keyBy('author_id');

        $authors = User::query()
            ->where('is_active', true)
            ->get(['id', 'name', 'name_bn', 'role', 'designation_bn'])
            ->map(function (User $u) use ($authorAggregates): array {
                $agg = $authorAggregates->get($u->id);
                $count = (int) ($agg?->articles_count ?? 0);
                $views = (int) ($agg?->views ?? 0);
                $avgViews = $count > 0 ? (int) round($views / $count) : 0;
                $avgSeoScore = $count > 0 ? (int) round((float) ($agg?->avg_seo ?? 0)) : 0;

                return [
                    'id' => $u->id,
                    'name_bn' => $u->name_bn ?: $u->name,
                    'designation_bn' => $u->designation_bn ?: '',
                    'role_bn' => BanglaHelper::roleLabelBn($u->role),
                    'articles_count' => $count,
                    'articles_count_bn' => BanglaHelper::toBnDigits($count),
                    'total_views' => $views,
                    'total_views_bn' => BanglaHelper::toBnDigits($views),
                    'avg_views' => $avgViews,
                    'avg_views_bn' => BanglaHelper::toBnDigits($avgViews),
                    'avg_seo' => $avgSeoScore,
                    'avg_seo_bn' => BanglaHelper::toBnDigits($avgSeoScore),
                ];
            })
            ->sortByDesc('total_views')
            ->values()
            ->all();

        // 5. Top 15 Stories
        $topArticles = Article::query()
            ->published()
            ->with(['category:id,name_bn,slug', 'subcategory:id,slug', 'author:id,name,name_bn'])
            ->orderByDesc('view_count')
            ->limit(15)
            ->get(['id', 'category_id', 'subcategory_id', 'author_id', 'title', 'view_count', 'seo_score', 'published_at'])
            ->map(fn (Article $a): array => [
                'id' => $a->id,
                'title' => $a->title,
                'category_bn' => $a->category?->name_bn ?? '—',
                'author_bn' => $a->author ? ($a->author->name_bn ?: $a->author->name) : 'স্টাফ',
                'views' => (int) $a->view_count,
                'views_bn' => BanglaHelper::toBnDigits((int) $a->view_count),
                'seo_score' => (int) ($a->seo_score ?? 0),
                'seo_score_bn' => BanglaHelper::toBnDigits((int) ($a->seo_score ?? 0)),
                'edit_url' => route('admin.articles.edit', $a),
                'public_url' => url($a->url),
            ])
            ->values()
            ->all();

        return [
            'days' => $days,
            'kpis' => [
                'period_views' => $periodViews,
                'period_views_bn' => BanglaHelper::toBnDigits($periodViews),
                'lifetime_views' => $lifetimeViews,
                'lifetime_views_bn' => BanglaHelper::toBnDigits($lifetimeViews),
                'published_total_bn' => BanglaHelper::toBnDigits($publishedTotal),
                'published_period_bn' => BanglaHelper::toBnDigits($publishedPeriod),
                'avg_seo' => $avgSeo,
                'avg_seo_bn' => BanglaHelper::toBnDigits($avgSeo),
                'ad_impressions_bn' => BanglaHelper::toBnDigits($adImpressions),
                'ad_clicks_bn' => BanglaHelper::toBnDigits($adClicks),
                'ad_ctr_bn' => BanglaHelper::toBnDigits(number_format($adCtr, 2)).'%',
            ],
            'series' => $series,
            'categories' => $categoryStats,
            'authors' => $authors,
            'top_articles' => $topArticles,
        ];
    }
}
