<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErrorPagesAndSmoothnessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_404_page_renders_bangla_search_and_recovery_links(): void
    {
        $this->get('/totally-missing-page-404')
            ->assertNotFound()
            ->assertSee('৪০৪', false)
            ->assertSee('পৃষ্ঠাটি পাওয়া যায়নি', false)
            ->assertSee('action="/search"', false)
            ->assertSee('noindex, nofollow', false)
            ->assertSee('সর্বশেষ খবর পড়ুন', false);
    }

    public function test_405_and_403_http_responses_render_custom_bangla_error_views(): void
    {
        config(['app.debug' => false]);

        // POST-only route hit with GET triggers HTTP 405
        $this->get('/admin/logout')
            ->assertStatus(405)
            ->assertSee('৪০৫', false)
            ->assertSee('অনুরোধের পদ্ধতি অনুমোদিত নয়', false)
            ->assertSee('noindex, nofollow', false);

        // GET-only public route hit with DELETE triggers HTTP 405
        $this->delete('/latest-news')
            ->assertStatus(405)
            ->assertSee('৪০৫', false);

        // Reporter hitting super_admin route triggers HTTP 403
        $reporter = User::where('role', 'reporter')->firstOrFail();
        $this->actingAs($reporter)
            ->get('/admin/users')
            ->assertForbidden()
            ->assertSee('৪০৩', false)
            ->assertSee('এই পৃষ্ঠা দেখার অনুমতি নেই', false);
    }

    public function test_all_custom_error_blade_templates_render_cleanly_in_bangla(): void
    {
        $expected = [
            'errors.401' => ['৪০১', 'লগইন প্রয়োজন'],
            'errors.403' => ['৪০৩', 'এই পৃষ্ঠা দেখার অনুমতি নেই'],
            'errors.404' => ['৪০৪', 'পৃষ্ঠাটি পাওয়া যায়নি'],
            'errors.405' => ['৪০৫', 'অনুরোধের পদ্ধতি অনুমোদিত নয়'],
            'errors.419' => ['৪১৯', 'সেশনের মেয়াদ শেষ হয়েছে'],
            'errors.429' => ['৪২৯', 'অতিরিক্ত অনুরোধ পাঠানো হয়েছে'],
            'errors.500' => ['৫০০', 'সাময়িক কারিগরি ত্রুটি'],
            'errors.503' => ['৫০৩', 'সাময়িক রক্ষণাবেক্ষণ চলছে'],
        ];

        foreach ($expected as $viewName => [$codeBn, $headline]) {
            $html = view($viewName)->render();
            $this->assertStringContainsString($codeBn, $html, "Missing Bangla code in {$viewName}");
            $this->assertStringContainsString($headline, $html, "Missing headline in {$viewName}");
            $this->assertStringContainsString('noindex, nofollow', $html, "Missing noindex in {$viewName}");
            $this->assertStringContainsString("localStorage.getItem('theme')", $html, "Missing dark-mode init in {$viewName}");
        }
    }

    public function test_frontend_renders_tactile_smooth_classes_and_built_view_transition_styles(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('card-smooth', false)
            ->assertSee('btn-tactile', false);

        $manifestPath = public_path('build/manifest.json');
        $this->assertFileExists($manifestPath);

        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        $cssEntry = $manifest['resources/css/app.css']['file'] ?? null;
        $this->assertNotNull($cssEntry);

        $css = (string) file_get_contents(public_path("build/{$cssEntry}"));
        $this->assertStringContainsString('view-transition', $css);
        $this->assertStringContainsString('bm-nav-progress', $css);
        $this->assertStringContainsString('card-smooth', $css);
    }
}
