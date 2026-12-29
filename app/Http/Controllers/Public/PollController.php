<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Poll;
use App\Services\SeoSchemaService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class PollController extends Controller
{
    public function __construct(
        private readonly SeoSchemaService $seoSchemaService
    ) {}

    public function index(Request $request): View
    {
        $now = now('UTC');

        $polls = Poll::query()
            ->active()
            ->with(['options', 'imageMedia'])
            ->orderByRaw('CASE WHEN ends_at IS NULL OR ends_at > ? THEN 0 ELSE 1 END', [$now])
            ->orderByDesc('is_featured')
            ->orderByDesc('id')
            ->paginate(10);

        $pollPayloads = $polls->getCollection()->map(function (Poll $poll) use ($request): array {
            $cookieVal = $request->cookie("bm_poll_{$poll->id}");
            $votedOptionId = is_numeric($cookieVal) ? (int) $cookieVal : null;

            return $poll->toPublicPayload($votedOptionId);
        });

        $seo = $this->seoSchemaService->forSimplePage(
            'অনলাইন জরিপ',
            'সাম্প্রতিক জাতীয় ও আন্তর্জাতিক বিষয়ে পাঠকদের মতামত ও লাইভ জরিপের ফলাফল।',
            '/poll'
        );

        return view('pages.poll-index', compact('polls', 'pollPayloads', 'seo'));
    }
}
