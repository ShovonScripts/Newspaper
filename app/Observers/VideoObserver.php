<?php

namespace App\Observers;

use App\Support\CacheKeys;
use Illuminate\Support\Facades\Cache;

class VideoObserver
{
    public function saved(): void
    {
        Cache::forget(CacheKeys::HOME_PAYLOAD);
    }

    public function deleted(): void
    {
        Cache::forget(CacheKeys::HOME_PAYLOAD);
    }
}
