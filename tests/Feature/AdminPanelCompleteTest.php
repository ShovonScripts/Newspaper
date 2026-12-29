<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\AdSlot;
use App\Models\Article;
use App\Models\Category;
use App\Models\Media;
use App\Models\Page;
use App\Models\SiteSetting;
use App\Models\Tag;
use App\Models\User;
use App\Models\Video;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminPanelCompleteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_bulk_actions_work_for_editor_and_forbid_reporter(): void
    {
        $editor = User::where('role', 'editor')->firstOrFail();
        $reporter = User::where('role', 'reporter')->firstOrFail();
        $drafts = Article::where('status', 'draft')->pluck('id')->all();

        $this->actingAs($reporter)
            ->post('/admin/articles/bulk', ['action' => 'publish', 'ids' => $drafts])
            ->assertForbidden();

        $this->actingAs($editor)
            ->post('/admin/articles/bulk', ['action' => 'publish', 'ids' => $drafts])
            ->assertRedirect();

        foreach ($drafts as $id) {
            $this->assertSame('published', Article::findOrFail($id)->status);
        }

        $this->actingAs($editor)
            ->post('/admin/articles/bulk', ['action' => 'trash', 'ids' => $drafts])
            ->assertRedirect();

        $this->assertSame(count($drafts), Article::onlyTrashed()->whereIn('id', $drafts)->count());
    }

    public function test_trash_restore_and_force_delete_rbac(): void
    {
        $editor = User::where('role', 'editor')->firstOrFail();
        $admin = User::where('role', 'super_admin')->firstOrFail();
        $article = Article::where('status', 'draft')->firstOrFail();

        $article->delete();

        $this->actingAs($editor)->get('/admin/articles?trashed=1')
            ->assertOk()
            ->assertSee($article->title, false);

        $this->actingAs($editor)->post("/admin/articles/{$article->id}/restore")->assertRedirect();
        $this->assertNull($article->fresh()->deleted_at);

        $article->delete();
        $this->actingAs($editor)->delete("/admin/articles/{$article->id}/force")->assertForbidden();
        $this->actingAs($admin)->delete("/admin/articles/{$article->id}/force")->assertRedirect();
        $this->assertNull(Article::withTrashed()->find($article->id));
    }

    public function test_quick_toggles_across_entities(): void
    {
        $editor = User::where('role', 'editor')->firstOrFail();
        $article = Article::published()->firstOrFail();
        $wasBreaking = $article->is_breaking;
        $this->actingAs($editor)->post("/admin/articles/{$article->id}/toggle", ['field' => 'is_breaking'])->assertRedirect();
        $this->assertSame(! $wasBreaking, $article->fresh()->is_breaking);

        $tag = Tag::firstOrFail();
        $wasTrending = $tag->is_trending;
        $this->actingAs($editor)->post("/admin/tags/{$tag->id}/toggle-trending")->assertRedirect();
        $this->assertSame(! $wasTrending, $tag->fresh()->is_trending);

        $cat = Category::firstOrFail();
        $wasNav = $cat->show_in_nav;
        $this->actingAs($editor)->post("/admin/categories/{$cat->id}/toggle", ['field' => 'show_in_nav'])->assertRedirect();
        $this->assertSame(! $wasNav, $cat->fresh()->show_in_nav);

        $video = Video::firstOrFail();
        $wasFeat = $video->is_featured;
        $this->actingAs($editor)->post("/admin/videos/{$video->id}/toggle", ['field' => 'is_featured'])->assertRedirect();
        $this->assertSame(! $wasFeat, $video->fresh()->is_featured);

        $ad = AdSlot::where('type', 'image_banner')->firstOrFail();
        $wasAdActive = $ad->is_active;
        $this->actingAs($editor)->post("/admin/ads/{$ad->id}/toggle")->assertRedirect();
        $this->assertSame(! $wasAdActive, $ad->fresh()->is_active);

        $page = Page::firstOrFail();
        $wasPageActive = $page->is_active;
        $this->actingAs($editor)->post("/admin/pages/{$page->id}/toggle")->assertRedirect();
        $this->assertSame(! $wasPageActive, $page->fresh()->is_active);
    }

    public function test_duplicate_and_draft_preview(): void
    {
        $editor = User::where('role', 'editor')->firstOrFail();
        $published = Article::published()->firstOrFail();

        $res = $this->actingAs($editor)->post("/admin/articles/{$published->id}/duplicate");
        $res->assertRedirect();

        $copy = Article::where('title', $published->title.' (কপি)')->firstOrFail();
        $this->assertSame('draft', $copy->status);

        // Draft preview works for authenticated editor, 404 publicly
        $this->actingAs($editor)->get("/admin/articles/{$copy->id}/preview")
            ->assertOk()
            ->assertSee('প্রিভিউ মোড', false);

        auth()->logout();
        $this->get("/national/{$copy->id}")->assertNotFound();
    }

    public function test_breaking_and_special_manager_updates_database_and_title(): void
    {
        $editor = User::where('role', 'editor')->firstOrFail();
        $articles = Article::published()->limit(3)->pluck('id')->all();

        $this->actingAs($editor)->get('/admin/articles/breaking')
            ->assertOk()
            ->assertSee('BreakingSpecialManager', false);

        $this->actingAs($editor)->put('/admin/articles/breaking', [
            'article_ids' => array_slice($articles, 0, 2),
        ])->assertRedirect();

        $this->assertSame(2, Article::where('is_breaking', true)->count());

        $this->actingAs($editor)->put('/admin/articles/special', [
            'special_box_title' => 'নির্বাচনী বিশেষ ২০২৬',
            'article_ids' => $articles,
        ])->assertRedirect();

        $this->assertSame('নির্বাচনী বিশেষ ২০২৬', SiteSetting::getValue('special_box_title'));
        $this->assertSame(3, Article::where('is_special', true)->count());
    }

    public function test_media_metadata_update_and_profile_password_flow(): void
    {
        $reporter = User::where('role', 'reporter')->firstOrFail();
        $media = Media::firstOrFail();

        $this->actingAs($reporter)->put("/admin/media/{$media->id}", [
            'caption' => 'নতুন ক্যাপশন',
            'alt_text' => 'নতুন Alt',
        ])->assertRedirect();
        $this->assertSame('নতুন ক্যাপশন', $media->fresh()->caption);

        $this->actingAs($reporter)->put('/admin/profile', [
            'name' => 'Updated Reporter',
            'name_bn' => 'আপডেটেড প্রতিবেদক',
            'designation_bn' => 'বিশেষ প্রতিনিধি',
        ])->assertRedirect();
        $this->assertSame('আপডেটেড প্রতিবেদক', $reporter->fresh()->name_bn);

        $this->actingAs($reporter)->put('/admin/profile/password', [
            'current_password' => 'wrong-pass',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($reporter)->put('/admin/profile/password', [
            'current_password' => 'password',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertRedirect();
        $this->assertTrue(Hash::check('newpassword123', $reporter->fresh()->password));
    }

    public function test_activity_logs_and_system_tools_rbac(): void
    {
        $admin = User::where('role', 'super_admin')->firstOrFail();
        $editor = User::where('role', 'editor')->firstOrFail();

        $this->actingAs($editor)->get('/admin/activity-logs')->assertForbidden();
        $this->actingAs($editor)->post('/admin/system/clear-image-cache')->assertForbidden();
        $this->actingAs($editor)->post('/admin/system/run-scheduler')->assertRedirect();

        $this->actingAs($admin)->post('/admin/system/clear-image-cache')->assertRedirect();
        $this->actingAs($admin)->get('/admin/activity-logs')->assertOk();
        $this->assertGreaterThan(0, ActivityLog::count());
    }
}
