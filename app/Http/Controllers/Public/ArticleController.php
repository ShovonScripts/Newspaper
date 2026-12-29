<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\ArticleService;
use App\Services\SeoSchemaService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ArticleController extends Controller
{
    public function __construct(
        private readonly ArticleService $articleService,
        private readonly SeoSchemaService $seoSchemaService
    ) {}

    public function show(Request $request, string $category, int $id): View|RedirectResponse
    {
        return $this->renderArticle($request, $id);
    }

    public function showSub(Request $request, string $category, string $subcategory, int $id): View|RedirectResponse
    {
        return $this->renderArticle($request, $id);
    }

    private function renderArticle(Request $request, int $id): View|RedirectResponse
    {
        $article = $this->articleService->findPublishedOrFail($id);
        $canonicalPath = $article->url;

        if ($request->getPathInfo() !== $canonicalPath) {
            return redirect($canonicalPath, 301);
        }

        $related = $this->articleService->getRelated($article, 15);
        $latestCollection = $this->articleService->getLatest(5);
        $latestSummaries = $latestCollection
            ->map(fn ($item) => $this->articleService->formatSummary($item))
            ->values()
            ->all();
        $popularSummaries = $this->articleService->getPopular('24h', 5)
            ->map(function ($item): array {
                $summary = $this->articleService->formatSummary($item);
                $summary['views'] = (int) ($item->getAttribute('period_views') ?? $item->view_count);

                return $summary;
            })
            ->values()
            ->all();

        $seo = $this->seoSchemaService->forArticle($article);

        return view('pages.article', [
            'seo' => $seo,
            'article' => $article,
            'related' => $related,
            'latestArticles' => $latestCollection,
            'latestSummaries' => $latestSummaries,
            'popularSummaries' => $popularSummaries,
        ]);
    }
}
