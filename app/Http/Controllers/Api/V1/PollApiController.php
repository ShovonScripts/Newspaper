<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Poll;
use App\Support\CacheKeys;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PollApiController extends Controller
{
    public function vote(Request $request, Poll $poll): JsonResponse
    {
        if (! $poll->isOpen()) {
            return response()->json([
                'voted' => false,
                'message' => 'এই জরিপে ভোটগ্রহণের সময় শেষ হয়েছে।',
                'poll' => $poll->fresh(['options', 'imageMedia'])->toPublicPayload(),
            ], 422);
        }

        $validated = $request->validate([
            'option_id' => [
                'required',
                'integer',
                Rule::exists('poll_options', 'id')->where('poll_id', $poll->id),
            ],
        ]);

        $optionId = (int) $validated['option_id'];
        $voterHash = hash(
            'sha256',
            ($request->ip() ?? '0.0.0.0').'|'.substr((string) $request->userAgent(), 0, 120).'|'.config('app.key')
        );

        $existing = DB::table('poll_votes')
            ->where('poll_id', $poll->id)
            ->where('voter_hash', $voterHash)
            ->first();

        if ($existing) {
            return response()->json([
                'already_voted' => true,
                'message' => 'আপনি ইতিমধ্যে এই জরিপে ভোট দিয়েছেন।',
                'poll' => $poll->fresh(['options', 'imageMedia'])->toPublicPayload((int) $existing->poll_option_id),
            ], 409);
        }

        try {
            DB::transaction(function () use ($poll, $optionId, $voterHash): void {
                DB::table('poll_votes')->insert([
                    'poll_id' => $poll->id,
                    'poll_option_id' => $optionId,
                    'voter_hash' => $voterHash,
                    'created_at' => now('UTC'),
                ]);

                DB::table('poll_options')->where('id', $optionId)->increment('votes_count');
                DB::table('polls')->where('id', $poll->id)->increment('total_votes');
            });
        } catch (UniqueConstraintViolationException) {
            $duplicate = DB::table('poll_votes')
                ->where('poll_id', $poll->id)
                ->where('voter_hash', $voterHash)
                ->first();

            return response()->json([
                'already_voted' => true,
                'message' => 'আপনি ইতিমধ্যে এই জরিপে ভোট দিয়েছেন।',
                'poll' => $poll->fresh(['options', 'imageMedia'])->toPublicPayload($duplicate ? (int) $duplicate->poll_option_id : $optionId),
            ], 409);
        }

        Cache::forget(CacheKeys::POLL_ACTIVE);

        $updatedPoll = $poll->fresh(['options', 'imageMedia']);

        return response()
            ->json([
                'voted' => true,
                'message' => 'আপনার ভোট সফলভাবে গৃহীত হয়েছে।',
                'poll' => $updatedPoll->toPublicPayload($optionId),
            ], 200)
            ->cookie("bm_poll_{$poll->id}", (string) $optionId, 60 * 24 * 30, '/', null, $request->isSecure(), true, false, 'Lax');
    }
}
