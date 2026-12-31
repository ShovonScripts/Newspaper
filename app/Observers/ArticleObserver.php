<?php

namespace App\Observers;

use App\Models\Article;
use App\Models\Category;
use App\Services\ImageOptimizationService;
use App\Support\CacheKeys;
use Illuminate\Support\Facades\Cache;

class ArticleObserver
{
    public function __construct(
        private readonly ImageOptimizationService $imageService
    ) {}

    public function saved(Article $article): void
    {
        $this->invalidate($article);

        if ($article->wasChanged('featured_image_id')) {
            $this->imageService->purgeOgBanner($article->id);
        }
    }

    public function deleted(Article $article): void
    {
        $this->invalidate($article);
        $this->imageService->purgeOgBanner($article->id);
    }

    public function restored(Article $article): void
    {
        $this->invalidate($article);
    }

    private function invalidate(Article $article): void
    {
        foreach ([
            CacheKeys::HOME_PAYLOAD,
            CacheKeys::BREAKING_LATEST,
            CacheKeys::WIDGET_LATEST,
            CacheKeys::FEED_RSS,
            CacheKeys::FEED_SITEMAP,
            CacheKeys::FEED_SITEMAP_NEWS,
            CacheKeys::FEED_SITEMAP_IMAGES,
            CacheKeys::ADMIN_NAV_COUNTS,
            CacheKeys::ADMIN_MEDIA_STATS,
            CacheKeys::article($article->id),
            CacheKeys::articleRelated($article->id),
        ] as $key) {
            Cache::forget($key);
        }

        $categoryIds = array_filter([
            $article->category_id,
            $article->subcategory_id,
            $article->getOriginal('category_id'),
            $article->getOriginal('subcategory_id'),
        ]);

        if ($categoryIds !== []) {
            $slugs = Category::query()->whereIn('id', array_unique($categoryIds))->pluck('slug');
            foreach ($slugs as $slug) {
                for ($page = 1; $page <= 3; $page++) {
                    Cache::forget(CacheKeys::categoryPage($slug, $page));
                }
            }
        }
    }
}
