<?php

namespace App\Services;

use App\Models\Article;
use App\Models\Category;
use App\Models\Page;
use App\Models\PhotoGallery;
use App\Models\SiteSetting;
use App\Models\Video;
use App\Support\CacheKeys;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

class FeedService
{
    private function siteName(): string
    {
        try {
            if (Schema::hasTable('site_settings')) {
                $settings = Cache::remember(
                    CacheKeys::SITE_SETTINGS,
                    now()->addHours(24),
                    fn (): array => SiteSetting::query()->pluck('value', 'key')->all()
                );
                $name = trim((string) ($settings['site_name_bn'] ?? ''));
                if ($name !== '') {
                    return $name;
                }
            }
        } catch (Throwable) {
            // Fall back to config default.
        }

        return (string) config('news.brand.name_bn', 'বাংলা মেইল');
    }

    public function buildRss(): string
    {
        return Cache::remember(
            CacheKeys::FEED_RSS,
            now()->addMinutes(10),
            function (): string {
                $siteName = $this->esc($this->siteName());
                $siteUrl = $this->esc(url('/'));
                $feedUrl = $this->esc(url('/rss/rss.xml'));

                $articles = Article::query()
                    ->published()
                    ->with(['category', 'subcategory', 'author', 'featuredImage'])
                    ->orderByDesc('published_at')
                    ->limit(30)
                    ->get();

                $items = '';
                foreach ($articles as $article) {
                    $title = $this->esc($article->title);
                    $link = $this->esc(url($article->url));
                    $desc = $this->esc($article->excerpt ?: mb_substr(strip_tags($article->body_html), 0, 200));
                    $pubDate = ($article->published_at ?? $article->created_at)->toRssString();
                    $catName = $this->esc($article->category?->name_bn ?? 'সংবাদ');
                    $creator = $this->esc($article->author?->name_bn ?: ($article->reporter_name ?: 'ডেস্ক রিপোর্ট'));

                    $mediaXml = '';
                    if (! empty($article->featuredImage?->path)) {
                        $imgUrl = $this->esc(url('/img/resize/lead_lg/'.ltrim($article->featuredImage->path, '/')));
                        $mediaXml = "      <enclosure url=\"{$imgUrl}\" type=\"image/webp\" length=\"0\" />\n"
                            ."      <media:content url=\"{$imgUrl}\" medium=\"image\" width=\"640\" height=\"360\" />\n";
                    }

                    $items .= "    <item>\n"
                        ."      <title>{$title}</title>\n"
                        ."      <link>{$link}</link>\n"
                        ."      <guid isPermaLink=\"true\">{$link}</guid>\n"
                        ."      <category>{$catName}</category>\n"
                        ."      <dc:creator>{$creator}</dc:creator>\n"
                        ."      <pubDate>{$pubDate}</pubDate>\n"
                        ."      <description>{$desc}</description>\n"
                        .$mediaXml
                        ."    </item>\n";
                }

                return "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
                    ."<rss version=\"2.0\" xmlns:atom=\"http://www.w3.org/2005/Atom\" xmlns:media=\"http://search.yahoo.com/mrss/\" xmlns:dc=\"http://purl.org/dc/elements/1.1/\">\n"
                    ."  <channel>\n"
                    ."    <title>{$siteName}</title>\n"
                    ."    <link>{$siteUrl}</link>\n"
                    ."    <description>{$siteName} — সর্বশেষ বাংলা সংবাদ</description>\n"
                    ."    <language>bn-BD</language>\n"
                    ."    <atom:link href=\"{$feedUrl}\" rel=\"self\" type=\"application/rss+xml\" />\n"
                    .$items
                    ."  </channel>\n"
                    ."</rss>\n";
            }
        );
    }

