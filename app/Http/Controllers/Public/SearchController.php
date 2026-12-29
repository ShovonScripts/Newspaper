<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\ArticleService;
use App\Services\SeoSchemaService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __construct(
        private readonly ArticleService $articleService,
        private readonly SeoSchemaService $seoSchemaService
    ) {}

    public function index(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));
        $articles = null;

        if (mb_strlen($query) >= 2) {
            $articles = $this->articleService
                ->search($query, (int) config('news.pagination.search', 20))
                ->withQueryString();
        }

        $siteName = $this->seoSchemaService->siteName();
        $pageTitle = $query !== '' ? "অনুসন্ধান: {$query}" : 'অনুসন্ধান';

        return view('pages.search', [
            'seo' => $this->seoSchemaService->forSimplePage(
                $pageTitle,
                "{$siteName} আর্কাইভ থেকে সংবাদ অনুসন্ধান করুন।",
                '/search',
                'noindex, follow'
            ),
            'query' => $query,
            'articles' => $articles,
        ]);
    }
}
