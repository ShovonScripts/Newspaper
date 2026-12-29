<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use App\Services\ArticleService;
use App\Services\SeoSchemaService;
use Illuminate\Contracts\View\View;

class CategoryController extends Controller
{
    public function __construct(
        private readonly ArticleService $articleService,
        private readonly SeoSchemaService $seoSchemaService
    ) {}

    public function show(string $category): View
    {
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

        return view('pages.category', [
            'seo' => $this->seoSchemaService->forCategory($cat),
            'category' => $cat,
            'activeSubcategory' => null,
            'subcategories' => $cat->children,
            'articles' => $articles,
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

        $seo = $this->seoSchemaService->forCategory($sub);
        $seo['title'] = "{$sub->name_bn} | {$parent->name_bn} | ".config('news.brand.name_bn', 'বাংলা মেইল');
        $seo['canonical'] = url("/{$parent->slug}/{$sub->slug}");

        return view('pages.category', [
            'seo' => $seo,
            'category' => $parent,
            'activeSubcategory' => $sub,
            'subcategories' => $parent->children,
            'articles' => $articles,
        ]);
    }

    public function latest(): View
    {
        $articles = Article::query()
            ->published()
            ->with(['category', 'subcategory', 'featuredImage'])
            ->orderByDesc('published_at')
            ->paginate((int) config('news.pagination.latest', 24));

        $siteName = (string) config('news.brand.name_bn', 'বাংলা মেইল');

        return view('pages.latest', [
            'seo' => [
                'title' => "সর্বশেষ খবর | {$siteName}",
                'description' => "বাংলাদেশ ও বিশ্বের সর্বশেষ প্রকাশিত সকল সংবাদ পড়ুন {$siteName}-এ।",
                'canonical' => url('/latest-news'),
            ],
            'articles' => $articles,
        ]);
    }
}
