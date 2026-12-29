<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\District;
use App\Models\Media;
use App\Models\PhotoGallery;
use App\Models\PhotoGalleryItem;
use App\Models\SeoRedirect;
use App\Models\SiteSetting;
use App\Models\Tag;
use App\Models\User;
use App\Models\Video;
use App\Services\SeoAnalyzerService;
use App\Support\CacheKeys;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SeoSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_seo_analyzer_scores_bangla_articles_accurately(): void
    {
        /** @var SeoAnalyzerService $analyzer */
        $analyzer = app(SeoAnalyzerService::class);

        $weak = $analyzer->analyze([
            'title' => 'সংবাদ',
            'excerpt' => '',
            'body_html' => '<p>ছোট খবর।</p>',
            'focus_keyword' => '',
            'featured_image_id' => null,
            'image_caption' => '',
            'tag_count' => 0,
        ]);

        $this->assertLessThan(40, $weak['score']);
        $this->assertSame('poor', $weak['grade']);
        $this->assertCount(10, $weak['checks']);

        $longBody = '<p>ঢাকা মেট্রোরেল যাত্রীসেবায় নতুন রেকর্ড গড়েছে এবং প্রতিদিন লাখো মানুষ দ্রুত গন্তব্যে পৌঁছাচ্ছেন।</p>'
            .'<h2>যাত্রীসেবা ও সময়সূচি বিস্তারিত</h2>'
            .'<p>'.str_repeat('বাংলাদেশের রাজধানী ঢাকায় আধুনিক গণপরিবহন ব্যবস্থা হিসেবে মেট্রোরেল গুরুত্বপূর্ণ ভূমিকা রাখছে। ', 28).'</p>'
            .'<p>আরও পড়ুন: <a href="/national/1">রাজধানীর যানজট নিরসনে নতুন উদ্যোগ</a></p>';

        $strong = $analyzer->analyze([
            'title' => 'ঢাকা মেট্রোরেল যাত্রীসেবায় নতুন মাইলফলক অর্জন করেছে রাজধানীতে',
            'meta_title' => 'ঢাকা মেট্রোরেল যাত্রীসেবায় নতুন মাইলফলক অর্জন করেছে রাজধানীতে',
            'excerpt' => 'রাজধানী ঢাকায় মেট্রোরেল প্রতিদিন লাখো যাত্রীকে দ্রুত ও নিরাপদ যাতায়াত সুবিধা দিচ্ছে এবং নতুন কোচ যুক্ত করার পরিকল্পনা নেওয়া হয়েছে।',
            'meta_description' => 'রাজধানী ঢাকায় মেট্রোরেল প্রতিদিন লাখো যাত্রীকে দ্রুত ও নিরাপদ যাতায়াত সুবিধা দিচ্ছে এবং নতুন কোচ যুক্ত করার পরিকল্পনা নেওয়া হয়েছে।',
            'body_html' => $longBody,
            'focus_keyword' => 'মেট্রোরেল',
            'featured_image_id' => 1,
            'image_caption' => 'উত্তরা-মতিঝিল রুটে চলাচলরত ঢাকা মেট্রোরেল',
            'tag_count' => 3,
        ]);

        $this->assertGreaterThanOrEqual(90, $strong['score']);
        $this->assertSame('good', $strong['grade']);
        $this->assertGreaterThanOrEqual(220, $strong['word_count']);
    }

    public function test_article_editor_saves_seo_fields_and_public_article_emits_rich_schema_and_faq(): void
    {
        $editor = User::where('role', 'editor')->firstOrFail();
        $category = Category::whereNull('parent_id')->firstOrFail();
        $district = District::firstOrFail();
        $media = Media::firstOrFail();
        $tags = Tag::limit(2)->pluck('id')->all();

        $bodyHtml = '<p>ঢাকা মেট্রোরেল এখন প্রতিদিন সকাল থেকে রাত পর্যন্ত নিয়মিত চলছে।</p>'
            .'<h2>বিস্তারিত সময়সূচি</h2>'
            .'<p>'.str_repeat('রাজধানী ঢাকার যোগাযোগ ব্যবস্থায় মেট্রোরেল এক যুগান্তকারী পরিবর্তন এনেছে। ', 25).'</p>'
            .'<p><a href="/latest-news">সর্বশেষ জাতীয় সংবাদ দেখুন</a></p>'
            .'<details><summary>মেট্রোরেল কখন থেকে চালু হয়?</summary><p>সকাল ৭টা ১০ মিনিট থেকে রাত ৯টা ৪০ মিনিট পর্যন্ত নিয়মিত চলাচল করে।</p></details>';

        $res = $this->actingAs($editor)->post(route('admin.articles.store'), [
            'category_id' => $category->id,
            'district_id' => $district->id,
            'featured_image_id' => $media->id,
            'title' => 'ঢাকা মেট্রোরেল সময়সূচি ও ভাড়া সংক্রান্ত সর্বশেষ তথ্য প্রকাশ',
            'excerpt' => 'ঢাকা মেট্রোরেল চলাচলের নতুন সময়সূচি, টিকিট সংগ্রহ ও যাত্রীসেবার বিস্তারিত তথ্য জেনে নিন আমাদের বিশেষ প্রতিবেদনে।',
            'body_html' => $bodyHtml,
            'image_caption' => 'ঢাকা মেট্রোরেল স্টেশন',
            'status' => 'published',
            'focus_keyword' => 'মেট্রোরেল',
            'meta_title' => 'ঢাকা মেট্রোরেল সময়সূচি ও ভাড়া | সর্বশেষ আপডেট',
            'meta_description' => 'ঢাকা মেট্রোরেল চলাচলের নতুন সময়সূচি, টিকিট সংগ্রহ ও যাত্রীসেবার বিস্তারিত তথ্য জেনে নিন আমাদের বিশেষ প্রতিবেদনে।',
            'meta_keywords' => 'মেট্রোরেল, ঢাকা, বাংলাদেশ সংবাদ',
            'canonical_url' => 'https://example.com/canonical/metro-rail-update',
            'meta_robots' => 'index, follow, max-image-preview:large',
            'og_title' => 'ফেসবুক এক্সক্লুসিভ: ঢাকা মেট্রোরেলের নতুন সময়সূচি',
            'og_description' => 'সোশ্যাল মিডিয়ার জন্য বিশেষ মেট্রোরেল সারাংশ।',
            'tag_ids' => $tags,
        ]);

        $res->assertRedirect();

        $article = Article::latest('id')->firstOrFail();
        $this->assertSame('মেট্রোরেল', $article->focus_keyword);
        $this->assertSame('মেট্রোরেল, ঢাকা, বাংলাদেশ সংবাদ', $article->meta_keywords);
        $this->assertSame('https://example.com/canonical/metro-rail-update', $article->canonical_url);
        $this->assertSame('ফেসবুক এক্সক্লুসিভ: ঢাকা মেট্রোরেলের নতুন সময়সূচি', $article->og_title);
        $this->assertGreaterThanOrEqual(80, $article->seo_score);

        $publicRes = $this->get($article->url);
        $publicRes->assertOk();
        $publicRes->assertSee('hreflang="bn-BD"', false);
        $publicRes->assertSee('hreflang="x-default"', false);
        $publicRes->assertSee('name="geo.region" content="BD"', false);
        $publicRes->assertSee('rel="canonical" href="https://example.com/canonical/metro-rail-update"', false);
        $publicRes->assertSee('property="og:title" content="ফেসবুক এক্সক্লুসিভ: ঢাকা মেট্রোরেলের নতুন সময়সূচি"', false);
        $publicRes->assertSee('property="og:description" content="সোশ্যাল মিডিয়ার জন্য বিশেষ মেট্রোরেল সারাংশ।"', false);
        $publicRes->assertSee('"@type":"NewsArticle"', false);
        $publicRes->assertSee('"wordCount":', false);
        $publicRes->assertSee('"timeRequired":"PT', false);
        $publicRes->assertSee('"isAccessibleForFree":true', false);
        $publicRes->assertSee('"SpeakableSpecification"', false);
        $publicRes->assertSee('"contentLocation"', false);
        $publicRes->assertSee('"@type":"FAQPage"', false);
        $publicRes->assertSee('মেট্রোরেল কখন থেকে চালু হয়?', false);
    }

    public function test_home_and_category_emit_organization_collection_page_and_verification_tags(): void
    {
        $super = User::where('role', 'super_admin')->firstOrFail();

        $this->actingAs($super)
            ->putJson(route('admin.seo.settings.update'), [
                'settings' => [
                    'meta_description' => 'বাংলাদেশের শীর্ষ ডিজিটাল বাংলা সংবাদপত্র।',
                    'meta_keywords' => 'বাংলা নিউজ, আজকের খবর, বাংলাদেশ',
                    'seo_google_verification' => 'GoogleVerifyToken12345',
                    'seo_bing_verification' => 'BingVerifyToken67890',
                    'seo_yandex_verification' => 'YandexToken99999',
                    'seo_fb_app_id' => '123456789012345',
                    'seo_twitter_handle' => '@banglamailbd',
                    'seo_geo_region' => 'BD-C',
                    'seo_geo_placename' => 'Dhaka, Bangladesh',
                ],
            ])
            ->assertOk();

        $home = $this->get('/');
        $home->assertOk();
        $home->assertSee('name="google-site-verification" content="GoogleVerifyToken12345"', false);
        $home->assertSee('name="msvalidate.01" content="BingVerifyToken67890"', false);
        $home->assertSee('name="yandex-verification" content="YandexToken99999"', false);
        $home->assertSee('property="fb:app_id" content="123456789012345"', false);
        $home->assertSee('name="twitter:site" content="@banglamailbd"', false);
        $home->assertSee('max-image-preview:large', false);
        $home->assertSee('"@type":"NewsMediaOrganization"', false);
        $home->assertSee('"publishingPrinciples"', false);
        $home->assertSee('"masthead"', false);

        $category = Category::whereNull('parent_id')->firstOrFail();
        $catRes = $this->get("/{$category->slug}");
        $catRes->assertOk();
        $catRes->assertSee('"@type":"CollectionPage"', false);
    }

    public function test_xml_sitemaps_rss_robots_and_indexnow_key_work_and_respect_noindex(): void
    {
        $category = Category::whereNull('parent_id')->firstOrFail();
        $user = User::where('role', 'editor')->firstOrFail();
        $media = Media::firstOrFail();

        $indexed = Article::create([
            'category_id' => $category->id,
            'author_id' => $user->id,
            'featured_image_id' => $media->id,
            'title' => 'ইনডেক্সড সংবাদ শিরোনাম পরীক্ষা',
            'slug' => 'indexed-seo-story',
            'body_html' => '<p>বিস্তারিত সংবাদ।</p>',
            'focus_keyword' => 'বাংলাদেশ অর্থনীতি',
            'meta_keywords' => 'বাজেট, রেমিট্যান্স',
            'status' => 'published',
            'published_at' => now('UTC')->subHours(2),
        ]);

        $noindexed = Article::create([
            'category_id' => $category->id,
            'author_id' => $user->id,
            'featured_image_id' => $media->id,
            'title' => 'নো-ইনডেক্স গোপন সংবাদ',
            'slug' => 'noindex-hidden-story',
            'body_html' => '<p>এই সংবাদটি সার্চে আসবে না।</p>',
            'meta_robots' => 'noindex, follow',
            'status' => 'published',
            'published_at' => now('UTC')->subHour(),
        ]);

        $gallery = PhotoGallery::create([
            'category_id' => $category->id,
            'author_id' => $user->id,
            'cover_media_id' => $media->id,
            'title' => 'বর্ষার ঢাকা ছবিঘর',
            'slug' => 'dhaka-monsoon-gallery',
            'status' => 'published',
            'published_at' => now('UTC'),
        ]);
        PhotoGalleryItem::create([
            'photo_gallery_id' => $gallery->id,
            'media_id' => $media->id,
            'caption' => 'বৃষ্টিস্নাত রাজপথ',
            'sort_order' => 1,
        ]);

        Video::create([
            'title' => 'বিশেষ ভিডিও প্রতিবেদন',
            'youtube_id' => 'dQw4w9WgXcQ',
            'category_id' => $category->id,
            'status' => 'published',
            'published_at' => now('UTC'),
        ]);

        foreach ([
            CacheKeys::FEED_SITEMAP,
            CacheKeys::FEED_SITEMAP_NEWS,
            CacheKeys::FEED_SITEMAP_IMAGES,
            CacheKeys::FEED_SITEMAP_VIDEOS,
            CacheKeys::FEED_RSS,
            CacheKeys::ROBOTS_TXT,
        ] as $k) {
            Cache::forget($k);
        }

        // Main sitemap includes indexed + image:image, excludes noindex
        $sitemap = $this->get('/sitemap.xml');
        $sitemap->assertOk();
        $sitemap->assertSee($indexed->url, false);
        $sitemap->assertSee('<image:image>', false);
        $sitemap->assertDontSee($noindexed->url, false);

        // Google News sitemap includes news:keywords & image:image, excludes noindex
        $newsSitemap = $this->get('/news-sitemap.xml');
        $newsSitemap->assertOk();
        $newsSitemap->assertSee('<news:keywords>বাংলাদেশ অর্থনীতি, বাজেট, রেমিট্যান্স</news:keywords>', false);
        $newsSitemap->assertSee("<image:loc>".url("/img/og-banner/{$indexed->id}").'</image:loc>', false);
        $newsSitemap->assertDontSee($noindexed->url, false);

        // Image sitemap
        $imgSitemap = $this->get('/image-sitemap.xml');
        $imgSitemap->assertOk();
        $imgSitemap->assertSee($indexed->url, false);
        $imgSitemap->assertSee($gallery->url, false);
        $imgSitemap->assertDontSee($noindexed->url, false);

        // Video sitemap
        $vidSitemap = $this->get('/video-sitemap.xml');
        $vidSitemap->assertOk();
        $vidSitemap->assertSee('<video:video>', false);
        $vidSitemap->assertSee('https://www.youtube.com/embed/dQw4w9WgXcQ', false);

        // RSS includes dc:creator
        $rss = $this->get('/rss/rss.xml');
        $rss->assertOk();
        $rss->assertSee('xmlns:dc="http://purl.org/dc/elements/1.1/"', false);
        $rss->assertSee('<dc:creator>', false);

        // Dynamic robots.txt
        $robots = $this->get('/robots.txt');
        $robots->assertOk();
        $robots->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
        $robots->assertSee('Sitemap: '.url('/sitemap.xml'), false);
        $robots->assertSee('Sitemap: '.url('/news-sitemap.xml'), false);
        $robots->assertSee('Sitemap: '.url('/image-sitemap.xml'), false);
        $robots->assertSee('Sitemap: '.url('/video-sitemap.xml'), false);

        // IndexNow verification route
        $super = User::where('role', 'super_admin')->firstOrFail();
        $keyRes = $this->actingAs($super)->postJson(route('admin.seo.indexnow.generate-key'));
        $keyRes->assertOk();
        $key = (string) $keyRes->json('key');
        $this->assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $key);

        $this->get("/{$key}.txt")
            ->assertOk()
            ->assertSee($key, false);

        $this->get('/00000000000000000000000000000000.txt')->assertNotFound();
    }

    public function test_seo_redirect_middleware_handles_301_302_410_and_hit_counting(): void
    {
        $r301 = SeoRedirect::create([
            'from_path' => '/old-national-story',
            'to_url' => '/latest-news',
            'status_code' => 301,
            'is_active' => true,
        ]);
        $r302 = SeoRedirect::create([
            'from_path' => '/temp-campaign',
            'to_url' => '/poll',
            'status_code' => 302,
            'is_active' => true,
        ]);
        $r410 = SeoRedirect::create([
            'from_path' => '/permanently-removed-news',
            'to_url' => null,
            'status_code' => 410,
            'is_active' => true,
        ]);
        SeoRedirect::create([
            'from_path' => '/paused-redirect',
            'to_url' => '/poll',
            'status_code' => 301,
            'is_active' => false,
        ]);

        $this->get('/old-national-story')
            ->assertStatus(301)
            ->assertRedirect('/latest-news');
        $this->assertSame(1, $r301->fresh()->hits);
        $this->assertNotNull($r301->fresh()->last_hit_at);

        $this->get('/temp-campaign')
            ->assertStatus(302)
            ->assertRedirect('/poll');
        $this->assertSame(1, $r302->fresh()->hits);

        $this->get('/permanently-removed-news')
            ->assertStatus(410)
            ->assertSee('৪১০', false);
        $this->assertSame(1, $r410->fresh()->hits);

        $this->get('/paused-redirect')->assertNotFound();
    }

    public function test_admin_seo_command_center_rbac_and_all_actions(): void
    {
        $reporter = User::where('role', 'reporter')->firstOrFail();
        $editor = User::where('role', 'editor')->firstOrFail();
        $super = User::where('role', 'super_admin')->firstOrFail();
        $article = Article::published()->firstOrFail();
        $category = Category::whereNull('parent_id')->firstOrFail();

        // Reporter cannot access SEO Command Center
        $this->actingAs($reporter)->get(route('admin.seo.index'))->assertForbidden();

        // Editor can access SEO Command Center & articles SEO sort
        $this->actingAs($editor)
            ->get(route('admin.seo.index'))
            ->assertOk()
            ->assertSee('AdminSeoCenter', false);

        $this->actingAs($editor)
            ->get(route('admin.articles.index', ['sort' => 'seo_low']))
            ->assertOk()
            ->assertSee('SEO', false);

        // Editor quick-updates article SEO metadata
        $this->actingAs($editor)
            ->postJson(route('admin.seo.articles.quick-update', $article), [
                'focus_keyword' => 'বাংলাদেশ',
                'meta_title' => 'বাংলাদেশের সর্বশেষ অর্থনৈতিক সংবাদ ও বিশ্লেষণ প্রতিবেদন',
                'meta_description' => 'বাংলাদেশের সর্বশেষ অর্থনৈতিক সংবাদ, বাজার পরিস্থিতি ও জাতীয় প্রবৃদ্ধির বিস্তারিত প্রতিবেদন পড়ুন এখানে।',
            ])
            ->assertOk()
            ->assertJsonStructure(['message', 'seo_score', 'payload']);

        $this->assertSame('বাংলাদেশ', $article->fresh()->focus_keyword);

        // Bulk recalculate + auto-fill meta
        $this->actingAs($editor)
            ->postJson(route('admin.seo.articles.recalculate'), ['auto_fill_meta' => true])
            ->assertOk();

        // Category SEO bulk update
        $this->actingAs($editor)
            ->putJson(route('admin.seo.categories.update', $category), [
                'meta_title' => 'জাতীয় সংবাদ | আজকের সব বড় খবর',
                'meta_description' => 'বাংলাদেশের সর্বশেষ জাতীয় সংবাদ ও বিশেষ প্রতিবেদন।',
            ])
            ->assertOk();
        $this->assertSame('জাতীয় সংবাদ | আজকের সব বড় খবর', $category->fresh()->meta_title);

        // Redirect CRUD + loop/admin guard
        $this->actingAs($editor)
            ->postJson(route('admin.seo.redirects.store'), [
                'from_path' => '/admin/secret',
                'to_url' => '/',
                'status_code' => 301,
            ])
            ->assertStatus(422);

        $this->actingAs($editor)
            ->postJson(route('admin.seo.redirects.store'), [
                'from_path' => '/legacy-url-123',
                'to_url' => '/latest-news',
                'status_code' => 301,
                'note' => 'পুরোনো সাইট মাইগ্রেশন',
            ])
            ->assertStatus(201);

        $redirect = SeoRedirect::where('from_path', '/legacy-url-123')->firstOrFail();
        $this->actingAs($editor)->postJson(route('admin.seo.redirects.toggle', $redirect))->assertOk();
        $this->assertFalse($redirect->fresh()->is_active);
        $this->actingAs($editor)->deleteJson(route('admin.seo.redirects.destroy', $redirect))->assertOk();
        $this->assertDatabaseMissing('seo_redirects', ['id' => $redirect->id]);

        // Refresh sitemaps; IndexNow ping requires a key first (422), then succeeds (200) once generated
        $this->actingAs($editor)->postJson(route('admin.seo.sitemaps.refresh'))->assertOk();
        $this->actingAs($editor)->postJson(route('admin.seo.indexnow.ping'))->assertStatus(422);

        // Editor is forbidden on super_admin-only SEO endpoints
        $this->actingAs($editor)->putJson(route('admin.seo.settings.update'), ['settings' => []])->assertForbidden();
        $this->actingAs($editor)->putJson(route('admin.seo.robots.update'), ['robots_txt' => 'User-agent: *'])->assertForbidden();
        $this->actingAs($editor)->postJson(route('admin.seo.indexnow.generate-key'))->assertForbidden();

        // Super admin generates IndexNow key -> editor can now ping cleanly
        $this->actingAs($super)->postJson(route('admin.seo.indexnow.generate-key'))->assertOk();
        $this->actingAs($editor)->postJson(route('admin.seo.indexnow.ping'))->assertOk()->assertJson(['ok' => true]);

        // Super admin can update and reset robots.txt cleanly (restore public/robots.txt after test)
        $robotsPath = public_path('robots.txt');
        $originalRobots = is_file($robotsPath) ? file_get_contents($robotsPath) : null;
        try {
            $this->actingAs($super)
                ->putJson(route('admin.seo.robots.update'), [
                    'robots_txt' => "User-agent: *\nDisallow: /admin/\nSitemap: ".url('/sitemap.xml'),
                ])
                ->assertOk();
            $this->assertSame("User-agent: *\nDisallow: /admin/\nSitemap: ".url('/sitemap.xml'), SiteSetting::where('key', 'seo_robots_txt')->value('value'));

            $this->actingAs($super)
                ->putJson(route('admin.seo.robots.update'), ['reset_default' => true])
                ->assertOk();
            $this->assertNull(SiteSetting::where('key', 'seo_robots_txt')->value('value'));
        } finally {
            if ($originalRobots !== null) {
                file_put_contents($robotsPath, $originalRobots);
            }
        }
    }
}
