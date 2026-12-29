<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Services\SeoSchemaService;
use Illuminate\Contracts\View\View;

class PageController extends Controller
{
    public function __construct(
        private readonly SeoSchemaService $seoSchemaService
    ) {}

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

        return view('pages.static-page', [
            'seo' => $this->seoSchemaService->forSimplePage(
                $page->title_bn,
                $page->meta_description ?: mb_substr(strip_tags($page->body_html), 0, 160),
                "/page/{$page->slug}"
            ),
            'page' => $page,
            'allPages' => $allPages,
        ]);
    }
}
