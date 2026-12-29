<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ActivityLogger;
use App\Support\CacheKeys;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;

class CacheController extends Controller
{
    public function clear(): RedirectResponse
    {
        foreach ([
            CacheKeys::SITE_SETTINGS,
            CacheKeys::NAV_CATEGORIES,
            CacheKeys::HOME_PAYLOAD,
            CacheKeys::HOME_TRENDING_TAGS,
            CacheKeys::BREAKING_LATEST,
            CacheKeys::WIDGET_LATEST,
            CacheKeys::widgetPopular('24h'),
            CacheKeys::widgetPopular('7d'),
            CacheKeys::ADS_ACTIVE,
            CacheKeys::POLL_ACTIVE,
            CacheKeys::FOOTER_PAGES,
            CacheKeys::DEFAULT_DISTRICT,
            CacheKeys::SEO_REDIRECTS,
            CacheKeys::ROBOTS_TXT,
            CacheKeys::FEED_RSS,
            CacheKeys::FEED_SITEMAP,
            CacheKeys::FEED_SITEMAP_NEWS,
            CacheKeys::FEED_SITEMAP_IMAGES,
            CacheKeys::FEED_SITEMAP_VIDEOS,
        ] as $key) {
            Cache::forget($key);
        }

        Cache::flush();
        ActivityLogger::log('system.cache_cleared', 'অ্যাপ্লিকেশন ক্যাশ পরিষ্কার করা হয়েছে।');

        return back()->with('success', 'সিস্টেম ক্যাশ সফলভাবে পরিষ্কার করা হয়েছে।');
    }
}
