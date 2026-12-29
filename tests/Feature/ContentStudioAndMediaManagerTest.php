<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ArticleRevision;
use App\Models\Category;
use App\Models\Media;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ContentStudioAndMediaManagerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_pro_media_manager_renders_and_supports_multi_upload_folders_and_filters(): void
    {
        Storage::fake('public');
        $editor = User::where('role', 'editor')->firstOrFail();

        $this->actingAs($editor)
            ->get(route('admin.media.index'))
            ->assertOk()
            ->assertSee('AdminMediaManager', false);

        // Multi-file upload (files[]) with folder, credit & tags
        $img1 = UploadedFile::fake()->image('match-day-1.jpg', 900, 600);
        $img2 = UploadedFile::fake()->image('match-day-2.png', 800, 450);

        $uploadRes = $this->actingAs($editor)->postJson(route('admin.media.store'), [
            'files' => [$img1, $img2],
            'folder' => 'sports',
            'credit' => 'স্টাফ ফটোগ্রাফার',
            'tags_csv' => 'ক্রিকেট, মিরপুর',
            'caption' => 'মিরপুর স্টেডিয়ামে অনুশীলন',
        ]);

        $uploadRes->assertCreated()
            ->assertJsonPath('count', 2)
            ->assertJsonCount(2, 'items');

        $firstItem = $uploadRes->json('items.0');
        $this->assertSame('sports', $firstItem['folder']);
        $this->assertSame('স্টাফ ফটোগ্রাফার', $firstItem['credit']);
        Storage::disk('public')->assertExists($firstItem['path']);

        // Filter JSON endpoint by folder + usage + tag search
        $filterRes = $this->actingAs($editor)
            ->getJson(route('admin.media.index', [
                'format' => 'json',
                'folder' => 'sports',
                'usage' => 'unused',
                'q' => 'মিরপুর',
            ]));

        $filterRes->assertOk()
            ->assertJsonCount(2, 'items')
            ->assertJsonStructure(['items', 'pagination', 'stats', 'folders']);

        // Disguised PHP inside multi-upload must be rejected
        $fakePhp = UploadedFile::fake()->create('evil.php', 12, 'application/x-php');
        $this->actingAs($editor)
            ->postJson(route('admin.media.store'), ['files' => [$fakePhp]])
            ->assertStatus(422);
    }

    public function test_media_metadata_focal_point_and_bulk_actions_enforce_rbac(): void
    {
        Storage::fake('public');
        $reporter = User::where('role', 'reporter')->firstOrFail();
        $editor = User::where('role', 'editor')->firstOrFail();

        $res1 = $this->actingAs($reporter)->postJson(route('admin.media.store'), [
            'file' => UploadedFile::fake()->image('one.jpg', 640, 360),
            'folder' => 'general',
        ])->assertCreated();

        $res2 = $this->actingAs($reporter)->postJson(route('admin.media.store'), [
            'file' => UploadedFile::fake()->image('two.jpg', 640, 360),
            'folder' => 'general',
        ])->assertCreated();

        $id1 = (int) $res1->json('id');
        $id2 = (int) $res2->json('id');

        // JSON update metadata + focal point
        $this->actingAs($reporter)
            ->putJson(route('admin.media.update', $id1), [
                'caption' => 'সংসদ ভবন প্রাঙ্গণ',
                'alt_text' => 'জাতীয় সংসদ ভবনের ছবি',
                'credit' => 'ফাইল ছবি',
                'folder' => 'politics',
                'tags_csv' => 'সংসদ, ঢাকা',
                'focal_x' => 25,
                'focal_y' => 35,
            ])
            ->assertOk()
            ->assertJsonPath('item.focal_x', 25)
            ->assertJsonPath('item.focal_y', 35)
            ->assertJsonPath('item.folder', 'politics');

        $m1 = Media::findOrFail($id1);
        $this->assertSame(25, $m1->focal_x);
        $this->assertSame(35, $m1->focal_y);
        $this->assertSame('ফাইল ছবি', $m1->credit);

        // Reporter CAN bulk move_folder
        $this->actingAs($reporter)
            ->postJson(route('admin.media.bulk'), [
                'action' => 'move_folder',
                'ids' => [$id1, $id2],
                'folder' => 'news',
            ])
            ->assertOk();
        $this->assertSame('news', Media::findOrFail($id2)->folder);

        // Reporter CANNOT bulk delete
        $this->actingAs($reporter)
            ->postJson(route('admin.media.bulk'), [
                'action' => 'delete',
                'ids' => [$id1, $id2],
            ])
            ->assertForbidden();

        // Editor CAN bulk delete
        $path1 = $m1->path;
        $this->actingAs($editor)
            ->postJson(route('admin.media.bulk'), [
                'action' => 'delete',
                'ids' => [$id1, $id2],
            ])
            ->assertOk();

        $this->assertDatabaseMissing('media', ['id' => $id1]);
        $this->assertDatabaseMissing('media', ['id' => $id2]);
        Storage::disk('public')->assertMissing($path1);
    }

    public function test_gd_image_transform_studio_crops_rotates_flips_and_enforces_ownership_rbac(): void
    {
        Storage::fake('public');
        $reporter = User::where('role', 'reporter')->firstOrFail();
        $otherReporter = User::create([
            'name' => 'Second Reporter',
            'name_bn' => 'দ্বিতীয় প্রতিবেদক',
            'slug' => 'second-reporter-test',
            'email' => 'reporter2@example.com',
            'password' => bcrypt('password'),
            'role' => 'reporter',
            'is_active' => true,
        ]);
        $editor = User::where('role', 'editor')->firstOrFail();

        $upload = $this->actingAs($reporter)->postJson(route('admin.media.store'), [
            'file' => UploadedFile::fake()->image('studio.jpg', 800, 400),
            'folder' => 'news',
        ])->assertCreated();

        $mediaId = (int) $upload->json('id');

        // Different reporter cannot transform someone else's photo
        $this->actingAs($otherReporter)
            ->postJson(route('admin.media.transform', $mediaId), ['rotate' => 90])
            ->assertForbidden();

        // Owner rotates 90 degrees -> dimensions swap to 400x800
        $this->actingAs($reporter)
            ->postJson(route('admin.media.transform', $mediaId), ['rotate' => 90])
            ->assertOk()
            ->assertJsonPath('item.width', 400)
            ->assertJsonPath('item.height', 800);

        // Editor crops 50% width x 50% height -> 200x400
        $this->actingAs($editor)
            ->postJson(route('admin.media.transform', $mediaId), [
                'crop' => ['x' => 10, 'y' => 10, 'w' => 50, 'h' => 50],
            ])
            ->assertOk()
            ->assertJsonPath('item.width', 200)
            ->assertJsonPath('item.height', 400);

        // Flip + optimize succeeds cleanly
        $this->actingAs($editor)
            ->postJson(route('admin.media.transform', $mediaId), [
                'flip' => 'horizontal',
                'optimize' => true,
            ])
            ->assertOk();
    }

    public function test_article_revisions_are_captured_automatically_and_restorable(): void
    {
        $editor = User::where('role', 'editor')->firstOrFail();
        $otherReporter = User::where('role', 'reporter')->firstOrFail();
        $category = Category::whereNull('parent_id')->firstOrFail();

        // Create article -> initial revision captured
        $this->actingAs($editor)->post(route('admin.articles.store'), [
            'category_id' => $category->id,
            'title' => 'প্রথম সংস্করণ শিরোনাম পরীক্ষা',
            'excerpt' => 'প্রথম সারসংক্ষেপ',
            'body_html' => '<p>প্রথম মূল সংবাদ কনটেন্ট।</p>',
            'status' => 'draft',
        ])->assertRedirect();

        $article = Article::latest('id')->firstOrFail();
        $this->assertSame(1, $article->revisions()->count());
        $firstRevision = $article->revisions()->firstOrFail();

        // Update article -> second revision captured
        $this->actingAs($editor)->put(route('admin.articles.update', $article), [
            'category_id' => $category->id,
            'title' => 'দ্বিতীয় পরিবর্তিত শিরোনাম পরীক্ষা',
            'excerpt' => 'দ্বিতীয় সারসংক্ষেপ',
            'body_html' => '<p>দ্বিতীয় আপডেটেড সংবাদ কনটেন্ট।</p>',
            'status' => 'draft',
        ])->assertRedirect();

        $this->assertSame(2, $article->revisions()->count());

        // Unauthorized reporter cannot access revisions or restore
        $this->actingAs($otherReporter)->getJson(route('admin.articles.revisions', $article))->assertForbidden();
        $this->actingAs($otherReporter)->postJson(route('admin.articles.revisions.restore', [$article, $firstRevision]))->assertForbidden();

        // Editor lists revisions
        $this->actingAs($editor)
            ->getJson(route('admin.articles.revisions', $article))
            ->assertOk()
            ->assertJsonPath('count', 2);

        // Editor restores first revision (and a safety backup of 2nd version is recorded!)
        $this->actingAs($editor)
            ->postJson(route('admin.articles.revisions.restore', [$article, $firstRevision]))
            ->assertOk()
            ->assertJsonPath('restored.title', 'প্রথম সংস্করণ শিরোনাম পরীক্ষা');

        $this->assertSame('প্রথম সংস্করণ শিরোনাম পরীক্ষা', $article->fresh()->title);
        $this->assertSame(3, $article->revisions()->count());
    }

    public function test_server_autosave_saves_drafts_directly_but_snapshots_published_articles_safely(): void
    {
        $editor = User::where('role', 'editor')->firstOrFail();
        $category = Category::whereNull('parent_id')->firstOrFail();

        // 1. Draft article -> autosave updates DB directly and sanitizes XSS
        $draft = Article::create([
            'category_id' => $category->id,
            'author_id' => $editor->id,
            'title' => 'খসড়া শিরোনাম শুরু',
            'slug' => 'draft-autosave-test',
            'body_html' => '<p>শুরুর লেখা</p>',
            'status' => 'draft',
        ]);

        $this->actingAs($editor)
            ->postJson(route('admin.articles.autosave', $draft), [
                'title' => 'খসড়া শিরোনাম অটো-সেভড',
                'body_html' => '<script>alert(1)</script><p>নতুন নিরাপদ অটো-সেভ লেখা।</p>',
                'focus_keyword' => 'বাংলাদেশ',
                'manual_snapshot' => true,
            ])
            ->assertOk()
            ->assertJsonPath('mode', 'draft_saved');

        $draft->refresh();
        $this->assertSame('খসড়া শিরোনাম অটো-সেভড', $draft->title);
        $this->assertStringNotContainsString('<script', $draft->body_html);
        $this->assertStringContainsString('নতুন নিরাপদ অটো-সেভ লেখা।', $draft->body_html);
        $this->assertSame(1, $draft->revisions()->count());

        // 2. Published article -> autosave MUST NOT overwrite live public copy; saves safe revision snapshot instead!
        $published = Article::published()->firstOrFail();
        $originalLiveTitle = $published->title;
        $beforeRevs = ArticleRevision::where('article_id', $published->id)->count();

        $this->actingAs($editor)
            ->postJson(route('admin.articles.autosave', $published), [
                'title' => 'অসমাপ্ত খসড়া শিরোনাম যা লাইভ হওয়া উচিত নয়',
                'body_html' => '<p>অসমাপ্ত আপডেট টেক্সট।</p>',
            ])
            ->assertOk()
            ->assertJsonPath('mode', 'revision_snapshot');

        $this->assertSame($originalLiveTitle, $published->fresh()->title);
        $this->assertSame($beforeRevs + 1, ArticleRevision::where('article_id', $published->id)->count());

        // 3. Edit page passes new studio props cleanly
        $this->actingAs($editor)
            ->get(route('admin.articles.edit', $published))
            ->assertOk()
            ->assertSee('revisionsUrl', false)
            ->assertSee('autosaveUrl', false)
            ->assertSee('mediaIndexUrl', false);
    }
}
