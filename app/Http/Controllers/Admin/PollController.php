<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Poll;
use App\Support\ActivityLogger;
use App\Support\HtmlSanitizer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PollController extends Controller
{
    public function __construct(
        private readonly HtmlSanitizer $sanitizer
    ) {}
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $polls = Poll::query()
            ->with('options')
            ->when($q !== '', fn ($query) => $query->where('question', 'like', "%{$q}%"))
            ->orderByDesc('is_featured')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.polls.index', compact('polls', 'q'));
    }

    public function create(): View
    {
        return view('admin.polls.form', [
            'poll' => new Poll(['is_active' => true]),
            'options' => [
                ['id' => null, 'label_bn' => 'হ্যাঁ', 'votes_count' => 0],
                ['id' => null, 'label_bn' => 'না', 'votes_count' => 0],
                ['id' => null, 'label_bn' => 'মন্তব্য নেই', 'votes_count' => 0],
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatePoll($request);

        $poll = DB::transaction(function () use ($data, $request): Poll {
            if ($data['is_featured']) {
                Poll::query()->where('is_featured', true)->update(['is_featured' => false]);
            }

            $poll = Poll::create([
                'question' => $data['question'],
                'description' => $data['description'] ?? null,
                'image_media_id' => $data['image_media_id'] ?? null,
                'is_active' => $data['is_active'],
                'is_featured' => $data['is_featured'],
                'ends_at' => $data['ends_at'],
                'total_votes' => 0,
                'created_by' => $request->user()?->id,
            ]);

            foreach ($data['options'] as $idx => $opt) {
                $poll->options()->create([
                    'label_bn' => $opt['label_bn'],
                    'sort_order' => $idx,
                    'votes_count' => 0,
                ]);
            }

            return $poll;
        });

        ActivityLogger::log('poll.created', "অনলাইন জরিপ তৈরি: {$poll->question}", $poll);

        return redirect()->route('admin.polls.index')->with('success', 'অনলাইন জরিপ সফলভাবে তৈরি হয়েছে।');
    }

    public function edit(Poll $poll): View
    {
        $poll->load(['options', 'imageMedia']);

        $options = $poll->options->map(fn ($o): array => [
            'id' => $o->id,
            'label_bn' => $o->label_bn,
            'votes_count' => $o->votes_count,
        ])->values()->all();

        return view('admin.polls.form', compact('poll', 'options'));
    }

    public function update(Request $request, Poll $poll): RedirectResponse
    {
        $data = $this->validatePoll($request);

        DB::transaction(function () use ($data, $poll): void {
            if ($data['is_featured']) {
                Poll::query()
                    ->where('id', '!=', $poll->id)
                    ->where('is_featured', true)
                    ->update(['is_featured' => false]);
            }

            $poll->update([
                'question' => $data['question'],
                'description' => $data['description'] ?? null,
                'image_media_id' => $data['image_media_id'] ?? null,
                'is_active' => $data['is_active'],
                'is_featured' => $data['is_featured'],
                'ends_at' => $data['ends_at'],
            ]);

            $existingById = $poll->options()->get()->keyBy('id');
            $keptIds = [];

            foreach ($data['options'] as $idx => $opt) {
                $optId = isset($opt['id']) && $opt['id'] !== '' ? (int) $opt['id'] : null;

                if ($optId && $existingById->has($optId)) {
                    $existingById[$optId]->update([
                        'label_bn' => $opt['label_bn'],
                        'sort_order' => $idx,
                    ]);
                    $keptIds[] = $optId;
                } else {
                    $created = $poll->options()->create([
                        'label_bn' => $opt['label_bn'],
                        'sort_order' => $idx,
                        'votes_count' => 0,
                    ]);
                    $keptIds[] = $created->id;
                }
            }

            $poll->options()->whereNotIn('id', $keptIds)->delete();
            $totalVotes = (int) $poll->options()->sum('votes_count');
            $poll->update(['total_votes' => $totalVotes]);
        });

        ActivityLogger::log('poll.updated', "অনলাইন জরিপ আপডেট: {$poll->question}", $poll);

        return redirect()->route('admin.polls.index')->with('success', 'অনলাইন জরিপ আপডেট হয়েছে।');
    }

    public function toggle(Request $request, Poll $poll): RedirectResponse
    {
        $field = $request->validate([
            'field' => ['required', Rule::in(['is_active', 'is_featured'])],
        ])['field'];

        if ($field === 'is_featured') {
            $next = ! $poll->is_featured;
            if ($next) {
                Poll::query()->where('id', '!=', $poll->id)->update(['is_featured' => false]);
            }
            $poll->update(['is_featured' => $next]);
        } else {
            $poll->update(['is_active' => ! $poll->is_active]);
        }

        ActivityLogger::log('poll.toggled', "অনলাইন জরিপ {$field} টগল: {$poll->question}", $poll);

        return back()->with('success', 'জরিপের অবস্থা আপডেট হয়েছে।');
    }

    public function destroy(Poll $poll): RedirectResponse
    {
        $question = $poll->question;
        $poll->delete();
        ActivityLogger::log('poll.deleted', "অনলাইন জরিপ মুছে ফেলা হয়েছে: {$question}");

        return redirect()->route('admin.polls.index')->with('success', 'অনলাইন জরিপ মুছে ফেলা হয়েছে।');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePoll(Request $request): array
    {
        $raw = $request->validate([
            'question' => ['required', 'string', 'max:400'],
            'description' => ['nullable', 'string', 'max:500'],
            'image_media_id' => ['nullable', 'integer', 'exists:media,id'],
            'ends_at' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
            'options' => ['required', 'array', 'min:2', 'max:6'],
            'options.*.id' => ['nullable', 'integer'],
            'options.*.label_bn' => ['required', 'string', 'max:160'],
        ], [
            'options.min' => 'কমপক্ষে ২টি অপশন দিতে হবে।',
            'options.max' => 'সর্বোচ্চ ৬টি অপশন দেওয়া যাবে।',
            'options.*.label_bn.required' => 'প্রতিটি অপশনের নাম আবশ্যক।',
        ]);

        $raw['description'] = ! empty($raw['description'])
            ? mb_substr($this->sanitizer->clean($raw['description']), 0, 500)
            : null;
        $raw['is_active'] = $request->boolean('is_active');
        $raw['is_featured'] = $request->boolean('is_featured');
        $raw['ends_at'] = ! empty($raw['ends_at'])
            ? \Carbon\Carbon::parse($raw['ends_at'], 'Asia/Dhaka')->utc()
            : null;
        $raw['options'] = array_values($raw['options']);

        return $raw;
    }
}
