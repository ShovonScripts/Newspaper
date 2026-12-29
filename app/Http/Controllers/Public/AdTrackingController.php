<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\AdSlot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class AdTrackingController extends Controller
{
    public function click(AdSlot $ad): RedirectResponse
    {
        if ($ad->schedule_status !== 'running' || empty($ad->target_url)) {
            abort(404);
        }

        $scheme = strtolower((string) parse_url($ad->target_url, PHP_URL_SCHEME));
        if (! in_array($scheme, ['http', 'https'], true)) {
            abort(404);
        }

        // Increment directly via Query Builder so AdSlotObserver is not fired.
        DB::table('ad_slots')->where('id', $ad->id)->increment('clicks_count');

        return redirect()->away($ad->target_url);
    }
}
