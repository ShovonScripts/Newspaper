<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\PhotoGallery;
use App\Services\SeoSchemaService;
use App\Support\CacheKeys;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PhotoGalleryController extends Controller
{
    public function __construct(
        private readonly SeoSchemaService $seoSchemaService
    ) {}

    public function index(Request $request): View
    {
        $categorySlug = trim((string) $request->query('category', ''));

        $activeCategory = $categorySlug !== ''
            ? Category::query()->where('slug', $categorySlug)->first()
            : null;

        $galleries = PhotoGallery::query()
            ->published()
            ->with(['coverMedia', 'category', 'items.media'])
            ->withCount('items')
            ->when($activeCategory, fn ($q) => $q->where('category_id', $activeCategory->id))
            ->orderByDesc('is_featured')
            ->orderByDesc('published_at')
            ->paginate(12)
            ->withQueryString();

        $categories = Category::query()
            ->active()
            ->whereNull('parent_id')
            ->whereIn('id', PhotoGallery::query()->published()->whereNotNull('category_id')->select('category_id'))
            ->orderBy('nav_order')
            ->get(['id', 'name_bn', 'slug']);

        $seo = $this->seoSchemaService->forSimplePage(
            'ছবিঘর',
            'দেশ ও বিদেশের বাছাইকৃত ছবির অ্যালবাম ও আলোকচিত্র গ্যালারি।',
            '/photo'
        );

        return view('pages.photo-index', compact('galleries', 'categories', 'activeCategory', 'seo'));
    }

    public function show(Request $request, int $id): View
    {
        $gallery = PhotoGallery::query()
            ->published()
            ->with(['coverMedia', 'category', 'author', 'items.media'])
            ->findOrFail($id);

        // Deduplicated view hit via Query Builder so observers are not triggered.
        $dedupKey = CacheKeys::galleryViewDedup($gallery->id, $request->ip() ?? '0.0.0.0');
        if (Cache::add($dedupKey, 1, now()->addMinutes(30))) {
            DB::table('photo_galleries')->where('id', $gallery->id)->increment('view_count');
            $gallery->view_count++;
        }

        $related = PhotoGallery::query()
            ->published()
            ->where('id', '!=', $gallery->id)
            ->with(['coverMedia', 'category', 'items.media'])
            ->withCount('items')
            ->orderByDesc('published_at')
            ->limit(4)
            ->get();

        $lightboxItems = $gallery->items
            ->filter(fn ($item) => $item->media?->path)
            ->map(fn ($item): array => [
                'id' => $item->id,
                'thumb_url' => url('/img/resize/card_md/'.ltrim($item->media->path, '/')),
                'full_url' => url('/img/resize/hero_xl/'.ltrim($item->media->path, '/')),
                'caption' => $item->caption ?: $item->media->caption ?: $gallery->title,
                'credit' => $item->credit ?: $gallery->photographer_name ?: '',
            ])
            ->values()
            ->all();

        $seo = $this->seoSchemaService->forGallery($gallery);

        return view('pages.photo-show', compact('gallery', 'related', 'lightboxItems', 'seo'));
    }
}
