<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\District;
use App\Services\ArticleService;
use App\Services\HomePageService;
use App\Services\PrayerTimeService;
use App\Services\SeoSchemaService;
use App\Support\CacheKeys;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

class HomeController extends Controller
{
    public function __construct(
        private readonly HomePageService $homePageService,
        private readonly ArticleService $articleService,
        private readonly SeoSchemaService $seoSchemaService,
        private readonly PrayerTimeService $prayerTimeService
    ) {}

    public function index(Request $request): View
    {
        $seo = $this->seoSchemaService->forHome();

        try {
            $hasTables = Schema::hasTable('articles') && Schema::hasTable('categories');
        } catch (Throwable) {
            $hasTables = false;
        }

        if (! $hasTables) {
            return view('pages.home', [
                'seo' => $seo,
                'leads' => collect(),
                'specialTitle' => 'বিশেষ আয়োজন',
                'specialArticles' => collect(),
                'categoryBlocks' => [],
                'videos' => collect(),
                'galleries' => collect(),
                'activePoll' => null,
                'latestSummaries' => [],
                'popularSummaries' => [],
                'prayerTimes' => null,
            ]);
        }

        $payload = $this->homePageService->getPayload();
        $featuredPoll = $this->homePageService->getFeaturedPoll();
        $activePoll = null;
        if ($featuredPoll) {
            $cookieVal = $request->cookie("bm_poll_{$featuredPoll->id}");
            $votedOptionId = is_numeric($cookieVal) ? (int) $cookieVal : null;
            $activePoll = $featuredPoll->toPublicPayload($votedOptionId);
        }

        $dhaka = Cache::remember(
            CacheKeys::DEFAULT_DISTRICT,
            now()->addHours(24),
            fn () => Schema::hasTable('districts')
                ? District::query()->where('slug', config('news.prayer.default_district', 'dhaka'))->first()
                : null
        );
        $prayerTimes = $dhaka ? $this->prayerTimeService->getDailyTimes($dhaka) : null;

        $latestSummaries = collect($payload['latest'])
            ->map(fn ($article) => $this->articleService->formatSummary($article))
            ->values()
            ->all();

        $popularSummaries = collect($payload['popular'])
            ->map(function ($article): array {
                $summary = $this->articleService->formatSummary($article);
                $summary['views'] = (int) ($article->getAttribute('period_views') ?? $article->view_count);

                return $summary;
            })
            ->values()
            ->all();

        return view('pages.home', [
            'seo' => $seo,
            'leads' => $payload['leads'],
            'specialTitle' => $payload['special_title'],
            'specialArticles' => $payload['special_articles'],
            'categoryBlocks' => $payload['category_blocks'],
            'videos' => $payload['videos'],
            'galleries' => $payload['galleries'] ?? collect(),
            'activePoll' => $activePoll,
            'latestSummaries' => $latestSummaries,
            'popularSummaries' => $popularSummaries,
            'prayerTimes' => $prayerTimes,
        ]);
    }
}
