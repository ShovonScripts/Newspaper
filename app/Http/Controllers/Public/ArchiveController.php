<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use App\Services\SeoSchemaService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class ArchiveController extends Controller
{
    public function __construct(
        private readonly SeoSchemaService $seoSchemaService
    ) {}
    public function index(Request $request): View
    {
        $dateInput = trim((string) $request->query('date', ''));
        $categorySlug = trim((string) $request->query('category', ''));
        $tz = (string) config('news.brand.display_timezone', 'Asia/Dhaka');

        $selectedCategory = null;
        if ($categorySlug !== '') {
            $selectedCategory = Category::query()->active()->where('slug', $categorySlug)->first();
        }

        $validDate = null;
        if ($dateInput !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateInput)) {
            $validDate = $dateInput;
        }

        $articles = Article::query()
            ->cardColumns()
            ->published()
            ->with(['category:id,name_bn,slug', 'subcategory:id,name_bn,slug', 'featuredImage:id,path,alt_text,caption'])
            ->when($selectedCategory !== null, function (Builder $q) use ($selectedCategory): void {
                if ($selectedCategory->parent_id !== null) {
                    $q->where('subcategory_id', $selectedCategory->id);
                } else {
                    $q->where('category_id', $selectedCategory->id);
                }
            })
            ->when($validDate !== null, function (Builder $q) use ($validDate, $tz): void {
                $startUtc = Carbon::createFromFormat('Y-m-d', $validDate, $tz)->startOfDay()->utc();
                $endUtc = Carbon::createFromFormat('Y-m-d', $validDate, $tz)->endOfDay()->utc();
                $q->whereBetween('published_at', [$startUtc, $endUtc]);
            })
            ->orderByDesc('published_at')
            ->paginate((int) config('news.pagination.archive', 24))
            ->withQueryString();

        $categories = Category::query()
            ->active()
            ->whereNull('parent_id')
            ->orderBy('nav_order')
            ->get(['id', 'name_bn', 'slug']);

        $siteName = $this->seoSchemaService->siteName();

        return view('pages.archive', [
            'seo' => $this->seoSchemaService->forSimplePage(
                'আর্কাইভ',
                "তারিখ ও বিভাগ অনুযায়ী {$siteName}-এর পুরোনো সংবাদ খুঁজুন।",
                '/archive'
            ),
            'articles' => $articles,
            'categories' => $categories,
            'selectedDate' => $validDate ?? '',
            'selectedCategorySlug' => $selectedCategory?->slug ?? '',
        ]);
    }
}
