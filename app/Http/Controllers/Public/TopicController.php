<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Tag;
use Illuminate\Contracts\View\View;

class TopicController extends Controller
{
    public function show(string $slug): View
    {
        $decoded = rawurldecode($slug);
        $tag = Tag::query()
            ->where('slug', $slug)
            ->orWhere('slug', $decoded)
            ->firstOrFail();

        $articles = $tag->articles()
            ->published()
            ->with(['category', 'subcategory', 'featuredImage'])
            ->orderByDesc('published_at')
            ->paginate((int) config('news.pagination.topic', 24));

        $siteName = (string) config('news.brand.name_bn', 'বাংলা মেইল');

        return view('pages.topic', [
            'seo' => [
                'title' => "{$tag->name_bn} | {$siteName}",
                'description' => "{$tag->name_bn} বিষয়ক সকল সংবাদ পড়ুন {$siteName}-এ।",
                'canonical' => url("/topic/{$tag->slug}"),
            ],
            'tag' => $tag,
            'articles' => $articles,
        ]);
    }
}
