<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\District;
use App\Services\PrayerTimeService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PrayerApiController extends Controller
{
    public function __construct(
        private readonly PrayerTimeService $prayerTimeService
    ) {}

    public function show(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'district' => ['nullable', 'string', 'max:80'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $slug = $validated['district'] ?? (string) config('news.prayer.default_district', 'dhaka');
        $district = District::query()->where('slug', $slug)->firstOrFail();

        $tz = (string) config('news.brand.display_timezone', 'Asia/Dhaka');
        $date = isset($validated['date'])
            ? Carbon::createFromFormat('Y-m-d', $validated['date'], $tz)
            : Carbon::now($tz);

        return response()->json(
            $this->prayerTimeService->getDailyTimes($district, $date)
        )->header('Cache-Control', 'public, max-age=300, stale-while-revalidate=600');
    }
}
