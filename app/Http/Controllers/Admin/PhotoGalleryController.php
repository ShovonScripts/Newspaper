<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\PhotoGallery;
use App\Support\ActivityLogger;
use App\Support\HtmlSanitizer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PhotoGalleryController extends Controller
{
    public function __construct(
        private readonly HtmlSanitizer $sanitizer
    ) {}
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        $galleries = PhotoGallery::query()
            ->with(['category', 'coverMedia', 'items.media'])
            ->withCount('items')
            ->when($q !== '', fn ($query) => $query->where('title', 'like', "%{$q}%"))
            ->when(in_array($status, ['draft', 'published'], true), fn ($query) => $query->where('status', $status))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.galleries.index', compact('galleries', 'q', 'status'));
    }

    public function create(): View
    {
        $categories = Category::query()->whereNull('parent_id')->orderBy('nav_order')->get(['id', 'name_bn']);

        return view('admin.galleries.form', [
            'gallery' => new PhotoGallery(['status' => 'published']),
            'categories' => $categories,
            'initialItems' => [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateGallery($request);

        $gallery = DB::transaction(function () use ($data, $request): PhotoGallery {
            $slug = $this->makeUniqueSlug(($data['slug'] ?? null) ?: $data['title']);
            $items = $data['items'] ?? [];
            $coverId = ($data['cover_media_id'] ?? null) ?: ($items[0]['media_id'] ?? null);

            $gallery = PhotoGallery::create([
                'title' => $data['title'],
                'slug' => $slug,
                'description' => $data['description'] ?? null,
                'category_id' => $data['category_id'] ?? null,
                'cover_media_id' => $coverId,
                'photographer_name' => $data['photographer_name'] ?? null,
                'author_id' => $request->user()?->id,
                'status' => $data['status'],
                'is_featured' => $data['is_featured'],
                'published_at' => $data['status'] === 'published' ? now('UTC') : null,
            ]);

            $this->syncItems($gallery, $items);

            return $gallery;
        });

        ActivityLogger::log('gallery.created', "ফটো গ্যালারি তৈরি: {$gallery->title}", $gallery);

        return redirect()->route('admin.galleries.index')->with('success', 'ফটো গ্যালারি সফলভাবে তৈরি হয়েছে।');
    }

    public function edit(PhotoGallery $gallery): View
    {
        $gallery->load(['items.media', 'coverMedia']);
        $categories = Category::query()->whereNull('parent_id')->orderBy('nav_order')->get(['id', 'name_bn']);

        $initialItems = $gallery->items
            ->filter(fn ($item) => $item->media !== null)
            ->map(fn ($item): array => [
                'media_id' => $item->media_id,
                'thumb_url' => url('/img/resize/thumb_sm/'.ltrim($item->media->path, '/')),
                'caption' => $item->caption ?? '',
                'credit' => $item->credit ?? '',
                'sort_order' => $item->sort_order,
            ])
            ->values()
            ->all();

        return view('admin.galleries.form', compact('gallery', 'categories', 'initialItems'));
    }

    public function update(Request $request, PhotoGallery $gallery): RedirectResponse
    {
        $data = $this->validateGallery($request);

        DB::transaction(function () use ($data, $gallery): void {
            $slug = $this->makeUniqueSlug(($data['slug'] ?? null) ?: $data['title'], $gallery->id);
            $items = $data['items'] ?? [];
            $coverId = ($data['cover_media_id'] ?? null) ?: ($items[0]['media_id'] ?? null);
            $publishedAt = $gallery->published_at;
            if ($data['status'] === 'published' && $publishedAt === null) {
                $publishedAt = now('UTC');
            }

            $gallery->update([
                'title' => $data['title'],
                'slug' => $slug,
                'description' => $data['description'] ?? null,
                'category_id' => $data['category_id'] ?? null,
                'cover_media_id' => $coverId,
                'photographer_name' => $data['photographer_name'] ?? null,
                'status' => $data['status'],
                'is_featured' => $data['is_featured'],
                'published_at' => $publishedAt,
            ]);

            $this->syncItems($gallery, $items);
        });

        ActivityLogger::log('gallery.updated', "ফটো গ্যালারি আপডেট: {$gallery->title}", $gallery);

        return redirect()->route('admin.galleries.index')->with('success', 'ফটো গ্যালারি আপডেট হয়েছে।');
    }

    public function toggle(Request $request, PhotoGallery $gallery): RedirectResponse
    {
        $field = $request->validate([
            'field' => ['required', Rule::in(['status', 'is_featured'])],
        ])['field'];

        if ($field === 'status') {
            $nextStatus = $gallery->status === 'published' ? 'draft' : 'published';
            $gallery->update([
                'status' => $nextStatus,
                'published_at' => $nextStatus === 'published' && ! $gallery->published_at ? now('UTC') : $gallery->published_at,
            ]);
        } else {
            $gallery->update(['is_featured' => ! $gallery->is_featured]);
        }

        ActivityLogger::log('gallery.toggled', "ফটো গ্যালারি {$field} টগল: {$gallery->title}", $gallery);

        return back()->with('success', 'ফটো গ্যালারির অবস্থা আপডেট হয়েছে।');
    }

    public function destroy(PhotoGallery $gallery): RedirectResponse
    {
        $title = $gallery->title;
        $gallery->delete();
        ActivityLogger::log('gallery.deleted', "ফটো গ্যালারি মুছে ফেলা হয়েছে: {$title}");

        return redirect()->route('admin.galleries.index')->with('success', 'ফটো গ্যালারি মুছে ফেলা হয়েছে।');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateGallery(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:250'],
            'slug' => ['nullable', 'string', 'max:260'],
            'description' => ['nullable', 'string', 'max:10000'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'cover_media_id' => ['nullable', 'integer', 'exists:media,id'],
            'photographer_name' => ['nullable', 'string', 'max:120'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'is_featured' => ['nullable', 'boolean'],
            'items' => ['nullable', 'array', 'max:50'],
            'items.*.media_id' => ['required', 'integer', 'exists:media,id'],
            'items.*.caption' => ['nullable', 'string', 'max:500'],
            'items.*.credit' => ['nullable', 'string', 'max:120'],
            'items.*.sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $allowTrusted = ($request->user()?->hasRole('super_admin') ?? false) && $request->boolean('allow_trusted_code');
        $data['description'] = ! empty($data['description'])
            ? $this->sanitizer->clean($data['description'], $allowTrusted)
            : null;

        $data['is_featured'] = $request->boolean('is_featured');
        $data['items'] = array_values($data['items'] ?? []);

        return $data;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function syncItems(PhotoGallery $gallery, array $items): void
    {
        $gallery->items()->delete();

        foreach ($items as $idx => $item) {
            $gallery->items()->create([
                'media_id' => (int) $item['media_id'],
                'caption' => $item['caption'] ?? null,
                'credit' => $item['credit'] ?? null,
                'sort_order' => isset($item['sort_order']) ? (int) $item['sort_order'] : $idx,
            ]);
        }
    }

    private function makeUniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source);
        if ($base === '') {
            $base = 'gallery-'.now()->format('YmdHis');
        }

        $slug = $base;
        $counter = 2;
        while (
            PhotoGallery::query()
                ->where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
