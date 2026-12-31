<?php

namespace App\Services;

use App\Models\Article;
use App\Models\Category;
use App\Models\District;
use App\Support\BanglaHelper;
use App\Support\CacheKeys;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ArticleService
{
    /**
     * Standardized summary card DTO matching docs/BACKEND_SPEC.md.
     *
     * @return array<string, mixed>
     */
    public function formatSummary(Article $article): array
    {
        $article->loadMissing(['category', 'subcategory', 'featuredImage']);
        $imagePath = $article->featuredImage?->path;
        $publishedAt = $article->published_at ?? $article->created_at ?? now();

        return [
            'id' => $article->id,
            'title' => $article->title,
            'excerpt' => $article->excerpt,
            'category' => [
                'name_bn' => $article->category?->name_bn ?? 'সংবাদ',
                'slug' => $article->category?->slug ?? 'news',
            ],
            'url' => $article->url,
            'image_thumb' => $imagePath ? "/img/resize/thumb_sm/{$imagePath}" : '/images/placeholder-16x9.jpg',
            'image_card' => $imagePath ? "/img/resize/card_md/{$imagePath}" : '/images/placeholder-16x9.jpg',
            'published_at' => $publishedAt->utc()->toIso8601ZuluString(),
            'published_at_bn' => BanglaHelper::formatDateTimeBn($publishedAt),
            'relative_time_bn' => BanglaHelper::relativeTimeBn($publishedAt),
        ];
    }

    public function findPublishedOrFail(int $id): Article
    {
        return Cache::remember(
            CacheKeys::article($id),
            now()->addMinutes(30),
            fn (): Article => Article::query()
                ->published()
                ->with(['category', 'subcategory', 'author', 'district.division', 'featuredImage', 'tags'])
                ->findOrFail($id)
        );
    }

    /**
     * @return Collection<int, Article>
     */
    public function getLatest(int $limit = 5): Collection
    {
        $limit = max(1, min(20, $limit));

        if ($limit === 5) {
            return Cache::remember(
                CacheKeys::WIDGET_LATEST,
                now()->addMinutes(5),
                fn (): Collection => Article::query()
                    ->cardColumns()
                    ->published()
                    ->with(['category:id,name_bn,slug', 'subcategory:id,name_bn,slug', 'featuredImage:id,path,alt_text,caption'])
                    ->orderByDesc('published_at')
                    ->limit(5)
                    ->get()
            );
        }

        return Article::query()
            ->cardColumns()
            ->published()
            ->with(['category:id,name_bn,slug', 'subcategory:id,name_bn,slug', 'featuredImage:id,path,alt_text,caption'])
            ->orderByDesc('published_at')
            ->limit($limit)
            ->get();
    }

    /**
     * @return Collection<int, Article>
     */
    public function getPopular(string $window = '24h', int $limit = 5): Collection
    {
        $window = $window === '7d' ? '7d' : '24h';
        $limit = max(1, min(20, $limit));

        $query = function () use ($window, $limit): Collection {
            $days = $window === '7d' ? 7 : 1;
            $fromDate = now()->subDays($days - 1)->toDateString();

            $ranked = DB::table('article_views_daily')
                ->select('article_id', DB::raw('SUM(views) as period_views'))
                ->where('view_date', '>=', $fromDate)
                ->groupBy('article_id')
                ->orderByDesc('period_views')
                ->limit($limit * 2)
                ->pluck('period_views', 'article_id');

            if ($ranked->isEmpty()) {
                return Article::query()
                    ->cardColumns()
                    ->published()
                    ->with(['category:id,name_bn,slug', 'subcategory:id,name_bn,slug', 'featuredImage:id,path,alt_text,caption'])
                    ->orderByDesc('view_count')
                    ->limit($limit)
                    ->get();
            }

            $articles = Article::query()
                ->cardColumns()
                ->published()
                ->with(['category:id,name_bn,slug', 'subcategory:id,name_bn,slug', 'featuredImage:id,path,alt_text,caption'])
                ->whereIn('id', $ranked->keys()->all())
                ->get()
                ->sortByDesc(fn (Article $a) => (int) ($ranked[$a->id] ?? 0))
                ->take($limit)
                ->values();

            foreach ($articles as $article) {
                $article->setAttribute('period_views', (int) ($ranked[$article->id] ?? 0));
            }

            return $articles;
        };

        if ($limit === 5) {
            $ttl = $window === '7d' ? now()->addMinutes(30) : now()->addMinutes(15);

            return Cache::remember(CacheKeys::widgetPopular($window), $ttl, $query);
        }

        return $query();
    }

    /**
     * @return Collection<int, Article>
     */
    public function getBreaking(int $limit = 10): Collection
    {
        $limit = max(1, min(20, $limit));

        if ($limit === 10) {
            return Cache::remember(
                CacheKeys::BREAKING_LATEST,
                now()->addMinutes(2),
                fn (): Collection => Article::query()
                    ->select(['articles.id', 'articles.category_id', 'articles.subcategory_id', 'articles.title', 'articles.published_at', 'articles.created_at'])
                    ->published()
                    ->breaking()
                    ->with(['category:id,slug', 'subcategory:id,slug'])
                    ->limit(10)
                    ->get()
            );
        }

        return Article::query()
            ->select(['articles.id', 'articles.category_id', 'articles.subcategory_id', 'articles.title', 'articles.published_at', 'articles.created_at'])
            ->published()
            ->breaking()
            ->with(['category:id,slug', 'subcategory:id,slug'])
            ->limit($limit)
            ->get();
    }

    public function getCategoryFeed(Category $category, int $perPage = 24, ?Category $subcategory = null): LengthAwarePaginator
    {
        return Article::query()
            ->cardColumns()
            ->published()
            ->with(['category:id,name_bn,slug', 'subcategory:id,name_bn,slug', 'featuredImage:id,path,alt_text,caption'])
            ->when(
                $subcategory !== null,
                fn (Builder $q) => $q->where('subcategory_id', $subcategory->id),
                fn (Builder $q) => $q->where('category_id', $category->id)
            )
            ->orderByDesc('published_at')
            ->paginate($perPage);
    }

    /**
     * @return Collection<int, Article>
     */
    public function getRelated(Article $article, int $limit = 15): Collection
    {
        $query = fn (): Collection => Article::query()
            ->cardColumns()
            ->published()
            ->with(['category:id,name_bn,slug', 'subcategory:id,name_bn,slug', 'featuredImage:id,path,alt_text,caption'])
            ->where('category_id', $article->category_id)
            ->where('id', '!=', $article->id)
            ->orderByDesc('published_at')
            ->limit($limit)
            ->get();

        if ($limit === 15) {
            return Cache::remember(
                CacheKeys::articleRelated($article->id),
                now()->addMinutes(10),
                $query
            );
        }

        return $query();
    }

    public function search(string $query, int $perPage = 20): LengthAwarePaginator
    {
        return $this->searchBuilder($query)->paginate($perPage);
    }

    /**
     * @return Collection<int, Article>
     */
    public function suggest(string $query, int $limit = 6): Collection
    {
        return $this->searchBuilder($query)->limit($limit)->get();
    }

    public function getByDistrict(District $district, int $perPage = 12): LengthAwarePaginator
    {
        return Article::query()
            ->cardColumns()
            ->published()
            ->with(['category:id,name_bn,slug', 'subcategory:id,name_bn,slug', 'featuredImage:id,path,alt_text,caption'])
            ->where('district_id', $district->id)
            ->orderByDesc('published_at')
            ->paginate($perPage);
    }

    /**
     * Records a deduplicated reader view hit without firing Eloquent observers
     * so article caches are never busted on reads. See ADR-002.
     */
    public function recordView(int $id, string $ip): bool
    {
        $exists = DB::table('articles')
            ->where('id', $id)
            ->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->whereNull('deleted_at')
            ->exists();

        if (! $exists) {
            return false;
        }

        $ttl = (int) config('news.views.dedup_ttl_seconds', 600);
        if (! Cache::add(CacheKeys::viewDedup($id, $ip), 1, $ttl)) {
            return true;
        }

        $today = now('UTC')->toDateString();

        DB::table('article_views_daily')->upsert(
            [[
                'article_id' => $id,
                'view_date' => $today,
                'views' => 1,
            ]],
            ['article_id', 'view_date'],
            ['views' => DB::raw('views + 1')]
        );

        DB::table('articles')->where('id', $id)->increment('view_count');

        return true;
    }

    private function searchBuilder(string $query): Builder
    {
        $term = trim($query);
        $driver = DB::connection()->getDriverName();
        $builder = Article::query()
            ->cardColumns()
            ->published()
            ->with(['category:id,name_bn,slug', 'subcategory:id,name_bn,slug', 'featuredImage:id,path,alt_text,caption']);

        if (in_array($driver, ['mysql', 'mariadb'], true) && mb_strlen($term) >= 3) {
            $boolean = collect(preg_split('/\s+/u', $term) ?: [])
                ->filter(fn (string $word) => $word !== '')
                ->map(fn (string $word) => '+'.preg_replace('/[+\-><()~*\"@]+/', '', $word).'*')
                ->implode(' ');

            if ($boolean !== '') {
                $builder->where(function (Builder $q) use ($boolean, $term): void {
                    $q->whereRaw('MATCH(title, excerpt, body_html) AGAINST (? IN BOOLEAN MODE)', [$boolean])
                        ->orWhere('title', 'like', "%{$term}%");
                });

                return $builder->orderByDesc('published_at');
            }
        }

        return $builder
            ->where(function (Builder $q) use ($term): void {
                $q->where('title', 'like', "%{$term}%")
                    ->orWhere('excerpt', 'like', "%{$term}%")
                    ->orWhere('body_html', 'like', "%{$term}%");
            })
            ->orderByDesc('published_at');
    }
}
