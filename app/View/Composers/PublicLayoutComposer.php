<?php

namespace App\View\Composers;

use App\Models\Page;
use App\Services\ArticleService;
use App\Services\HomePageService;
use App\Support\BanglaHelper;
use App\Support\CacheKeys;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

class PublicLayoutComposer
{
    private const REQUEST_ATTR_KEY = '_public_layout_shared_data';

    public function __construct(
        private readonly HomePageService $homePageService,
        private readonly ArticleService $articleService
    ) {}

    public function compose(View $view): void
    {
        $req = app()->bound('request') ? request() : null;

        if ($req && $req->attributes->has(self::REQUEST_ATTR_KEY)) {
            $view->with($req->attributes->get(self::REQUEST_ATTR_KEY));

            return;
        }

        $data = $this->resolvePayload();

        if ($req) {
            $req->attributes->set(self::REQUEST_ATTR_KEY, $data);
        }

        $view->with($data);
    }

    /**
     * @return array<string, mixed>
     */
    private function resolvePayload(): array
    {
        $nowUtc = now('UTC');

        try {
            $hasTables = Schema::hasTable('categories') && Schema::hasTable('articles');
        } catch (Throwable) {
            $hasTables = false;
        }

        if (! $hasTables) {
            return [
                'siteSettings' => [],
                'navCategories' => ['primary' => collect(), 'more' => collect()],
                'trendingTags' => collect(),
                'activeAds' => [],
                'breakingNews' => [],
                'footerPages' => collect(),
                'todayBn' => BanglaHelper::formatDateBn($nowUtc),
                'todayBongabdoBn' => BanglaHelper::formatBongabdo($nowUtc),
            ];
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

        $footerPages = Cache::remember(
            CacheKeys::FOOTER_PAGES,
            now()->addHours(24),
            function (): Collection {
                if (! Schema::hasTable('pages')) {
                    return collect();
                }

                return Page::query()->active()->orderBy('id')->get(['slug', 'title_bn']);
            }
        );

        return [
            'siteSettings' => $this->homePageService->getSettings(),
            'navCategories' => $this->homePageService->getNavCategories(),
            'trendingTags' => $this->homePageService->getTrendingTags(),
            'activeAds' => $this->homePageService->getActiveAds(),
            'breakingNews' => $breakingNews,
            'footerPages' => $footerPages,
            'todayBn' => BanglaHelper::formatDateBn($nowUtc),
            'todayBongabdoBn' => BanglaHelper::formatBongabdo($nowUtc),
        ];
    }
}
