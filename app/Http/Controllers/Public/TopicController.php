<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Tag;
use App\Services\SeoSchemaService;
use Illuminate\Contracts\View\View;

class TopicController extends Controller
{
    public function __construct(
        private readonly SeoSchemaService $seoSchemaService
    ) {}

    public function show(string $slug): View
    {
        $decoded = rawurldecode($slug);
        $tag = Tag::query()
            ->where('slug', $slug)
            ->orWhere('slug', $decoded)
            ->firstOrFail();

        $articles = $tag->articles()
            ->cardColumns()
            ->published()
            ->with(['category:id,name_bn,slug', 'subcategory:id,name_bn,slug', 'featuredImage:id,path,alt_text,caption'])
            ->orderByDesc('published_at')
            ->paginate((int) config('news.pagination.topic', 24));

        $siteName = $this->seoSchemaService->siteName();

        return view('pages.topic', [
            'seo' => $this->seoSchemaService->forSimplePage(
                $tag->name_bn,
                "{$tag->name_bn} বিষয়ক সকল সংবাদ পড়ুন {$siteName}-এ।",
                "/topic/{$tag->slug}"
            ),
            'tag' => $tag,
            'articles' => $articles,
        ]);
    }
}
