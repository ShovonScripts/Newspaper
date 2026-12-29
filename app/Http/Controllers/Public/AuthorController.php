<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;

class AuthorController extends Controller
{
    public function show(string $slug): View
    {
        $author = User::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $articles = $author->articles()
            ->published()
            ->with(['category', 'subcategory', 'featuredImage'])
            ->orderByDesc('published_at')
            ->paginate((int) config('news.pagination.author', 20));

        $displayName = $author->name_bn ?: $author->name;
        $siteName = (string) config('news.brand.name_bn', 'বাংলা মেইল');

        return view('pages.author', [
            'seo' => [
                'title' => "{$displayName} | {$siteName}",
                'description' => $author->bio ?: "{$displayName}-এর প্রকাশিত সকল সংবাদ।",
                'canonical' => url("/author/{$author->slug}"),
            ],
            'author' => $author,
            'articles' => $articles,
        ]);
    }
}
