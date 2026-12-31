<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\ArticleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NewsApiController extends Controller
{
    public function __construct(
        private readonly ArticleService $articleService
    ) {}

    public function breaking(): JsonResponse
    {
        $items = $this->articleService->getBreaking(10)->map(fn ($article) => [
            'id' => $article->id,
            'title' => $article->title,
            'url' => $article->url,
            'published_at' => ($article->published_at ?? $article->created_at)?->utc()->toIso8601ZuluString(),
        ])->values();

        return response()->json([
            'items' => $items,
            'updated_at' => now('UTC')->toIso8601ZuluString(),
        ])->header('Cache-Control', 'public, max-age=60, stale-while-revalidate=120');
    }

    public function latest(Request $request): JsonResponse
    {
        $limit = max(1, min(20, (int) $request->integer('limit', 5)));
        $items = $this->articleService->getLatest($limit)
            ->map(fn ($article) => $this->articleService->formatSummary($article))
            ->values();

        return response()->json(['items' => $items])
            ->header('Cache-Control', 'public, max-age=60, stale-while-revalidate=120');
    }

    public function popular(Request $request): JsonResponse
    {
        $window = $request->string('window', '24h')->toString() === '7d' ? '7d' : '24h';
        $limit = max(1, min(20, (int) $request->integer('limit', 5)));

        $items = $this->articleService->getPopular($window, $limit)
            ->map(function ($article): array {
                $summary = $this->articleService->formatSummary($article);
                $summary['views'] = (int) ($article->getAttribute('period_views') ?? $article->view_count);

                return $summary;
            })
            ->values();

        return response()->json([
            'window' => $window,
            'items' => $items,
        ])->header('Cache-Control', 'public, max-age=60, stale-while-revalidate=120');
    }
}
