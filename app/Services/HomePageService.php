<?php

namespace App\Services;

use App\Models\AdSlot;
use App\Models\Article;
use App\Models\Category;
use App\Models\PhotoGallery;
use App\Models\Poll;
use App\Models\SiteSetting;
use App\Models\Tag;
use App\Models\Video;
use App\Support\CacheKeys;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class HomePageService
{
    public function __construct(
        private readonly ArticleService $articleService
    ) {}

    /**
     * @return array<string, string|null>
     */
    public function getSettings(): array
    {
        return Cache::remember(
            CacheKeys::SITE_SETTINGS,
            now()->addHours(24),
            fn (): array => SiteSetting::query()->pluck('value', 'key')->all()
        );
    }

    /**
     * @return array{primary: Collection<int, Category>, more: Collection<int, Category>}
     */
    public function getNavCategories(): array
    {
        return Cache::remember(
            CacheKeys::NAV_CATEGORIES,
            now()->addHours(6),
            function (): array {
                $primary = Category::query()
                    ->inNav()
                    ->with(['children' => fn ($q) => $q->where('is_active', true)->orderBy('nav_order')])
                    ->get();

                $more = Category::query()
                    ->active()
                    ->whereNull('parent_id')
                    ->where('show_in_nav', false)
                    ->orderBy('nav_order')
                    ->get();

                return [
                    'primary' => $primary,
                    'more' => $more,
                ];
            }
        );
    }

    /**
     * @return Collection<int, Tag>
     */
    public function getTrendingTags(): Collection
    {
        return Cache::remember(
            CacheKeys::HOME_TRENDING_TAGS,
            now()->addMinutes(30),
            fn (): Collection => Tag::query()->trending()->limit(10)->get()
        );
    }

    /**
     * @return array<string, AdSlot>
     */
    public function getActiveAds(): array
    {
        return Cache::remember(
            CacheKeys::ADS_ACTIVE,
            now()->addHour(),
            fn (): array => AdSlot::query()
                ->activeNow()
                ->orderBy('priority')
                ->get()
                ->keyBy('slot_key')
                ->all()
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function getPayload(): array
    {
        return Cache::remember(
            CacheKeys::HOME_PAYLOAD,
            now()->addMinutes(10),
            function (): array {
                $leads = Article::query()
                    ->cardColumns()
                    ->published()
                    ->leads()
                    ->with(['category:id,name_bn,slug', 'subcategory:id,name_bn,slug', 'featuredImage:id,path,alt_text,caption'])
                    ->limit(8)
                    ->get();

                if ($leads->count() < 8) {
                    $exclude = $leads->pluck('id')->all();
                    $backfill = Article::query()
                        ->cardColumns()
                        ->published()
                        ->with(['category:id,name_bn,slug', 'subcategory:id,name_bn,slug', 'featuredImage:id,path,alt_text,caption'])
                        ->when($exclude !== [], fn ($q) => $q->whereNotIn('id', $exclude))
                        ->orderByDesc('published_at')
                        ->limit(8 - $leads->count())
                        ->get();
                    $leads = $leads->concat($backfill)->values();
                }

                $specialArticles = Article::query()
                    ->cardColumns()
                    ->published()
                    ->special()
                    ->with(['category:id,name_bn,slug', 'subcategory:id,name_bn,slug', 'featuredImage:id,path,alt_text,caption'])
                    ->limit(10)
                    ->get();

                $homeCategories = Category::query()->forHome()->get();
                $categoryBlocks = [];
                foreach ($homeCategories as $category) {
                    $articles = Article::query()
                        ->cardColumns()
                        ->published()
                        ->with(['category:id,name_bn,slug', 'subcategory:id,name_bn,slug', 'featuredImage:id,path,alt_text,caption'])
                        ->where('category_id', $category->id)
                        ->orderByDesc('published_at')
                        ->limit(max(1, (int) $category->home_limit))
                        ->get();

                    if ($articles->isNotEmpty()) {
                        $categoryBlocks[] = [
                            'category' => $category,
                            'articles' => $articles,
                        ];
                    }
                }

                $videos = Video::query()
                    ->published()
                    ->limit(6)
                    ->get();

                $galleries = Schema::hasTable('photo_galleries')
                    ? PhotoGallery::query()
                        ->published()
                        ->with(['coverMedia', 'category', 'items.media'])
                        ->withCount('items')
                        ->orderByDesc('is_featured')
                        ->orderByDesc('published_at')
                        ->limit(5)
                        ->get()
                    : collect();

                $settings = $this->getSettings();

                return [
                    'leads' => $leads,
                    'special_title' => $settings['special_box_title'] ?? 'বিশেষ আয়োজন',
                    'special_articles' => $specialArticles,
                    'category_blocks' => $categoryBlocks,
                    'videos' => $videos,
                    'galleries' => $galleries,
                    'latest' => $this->articleService->getLatest(5),
                    'popular' => $this->articleService->getPopular('24h', 5),
                ];
            }
        );
    }

    public function getFeaturedPoll(): ?Poll
    {
        return Cache::remember(
            CacheKeys::POLL_ACTIVE,
            now()->addSeconds(60),
            function (): ?Poll {
                if (! Schema::hasTable('polls')) {
                    return null;
                }

                $now = now('UTC');

                return Poll::query()
                    ->active()
                    ->with(['options', 'imageMedia'])
                    ->orderByRaw('CASE WHEN ends_at IS NULL OR ends_at > ? THEN 0 ELSE 1 END', [$now])
                    ->orderByDesc('is_featured')
                    ->orderByDesc('id')
                    ->first();
            }
        );
    }
}
