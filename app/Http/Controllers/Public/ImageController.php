<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Services\ImageOptimizationService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ImageController extends Controller
{
    public function __construct(
        private readonly ImageOptimizationService $imageService
    ) {}

    public function resize(string $preset, string $path): BinaryFileResponse
    {
        $result = $this->imageService->resize($preset, $path);

        return response()->file($result['path'], [
            'Content-Type' => $result['mime'],
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }

    public function ogBanner(Request $request, Article $article): BinaryFileResponse
    {
        $isPublished = $article->status === 'published'
            && $article->published_at !== null
            && $article->published_at->lte(now());

        if (! $isPublished && ! ($request->user()?->is_active ?? false)) {
            abort(404);
        }

        $result = $this->imageService->generateOgBanner($article);

        return response()->file($result['path'], [
            'Content-Type' => $result['mime'],
            'Cache-Control' => $isPublished ? 'public, max-age=86400' : 'private, no-store',
        ]);
    }
}
