<?php

namespace App\Observers;

use App\Support\CacheKeys;
use Illuminate\Support\Facades\Cache;

class TagObserver
{
    public function saved(): void
    {
        Cache::forget(CacheKeys::HOME_TRENDING_TAGS);
    }

    public function deleted(): void
    {
        Cache::forget(CacheKeys::HOME_TRENDING_TAGS);
    }
}
