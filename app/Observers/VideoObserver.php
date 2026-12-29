<?php

namespace App\Observers;

use App\Support\CacheKeys;
use Illuminate\Support\Facades\Cache;

class VideoObserver
{
    public function saved(): void
    {
        Cache::forget(CacheKeys::HOME_PAYLOAD);
        Cache::forget(CacheKeys::FEED_SITEMAP_VIDEOS);
    }

    public function deleted(): void
    {
        Cache::forget(CacheKeys::HOME_PAYLOAD);
        Cache::forget(CacheKeys::FEED_SITEMAP_VIDEOS);
    }
}
