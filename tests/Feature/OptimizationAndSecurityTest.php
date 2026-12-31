<?php

namespace Tests\Feature;

use App\Models\AdSlot;
use App\Models\Article;
use App\Models\Category;
use App\Models\Poll;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OptimizationAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_json_ld_escapes_script_closing_tags_to_prevent_xss_breakout(): void
    {
        $category = Category::whereNull('parent_id')->firstOrFail();
        $author = User::where('role', 'editor')->firstOrFail();

        $article = Article::create([
            'category_id' => $category->id,
            'author_id' => $author->id,
            'title' => 'নিরাপত্তা পরীক্ষা </script><script>alert(1)</script>',
            'slug' => 'json-ld-xss-breakout-test',
            'body_html' => '<p>নিরাপদ সংবাদ কনটেন্ট।</p>',
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);

        $response = $this->get($article->url)->assertOk();
        $html = $response->getContent();

        $this->assertStringNotContainsString('</script><script>alert(1)</script>', $html);
        $this->assertStringContainsString('\u003C/script\u003E', $html);
    }

    public function test_hardened_security_headers_and_conditional_hsts(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertHeader('X-Permitted-Cross-Domain-Policies', 'none')
            ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin-allow-popups')
            ->assertHeaderMissing('Strict-Transport-Security');

        $this->get('https://localhost/')
            ->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_og_banner_blocks_unpublished_articles_for_guests_but_allows_staff(): void
    {
        $category = Category::whereNull('parent_id')->firstOrFail();
        $editor = User::where('role', 'editor')->firstOrFail();

        $draft = Article::create([
            'category_id' => $category->id,
            'author_id' => $editor->id,
            'title' => 'গোপন খসড়া সংবাদ',
            'slug' => 'secret-draft-og-test',
            'body_html' => '<p>খসড়া</p>',
            'status' => 'draft',
        ]);

        $this->get("/img/og-banner/{$draft->id}")->assertNotFound();

        $res = $this->actingAs($editor)->get("/img/og-banner/{$draft->id}");
        $res->assertOk();
        $this->assertStringContainsString('no-store', (string) $res->headers->get('Cache-Control'));

        $cached = public_path("cache/img/og-banner/{$draft->id}.jpg");
        if (is_file($cached)) {
            @unlink($cached);
        }
    }

    public function test_analytics_uses_real_ad_counters_and_neutralizes_csv_formula_injection(): void
    {
        $editor = User::where('role', 'editor')->firstOrFail();
        $category = Category::whereNull('parent_id')->firstOrFail();

        $ad = AdSlot::query()->firstOrFail();
        $ad->update(['impressions_count' => 200, 'clicks_count' => 10]);

        Article::create([
            'category_id' => $category->id,
            'author_id' => $editor->id,
            'title' => '=CMD|\' /C calc\'!A0 শীর্ষ সংবাদ',
            'slug' => 'csv-formula-test',
            'body_html' => '<p>টেস্ট</p>',
            'status' => 'published',
            'published_at' => now()->subMinute(),
            'view_count' => 999999,
        ]);

        $dataRes = $this->actingAs($editor)
            ->getJson(route('admin.analytics.data', ['days' => 30]))
            ->assertOk();

        $this->assertNotSame('০', $dataRes->json('kpis.ad_impressions_bn'));
        $this->assertNotSame('০', $dataRes->json('kpis.ad_clicks_bn'));

        $csvRes = $this->actingAs($editor)
            ->get(route('admin.analytics.export', ['days' => 30]))
            ->assertOk();

        $csv = $csvRes->streamedContent();
        $this->assertStringContainsString("'=CMD|", $csv);
    }

    public function test_warm_cache_homepage_and_article_execute_zero_db_queries(): void
    {
        $article = Article::published()->with(['category', 'subcategory'])->firstOrFail();

        // Warm caches
        $this->get('/')->assertOk();
        $this->get($article->url)->assertOk();

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get('/')->assertOk();
        $homeQueries = count(DB::getQueryLog());

        DB::flushQueryLog();
        $this->get($article->url)->assertOk();
        $articleQueries = count(DB::getQueryLog());

        $this->assertSame(0, $homeQueries, 'Warm-cache homepage should execute 0 DB queries');
        $this->assertSame(0, $articleQueries, 'Warm-cache article detail should execute 0 DB queries');
    }

    public function test_public_read_apis_emit_cache_control_and_health_endpoint_works(): void
    {
        foreach (['/api/v1/news/breaking', '/api/v1/news/latest', '/api/v1/news/popular?window=24h'] as $uri) {
            $res = $this->getJson($uri)->assertOk();
            $cc = (string) $res->headers->get('Cache-Control');
            $this->assertStringContainsString('public', $cc);
            $this->assertStringContainsString('max-age=60', $cc);
        }

        $prayer = $this->getJson('/api/v1/prayer-times')->assertOk();
        $this->assertStringContainsString('max-age=300', (string) $prayer->headers->get('Cache-Control'));

        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('checks.database', 'ok')
            ->assertJsonPath('checks.cache', 'ok');
    }

    public function test_poll_vote_cookie_is_http_only(): void
    {
        $poll = Poll::query()->active()->with('options')->firstOrFail();
        $option = $poll->options->firstOrFail();

        $res = $this->postJson("/api/v1/polls/{$poll->id}/vote", [
            'option_id' => $option->id,
        ])->assertOk();

        $cookies = $res->headers->getCookies();
        $pollCookie = collect($cookies)->first(fn ($c) => $c->getName() === "bm_poll_{$poll->id}");
        $this->assertNotNull($pollCookie);
        $this->assertTrue($pollCookie->isHttpOnly());
    }
}
