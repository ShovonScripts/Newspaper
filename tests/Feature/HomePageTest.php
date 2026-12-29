<?php

namespace Tests\Feature;

use App\Models\Article;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_renders_seeded_content_seo_and_all_seven_islands(): void
    {
        $this->seed(DatabaseSeeder::class);
        $lead = Article::published()->leads()->firstOrFail();

        $response = $this->get('/');
        $response->assertOk()
            ->assertSee('বাংলা মেইল', false)
            ->assertSee('NewsMediaOrganization', false)
            ->assertSee('WebSite', false)
            ->assertSee('og:locale', false)
            ->assertSee('bn_BD', false)
            ->assertSee($lead->title, false)
            ->assertSee('জাতীয়', false)
            ->assertSee('রাজনীতি', false)
            ->assertSee('সারাদেশ', false)
            ->assertSee('আলোচিত খবর', false)
            ->assertSee('মেইল মাল্টিমিডিয়া', false)
            ->assertSee('নামাজের সময়সূচি', false);

        foreach ([
            'ThemeToggle',
            'NavDrawer',
            'SearchWidget',
            'BreakingTicker',
            'LatestPopularWidget',
            'PrayerTimeWidget',
            'BackToTop',
        ] as $island) {
            $response->assertSee("data-island=\"{$island}\"", false);
        }
    }

    public function test_homepage_renders_gracefully_with_empty_database(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('বাংলা মেইল', false);
    }
}