    public function buildSitemapIndex(): string
    {
        return Cache::remember(
            CacheKeys::FEED_SITEMAP,
            now()->addMinutes(15),
            function (): string {
                $now = now()->utc()->toIso8601ZuluString();
                $newsUrl = $this->esc(url('/news-sitemap.xml'));
                $imgSitemapUrl = $this->esc(url('/image-sitemap.xml'));
                $vidSitemapUrl = $this->esc(url('/video-sitemap.xml'));
                $urls = $this->urlEntry(url('/'), $now, 'hourly', '1.0');

                foreach (['/latest-news', '/photo', '/poll', '/country-map', '/namaz-time', '/calendar', '/archive', '/converter'] as $utilityPath) {
                    $urls .= $this->urlEntry(url($utilityPath), $now, 'daily', '0.7');
                }

                $categories = Category::query()
                    ->active()
                    ->with('parent:id,slug')
                    ->get(['id', 'parent_id', 'slug', 'updated_at']);

                foreach ($categories as $cat) {
                    $path = $cat->parent ? "/{$cat->parent->slug}/{$cat->slug}" : "/{$cat->slug}";
                    $lastmod = ($cat->updated_at ?? now())->utc()->toIso8601ZuluString();
                    $urls .= $this->urlEntry(url($path), $lastmod, 'hourly', $cat->parent ? '0.7' : '0.8');
                }

                if (Schema::hasTable('pages')) {
                    foreach (Page::query()->active()->get(['slug', 'updated_at']) as $page) {
                        $lastmod = ($page->updated_at ?? now())->utc()->toIso8601ZuluString();
                        $urls .= $this->urlEntry(url("/page/{$page->slug}"), $lastmod, 'monthly', '0.5');
                    }
                }

                if (Schema::hasTable('photo_galleries')) {
                    $galleries = PhotoGallery::query()
                        ->published()
                        ->orderByDesc('published_at')
                        ->limit(100)
                        ->get(['id', 'updated_at', 'published_at']);

                    foreach ($galleries as $gal) {
                        $lastmod = ($gal->updated_at ?? $gal->published_at ?? now())->utc()->toIso8601ZuluString();
                        $urls .= $this->urlEntry(url("/photo/{$gal->id}"), $lastmod, 'weekly', '0.6');
                    }
                }

                $articles = Article::query()
                    ->published()
                    ->where(fn ($q) => $q->whereNull('meta_robots')->orWhere('meta_robots', 'not like', '%noindex%'))
                    ->with(['category:id,slug', 'subcategory:id,slug', 'featuredImage:id,path,caption'])
                    ->orderByDesc('published_at')
                    ->limit(500)
                    ->get(['id', 'title', 'category_id', 'subcategory_id', 'featured_image_id', 'published_at', 'updated_at']);

                foreach ($articles as $article) {
                    $lastmod = ($article->updated_at ?? $article->published_at ?? now())->utc()->toIso8601ZuluString();
                    $imgXml = '';
                    if (! empty($article->featuredImage?->path)) {
                        $imgLoc = $this->esc(url('/img/resize/hero_xl/'.ltrim($article->featuredImage->path, '/')));
                        $imgTitle = $this->esc($article->title);
                        $imgXml = "    <image:image>\n      <image:loc>{$imgLoc}</image:loc>\n      <image:title>{$imgTitle}</image:title>\n    </image:image>\n";
                    }
                    $urls .= $this->urlEntry(url($article->url), $lastmod, 'weekly', '0.8', $imgXml);
                }

                return "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
                    ."<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\" xmlns:image=\"http://www.google.com/schemas/sitemap-image/1.1\">\n"
                    ."  <!-- Google News: {$newsUrl} | Image: {$imgSitemapUrl} | Video: {$vidSitemapUrl} -->\n"
                    .$urls
                    ."</urlset>\n";
            }
        );
    }

