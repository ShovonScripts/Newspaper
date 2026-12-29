<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AdSlot;
use App\Support\CacheKeys;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AdApiController extends Controller
{
    public function impression(Request $request, AdSlot $ad): Response
    {
        if ($ad->schedule_status !== 'running') {
            return response()->noContent();
        }

        $dedupKey = CacheKeys::adImpressionDedup($ad->id, $request->ip() ?? '0.0.0.0');
        if (Cache::add($dedupKey, 1, now()->addMinutes(5))) {
            DB::table('ad_slots')->where('id', $ad->id)->increment('impressions_count');
        }

        return response()->noContent();
    }
}
