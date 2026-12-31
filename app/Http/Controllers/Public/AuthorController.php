<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SeoSchemaService;
use Illuminate\Contracts\View\View;

class AuthorController extends Controller
{
    public function __construct(
        private readonly SeoSchemaService $seoSchemaService
    ) {}

    public function show(string $slug): View
    {
        $author = User::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $articles = $author->articles()
            ->cardColumns()
            ->published()
            ->with(['category:id,name_bn,slug', 'subcategory:id,name_bn,slug', 'featuredImage:id,path,alt_text,caption'])
            ->orderByDesc('published_at')
            ->paginate((int) config('news.pagination.author', 20));

        return view('pages.author', [
            'seo' => $this->seoSchemaService->forAuthor($author),
            'author' => $author,
            'articles' => $articles,
        ]);
    }
}
