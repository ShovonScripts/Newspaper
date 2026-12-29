<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\ArticleService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __construct(
        private readonly ArticleService $articleService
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

        $siteName = (string) config('news.brand.name_bn', 'বাংলা মেইল');

        return view('pages.search', [
            'seo' => [
                'title' => $query !== '' ? "অনুসন্ধান: {$query} | {$siteName}" : "অনুসন্ধান | {$siteName}",
                'description' => "{$siteName} আর্কাইভ থেকে সংবাদ অনুসন্ধান করুন।",
                'canonical' => url('/search'),
            ],
            'query' => $query,
            'articles' => $articles,
        ]);
    }
}
