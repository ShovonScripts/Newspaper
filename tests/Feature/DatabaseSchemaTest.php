<?php

namespace Tests\Feature;

use App\Models\AdSlot;
use App\Models\Article;
use App\Models\Category;
use App\Models\District;
use App\Models\Division;
use App\Models\Page;
use App\Models\Tag;
use App\Models\User;
use App\Models\Video;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_populates_all_required_tables(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(8, Division::count());
        $this->assertSame(64, District::count());
        $this->assertSame(4, User::count());
        $this->assertSame(5, Page::count());
        $this->assertGreaterThanOrEqual(35, Article::count());
        $this->assertGreaterThanOrEqual(10, Tag::count());
        $this->assertGreaterThanOrEqual(6, Video::count());
        $this->assertGreaterThanOrEqual(5, AdSlot::count());
        $this->assertSame(4, Category::whereHas('parent', fn ($q) => $q->where('slug', 'sports'))->count());
    }

    public function test_published_leads_and_canonical_urls_work(): void
    {
        $this->seed(DatabaseSeeder::class);

        $leads = Article::published()->leads()->with(['category', 'subcategory'])->get();
        $this->assertSame(8, $leads->count());
        $this->assertSame(range(1, 8), $leads->pluck('lead_position')->all());

        $topLevel = Article::published()
            ->whereNull('subcategory_id')
            ->with(['category', 'subcategory'])
            ->firstOrFail();
        $this->assertSame("/{$topLevel->category->slug}/{$topLevel->id}", $topLevel->url);

        $subLevel = Article::published()
            ->whereNotNull('subcategory_id')
            ->with(['category', 'subcategory'])
            ->firstOrFail();
        $this->assertSame(
            "/{$subLevel->category->slug}/{$subLevel->subcategory->slug}/{$subLevel->id}",
            $subLevel->url,
        );
    }

    public function test_article_relationships_load_cleanly(): void
    {
        $this->seed(DatabaseSeeder::class);

        $article = Article::published()
            ->whereNotNull('district_id')
            ->with(['category', 'author', 'district.division', 'featuredImage', 'tags', 'dailyViews'])
            ->firstOrFail();

        $this->assertNotNull($article->category);
        $this->assertNotNull($article->author);
        $this->assertNotNull($article->district?->division);
        $this->assertNotNull($article->featuredImage);
        $this->assertNotEmpty($article->tags);
        $this->assertSame(7, $article->dailyViews->count());
    }
}
