<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\District;
use App\Services\ArticleService;
use Illuminate\Http\JsonResponse;

class DistrictApiController extends Controller
{
    public function __construct(
        private readonly ArticleService $articleService
    ) {}

    public function news(string $slug): JsonResponse
    {
        $district = District::query()
            ->with('division')
            ->where('slug', $slug)
            ->firstOrFail();

        $paginator = $this->articleService->getByDistrict($district, 12);

        return response()->json([
            'district' => [
                'name_bn' => $district->name_bn,
                'slug' => $district->slug,
                'division_bn' => $district->division?->name_bn,
            ],
            'items' => $paginator->getCollection()
                ->map(fn ($article) => $this->articleService->formatSummary($article))
                ->values(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
            ],
        ])->header('Cache-Control', 'public, max-age=60, stale-while-revalidate=120');
    }
}
