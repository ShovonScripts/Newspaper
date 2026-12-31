<?php

namespace App\Support;

/**
 * Centralized cache key constants and builders.
 *
 * Never use Cache::tags() because production shared hosting may use
 * file or database cache drivers. See ADR-004.
 */
final class CacheKeys
{
    public const SITE_SETTINGS = 'site:settings:v1';
    public const NAV_CATEGORIES = 'nav:categories:v1';
    public const HOME_PAYLOAD = 'home:payload:v1';
    public const HOME_TRENDING_TAGS = 'home:trending_tags:v1';
    public const BREAKING_LATEST = 'breaking:latest:v1';
    public const WIDGET_LATEST = 'widget:latest:v1';
    public const ADS_ACTIVE = 'ads:active:v1';
    public const POLL_ACTIVE = 'poll:active:v1';
    public const FOOTER_PAGES = 'site:footer_pages:v1';
    public const DEFAULT_DISTRICT = 'prayer:default_district:v1';
    public const SEO_REDIRECTS = 'seo:redirects:v1';
    public const ROBOTS_TXT = 'seo:robots_txt:v1';
    public const FEED_RSS = 'feed:rss:v1';
    public const FEED_SITEMAP = 'feed:sitemap:v1';
    public const FEED_SITEMAP_NEWS = 'feed:sitemap:news:v1';
    public const FEED_SITEMAP_IMAGES = 'feed:sitemap:images:v1';
    public const FEED_SITEMAP_VIDEOS = 'feed:sitemap:videos:v1';
    public const ADMIN_NAV_COUNTS = 'admin:nav_counts:v1';
    public const ADMIN_MEDIA_STATS = 'admin:media_stats:v1';

    public static function widgetPopular(string $window = '24h'): string
    {
        $safe = $window === '7d' ? '7d' : '24h';

        return "widget:popular:{$safe}:v1";
    }

    public static function article(int $id): string
    {
        return "article:{$id}:v1";
    }

    public static function articleRelated(int $id): string
    {
        return "article:{$id}:related:v1";
    }

    public static function categoryPage(string $slug, int $page = 1): string
    {
        return "category:{$slug}:page:{$page}:v1";
    }

    public static function prayer(string $districtSlug, string $dateYmd): string
    {
        return "prayer:{$districtSlug}:{$dateYmd}";
    }

    public static function viewDedup(int $articleId, string $ip): string
    {
        return 'viewed:'.$articleId.':'.hash('sha256', $ip);
    }

    public static function galleryViewDedup(int $galleryId, string $ip): string
    {
        return 'gallery_viewed:'.$galleryId.':'.hash('sha256', $ip);
    }

    public static function adImpressionDedup(int $adId, string $ip): string
    {
        return 'ad_imp:'.$adId.':'.hash('sha256', $ip);
    }
}
