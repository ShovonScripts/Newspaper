<?php

namespace Tests\Feature;

use App\Models\AdSlot;
use App\Models\Article;
use App\Models\PhotoGallery;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\CacheKeys;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WebsitePerfectionAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_layout_composer_memoizes_per_request_and_caches_footer_pages(): void
    {
        // Warm caches with first request
        $this->get('/')->assertOk();

        // Count queries on second (warm) homepage request
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get('/')->assertOk();
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $pagesQueries = collect($queries)->filter(
            fn (array $q) => str_contains(strtolower($q['query']), 'from "pages"')
                || str_contains(strtolower($q['query']), 'from `pages`')
        );
        $this->assertCount(0, $pagesQueries, 'Warm homepage should not query pages table repeatedly.');
    }

    public function test_dynamic_branding_propagates_to_secondary_pages_feeds_and_404(): void
    {
        SiteSetting::updateOrCreate(
            ['key' => 'site_name_bn'],
            ['group' => 'general', 'value' => 'ঢাকা প্রতিদিন']
        );
        SiteSetting::updateOrCreate(
            ['key' => 'fb_url'],
            ['group' => 'social', 'value' => 'https://facebook.com/dhakaprotidin']
        );
        Cache::forget(CacheKeys::SITE_SETTINGS);
        Cache::forget(CacheKeys::FEED_RSS);
        Cache::forget(CacheKeys::FEED_SITEMAP_NEWS);

        $this->get('/')->assertOk()
            ->assertSee('https://facebook.com/dhakaprotidin', false);

        $this->get('/latest-news')->assertOk()
            ->assertSee('সর্বশেষ খবর | ঢাকা প্রতিদিন', false)
            ->assertSee('aria-current="page"', false);

        $this->get('/search?q=নির্বাচন')->assertOk()
            ->assertSee('ঢাকা প্রতিদিন', false)
            ->assertSee('<meta name="robots" content="noindex, follow">', false);

        $this->get('/rss/rss.xml')->assertOk()
            ->assertSee('<title>ঢাকা প্রতিদিন</title>', false)
            ->assertSee('<enclosure ', false)
            ->assertSee('media:content', false);

        $this->get('/news-sitemap.xml')->assertOk()
            ->assertSee('<news:name>ঢাকা প্রতিদিন</news:name>', false);

        $this->get('/this-route-does-not-exist-999')->assertNotFound()
            ->assertSee('ঢাকা প্রতিদিন', false)
            ->assertSee("localStorage.getItem('theme')", false);
    }

    public function test_sitemap_includes_utilities_static_pages_galleries_and_articles(): void
    {
        Cache::forget(CacheKeys::FEED_SITEMAP);

        $article = Article::published()->with('category', 'subcategory')->firstOrFail();
        $gallery = PhotoGallery::published()->first();

        $sitemap = $this->get('/sitemap.xml')->assertOk();
        $content = $sitemap->getContent();

        $this->assertNotFalse(simplexml_load_string($content));
        $sitemap->assertSee('/latest-news', false)
            ->assertSee('/country-map', false)
            ->assertSee('/page/privacy-policy', false)
            ->assertSee($article->url, false);

        if ($gallery) {
            $sitemap->assertSee("/photo/{$gallery->id}", false);
        }
    }

    public function test_article_detail_renders_rich_seo_breadcrumbs_reading_time_and_preview_guard(): void
    {
        $article = Article::published()
            ->whereNotNull('featured_image_id')
            ->with(['category', 'subcategory', 'featuredImage'])
            ->firstOrFail();

        $this->get($article->url)->assertOk()
            ->assertSee('aria-label="ব্রেডক্রাম্ব"', false)
            ->assertSee('পড়তে সময় লাগবে', false)
            ->assertSee('article:published_time', false)
            ->assertSee('articleSection', false)
            ->assertSee('সম্পর্কিত আরও সংবাদ', false)
            ->assertSee('hero_xl', false)
            ->assertSee('"isPreview":false', false);

        $draft = Article::query()->where('status', 'draft')->firstOrFail();
        $editor = User::where('role', 'editor')->firstOrFail();

        $this->actingAs($editor)->get(route('admin.articles.preview', $draft))
            ->assertOk()
            ->assertSee('"isPreview":true', false);
    }

    public function test_expired_and_upcoming_ads_reject_clicks_and_impressions(): void
    {
        $ad = AdSlot::where('slot_key', 'header_leaderboard')->firstOrFail();
        $ad->update([
            'is_active' => true,
            'target_url' => 'https://example.com/expired',
            'starts_at' => now()->subDays(5),
            'ends_at' => now()->subDay(),
            'impressions_count' => 0,
            'clicks_count' => 0,
        ]);

        $this->get("/ad/click/{$ad->id}")->assertNotFound();
        $this->postJson("/api/v1/ads/{$ad->id}/impression")->assertNoContent();
        $this->assertSame(0, $ad->fresh()->clicks_count);
        $this->assertSame(0, $ad->fresh()->impressions_count);

        // Upcoming campaign
        $ad->update([
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDays(5),
        ]);

        $this->get("/ad/click/{$ad->id}")->assertNotFound();
        $this->postJson("/api/v1/ads/{$ad->id}/impression")->assertNoContent();
        $this->assertSame(0, $ad->fresh()->clicks_count);
        $this->assertSame(0, $ad->fresh()->impressions_count);
    }

    public function test_ad_banner_rejects_disguised_php_and_svg_logo_is_sanitized(): void
    {
        Storage::fake('public');
        $admin = User::where('role', 'super_admin')->firstOrFail();

        $fakePhp = UploadedFile::fake()->createWithContent('banner.jpg', '<?php echo "hacked"; ?>');
        $this->actingAs($admin)->post('/admin/ads', [
            'slot_key' => 'disguised_php_ad',
            'label' => 'Disguised Ad',
            'type' => 'image_banner',
            'format' => 'leaderboard',
            'device' => 'all',
            'banner_image' => $fakePhp,
            'is_active' => '1',
        ])->assertSessionHasErrors('banner_image');

        $logoFile = public_path('images/custom-logo.svg');
        try {
            $evilSvg = UploadedFile::fake()->createWithContent(
                'evil.svg',
                '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><script>alert(2)</script><rect width="10" height="10"/></svg>'
            );

            $this->actingAs($admin)->post('/admin/settings/brand-assets', [
                'logo' => $evilSvg,
            ])->assertRedirect();

            $this->assertFileExists($logoFile);
            $saved = (string) file_get_contents($logoFile);
            $this->assertStringNotContainsString('<script', $saved);
            $this->assertStringNotContainsString('onload=', $saved);
            $this->assertStringContainsString('<rect', $saved);
        } finally {
            if (is_file($logoFile)) {
                @unlink($logoFile);
            }
        }
    }
}
