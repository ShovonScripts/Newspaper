<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Services\ImageOptimizationService;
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

    public function ogBanner(Article $article): BinaryFileResponse
    {
        $result = $this->imageService->generateOgBanner($article);

        return response()->file($result['path'], [
            'Content-Type' => $result['mime'],
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
