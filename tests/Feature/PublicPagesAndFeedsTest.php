<?php

namespace Tests\Feature;

use App\Models\Article;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesAndFeedsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_article_detail_page_renders_seo_toolbar_and_related(): void
    {
        $article = Article::published()
            ->whereNull('subcategory_id')
            ->whereHas('category', fn ($q) => $q->where('slug', 'national'))
            ->with(['category', 'tags'])
            ->firstOrFail();

        $response = $this->get($article->url);
        $response->assertOk()
            ->assertSee($article->title, false)
            ->assertSee('data-island="ArticleToolbar"', false)
            ->assertSee("/img/og-banner/{$article->id}", false)
            ->assertSee('NewsArticle', false)
            ->assertSee('BreadcrumbList', false)
            ->assertSee('এই ক্যাটাগরির আরও খবর', false)
            ->assertSee('আপডেট পেতে ফলো করুন', false)
            ->assertSee('Google News', false);
    }

    public function test_canonical_redirects_and_subcategory_article_route(): void
    {
        $topLevel = Article::published()
            ->whereNull('subcategory_id')
            ->with('category')
            ->firstOrFail();

        $this->get("/politics/{$topLevel->id}")
            ->assertRedirect($topLevel->url)
            ->assertStatus(301);

        $subArticle = Article::published()
            ->whereNotNull('subcategory_id')
            ->with(['category', 'subcategory'])
            ->firstOrFail();

        $this->get($subArticle->url)->assertOk()->assertSee($subArticle->title, false);

        $this->get("/{$subArticle->category->slug}/{$subArticle->id}")
            ->assertRedirect($subArticle->url)
            ->assertStatus(301);
    }

    public function test_draft_scheduled_and_missing_articles_return_404(): void
    {
        $draft = Article::query()->where('status', 'draft')->firstOrFail();
        $scheduled = Article::query()->where('status', 'scheduled')->firstOrFail();

        $this->get("/national/{$draft->id}")->assertNotFound();
        $this->get("/national/{$scheduled->id}")->assertNotFound();
        $this->get('/national/999999')->assertNotFound();
    }

    public function test_listing_search_archive_and_author_pages_render(): void
    {
        $this->get('/national')->assertOk()->assertSee('জাতীয়', false);
        $this->get('/sports')->assertOk()->assertSee('স্পোর্টস', false)->assertSee('ক্রিকেট', false);
        $this->get('/sports/cricket')->assertOk()->assertSee('ক্রিকেট', false);
        $this->get('/latest-news')->assertOk()->assertSee('সর্বশেষ খবর', false);
        $this->get('/topic/election')->assertOk()->assertSee('নির্বাচন', false);
        $this->get('/search?q='.rawurlencode('নির্বাচন'))->assertOk()->assertSee('নির্বাচন', false);
        $this->get('/archive?category=national')->assertOk()->assertSee('সংবাদ আর্কাইভ', false);
        $this->get('/author/nazrul-islam')->assertOk()->assertSee('নজরুল ইসলাম', false);
    }

    public function test_xml_feeds_return_valid_xml(): void
    {
        $rss = $this->get('/rss/rss.xml');
        $rss->assertOk();
        $this->assertStringContainsString('xml', (string) $rss->headers->get('Content-Type'));
        $this->assertNotFalse(simplexml_load_string($rss->getContent()));

        $sitemap = $this->get('/sitemap.xml');
        $sitemap->assertOk();
        $this->assertStringContainsString('xml', (string) $sitemap->headers->get('Content-Type'));
        $this->assertNotFalse(simplexml_load_string($sitemap->getContent()));

        $newsSitemap = $this->get('/news-sitemap.xml');
        $newsSitemap->assertOk();
        $this->assertStringContainsString('xml', (string) $newsSitemap->headers->get('Content-Type'));
        $this->assertNotFalse(simplexml_load_string($newsSitemap->getContent()));
    }
}
