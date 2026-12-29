<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\ArticleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchApiController extends Controller
{
    public function __construct(
        private readonly ArticleService $articleService
    ) {}

    public function suggest(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
        ], [
            'q.min' => 'Search query must be at least 2 characters.',
        ]);

        $query = trim($validated['q']);
        $items = $this->articleService->suggest($query, 6)
            ->map(fn ($article) => $this->articleService->formatSummary($article))
            ->values();

        return response()->json([
            'query' => $query,
            'items' => $items,
            'search_url' => '/search?q='.rawurlencode($query),
        ]);
    }
}
