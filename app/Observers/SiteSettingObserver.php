<?php

namespace App\Observers;

use App\Support\CacheKeys;
use Illuminate\Support\Facades\Cache;

class SiteSettingObserver
{
    public function saved(): void
    {
        Cache::forget(CacheKeys::SITE_SETTINGS);
        Cache::forget(CacheKeys::HOME_PAYLOAD);
    }

    public function deleted(): void
    {
        Cache::forget(CacheKeys::SITE_SETTINGS);
        Cache::forget(CacheKeys::HOME_PAYLOAD);
    }
}
