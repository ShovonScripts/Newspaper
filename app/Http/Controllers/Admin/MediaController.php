<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Services\ImageOptimizationService;
use App\Support\ActivityLogger;
use App\Support\BanglaHelper;
use App\Support\CacheKeys;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MediaController extends Controller
{
    public function __construct(
        private readonly ImageOptimizationService $imageService
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $folder = trim((string) $request->query('folder', ''));
        $usage = trim((string) $request->query('usage', 'all'));
        $month = trim((string) $request->query('month', ''));
        $sort = trim((string) $request->query('sort', 'latest'));
        $perPage = min(48, max(12, (int) $request->query('per_page', 24)));

        $query = Media::query()
            ->with(['uploader:id,name,name_bn', 'articles:id,featured_image_id,title,status'])
            ->withCount(['articles', 'galleryItems', 'coverGalleries'])
            ->when($q !== '', function ($qb) use ($q): void {
                $qb->where(function ($sub) use ($q): void {
                    $sub->where('original_name', 'like', "%{$q}%")
                        ->orWhere('caption', 'like', "%{$q}%")
                        ->orWhere('alt_text', 'like', "%{$q}%")
                        ->orWhere('credit', 'like', "%{$q}%")
                        ->orWhere('tags_csv', 'like', "%{$q}%");
                });
            })
            ->when($folder !== '' && $folder !== 'all' && array_key_exists($folder, Media::FOLDERS), fn ($qb) => $qb->where('folder', $folder))
            ->when($month !== '' && preg_match('/^\d{4}-\d{2}$/', $month), fn ($qb) => $qb->where('path', 'like', "%/{$month}/%"))
            ->when($usage === 'used', fn ($qb) => $qb->where(function ($sub): void {
                $sub->has('articles')->orHas('galleryItems')->orHas('coverGalleries');
            }))
            ->when($usage === 'unused', fn ($qb) => $qb->doesntHave('articles')->doesntHave('galleryItems')->doesntHave('coverGalleries'));

        match ($sort) {
            'oldest' => $query->orderBy('id'),
            'largest' => $query->orderByDesc('size_bytes')->orderByDesc('id'),
            'most_used' => $query->orderByDesc('articles_count')->orderByDesc('gallery_items_count')->orderByDesc('id'),
            default => $query->orderByDesc('id'),
        };

        $media = $query->paginate($perPage)->withQueryString();

        $serializedItems = $media->getCollection()
            ->map(fn (Media $m): array => $this->serializeMedia($m))
            ->values()
            ->all();

        $pagination = [
            'current_page' => $media->currentPage(),
            'last_page' => $media->lastPage(),
            'total' => $media->total(),
        ];

        $stats = $this->buildStats();

        if ($request->query('format') === 'json' || $request->expectsJson()) {
            return response()->json([
                'items' => $serializedItems,
                'pagination' => $pagination,
                'stats' => $stats,
                'folders' => Media::FOLDERS,
            ]);
        }

        return view('admin.media.index', [
            'media' => $media,
            'q' => $q,
            'mediaProps' => [
                'initialItems' => $serializedItems,
                'initialPagination' => $pagination,
                'initialStats' => $stats,
                'folders' => Media::FOLDERS,
                'canDelete' => $request->user()?->isEditorialManager() ?? false,
                'currentUserId' => $request->user()?->id,
                'isEditorialManager' => $request->user()?->isEditorialManager() ?? false,
                'initialQuery' => $q,
            ],
        ]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $folderRule = ['nullable', 'string', Rule::in(array_keys(Media::FOLDERS))];

        // Multi-file batch upload support (files[])
        if ($request->hasFile('files')) {
            $validated = $request->validate([
                'files' => ['required', 'array', 'min:1', 'max:12'],
                'files.*' => ['required', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp'],
                'folder' => $folderRule,
                'alt_text' => ['nullable', 'string', 'max:255'],
                'caption' => ['nullable', 'string', 'max:350'],
                'credit' => ['nullable', 'string', 'max:160'],
                'tags_csv' => ['nullable', 'string', 'max:255'],
            ]);

            $created = [];
            foreach ($validated['files'] as $file) {
                $media = $this->processAndStoreFile($file, $validated, $request->user()?->id);
                $created[] = $this->serializeMedia($media->loadCount(['articles', 'galleryItems', 'coverGalleries']));
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'items' => $created,
                    'count' => count($created),
                    'message' => BanglaHelper::toBnDigits(count($created)).'টি ছবি সফলভাবে আপলোড হয়েছে।',
                    'stats' => $this->buildStats(),
                ], 201);
            }

            return redirect()->route('admin.media.index')
                ->with('success', BanglaHelper::toBnDigits(count($created)).'টি ছবি সফলভাবে আপলোড হয়েছে।');
        }

        // Single-file upload (backward-compatible contract)
        $validated = $request->validate([
            'file' => ['required', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp'],
            'folder' => $folderRule,
            'alt_text' => ['nullable', 'string', 'max:255'],
            'caption' => ['nullable', 'string', 'max:350'],
            'credit' => ['nullable', 'string', 'max:160'],
            'tags_csv' => ['nullable', 'string', 'max:255'],
        ]);

        $media = $this->processAndStoreFile($validated['file'], $validated, $request->user()?->id);
        $media->loadCount(['articles', 'galleryItems', 'coverGalleries']);

        if ($request->expectsJson()) {
            return response()->json($this->serializeMedia($media), 201);
        }

        return redirect()->route('admin.media.index')->with('success', 'ছবি সফলভাবে আপলোড হয়েছে।');
    }

    public function update(Request $request, Media $media): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'alt_text' => ['nullable', 'string', 'max:255'],
            'caption' => ['nullable', 'string', 'max:350'],
            'credit' => ['nullable', 'string', 'max:160'],
            'folder' => ['nullable', 'string', Rule::in(array_keys(Media::FOLDERS))],
            'tags_csv' => ['nullable', 'string', 'max:255'],
            'focal_x' => ['nullable', 'integer', 'between:0,100'],
            'focal_y' => ['nullable', 'integer', 'between:0,100'],
        ]);

        if (array_key_exists('folder', $data) && empty($data['folder'])) {
            $data['folder'] = 'general';
        }

        $media->update($data);
        Cache::forget(CacheKeys::ADMIN_MEDIA_STATS);
        ActivityLogger::log('media.updated', "ছবির তথ্য আপডেট করা হয়েছে: {$media->original_name}", $media);

        if ($request->expectsJson()) {
            $media->load(['uploader:id,name,name_bn', 'articles:id,featured_image_id,title,status']);
            $media->loadCount(['articles', 'galleryItems', 'coverGalleries']);

            return response()->json([
                'message' => 'ছবির তথ্য সফলভাবে সংরক্ষিত হয়েছে।',
                'item' => $this->serializeMedia($media),
                'stats' => $this->buildStats(),
            ]);
        }

        return back()->with('success', 'ছবির তথ্য আপডেট হয়েছে।');
    }

    public function transform(Request $request, Media $media): JsonResponse
    {
        $user = $request->user();
        if (! $user || (! $user->isEditorialManager() && ! $user->hasRole('sub_editor') && $media->uploaded_by !== $user->id)) {
            abort(403, 'এই ছবি সম্পাদনার অনুমতি আপনার নেই।');
        }

        $validated = $request->validate([
            'rotate' => ['nullable', 'integer', Rule::in([90, 180, 270])],
            'flip' => ['nullable', 'string', Rule::in(['horizontal', 'vertical'])],
            'optimize' => ['nullable', 'boolean'],
            'crop' => ['nullable', 'array'],
            'crop.x' => ['required_with:crop', 'numeric', 'between:0,95'],
            'crop.y' => ['required_with:crop', 'numeric', 'between:0,95'],
            'crop.w' => ['required_with:crop', 'numeric', 'between:5,100'],
            'crop.h' => ['required_with:crop', 'numeric', 'between:5,100'],
        ]);

        if (empty($validated['rotate']) && empty($validated['flip']) && empty($validated['crop']) && empty($validated['optimize'])) {
            return response()->json(['message' => 'অন্তত একটি এডিট অপারেশন (ক্রপ, রোটেট, ফ্লিপ বা অপ্টিমাইজ) নির্বাচন করুন।'], 422);
        }

        $this->imageService->transformImage($media, $validated);
        Cache::forget(CacheKeys::ADMIN_MEDIA_STATS);
        $media->refresh();
        $media->load(['uploader:id,name,name_bn', 'articles:id,featured_image_id,title,status']);
        $media->loadCount(['articles', 'galleryItems', 'coverGalleries']);

        ActivityLogger::log('media.transformed', "ছবি ক্রপ/এডিট করা হয়েছে: {$media->original_name}", $media);

        return response()->json([
            'message' => 'ছবি সফলভাবে এডিট হয়েছে এবং সকল প্রিসেট রি-জেনারেট হয়েছে।',
            'item' => $this->serializeMedia($media),
            'stats' => $this->buildStats(),
        ]);
    }

    public function bulk(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'string', Rule::in(['move_folder', 'delete'])],
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer', 'exists:media,id'],
            'folder' => ['required_if:action,move_folder', 'nullable', 'string', Rule::in(array_keys(Media::FOLDERS))],
        ]);

        $ids = array_values(array_unique(array_map('intval', $validated['ids'])));

        if ($validated['action'] === 'delete') {
            if (! $request->user()?->isEditorialManager()) {
                abort(403, 'ছবি বাল্ক মুছে ফেলার অনুমতি শুধুমাত্র সম্পাদক ও সুপার অ্যাডমিনের।');
            }

            $items = Media::query()->whereIn('id', $ids)->get();
            foreach ($items as $item) {
                $this->imageService->purgeForPath($item->path);
                Storage::disk($item->disk)->delete($item->path);
                $item->delete();
            }

            Cache::forget(CacheKeys::ADMIN_MEDIA_STATS);
            ActivityLogger::log('media.bulk_deleted', 'মোট '.count($items).'টি ছবি বাল্ক মুছে ফেলা হয়েছে।');

            return response()->json([
                'message' => BanglaHelper::toBnDigits(count($items)).'টি ছবি স্থায়ীভাবে মুছে ফেলা হয়েছে।',
                'stats' => $this->buildStats(),
            ]);
        }

        $folder = (string) ($validated['folder'] ?: 'general');
        $updated = Media::query()->whereIn('id', $ids)->update(['folder' => $folder]);
        Cache::forget(CacheKeys::ADMIN_MEDIA_STATS);
        $folderBn = Media::FOLDERS[$folder] ?? $folder;

        ActivityLogger::log('media.bulk_moved', "মোট {$updated}টি ছবি “{$folderBn}” ফোল্ডারে সরানো হয়েছে।");

        return response()->json([
            'message' => BanglaHelper::toBnDigits($updated)."টি ছবি “{$folderBn}” ফোল্ডারে সরানো হয়েছে।",
            'stats' => $this->buildStats(),
        ]);
    }

    public function destroy(Request $request, Media $media): JsonResponse|RedirectResponse
    {
        $name = $media->original_name;
        $this->imageService->purgeForPath($media->path);
        Storage::disk($media->disk)->delete($media->path);
        $media->delete();
        Cache::forget(CacheKeys::ADMIN_MEDIA_STATS);
        ActivityLogger::log('media.deleted', "ছবি মুছে ফেলা হয়েছে: {$name}");

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'ছবিটি স্থায়ীভাবে মুছে ফেলা হয়েছে।',
                'stats' => $this->buildStats(),
            ]);
        }

        return redirect()->route('admin.media.index')->with('success', 'ছবি মুছে ফেলা হয়েছে।');
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    private function processAndStoreFile(UploadedFile $file, array $meta, ?int $userId): Media
    {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $realMime = $finfo ? (string) finfo_file($finfo, $file->getRealPath()) : '';
        if ($finfo) {
            finfo_close($finfo);
        }

        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
        if (! in_array($realMime, $allowedMimes, true)) {
            throw ValidationException::withMessages([
                'file' => ['শুধুমাত্র বৈধ JPG, PNG অথবা WebP ছবি আপলোড করা যাবে।'],
            ]);
        }

        $ext = match ($realMime) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };

        $monthDir = 'media/images/'.now('UTC')->format('Y-m');
        $filename = Str::uuid()->toString().'.'.$ext;
        $relativePath = "{$monthDir}/{$filename}";

        Storage::disk('public')->putFileAs($monthDir, $file, $filename);

        $fullPath = Storage::disk('public')->path($relativePath);
        $dimensions = @getimagesize($fullPath);

        $folder = (string) ($meta['folder'] ?? 'general');
        if (! array_key_exists($folder, Media::FOLDERS)) {
            $folder = 'general';
        }

        $media = Media::create([
            'disk' => 'public',
            'path' => $relativePath,
            'original_name' => Str::limit(basename($file->getClientOriginalName()), 240, ''),
            'folder' => $folder,
            'mime_type' => $realMime,
            'size_bytes' => (int) $file->getSize(),
            'width' => $dimensions ? (int) $dimensions[0] : null,
            'height' => $dimensions ? (int) $dimensions[1] : null,
            'focal_x' => 50,
            'focal_y' => 50,
            'alt_text' => $meta['alt_text'] ?? null,
            'caption' => $meta['caption'] ?? null,
            'credit' => $meta['credit'] ?? null,
            'tags_csv' => $meta['tags_csv'] ?? null,
            'uploaded_by' => $userId,
        ]);

        $this->imageService->preGeneratePresets($media);
        Cache::forget(CacheKeys::ADMIN_MEDIA_STATS);
        ActivityLogger::log('media.uploaded', "ছবি আপলোড করা হয়েছে: {$media->original_name}", $media);

        return $media;
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeMedia(Media $m): array
    {
        $ver = $m->updated_at ? $m->updated_at->timestamp : time();
        $articlesCount = (int) ($m->articles_count ?? 0);
        $galleryUses = (int) ($m->gallery_items_count ?? 0) + (int) ($m->cover_galleries_count ?? 0);
        $totalUses = $articlesCount + $galleryUses;
        $folderKey = $m->folder ?: 'general';

        return [
            'id' => $m->id,
            'path' => $m->path,
            'version' => $ver,
            'thumb_url' => "/img/resize/card_md/{$m->path}?v={$ver}",
            'lead_url' => "/img/resize/lead_lg/{$m->path}?v={$ver}",
            'hero_url' => "/img/resize/hero_xl/{$m->path}?v={$ver}",
            'small_url' => "/img/resize/thumb_sm/{$m->path}?v={$ver}",
            'original_url' => Storage::disk($m->disk ?: 'public')->url($m->path)."?v={$ver}",
            'original_name' => $m->original_name,
            'folder' => $folderKey,
            'folder_bn' => Media::FOLDERS[$folderKey] ?? 'সাধারণ',
            'mime_type' => $m->mime_type,
            'size_bytes' => (int) $m->size_bytes,
            'size_human' => $this->formatBytes((int) $m->size_bytes),
            'width' => $m->width,
            'height' => $m->height,
            'focal_x' => (int) ($m->focal_x ?? 50),
            'focal_y' => (int) ($m->focal_y ?? 50),
            'alt_text' => $m->alt_text ?? '',
            'caption' => $m->caption ?? '',
            'credit' => $m->credit ?? '',
            'tags_csv' => $m->tags_csv ?? '',
            'uploaded_by' => $m->uploaded_by,
            'uploader_name' => $m->relationLoaded('uploader') && $m->uploader
                ? ($m->uploader->name_bn ?: $m->uploader->name)
                : 'স্টাফ',
            'articles_count' => $articlesCount,
            'gallery_uses' => $galleryUses,
            'total_uses' => $totalUses,
            'total_uses_bn' => BanglaHelper::toBnDigits($totalUses),
            'used_articles' => $m->relationLoaded('articles')
                ? $m->articles->take(5)->map(fn ($a): array => [
                    'id' => $a->id,
                    'title' => $a->title,
                    'edit_url' => route('admin.articles.edit', $a->id),
                ])->values()->all()
                : [],
            'created_at_bn' => $m->created_at ? BanglaHelper::relativeTimeBn($m->created_at) : '',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildStats(): array
    {
        return Cache::remember(CacheKeys::ADMIN_MEDIA_STATS, now()->addMinutes(5), function (): array {
            $summary = Media::query()
                ->selectRaw(
                    'COUNT(*) as total_count, '.
                    'COALESCE(SUM(size_bytes), 0) as total_bytes, '.
                    "SUM(CASE WHEN alt_text IS NULL OR alt_text = '' THEN 1 ELSE 0 END) as missing_alt_count"
                )
                ->first();

            $totalCount = (int) ($summary?->total_count ?? 0);
            $totalBytes = (int) ($summary?->total_bytes ?? 0);
            $missingAltCount = (int) ($summary?->missing_alt_count ?? 0);

            $unusedCount = Media::query()
                ->doesntHave('articles')
                ->doesntHave('galleryItems')
                ->doesntHave('coverGalleries')
                ->count();

            $folderCounts = Media::query()
                ->select('folder', DB::raw('COUNT(*) as total'))
                ->groupBy('folder')
                ->pluck('total', 'folder')
                ->map(fn ($c) => (int) $c)
                ->all();

            $months = Media::query()
                ->select('path')
                ->orderByDesc('id')
                ->limit(500)
                ->pluck('path')
                ->map(function (string $path): ?string {
                    return preg_match('/\/(\d{4}-\d{2})\//', $path, $m) ? $m[1] : null;
                })
                ->filter()
                ->unique()
                ->values()
                ->take(18)
                ->all();

            return [
                'total_count' => $totalCount,
                'total_count_bn' => BanglaHelper::toBnDigits($totalCount),
                'total_size_human' => $this->formatBytes($totalBytes),
                'unused_count' => $unusedCount,
                'unused_count_bn' => BanglaHelper::toBnDigits($unusedCount),
                'missing_alt_count' => $missingAltCount,
                'missing_alt_count_bn' => BanglaHelper::toBnDigits($missingAltCount),
                'folder_counts' => $folderCounts,
                'months' => $months,
            ];
        });
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return BanglaHelper::toBnDigits(number_format($bytes / 1048576, 2)).' MB';
        }
        if ($bytes >= 1024) {
            return BanglaHelper::toBnDigits(number_format($bytes / 1024, 1)).' KB';
        }

        return BanglaHelper::toBnDigits($bytes).' B';
    }
}
