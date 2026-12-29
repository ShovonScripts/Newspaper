<?php

namespace App\Observers;

use App\Support\CacheKeys;
use Illuminate\Support\Facades\Cache;

class SeoRedirectObserver
{
    public function saved(): void
    {
        Cache::forget(CacheKeys::SEO_REDIRECTS);
    }

    public function deleted(): void
    {
        Cache::forget(CacheKeys::SEO_REDIRECTS);
    }
}
