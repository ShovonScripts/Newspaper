<?php

namespace App\Observers;

use App\Support\CacheKeys;
use Illuminate\Support\Facades\Cache;

class AdSlotObserver
{
    public function saved(): void
    {
        Cache::forget(CacheKeys::ADS_ACTIVE);
    }

    public function deleted(): void
    {
        Cache::forget(CacheKeys::ADS_ACTIVE);
    }
}
