<?php

namespace App\Observers;

use App\Models\PhotoGallery;
use App\Support\CacheKeys;
use Illuminate\Support\Facades\Cache;

class PhotoGalleryObserver
{
    public function saved(PhotoGallery $gallery): void
    {
        Cache::forget(CacheKeys::HOME_PAYLOAD);
        Cache::forget(CacheKeys::FEED_SITEMAP);
        Cache::forget(CacheKeys::FEED_SITEMAP_IMAGES);
    }

    public function deleted(PhotoGallery $gallery): void
    {
        Cache::forget(CacheKeys::HOME_PAYLOAD);
        Cache::forget(CacheKeys::FEED_SITEMAP);
        Cache::forget(CacheKeys::FEED_SITEMAP_IMAGES);
    }
}
