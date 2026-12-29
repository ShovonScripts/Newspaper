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
    }

    public function deleted(PhotoGallery $gallery): void
    {
        Cache::forget(CacheKeys::HOME_PAYLOAD);
    }
}