    public function buildNewsSitemap(): string
    {
        return Cache::remember(
            CacheKeys::FEED_SITEMAP_NEWS,
            now()->addMinutes(10),
            function (): string {
                $siteName = $this->esc($this->siteName());
                $articles = Article::query()
                    ->published()
                    ->where('published_at', '>=', now()->subHours(48))
                    ->where(fn ($q) => $q->whereNull('meta_robots')->orWhere('meta_robots', 'not like', '%noindex%'))
                    ->with(['category', 'subcategory', 'tags', 'featuredImage'])
                    ->orderByDesc('published_at')
                    ->limit(1000)
                    ->get();

                $entries = '';
                foreach ($articles as $article) {
                    $loc = $this->esc(url($article->url));
                    $title = $this->esc($article->title);
                    $pubDate = ($article->published_at ?? $article->created_at)->utc()->toIso8601ZuluString();

                    $kwParts = array_values(array_unique(array_filter(array_merge(
                        $article->focus_keyword ? [trim($article->focus_keyword)] : [],
                        $article->meta_keywords ? array_map('trim', explode(',', $article->meta_keywords)) : [],
                        $article->tags->pluck('name_bn')->all()
                    ))));
                    $kwXml = $kwParts !== []
                        ? '      <news:keywords>'.$this->esc(implode(', ', array_slice($kwParts, 0, 10)))."</news:keywords>\n"
                        : '';

                    $imgXml = '';
                    if (! empty($article->featuredImage?->path)) {
                        $imgLoc = $this->esc(url("/img/og-banner/{$article->id}"));
                        $imgXml = "    <image:image>\n      <image:loc>{$imgLoc}</image:loc>\n      <image:title>{$title}</image:title>\n    </image:image>\n";
                    }

                    $entries .= "  <url>\n"
                        ."    <loc>{$loc}</loc>\n"
                        ."    <news:news>\n"
                        ."      <news:publication>\n"
                        ."        <news:name>{$siteName}</news:name>\n"
                        ."        <news:language>bn</news:language>\n"
                        ."      </news:publication>\n"
                        ."      <news:publication_date>{$pubDate}</news:publication_date>\n"
                        ."      <news:title>{$title}</news:title>\n"
                        .$kwXml
                        ."    </news:news>\n"
                        .$imgXml
                        ."  </url>\n";
                }

                return "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
                    ."<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\" xmlns:news=\"http://www.google.com/schemas/sitemap-news/0.9\" xmlns:image=\"http://www.google.com/schemas/sitemap-image/1.1\">\n"
                    .$entries
                    ."</urlset>\n";
            }
        );
    }

    public function buildImageSitemap(): string
    {
        return Cache::remember(
            CacheKeys::FEED_SITEMAP_IMAGES,
            now()->addMinutes(30),
            function (): string {
                $entries = '';

                $articles = Article::query()
                    ->published()
                    ->whereNotNull('featured_image_id')
                    ->where(fn ($q) => $q->whereNull('meta_robots')->orWhere('meta_robots', 'not like', '%noindex%'))
                    ->with(['category:id,slug', 'subcategory:id,slug', 'featuredImage:id,path,caption'])
                    ->orderByDesc('published_at')
                    ->limit(300)
                    ->get(['id', 'title', 'image_caption', 'category_id', 'subcategory_id', 'featured_image_id']);

                foreach ($articles as $article) {
                    if (empty($article->featuredImage?->path)) {
                        continue;
                    }
                    $loc = $this->esc(url($article->url));
                    $imgLoc = $this->esc(url('/img/resize/hero_xl/'.ltrim($article->featuredImage->path, '/')));
                    $title = $this->esc($article->title);
                    $caption = $this->esc($article->image_caption ?: $article->featuredImage->caption ?: $article->title);

                    $entries .= "  <url>\n"
                        ."    <loc>{$loc}</loc>\n"
                        ."    <image:image>\n"
                        ."      <image:loc>{$imgLoc}</image:loc>\n"
                        ."      <image:title>{$title}</image:title>\n"
                        ."      <image:caption>{$caption}</image:caption>\n"
                        ."    </image:image>\n"
                        ."  </url>\n";
                }

                if (Schema::hasTable('photo_galleries')) {
                    $galleries = PhotoGallery::query()
                        ->published()
                        ->with(['items.media'])
                        ->orderByDesc('published_at')
                        ->limit(50)
                        ->get();

                    foreach ($galleries as $gal) {
                        $imgBlocks = '';
                        foreach ($gal->items as $item) {
                            if (empty($item->media?->path)) {
                                continue;
                            }
                            $imgLoc = $this->esc(url('/img/resize/hero_xl/'.ltrim($item->media->path, '/')));
                            $cap = $this->esc($item->caption ?: $gal->title);
                            $imgBlocks .= "    <image:image>\n"
                                ."      <image:loc>{$imgLoc}</image:loc>\n"
                                ."      <image:title>".$this->esc($gal->title)."</image:title>\n"
                                ."      <image:caption>{$cap}</image:caption>\n"
                                ."    </image:image>\n";
                        }
                        if ($imgBlocks !== '') {
                            $entries .= "  <url>\n"
                                .'    <loc>'.$this->esc(url($gal->url))."</loc>\n"
                                .$imgBlocks
                                ."  </url>\n";
                        }
                    }
                }

                return "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
                    ."<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\" xmlns:image=\"http://www.google.com/schemas/sitemap-image/1.1\">\n"
                    .$entries
                    ."</urlset>\n";
            }
        );
    }

