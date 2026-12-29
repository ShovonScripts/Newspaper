<?php

namespace App\Observers;

use App\Support\CacheKeys;
use Illuminate\Support\Facades\Cache;

class PageObserver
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
        Cache::forget(CacheKeys::FOOTER_PAGES);
        Cache::forget(CacheKeys::FEED_SITEMAP);
    }
}
