<?php

namespace Tests\Feature;

use App\Models\AdSlot;
use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminPanelRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_guest_redirects_to_admin_login_and_auth_checks_active_status(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk()->assertSee('অ্যাডমিন লগইন', false);

        $this->post('/admin/login', [
            'email' => 'admin@banglamail.local',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $inactive = User::factory()->create(['is_active' => false, 'role' => 'reporter']);
        $this->post('/admin/login', [
            'email' => $inactive->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/admin/login', [
            'email' => 'admin@banglamail.local',
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticated();
    }

    public function test_reporter_rbac_restrictions_and_own_draft_flow(): void
    {
        $reporter = User::where('role', 'reporter')->firstOrFail();
        $editor = User::where('role', 'editor')->firstOrFail();
        $national = Category::where('slug', 'national')->firstOrFail();

        $otherDraft = Article::create([
            'category_id' => $national->id,
            'author_id' => $editor->id,
            'title' => 'অন্য লেখকের খসড়া',
            'slug' => 'other-draft',
            'body_html' => '<p>Test</p>',
            'status' => 'draft',
        ]);

        // Reporter can create own draft
        $this->actingAs($reporter)->post('/admin/articles', [
            'category_id' => $national->id,
            'title' => 'রিপোর্টারের নিজস্ব খসড়া',
            'body_html' => '<p>নিজস্ব লেখা</p>',
            'status' => 'draft',
        ])->assertRedirect();

        $ownDraft = Article::where('title', 'রিপোর্টারের নিজস্ব খসড়া')->firstOrFail();
        $this->actingAs($reporter)->get("/admin/articles/{$ownDraft->id}/edit")->assertOk();

        // Reporter CANNOT publish, edit another's article, delete, or access manager/super routes
        $this->actingAs($reporter)->post('/admin/articles', [
            'category_id' => $national->id,
            'title' => 'অননুমোদিত প্রকাশ',
            'body_html' => '<p>Test</p>',
            'status' => 'published',
        ])->assertForbidden();

        $this->actingAs($reporter)->get("/admin/articles/{$otherDraft->id}/edit")->assertForbidden();
        $this->actingAs($reporter)->delete("/admin/articles/{$ownDraft->id}")->assertForbidden();
        $this->actingAs($reporter)->get('/admin/articles/leads')->assertForbidden();
        $this->actingAs($reporter)->get('/admin/categories')->assertForbidden();
        $this->actingAs($reporter)->get('/admin/ads')->assertForbidden();
        $this->actingAs($reporter)->get('/admin/users')->assertForbidden();
        $this->actingAs($reporter)->get('/admin/settings')->assertForbidden();
    }

    public function test_sub_editor_can_edit_any_draft_but_cannot_publish_or_manage_leads(): void
    {
        $subEditor = User::where('role', 'sub_editor')->firstOrFail();
        $draft = Article::where('status', 'draft')->firstOrFail();

        $this->actingAs($subEditor)->get("/admin/articles/{$draft->id}/edit")->assertOk();
        $this->actingAs($subEditor)->put("/admin/articles/{$draft->id}", [
            'category_id' => $draft->category_id,
            'title' => $draft->title,
            'body_html' => '<p>সম্পাদিত কপি</p>',
            'status' => 'published',
        ])->assertForbidden();
        $this->actingAs($subEditor)->get('/admin/articles/leads')->assertForbidden();
        $this->actingAs($subEditor)->get('/admin/categories')->assertForbidden();
        $this->actingAs($subEditor)->get('/admin/users')->assertForbidden();
    }

    public function test_editor_cannot_manage_script_ads_users_or_settings(): void
    {
        $editor = User::where('role', 'editor')->firstOrFail();

        $this->actingAs($editor)->get('/admin/categories')->assertOk();
        $this->actingAs($editor)->get('/admin/articles/leads')->assertOk();
        $this->actingAs($editor)->post('/admin/cache/clear')->assertRedirect();

        $this->actingAs($editor)->post('/admin/ads', [
            'slot_key' => 'evil_script',
            'label' => 'Script Ad',
            'type' => 'script',
            'device' => 'all',
            'code_html' => '<script>console.log(1)</script>',
        ])->assertForbidden();

        $this->actingAs($editor)->get('/admin/users')->assertForbidden();
        $this->actingAs($editor)->get('/admin/settings')->assertForbidden();
    }

    public function test_super_admin_can_manage_script_ads_users_and_settings(): void
    {
        $admin = User::where('role', 'super_admin')->firstOrFail();

        $this->actingAs($admin)->post('/admin/ads', [
            'slot_key' => 'custom_gpt_top',
            'label' => 'GPT Top',
            'type' => 'script',
            'device' => 'desktop',
            'code_html' => '<!-- GPT -->',
            'is_active' => 1,
        ])->assertRedirect(route('admin.ads.index'));

        $this->assertTrue(AdSlot::where('slot_key', 'custom_gpt_top')->exists());
        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->get('/admin/settings')->assertOk();
    }

    public function test_article_body_html_is_sanitized_against_xss(): void
    {
        $editor = User::where('role', 'editor')->firstOrFail();
        $national = Category::where('slug', 'national')->firstOrFail();

        $this->actingAs($editor)->post('/admin/articles', [
            'category_id' => $national->id,
            'title' => 'XSS টেস্ট সংবাদ',
            'body_html' => '<script>alert("xss")</script><p>নিরাপদ প্রতিবেদন</p>',
            'status' => 'draft',
        ])->assertRedirect();

        $article = Article::where('title', 'XSS টেস্ট সংবাদ')->firstOrFail();
        $this->assertStringNotContainsString('<script', $article->body_html);
        $this->assertStringContainsString('<p>নিরাপদ প্রতিবেদন</p>', $article->body_html);
    }

    public function test_media_upload_accepts_valid_image_and_rejects_disguised_php(): void
    {
        Storage::fake('public');
        $admin = User::where('role', 'super_admin')->firstOrFail();

        $fakePhp = UploadedFile::fake()->create('shell.php', 10, 'application/x-php');
        $this->actingAs($admin)
            ->postJson('/admin/media', ['file' => $fakePhp])
            ->assertStatus(422);

        $validImage = UploadedFile::fake()->image('headline.jpg', 800, 450);
        $res = $this->actingAs($admin)
            ->postJson('/admin/media', ['file' => $validImage, 'caption' => 'টেস্ট ছবি']);
        $res->assertCreated()->assertJsonStructure(['id', 'path', 'thumb_url']);
        Storage::disk('public')->assertExists($res->json('path'));
    }

    public function test_publishing_new_lead_article_immediately_invalidates_homepage_cache(): void
    {
        $editor = User::where('role', 'editor')->firstOrFail();
        $national = Category::where('slug', 'national')->firstOrFail();

        // Warm homepage cache
        $this->get('/')->assertOk();

        $headline = 'তাৎক্ষণিক ব্রেকিং পরীক্ষা ২০২৬ নতুন শিরোনাম';
        $this->actingAs($editor)->post('/admin/articles', [
            'category_id' => $national->id,
            'title' => $headline,
            'body_html' => '<p>বিস্তারিত সংবাদ।</p>',
            'status' => 'published',
            'is_lead' => 1,
            'lead_position' => 1,
            'is_breaking' => 1,
        ])->assertRedirect();

        // Homepage reflects new lead immediately without manual cache clearing
        $this->get('/')->assertOk()->assertSee($headline, false);
    }
}
