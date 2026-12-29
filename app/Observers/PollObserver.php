<?php

namespace App\Observers;

use App\Models\Poll;
use App\Support\CacheKeys;
use Illuminate\Support\Facades\Cache;

class PollObserver
{
    public function saved(Poll $poll): void
    {
        Cache::forget(CacheKeys::HOME_PAYLOAD);
        Cache::forget(CacheKeys::POLL_ACTIVE);
    }

    public function deleted(Poll $poll): void
    {
        Cache::forget(CacheKeys::HOME_PAYLOAD);
        Cache::forget(CacheKeys::POLL_ACTIVE);
    }
}
