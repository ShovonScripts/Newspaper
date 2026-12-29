<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\ArticleService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ViewTrackingController extends Controller
{
    public function __construct(
        private readonly ArticleService $articleService
    ) {}

    public function store(Request $request, int $id): Response
    {
        $recorded = $this->articleService->recordView($id, (string) ($request->ip() ?? '0.0.0.0'));

        if (! $recorded) {
            abort(404);
        }

        return response()->noContent();
    }
}
