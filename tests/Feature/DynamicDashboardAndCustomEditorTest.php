<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\Page;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DynamicDashboardAndCustomEditorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_dynamic_dashboard_renders_island_and_live_json_api_supports_timeframes_and_filters(): void
    {
        $editor = User::where('role', 'editor')->firstOrFail();

        $this->actingAs($editor)->get('/admin')
            ->assertOk()
            ->assertSee('data-admin-island="AdminDashboard"', false)
            ->assertSee('প্রকাশিত', false)
            ->assertSee('পিএইচপি ভার্সন', false);

        $res14 = $this->actingAs($editor)
            ->getJson('/admin/dashboard/data?range=14d&popular=7d&status=published')
            ->assertOk()
            ->assertJsonPath('range', '14d')
            ->assertJsonPath('popular_window', '7d')
            ->assertJsonStructure([
                'stats' => ['today_published', 'total_published', 'drafts', 'scheduled', 'views_24h', 'breaking_active', 'media_count', 'galleries_count', 'active_polls', 'active_ads'],
                'traffic_series',
                'category_breakdown',
                'draft_queue',
                'scheduled_queue',
                'breaking_articles',
                'recent_articles',
                'popular_articles',
                'recent_activity',
                'system_info',
            ]);

        $this->assertCount(14, $res14->json('traffic_series'));

        $res30 = $this->actingAs($editor)
            ->getJson('/admin/dashboard/data?range=30d')
            ->assertOk();
        $this->assertCount(30, $res30->json('traffic_series'));
    }

    public function test_dashboard_quick_draft_and_quick_actions_enforce_rbac(): void
    {
        $reporter = User::where('role', 'reporter')->firstOrFail();
        $editor = User::where('role', 'editor')->firstOrFail();
        $national = Category::where('slug', 'national')->firstOrFail();

        // Reporter can save a quick draft from dashboard (HTML sanitized)
        $draftRes = $this->actingAs($reporter)->postJson('/admin/dashboard/quick-draft', [
            'title' => 'ড্যাশবোর্ড দ্রুত খসড়া টেস্ট',
            'category_id' => $national->id,
            'body_html' => '<p>জরুরি নোট</p><script>alert(1)</script>',
        ])->assertCreated();

        $draftId = (int) $draftRes->json('article.id');
        $draft = Article::findOrFail($draftId);
        $this->assertSame('draft', $draft->status);
        $this->assertStringNotContainsString('<script', $draft->body_html);

        // Reporter cannot run quick editorial actions
        $this->actingAs($reporter)->postJson('/admin/dashboard/quick-action', [
            'action' => 'publish_article',
            'article_id' => $draftId,
        ])->assertForbidden();

        // Editor can publish, toggle breaking, toggle status, clear cache, and run scheduler via AJAX
        $this->actingAs($editor)->postJson('/admin/dashboard/quick-action', [
            'action' => 'publish_article',
            'article_id' => $draftId,
        ])->assertOk();
        $this->assertSame('published', $draft->fresh()->status);

        $this->actingAs($editor)->postJson('/admin/dashboard/quick-action', [
            'action' => 'toggle_breaking',
            'article_id' => $draftId,
        ])->assertOk();
        $this->assertTrue((bool) $draft->fresh()->is_breaking);

        $this->actingAs($editor)->postJson('/admin/dashboard/quick-action', [
            'action' => 'clear_cache',
        ])->assertOk();

        $this->actingAs($editor)->postJson('/admin/dashboard/quick-action', [
            'action' => 'run_scheduler',
        ])->assertOk();
    }

    public function test_custom_rich_text_editor_is_mounted_across_all_cms_forms(): void
    {
        $admin = User::where('role', 'super_admin')->firstOrFail();

        $this->actingAs($admin)->get('/admin/articles/create')
            ->assertOk()
            ->assertSee('data-admin-island="ArticleEditor"', false)
            ->assertSee('"canUseTrustedScripts":true', false);

        foreach ([
            '/admin/pages/create',
            '/admin/galleries/create',
            '/admin/polls/create',
            '/admin/ads/create',
            '/admin/profile',
            '/admin/users/create',
        ] as $url) {
            $this->actingAs($admin)->get($url)
                ->assertOk()
                ->assertSee('data-admin-island="RichTextEditor"', false);
        }
    }

    public function test_custom_editor_preserves_rich_styles_tables_callouts_code_and_super_admin_live_html_css_js(): void
    {
        $editor = User::where('role', 'editor')->firstOrFail();
        $admin = User::where('role', 'super_admin')->firstOrFail();
        $national = Category::where('slug', 'national')->firstOrFail();

        $richContent = '<h2 style="color: #d31c23; text-align: center;">রঙিন শিরোনাম</h2>'
            .'<div class="bm-callout bm-callout-info"><p>তথ্য নোট</p></div>'
            .'<table class="bm-table"><thead><tr><th>নাম</th><th>মান</th></tr></thead><tbody><tr><td>ক</td><td>১</td></tr></tbody></table>'
            .'<pre class="bm-code-block language-javascript"><code class="language-javascript">const x = 1;</code></pre>'
            .'<details class="bm-details"><summary>প্রশ্ন</summary><p>উত্তর</p></details>'
            .'<div class="bm-live-embed"><style>.demo{color:red;}</style><div class="demo">লাইভ</div><script>console.log("ok")</script></div>';

        // Editor: rich styles, tables, callouts, code blocks & details preserved, BUT live <style>/<script> stripped even if flag is forged!
        $this->actingAs($editor)->post('/admin/articles', [
            'category_id' => $national->id,
            'title' => 'এডিটর রিচ ফরম্যাট টেস্ট',
            'body_html' => $richContent,
            'allow_trusted_code' => '1',
            'status' => 'draft',
        ])->assertRedirect();

        $editorArt = Article::where('title', 'এডিটর রিচ ফরম্যাট টেস্ট')->firstOrFail();
        $this->assertStringContainsString('bm-callout-info', $editorArt->body_html);
        $this->assertStringContainsString('<table', $editorArt->body_html);
        $this->assertStringContainsString('<pre', $editorArt->body_html);
        $this->assertStringContainsString('language-javascript', $editorArt->body_html);
        $this->assertStringContainsString('<details', $editorArt->body_html);
        $this->assertStringNotContainsString('<script', $editorArt->body_html);

        // Super Admin WITH allow_trusted_code=1: live HTML + CSS + JS embed IS preserved!
        $this->actingAs($admin)->post('/admin/articles', [
            'category_id' => $national->id,
            'title' => 'সুপার অ্যাডমিন লাইভ কোড টেস্ট',
            'body_html' => $richContent,
            'allow_trusted_code' => '1',
            'status' => 'published',
        ])->assertRedirect();

        $adminArt = Article::where('title', 'সুপার অ্যাডমিন লাইভ কোড টেস্ট')->firstOrFail();
        $this->assertStringContainsString('<style>.demo{color:red;}</style>', $adminArt->body_html);
        $this->assertStringContainsString('<script>console.log("ok")</script>', $adminArt->body_html);
        $this->assertStringContainsString('bm-live-embed', $adminArt->body_html);

        // Same for Static Pages by super_admin
        $this->actingAs($admin)->post('/admin/pages', [
            'slug' => 'interactive-widget-page',
            'title_bn' => 'ইন্টারঅ্যাক্টিভ পেজ',
            'body_html' => $richContent,
            'allow_trusted_code' => '1',
            'is_active' => 1,
        ])->assertRedirect(route('admin.pages.index'));

        $page = Page::where('slug', 'interactive-widget-page')->firstOrFail();
        $this->assertStringContainsString('<style>.demo{color:red;}</style>', $page->body_html);
        $this->assertStringContainsString('<script>console.log("ok")</script>', $page->body_html);
    }
}
