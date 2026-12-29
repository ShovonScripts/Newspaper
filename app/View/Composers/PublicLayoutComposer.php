<?php

namespace App\View\Composers;

use App\Models\Page;
use App\Services\ArticleService;
use App\Services\HomePageService;
use App\Support\BanglaHelper;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

class PublicLayoutComposer
{
    public function __construct(
        private readonly HomePageService $homePageService,
        private readonly ArticleService $articleService
    ) {}

    public function compose(View $view): void
    {
        try {
            $hasTables = Schema::hasTable('categories') && Schema::hasTable('articles');
        } catch (Throwable) {
            $hasTables = false;
        }

        if (! $hasTables) {
            $view->with([
                'siteSettings' => [],
                'navCategories' => ['primary' => collect(), 'more' => collect()],
                'trendingTags' => collect(),
                'activeAds' => [],
                'breakingNews' => [],
                'footerPages' => collect(),
                'todayBn' => BanglaHelper::formatDateBn(now('UTC')),
            ]);

            return;
        }

        $breakingNews = $this->articleService->getBreaking(10)
            ->map(fn ($article) => [
                'id' => $article->id,
                'title' => $article->title,
                'url' => $article->url,
                'published_at' => ($article->published_at ?? $article->created_at)?->utc()->toIso8601ZuluString(),
            ])
            ->values()
            ->all();

        $footerPages = Schema::hasTable('pages')
            ? Page::query()->active()->orderBy('id')->get(['slug', 'title_bn'])
            : collect();

        $view->with([
            'siteSettings' => $this->homePageService->getSettings(),
            'navCategories' => $this->homePageService->getNavCategories(),
            'trendingTags' => $this->homePageService->getTrendingTags(),
            'activeAds' => $this->homePageService->getActiveAds(),
            'breakingNews' => $breakingNews,
            'footerPages' => $footerPages,
            'todayBn' => BanglaHelper::formatDateBn(now('UTC')),
        ]);
    }
}
