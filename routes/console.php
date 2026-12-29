<?php

use App\Models\Article;
use App\Support\CacheKeys;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('news:publish-scheduled', function () {
    $count = Article::query()
        ->where('status', 'scheduled')
        ->whereNotNull('published_at')
        ->where('published_at', '<=', now())
        ->update(['status' => 'published', 'updated_at' => now()]);

    if ($count > 0) {
        foreach ([
            CacheKeys::HOME_PAYLOAD,
            CacheKeys::BREAKING_LATEST,
            CacheKeys::WIDGET_LATEST,
            CacheKeys::FEED_RSS,
            CacheKeys::FEED_SITEMAP,
            CacheKeys::FEED_SITEMAP_NEWS,
        ] as $key) {
            Cache::forget($key);
        }
    }

    $this->info("Published {$count} scheduled article(s).");
})->purpose('Promote due scheduled articles to published status and clear news caches');

Schedule::command('news:publish-scheduled')->everyMinute()->withoutOverlapping();
