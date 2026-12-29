<?php

namespace Tests\Feature;

use App\Models\AdSlot;
use App\Models\Category;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdSystemAndMotionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_all_standard_newspaper_ad_placements_are_seeded(): void
    {
        $expectedKeys = array_keys(config('news.ad_positions', []));
        $this->assertCount(13, $expectedKeys);

        foreach ($expectedKeys as $key) {
            $this->assertDatabaseHas('ad_slots', ['slot_key' => $key]);
        }
    }

    public function test_click_redirect_and_impression_tracking_without_observer_bust(): void
    {
        $ad = AdSlot::where('slot_key', 'header_leaderboard')->firstOrFail();
        $ad->update([
            'is_active' => true,
            'target_url' => 'https://example.com/campaign',
            'impressions_count' => 0,
            'clicks_count' => 0,
        ]);

        // Click tracks and redirects 302
        $this->get("/ad/click/{$ad->id}")
            ->assertRedirect('https://example.com/campaign');
        $this->assertSame(1, $ad->fresh()->clicks_count);

        // Impression API returns 204 and deduplicates per IP
        $this->postJson("/api/v1/ads/{$ad->id}/impression")->assertNoContent();
        $this->postJson("/api/v1/ads/{$ad->id}/impression")->assertNoContent();
        $this->assertSame(1, $ad->fresh()->impressions_count);

        // Inactive ad returns 404 on click redirect
        $ad->update(['is_active' => false]);
        $this->get("/ad/click/{$ad->id}")->assertNotFound();
    }

    public function test_native_card_category_targeting_and_floating_overlay_scoping(): void
    {
        Storage::fake('public');
        $national = Category::where('slug', 'national')->firstOrFail();
        $sports = Category::where('slug', 'sports')->firstOrFail();

        // Native card on homepage
        AdSlot::where('slot_key', 'home_native_1')->update([
            'is_active' => true,
            'sponsor_name' => 'টেস্ট স্পন্সর',
            'headline' => 'বিশেষ স্পন্সরড অফার ২০২৬',
            'cta_text' => 'অফার দেখুন',
            'target_url' => 'https://example.com/offer',
        ]);

        $home = $this->get('/')->assertOk();
        $home->assertSee('টেস্ট স্পন্সর', false)
            ->assertSee('বিশেষ স্পন্সরড অফার ২০২৬', false)
            ->assertSee('অফার দেখুন', false)
            ->assertDontSee('data-island="FloatingAdOverlay"', false);

        // Activate sticky bottom overlay — now FloatingAdOverlay mounts
        AdSlot::where('slot_key', 'site_sticky_bottom')->update([
            'is_active' => true,
            'headline' => 'ফ্লোটিং বিজ্ঞাপন ব্যানার',
            'target_url' => 'https://example.com/sticky',
        ]);
        \Illuminate\Support\Facades\Cache::forget(\App\Support\CacheKeys::ADS_ACTIVE);

        $this->get('/')->assertOk()
            ->assertSee('data-island="FloatingAdOverlay"', false)
            ->assertSee('ফ্লোটিং বিজ্ঞাপন ব্যানার', false);

        // Category-targeted banner only shows on matching category
        AdSlot::where('slot_key', 'category_top_banner')->update([
            'is_active' => true,
            'category_id' => $national->id,
            'sponsor_name' => 'শুধু জাতীয় স্পন্সর',
            'image_path' => 'media/ads/sample.png',
            'target_url' => 'https://example.com/nat',
        ]);
        \Illuminate\Support\Facades\Cache::forget(\App\Support\CacheKeys::ADS_ACTIVE);

        $this->get("/{$national->slug}")->assertOk()->assertSee('শুধু জাতীয় স্পন্সর', false);
        $this->get("/{$sports->slug}")->assertOk()->assertDontSee('শুধু জাতীয় স্পন্সর', false);
    }

    public function test_admin_ad_manager_kpis_responsive_upload_reset_stats_and_rbac(): void
    {
        Storage::fake('public');
        $editor = User::where('role', 'editor')->firstOrFail();
        $admin = User::where('role', 'super_admin')->firstOrFail();

        $this->actingAs($editor)->get('/admin/ads')
            ->assertOk()
            ->assertSee('মোট স্লট', false)
            ->assertSee('গড় CTR', false);

        $this->actingAs($editor)->post('/admin/ads', [
            'slot_key' => 'custom_native_box',
            'label' => 'কাস্টম নেটিভ বক্স',
            'type' => 'image_banner',
            'format' => 'native_card',
            'sponsor_name' => 'ওয়ালটন',
            'headline' => 'নতুন ফ্রিজ অফার',
            'cta_text' => 'কিনুন',
            'target_url' => 'https://example.com/walton',
            'device' => 'all',
            'banner_image' => UploadedFile::fake()->image('desktop.jpg', 800, 200),
            'mobile_image' => UploadedFile::fake()->image('mobile.jpg', 320, 100),
            'is_active' => '1',
        ])->assertRedirect(route('admin.ads.index'));

        $ad = AdSlot::where('slot_key', 'custom_native_box')->firstOrFail();
        $this->assertNotNull($ad->image_path);
        $this->assertNotNull($ad->mobile_image_path);
        Storage::disk('public')->assertExists($ad->image_path);
        Storage::disk('public')->assertExists($ad->mobile_image_path);

        // Reset stats
        $ad->update(['impressions_count' => 100, 'clicks_count' => 12]);
        $this->actingAs($editor)->post("/admin/ads/{$ad->id}/reset-stats")->assertRedirect();
        $this->assertSame(0, $ad->fresh()->impressions_count);
        $this->assertSame(0, $ad->fresh()->clicks_count);

        // Editor forbidden on script ads; super_admin allowed
        $this->actingAs($editor)->post('/admin/ads', [
            'slot_key' => 'blocked_script',
            'label' => 'Blocked',
            'type' => 'script',
            'format' => 'leaderboard',
            'device' => 'all',
            'code_html' => '<!-- test -->',
        ])->assertForbidden();

        $this->actingAs($admin)->post('/admin/ads', [
            'slot_key' => 'allowed_script',
            'label' => 'Allowed Script',
            'type' => 'script',
            'format' => 'leaderboard',
            'device' => 'all',
            'code_html' => '<!-- adsense -->',
            'is_active' => '1',
        ])->assertRedirect(route('admin.ads.index'));
    }
}