    public function buildVideoSitemap(): string
    {
        return Cache::remember(
            CacheKeys::FEED_SITEMAP_VIDEOS,
            now()->addMinutes(30),
            function (): string {
                $entries = '';
                $homeLoc = $this->esc(url('/'));

                $videos = Video::query()
                    ->published()
                    ->orderByDesc('id')
                    ->limit(100)
                    ->get();

                foreach ($videos as $video) {
                    $thumb = $this->esc($video->youtube_thumbnail);
                    $title = $this->esc($video->title);
                    $player = $this->esc("https://www.youtube.com/embed/{$video->youtube_id}");
                    $pubDate = ($video->published_at ?? $video->created_at ?? now())->utc()->toIso8601ZuluString();

                    $entries .= "  <url>\n"
                        ."    <loc>{$homeLoc}</loc>\n"
                        ."    <video:video>\n"
                        ."      <video:thumbnail_loc>{$thumb}</video:thumbnail_loc>\n"
                        ."      <video:title>{$title}</video:title>\n"
                        ."      <video:description>{$title}</video:description>\n"
                        ."      <video:player_loc>{$player}</video:player_loc>\n"
                        ."      <video:publication_date>{$pubDate}</video:publication_date>\n"
                        ."      <video:family_friendly>yes</video:family_friendly>\n"
                        ."    </video:video>\n"
                        ."  </url>\n";
                }

                return "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
                    ."<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\" xmlns:video=\"http://www.google.com/schemas/sitemap-video/1.1\">\n"
                    .$entries
                    ."</urlset>\n";
            }
        );
    }

    public function defaultRobotsTxt(): string
    {
        $sitemap = url('/sitemap.xml');
        $newsSitemap = url('/news-sitemap.xml');
        $imageSitemap = url('/image-sitemap.xml');
        $videoSitemap = url('/video-sitemap.xml');

        return implode("\n", [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /admin/',
            'Disallow: /api/',
            'Disallow: /ad/click/',
            'Disallow: /search?*',
            '',
            "Sitemap: {$sitemap}",
            "Sitemap: {$newsSitemap}",
            "Sitemap: {$imageSitemap}",
            "Sitemap: {$videoSitemap}",
            '',
        ]);
    }

    public function buildRobotsTxt(): string
    {
        return Cache::remember(
            CacheKeys::ROBOTS_TXT,
            now()->addHours(6),
            function (): string {
                try {
                    if (Schema::hasTable('site_settings')) {
                        $custom = trim((string) SiteSetting::query()->where('key', 'seo_robots_txt')->value('value'));
                        if ($custom !== '') {
                            return $custom."\n";
                        }
                    }
                } catch (Throwable) {
                    // Use default robots.txt safely.
                }

                return $this->defaultRobotsTxt();
            }
        );
    }

    private function urlEntry(string $loc, string $lastmod, string $changefreq, string $priority, string $extraXml = ''): string
    {
        $escapedLoc = $this->esc($loc);

        return "  <url>\n"
            ."    <loc>{$escapedLoc}</loc>\n"
            ."    <lastmod>{$lastmod}</lastmod>\n"
            ."    <changefreq>{$changefreq}</changefreq>\n"
            ."    <priority>{$priority}</priority>\n"
            .$extraXml
            ."  </url>\n";
    }

    private function esc(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
