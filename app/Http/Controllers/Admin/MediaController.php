<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Services\ImageOptimizationService;
use App\Support\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MediaController extends Controller
{
    public function __construct(
        private readonly ImageOptimizationService $imageService
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $q = trim((string) $request->query('q', ''));

        $media = Media::query()
            ->withCount('articles')
            ->when($q !== '', fn ($query) => $query
                ->where('original_name', 'like', "%{$q}%")
                ->orWhere('caption', 'like', "%{$q}%")
                ->orWhere('alt_text', 'like', "%{$q}%"))
            ->orderByDesc('id')
            ->paginate(24)
            ->withQueryString();

        if ($request->query('format') === 'json' || $request->expectsJson()) {
            return response()->json([
                'items' => $media->getCollection()->map(fn (Media $m) => [
                    'id' => $m->id,
                    'path' => $m->path,
                    'thumb_url' => "/img/resize/card_md/{$m->path}",
                    'original_name' => $m->original_name,
                    'caption' => $m->caption,
                    'alt_text' => $m->alt_text,
                    'width' => $m->width,
                    'height' => $m->height,
                ])->values(),
                'pagination' => [
                    'current_page' => $media->currentPage(),
                    'last_page' => $media->lastPage(),
                    'total' => $media->total(),
                ],
            ]);
        }

        return view('admin.media.index', compact('media', 'q'));
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp'],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'caption' => ['nullable', 'string', 'max:350'],
        ]);

        $file = $validated['file'];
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

        $media = Media::create([
            'disk' => 'public',
            'path' => $relativePath,
            'original_name' => Str::limit(basename($file->getClientOriginalName()), 240, ''),
            'mime_type' => $realMime,
            'size_bytes' => (int) $file->getSize(),
            'width' => $dimensions ? (int) $dimensions[0] : null,
            'height' => $dimensions ? (int) $dimensions[1] : null,
            'alt_text' => $validated['alt_text'] ?? null,
            'caption' => $validated['caption'] ?? null,
            'uploaded_by' => $request->user()?->id,
        ]);

        $this->imageService->preGeneratePresets($media);
        ActivityLogger::log('media.uploaded', "ছবি আপলোড করা হয়েছে: {$media->original_name}", $media);

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $media->id,
                'path' => $media->path,
                'thumb_url' => "/img/resize/card_md/{$media->path}",
                'original_name' => $media->original_name,
                'caption' => $media->caption,
                'alt_text' => $media->alt_text,
            ], 201);
        }

        return redirect()->route('admin.media.index')->with('success', 'ছবি সফলভাবে আপলোড হয়েছে।');
    }

    public function update(Request $request, Media $media): RedirectResponse
    {
        $data = $request->validate([
            'alt_text' => ['nullable', 'string', 'max:255'],
            'caption' => ['nullable', 'string', 'max:350'],
        ]);

        $media->update($data);
        ActivityLogger::log('media.updated', "ছবির তথ্য আপডেট করা হয়েছে: {$media->original_name}", $media);

        return back()->with('success', 'ছবির তথ্য আপডেট হয়েছে।');
    }

    public function destroy(Media $media): RedirectResponse
    {
        $name = $media->original_name;
        $this->imageService->purgeForPath($media->path);
        Storage::disk($media->disk)->delete($media->path);
        $media->delete();
        ActivityLogger::log('media.deleted', "ছবি মুছে ফেলা হয়েছে: {$name}");

        return redirect()->route('admin.media.index')->with('success', 'ছবি মুছে ফেলা হয়েছে।');
    }
}
