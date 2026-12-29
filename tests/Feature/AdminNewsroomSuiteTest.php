<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\CacheKeys;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class AdminNewsroomSuiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_command_palette_search_and_notifications_respect_rbac(): void
    {
        $reporter = User::where('role', 'reporter')->firstOrFail();
        $super = User::where('role', 'super_admin')->firstOrFail();
        $article = Article::published()->firstOrFail();

        // Admin layout mounts AdminCommandPalette
        $this->actingAs($super)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('AdminCommandPalette', false);

        // Reporter command search excludes super_admin & manager-only links
        $repSearch = $this->actingAs($reporter)
            ->getJson(route('admin.command.search', ['q' => 'ব্যবহারকারী']))
            ->assertOk();
        $this->assertEmpty(collect($repSearch->json('results'))->where('group', 'ব্যবহারকারী')->all());

        // Super admin searches by article ID & finds article cleanly
        $idSearch = $this->actingAs($super)
            ->getJson(route('admin.command.search', ['q' => (string) $article->id]))
            ->assertOk();
        $this->assertTrue(
            collect($idSearch->json('results'))->contains(fn ($r) => str_contains($r['url'], "/articles/{$article->id}/edit"))
        );

        // Notifications endpoint returns structured counts & feeds
        $this->actingAs($super)
            ->getJson(route('admin.notifications'))
            ->assertOk()
            ->assertJsonStructure([
                'badge_total',
                'badge_total_bn',
                'counts' => ['drafts', 'scheduled', 'low_seo'],
                'pending_drafts',
                'recent_logs',
            ]);
    }

    public function test_editorial_calendar_view_reschedule_and_quick_schedule_enforce_rbac(): void
    {
        $reporter = User::where('role', 'reporter')->firstOrFail();
        $editor = User::where('role', 'editor')->firstOrFail();
        $category = Category::whereNull('parent_id')->firstOrFail();

        // Reporter can view calendar & data, but cannot mutate
        $this->actingAs($reporter)->get(route('admin.calendar.index'))->assertOk()->assertSee('AdminEditorialCalendar', false);
        $this->actingAs($reporter)->getJson(route('admin.calendar.data'))->assertOk()->assertJsonStructure(['month', 'days', 'counts', 'upcoming_queue']);
        $this->actingAs($reporter)->postJson(route('admin.calendar.quick-schedule'), [
            'title' => 'অননুমোদিত স্লট',
            'category_id' => $category->id,
            'scheduled_at' => now()->addDay()->format('Y-m-d 10:00:00'),
            'status' => 'scheduled',
        ])->assertForbidden();

        // Editor creates a quick scheduled slot on the calendar
        $futureDate = now()->addDays(2)->format('Y-m-d 14:30:00');
        $quickRes = $this->actingAs($editor)->postJson(route('admin.calendar.quick-schedule'), [
            'title' => 'ক্যালেন্ডার থেকে পরিকল্পিত বিশেষ সংবাদ',
            'category_id' => $category->id,
            'scheduled_at' => $futureDate,
            'status' => 'scheduled',
        ]);
        $quickRes->assertCreated()->assertJsonStructure(['message', 'edit_url', 'payload']);

        $created = Article::where('title', 'ক্যালেন্ডার থেকে পরিকল্পিত বিশেষ সংবাদ')->firstOrFail();
        $this->assertSame('scheduled', $created->status);

        // Editor reschedules a draft article to future -> automatically becomes scheduled
        $draft = Article::create([
            'category_id' => $category->id,
            'author_id' => $editor->id,
            'title' => 'রিশিডিউল টেস্ট খসড়া',
            'slug' => 'reschedule-test-draft',
            'body_html' => '<p>টেস্ট কনটেন্ট</p>',
            'status' => 'draft',
        ]);

        $this->actingAs($reporter)
            ->postJson(route('admin.calendar.reschedule', $draft), ['scheduled_at' => now()->addDays(3)->format('Y-m-d\T09:00')])
            ->assertForbidden();

        $this->actingAs($editor)
            ->postJson(route('admin.calendar.reschedule', $draft), ['scheduled_at' => now()->addDays(3)->format('Y-m-d\T09:00')])
            ->assertOk();

        $this->assertSame('scheduled', $draft->fresh()->status);
        $this->assertNotNull($draft->fresh()->published_at);
    }

    public function test_newsroom_analytics_center_and_csv_export_enforce_rbac(): void
    {
        $reporter = User::where('role', 'reporter')->firstOrFail();
        $editor = User::where('role', 'editor')->firstOrFail();

        // Reporter forbidden on analytics
        $this->actingAs($reporter)->get(route('admin.analytics.index'))->assertForbidden();
        $this->actingAs($reporter)->getJson(route('admin.analytics.data'))->assertForbidden();
        $this->actingAs($reporter)->get(route('admin.analytics.export'))->assertForbidden();

        // Editor views Analytics Center & fetches 7-day JSON series
        $this->actingAs($editor)
            ->get(route('admin.analytics.index'))
            ->assertOk()
            ->assertSee('AdminAnalyticsCenter', false);

        $dataRes = $this->actingAs($editor)
            ->getJson(route('admin.analytics.data', ['days' => 7]))
            ->assertOk()
            ->assertJsonPath('days', 7)
            ->assertJsonCount(7, 'series')
            ->assertJsonStructure(['kpis', 'series', 'categories', 'authors', 'top_articles']);

        $this->assertNotEmpty($dataRes->json('categories'));
        $this->assertNotEmpty($dataRes->json('authors'));

        // UTF-8 BOM CSV export works cleanly
        $csvRes = $this->actingAs($editor)->get(route('admin.analytics.export', ['days' => 30]));
        $csvRes->assertOk();
        $csvRes->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $content = $csvRes->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('শীর্ষ সংবাদসমূহ', $content);
        $this->assertStringContainsString('প্রতিবেদক পারফরম্যান্স', $content);
    }

    public function test_admin_login_page_uses_dynamic_site_branding(): void
    {
        SiteSetting::updateOrCreate(
            ['key' => 'site_name_bn'],
            ['group' => 'general', 'value' => 'পদ্মা প্রতিদিন']
        );
        Cache::forget(CacheKeys::SITE_SETTINGS);

        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('পদ্মা প্রতিদিন', false)
            ->assertSee('নিউজরুমে প্রবেশ করুন', false);
    }
}
