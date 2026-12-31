<?php

use App\Http\Controllers\Api\V1\AdApiController;
use App\Http\Controllers\Api\V1\DistrictApiController;
use App\Http\Controllers\Api\V1\NewsApiController;
use App\Http\Controllers\Api\V1\PollApiController;
use App\Http\Controllers\Api\V1\PrayerApiController;
use App\Http\Controllers\Api\V1\SearchApiController;
use App\Http\Controllers\Api\V1\ViewTrackingController;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::get('/health', function () {
        $dbOk = true;
        $cacheOk = true;

        try {
            DB::select('SELECT 1');
        } catch (Throwable) {
            $dbOk = false;
        }

        try {
            Cache::put('health:probe', 'ok', 10);
            $cacheOk = Cache::get('health:probe') === 'ok';
        } catch (Throwable) {
            $cacheOk = false;
        }

        $ok = $dbOk && $cacheOk;

        return response()->json([
            'status' => $ok ? 'ok' : 'degraded',
            'checks' => [
                'database' => $dbOk ? 'ok' : 'fail',
                'cache' => $cacheOk ? 'ok' : 'fail',
            ],
            'timestamp' => now('UTC')->toIso8601ZuluString(),
        ], $ok ? 200 : 503)->header('Cache-Control', 'no-store');
    })->middleware('throttle:30,1')->name('health');

    Route::middleware('throttle:60,1')->group(function (): void {
        Route::get('/news/breaking', [NewsApiController::class, 'breaking'])->name('news.breaking');
        Route::get('/news/latest', [NewsApiController::class, 'latest'])->name('news.latest');
        Route::get('/news/popular', [NewsApiController::class, 'popular'])->name('news.popular');
        Route::get('/districts/{slug}/news', [DistrictApiController::class, 'news'])
            ->where('slug', '[a-z0-9-]+')
            ->name('districts.news');
        Route::get('/prayer-times', [PrayerApiController::class, 'show'])->name('prayer-times');
    });

    Route::get('/search/suggest', [SearchApiController::class, 'suggest'])
        ->middleware('throttle:30,1')
        ->name('search.suggest');

    Route::post('/articles/{id}/view', [ViewTrackingController::class, 'store'])
        ->whereNumber('id')
        ->middleware('throttle:10,1')
        ->name('articles.view');

    Route::post('/polls/{poll}/vote', [PollApiController::class, 'vote'])
        ->whereNumber('poll')
        ->middleware([EncryptCookies::class, 'throttle:15,1'])
        ->name('polls.vote');

    Route::post('/ads/{ad}/impression', [AdApiController::class, 'impression'])
        ->whereNumber('ad')
        ->middleware('throttle:60,1')
        ->name('ads.impression');
});
