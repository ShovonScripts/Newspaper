<?php

namespace App\Services;

use App\Models\Article;
use App\Models\Category;
use App\Support\CacheKeys;
use Illuminate\Support\Facades\Cache;

class FeedService
{
    public function buildRss(): string
    {
        return Cache::remember(
            CacheKeys::FEED_RSS,
            now()->addMinutes(10),
            function (): string {
                $siteName = $this->esc((string) config('news.brand.name_bn', 'বাংলা মেইল'));
                $siteUrl = $this->esc(url('/'));
                $feedUrl = $this->esc(url('/rss/rss.xml'));

                $articles = Article::query()
                    ->published()
                    ->with(['category', 'subcategory'])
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

                    $items .= "    <item>\n"
                        ."      <title>{$title}</title>\n"
                        ."      <link>{$link}</link>\n"
                        ."      <guid isPermaLink=\"true\">{$link}</guid>\n"
                        ."      <category>{$catName}</category>\n"
                        ."      <pubDate>{$pubDate}</pubDate>\n"
                        ."      <description>{$desc}</description>\n"
                        ."    </item>\n";
                }

                return "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
                    ."<rss version=\"2.0\" xmlns:atom=\"http://www.w3.org/2005/Atom\">\n"
                    ."  <channel>\n"
                    ."    <title>{$siteName}</title>\n"
                    ."    <link>{$siteUrl}</link>\n"
                    ."    <description>{$siteName} — সর্বশেষ বাংলা সংবাদ</description>\n"
                    ."    <language>bn</language>\n"
                    ."    <atom:link href=\"{$feedUrl}\" rel=\"self\" type=\"application/rss+xml\" />\n"
                    .$items
                    ."  </channel>\n"
                    ."</rss>\n";
            }
        );
    }

    public function buildSitemapIndex(): string
    {
        $now = now()->utc()->toIso8601ZuluString();
        $newsUrl = $this->esc(url('/news-sitemap.xml'));
        $urls = "  <url>\n    <loc>".$this->esc(url('/'))."</loc>\n    <lastmod>{$now}</lastmod>\n    <changefreq>hourly</changefreq>\n    <priority>1.0</priority>\n  </url>\n";

        foreach (Category::query()->active()->get(['slug', 'updated_at']) as $cat) {
            $loc = $this->esc(url("/{$cat->slug}"));
            $lastmod = ($cat->updated_at ?? now())->utc()->toIso8601ZuluString();
            $urls .= "  <url>\n    <loc>{$loc}</loc>\n    <lastmod>{$lastmod}</lastmod>\n    <changefreq>hourly</changefreq>\n    <priority>0.8</priority>\n  </url>\n";
        }

        return "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
            ."<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n"
            ."  <!-- Google News sitemap: {$newsUrl} -->\n"
            .$urls
            ."</urlset>\n";
    }

    public function buildNewsSitemap(): string
    {
        return Cache::remember(
            CacheKeys::FEED_SITEMAP_NEWS,
            now()->addMinutes(10),
            function (): string {
                $siteName = $this->esc((string) config('news.brand.name_bn', 'বাংলা মেইল'));
                $articles = Article::query()
                    ->published()
                    ->where('published_at', '>=', now()->subHours(48))
                    ->with(['category', 'subcategory'])
                    ->orderByDesc('published_at')
                    ->limit(1000)
                    ->get();

                $entries = '';
                foreach ($articles as $article) {
                    $loc = $this->esc(url($article->url));
                    $title = $this->esc($article->title);
                    $pubDate = ($article->published_at ?? $article->created_at)->utc()->toIso8601ZuluString();

                    $entries .= "  <url>\n"
                        ."    <loc>{$loc}</loc>\n"
                        ."    <news:news>\n"
                        ."      <news:publication>\n"
                        ."        <news:name>{$siteName}</news:name>\n"
                        ."        <news:language>bn</news:language>\n"
                        ."      </news:publication>\n"
                        ."      <news:publication_date>{$pubDate}</news:publication_date>\n"
                        ."      <news:title>{$title}</news:title>\n"
                        ."    </news:news>\n"
                        ."  </url>\n";
                }

                return "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
                    ."<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\" xmlns:news=\"http://www.google.com/schemas/sitemap-news/0.9\">\n"
                    .$entries
                    ."</urlset>\n";
            }
        );
    }

    private function esc(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
