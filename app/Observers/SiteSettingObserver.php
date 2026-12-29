<?php

namespace App\Observers;

use App\Support\CacheKeys;
use Illuminate\Support\Facades\Cache;

class SiteSettingObserver
{
    public function saved(): void
    {
        $this->invalidate();
    }

    public function deleted(): void
    {
        $this->invalidate();
    }

    private function invalidate(): void
    {
        Cache::forget(CacheKeys::SITE_SETTINGS);
        Cache::forget(CacheKeys::HOME_PAYLOAD);
        Cache::forget(CacheKeys::ROBOTS_TXT);
        Cache::forget(CacheKeys::FEED_RSS);
        Cache::forget(CacheKeys::FEED_SITEMAP);
        Cache::forget(CacheKeys::FEED_SITEMAP_NEWS);
    }
}
