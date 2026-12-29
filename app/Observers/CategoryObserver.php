<?php

namespace App\Observers;

use App\Models\Category;
use App\Support\CacheKeys;
use Illuminate\Support\Facades\Cache;

class CategoryObserver
{
    public function saved(Category $category): void
    {
        $this->invalidate($category);
    }

    public function deleted(Category $category): void
    {
        $this->invalidate($category);
    }

    private function invalidate(Category $category): void
    {
        Cache::forget(CacheKeys::NAV_CATEGORIES);
        Cache::forget(CacheKeys::HOME_PAYLOAD);
        Cache::forget(CacheKeys::FEED_SITEMAP);
        for ($page = 1; $page <= 3; $page++) {
            Cache::forget(CacheKeys::categoryPage($category->slug, $page));
        }
    }
}
