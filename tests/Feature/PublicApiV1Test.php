<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Services\FeedService;
use App\Services\SeoSchemaService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PublicApiV1Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_breaking_latest_and_popular_endpoints(): void
    {
        $breaking = $this->getJson('/api/v1/news/breaking');
        $breaking->assertOk()
            ->assertJsonStructure([
                'items' => [['id', 'title', 'url', 'published_at']],
                'updated_at',
            ]);
        $this->assertNotEmpty($breaking->json('items'));

        $latest = $this->getJson('/api/v1/news/latest?limit=5');
        $latest->assertOk()
            ->assertJsonCount(5, 'items')
            ->assertJsonStructure([
                'items' => [[
                    'id', 'title', 'excerpt', 'category' => ['name_bn', 'slug'],
                    'url', 'image_thumb', 'image_card', 'published_at', 'published_at_bn', 'relative_time_bn',
                ]],
            ]);

        $popular24h = $this->getJson('/api/v1/news/popular?window=24h&limit=5');
        $popular24h->assertOk()
            ->assertJsonPath('window', '24h')
            ->assertJsonCount(5, 'items')
            ->assertJsonStructure(['items' => [['id', 'views']]]);

        $popular7d = $this->getJson('/api/v1/news/popular?window=7d&limit=5');
        $popular7d->assertOk()
            ->assertJsonPath('window', '7d')
            ->assertJsonCount(5, 'items');
    }

    public function test_search_suggest_validates_and_returns_results(): void
    {
        $this->getJson('/api/v1/search/suggest?q=a')
            ->assertStatus(422)
            ->assertJsonStructure(['message', 'errors' => ['q']]);

        $response = $this->getJson('/api/v1/search/suggest?q='.rawurlencode('নির্বাচন'));
        $response->assertOk()
            ->assertJsonStructure(['query', 'items', 'search_url']);
        $this->assertNotEmpty($response->json('items'));
    }

    public function test_district_news_endpoint(): void
    {
        $this->getJson('/api/v1/districts/non-existent-place/news')->assertNotFound();

        $this->getJson('/api/v1/districts/dhaka/news')
            ->assertOk()
            ->assertJsonPath('district.slug', 'dhaka')
            ->assertJsonStructure([
                'district' => ['name_bn', 'slug', 'division_bn'],
                'items',
                'pagination' => ['current_page', 'last_page', 'total'],
            ]);
    }

    public function test_prayer_times_endpoint_returns_expected_contract(): void
    {
        $response = $this->getJson('/api/v1/prayer-times?district=dhaka&date=2026-12-29');
        $response->assertOk()
            ->assertJsonPath('district.slug', 'dhaka')
            ->assertJsonPath('date', '2026-12-29')
            ->assertJsonCount(6, 'times')
            ->assertJsonStructure([
                'district' => ['name_bn', 'slug'],
                'date', 'date_bn', 'hijri_bn',
                'next_prayer' => ['key', 'name_bn', 'starts_at'],
                'times' => [['key', 'name_bn', 'time_bn', 'time_24']],
            ]);

        $times = collect($response->json('times'))->pluck('time_24', 'key');
        $this->assertLessThan($times['sunrise'], $times['fajr']);
        $this->assertLessThan($times['dhuhr'], $times['sunrise']);
        $this->assertLessThan($times['asr'], $times['dhuhr']);
        $this->assertLessThan($times['maghrib'], $times['asr']);
        $this->assertLessThan($times['isha'], $times['maghrib']);
    }

    public function test_view_tracking_increments_once_per_ip_and_rejects_draft(): void
    {
        $draft = Article::query()->where('status', 'draft')->firstOrFail();
        $this->postJson("/api/v1/articles/{$draft->id}/view")->assertNotFound();

        $article = Article::published()->firstOrFail();
        $initialTotal = (int) $article->view_count;
        $today = now('UTC')->toDateString();
        $initialDaily = (int) DB::table('article_views_daily')
            ->where('article_id', $article->id)
            ->where('view_date', $today)
            ->value('views');

        $this->postJson("/api/v1/articles/{$article->id}/view")->assertNoContent();
        // Repeat hit from same IP should be deduplicated
        $this->postJson("/api/v1/articles/{$article->id}/view")->assertNoContent();

        $this->assertSame($initialTotal + 1, (int) DB::table('articles')->where('id', $article->id)->value('view_count'));
        $this->assertSame(
            $initialDaily + 1,
            (int) DB::table('article_views_daily')
                ->where('article_id', $article->id)
                ->where('view_date', $today)
                ->value('views')
        );
    }

    public function test_security_headers_are_present(): void
    {
        $response = $this->getJson('/api/v1/news/breaking');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_scheduled_publisher_command_promotes_due_articles(): void
    {
        $scheduled = Article::query()->where('status', 'scheduled')->firstOrFail();
        $scheduled->updateQuietly(['published_at' => now()->subMinute()]);

        Artisan::call('news:publish-scheduled');

        $this->assertSame('published', $scheduled->fresh()->status);
    }

    public function test_seo_schema_and_xml_feeds_are_valid(): void
    {
        $article = Article::published()->firstOrFail();
        $seo = app(SeoSchemaService::class)->forArticle($article);

        $this->assertSame(1200, $seo['og']['image_width']);
        $this->assertSame(625, $seo['og']['image_height']);
        $this->assertSame('NewsArticle', $seo['json_ld'][0]['@type']);
        $this->assertSame('BreadcrumbList', $seo['json_ld'][1]['@type']);

        $feedService = app(FeedService::class);
        $this->assertNotFalse(simplexml_load_string($feedService->buildRss()));
        $this->assertNotFalse(simplexml_load_string($feedService->buildSitemapIndex()));
        $this->assertNotFalse(simplexml_load_string($feedService->buildNewsSitemap()));
    }
}
