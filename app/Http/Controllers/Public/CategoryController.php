<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use App\Services\ArticleService;
use App\Services\SeoSchemaService;
use App\Support\CacheKeys;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class CategoryController extends Controller
{
    public function __construct(
        private readonly ArticleService $articleService,
        private readonly SeoSchemaService $seoSchemaService
    ) {}

    public function show(Request $request, string $category): View
    {
        $page = max(1, (int) $request->query('page', 1));

        $loader = function () use ($category): array {
            $cat = Category::query()
                ->active()
                ->whereNull('parent_id')
                ->where('slug', $category)
                ->with(['children' => fn ($q) => $q->where('is_active', true)->orderBy('nav_order')])
                ->firstOrFail();

            $articles = $this->articleService->getCategoryFeed(
                $cat,
                (int) config('news.pagination.category', 24)
            );

            return [
                'category' => $cat,
                'articles' => $articles,
            ];
        };

        $data = $page <= 3
            ? Cache::remember(CacheKeys::categoryPage($category, $page), now()->addMinutes(5), $loader)
            : $loader();

        /** @var Category $cat */
        $cat = $data['category'];

        return view('pages.category', [
            'seo' => $this->seoSchemaService->forCategory($cat),
            'category' => $cat,
            'activeSubcategory' => null,
            'subcategories' => $cat->children,
            'articles' => $data['articles'],
        ]);
    }

    public function showSub(string $category, string $subcategory): View
    {
        $parent = Category::query()
            ->active()
            ->whereNull('parent_id')
            ->where('slug', $category)
            ->with(['children' => fn ($q) => $q->where('is_active', true)->orderBy('nav_order')])
            ->firstOrFail();

        $sub = $parent->children->firstWhere('slug', $subcategory);
        if (! $sub) {
            abort(404);
        }

        $articles = $this->articleService->getCategoryFeed(
            $parent,
            (int) config('news.pagination.category', 24),
            $sub
        );

        return view('pages.category', [
            'seo' => $this->seoSchemaService->forSubcategory($parent, $sub),
            'category' => $parent,
            'activeSubcategory' => $sub,
            'subcategories' => $parent->children,
            'articles' => $articles,
        ]);
    }

    public function latest(): View
    {
        $articles = Article::query()
            ->cardColumns()
            ->published()
            ->with(['category:id,name_bn,slug', 'subcategory:id,name_bn,slug', 'featuredImage:id,path,alt_text,caption'])
            ->orderByDesc('published_at')
            ->paginate((int) config('news.pagination.latest', 24));

        $siteName = $this->seoSchemaService->siteName();

        return view('pages.latest', [
            'seo' => $this->seoSchemaService->forSimplePage(
                'সর্বশেষ খবর',
                "বাংলাদেশ ও বিশ্বের সর্বশেষ প্রকাশিত সকল সংবাদ পড়ুন {$siteName}-এ।",
                '/latest-news'
            ),
            'articles' => $articles,
        ]);
    }
}
