<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Media;
use App\Models\PhotoGallery;
use App\Models\Poll;
use App\Models\User;
use App\Support\CacheKeys;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PhotoGalleryAndPollTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_homepage_renders_photo_gallery_and_poll_widget(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('ছবিঘর', false)
            ->assertSee('অনলাইন জরিপ', false)
            ->assertSee('data-island="PollWidget"', false);
    }

    public function test_public_photo_gallery_index_show_json_ld_and_view_dedup(): void
    {
        $gallery = PhotoGallery::published()->firstOrFail();
        $initialViews = $gallery->view_count;

        $this->get('/photo')
            ->assertOk()
            ->assertSee($gallery->title, false);

        $this->get("/photo/{$gallery->id}")
            ->assertOk()
            ->assertSee($gallery->title, false)
            ->assertSee('ImageGallery', false)
            ->assertSee('data-island="PhotoLightbox"', false);

        $this->assertSame($initialViews + 1, $gallery->fresh()->view_count);

        // Repeat hit from same IP should be deduplicated.
        $this->get("/photo/{$gallery->id}")->assertOk();
        $this->assertSame($initialViews + 1, $gallery->fresh()->view_count);

        // Draft gallery returns 404 publicly.
        $gallery->update(['status' => 'draft']);
        $this->get("/photo/{$gallery->id}")->assertNotFound();
    }

    public function test_public_poll_index_and_voting_api_flow(): void
    {
        $openPoll = Poll::open()->with('options')->firstOrFail();
        $closedPoll = Poll::query()->where('ends_at', '<', now('UTC'))->with('options')->firstOrFail();
        $otherPoll = Poll::query()->where('id', '!=', $openPoll->id)->with('options')->firstOrFail();

        $this->get('/poll')
            ->assertOk()
            ->assertSee($openPoll->question, false)
            ->assertSee($closedPoll->question, false);

        $option = $openPoll->options->first();
        $beforeTotal = $openPoll->total_votes;
        $beforeOption = $option->votes_count;

        // First vote succeeds and sets cookie.
        $voteRes = $this->postJson("/api/v1/polls/{$openPoll->id}/vote", [
            'option_id' => $option->id,
        ]);
        $voteRes->assertOk()
            ->assertJsonPath('voted', true)
            ->assertCookie("bm_poll_{$openPoll->id}", (string) $option->id);

        $this->assertSame($beforeTotal + 1, $openPoll->fresh()->total_votes);
        $this->assertSame($beforeOption + 1, $option->fresh()->votes_count);

        // Duplicate vote from same IP/agent returns 409.
        $this->postJson("/api/v1/polls/{$openPoll->id}/vote", [
            'option_id' => $option->id,
        ])->assertStatus(409)->assertJsonPath('already_voted', true);

        // Mismatched option from another poll returns 422.
        $this->postJson("/api/v1/polls/{$openPoll->id}/vote", [
            'option_id' => $otherPoll->options->first()->id,
        ])->assertStatus(422);

        // Closed poll rejects votes with 422.
        $this->postJson("/api/v1/polls/{$closedPoll->id}/vote", [
            'option_id' => $closedPoll->options->first()->id,
        ])->assertStatus(422)->assertJsonPath('voted', false);
    }

    public function test_admin_gallery_crud_rbac_and_cache_invalidation(): void
    {
        $reporter = User::where('role', 'reporter')->firstOrFail();
        $editor = User::where('role', 'editor')->firstOrFail();
        $media = Media::limit(2)->pluck('id')->all();
        $category = Category::firstOrFail();

        $this->actingAs($reporter)->get('/admin/galleries')->assertForbidden();

        Cache::put(CacheKeys::HOME_PAYLOAD, ['stale' => true], 600);

        $this->actingAs($editor)->post('/admin/galleries', [
            'title' => 'টেস্ট ফটো অ্যালবাম',
            'description' => 'পরীক্ষামূলক বিবরণ',
            'category_id' => $category->id,
            'photographer_name' => 'টেস্ট আলোকচিত্রী',
            'status' => 'published',
            'is_featured' => '1',
            'items' => [
                ['media_id' => $media[0], 'caption' => 'প্রথম ছবি', 'credit' => 'ক্রেডিট ১', 'sort_order' => 0],
                ['media_id' => $media[1], 'caption' => 'দ্বিতীয় ছবি', 'credit' => 'ক্রেডিট ২', 'sort_order' => 1],
            ],
        ])->assertRedirect(route('admin.galleries.index'));

        $this->assertFalse(Cache::has(CacheKeys::HOME_PAYLOAD));

        $gallery = PhotoGallery::where('title', 'টেস্ট ফটো অ্যালবাম')->firstOrFail();
        $this->assertSame(2, $gallery->items()->count());
        $this->assertSame($media[0], $gallery->cover_media_id);

        $this->actingAs($editor)->post("/admin/galleries/{$gallery->id}/toggle", ['field' => 'is_featured'])->assertRedirect();
        $this->assertFalse($gallery->fresh()->is_featured);

        $this->actingAs($editor)->put("/admin/galleries/{$gallery->id}", [
            'title' => 'আপডেটেড অ্যালবাম',
            'status' => 'published',
            'items' => [
                ['media_id' => $media[1], 'caption' => 'শুধু একটি ছবি', 'sort_order' => 0],
            ],
        ])->assertRedirect(route('admin.galleries.index'));
        $this->assertSame(1, $gallery->fresh()->items()->count());

        $this->actingAs($editor)->delete("/admin/galleries/{$gallery->id}")->assertRedirect(route('admin.galleries.index'));
        $this->assertNull(PhotoGallery::find($gallery->id));
        $this->assertGreaterThan(0, ActivityLog::where('action', 'gallery.created')->count());
    }

    public function test_admin_poll_crud_rbac_and_preserves_votes_on_update(): void
    {
        $reporter = User::where('role', 'reporter')->firstOrFail();
        $editor = User::where('role', 'editor')->firstOrFail();

        $this->actingAs($reporter)->get('/admin/polls')->assertForbidden();

        Cache::put(CacheKeys::POLL_ACTIVE, 'stale', 600);

        $this->actingAs($editor)->post('/admin/polls', [
            'question' => 'টেস্ট জরিপ প্রশ্ন?',
            'is_active' => '1',
            'is_featured' => '1',
            'options' => [
                ['label_bn' => 'হ্যাঁ'],
                ['label_bn' => 'না'],
            ],
        ])->assertRedirect(route('admin.polls.index'));

        $this->assertFalse(Cache::has(CacheKeys::POLL_ACTIVE));

        $poll = Poll::where('question', 'টেস্ট জরিপ প্রশ্ন?')->with('options')->firstOrFail();
        $this->assertTrue($poll->is_featured);
        $this->assertSame(2, $poll->options->count());

        // Simulate votes and ensure update preserves votes_count.
        $opt1 = $poll->options[0];
        $opt2 = $poll->options[1];
        $opt1->update(['votes_count' => 15]);
        $poll->update(['total_votes' => 15]);

        $this->actingAs($editor)->put("/admin/polls/{$poll->id}", [
            'question' => 'আপডেটেড জরিপ প্রশ্ন?',
            'is_active' => '1',
            'is_featured' => '1',
            'options' => [
                ['id' => $opt1->id, 'label_bn' => 'অবশ্যই হ্যাঁ'],
                ['id' => $opt2->id, 'label_bn' => 'না'],
                ['id' => '', 'label_bn' => 'মন্তব্য নেই'],
            ],
        ])->assertRedirect(route('admin.polls.index'));

        $fresh = $poll->fresh('options');
        $this->assertSame(3, $fresh->options->count());
        $this->assertSame(15, $fresh->total_votes);
        $this->assertSame(15, $opt1->fresh()->votes_count);

        $this->actingAs($editor)->delete("/admin/polls/{$poll->id}")->assertRedirect(route('admin.polls.index'));
        $this->assertNull(Poll::find($poll->id));
        $this->assertGreaterThan(0, ActivityLog::where('action', 'poll.created')->count());
    }
}
