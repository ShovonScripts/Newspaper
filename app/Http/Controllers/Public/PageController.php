<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Contracts\View\View;

class PageController extends Controller
{
    public function show(string $slug): View
    {
        $page = Page::query()
            ->active()
            ->where('slug', $slug)
            ->firstOrFail();

        $allPages = Page::query()
            ->active()
            ->orderBy('id')
            ->get(['slug', 'title_bn']);

        $siteName = (string) config('news.brand.name_bn', 'বাংলা মেইল');

        return view('pages.static-page', [
            'seo' => [
                'title' => "{$page->title_bn} | {$siteName}",
                'description' => $page->meta_description ?: mb_substr(strip_tags($page->body_html), 0, 160),
                'canonical' => url("/page/{$page->slug}"),
            ],
            'page' => $page,
            'allPages' => $allPages,
        ]);
    }
}
